<?php
declare(strict_types=1);

/**
 * Data access for EduTricity. Everything uses PDO prepared statements.
 * Table / column names that are interpolated into SQL only ever come from
 * constants in this file or from information_schema, never from user input.
 */

/* ---------- Schema introspection (keeps the app working on the real, imported DB) ---------- */

/** @return array<string,array{type:string,column_type:string}> column => info (empty if table is missing) */
function dbTableColumns(PDO $pdo, string $table): array
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME AS col, DATA_TYPE AS typ, COLUMN_TYPE AS ctype
           FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t
          ORDER BY ORDINAL_POSITION'
    );
    $stmt->execute([':t' => $table]);
    $cols = [];
    foreach ($stmt->fetchAll() as $row) {
        $cols[$row['col']] = ['type' => strtolower((string) $row['typ']), 'column_type' => (string) $row['ctype']];
    }
    return $cache[$table] = $cols;
}

function dbHasTable(PDO $pdo, string $table): bool
{
    return dbTableColumns($pdo, $table) !== [];
}

/** Allowed values of an ENUM column, or null when it is not an ENUM. */
function dbEnumValues(PDO $pdo, string $table, string $column): ?array
{
    $cols = dbTableColumns($pdo, $table);
    $ctype = $cols[$column]['column_type'] ?? '';
    if (!preg_match('/^enum\((.*)\)$/i', $ctype, $m)) {
        return null;
    }
    preg_match_all("/'((?:[^']|'')*)'/", $m[1], $vals);
    return array_map(static fn ($v) => str_replace("''", "'", $v), $vals[1]);
}

/* ---------- Media (institution_media) ---------- */

/** Column of institution_media that holds the image URL / path, or null if the table is unusable. */
function mediaUrlColumn(PDO $pdo): ?string
{
    $cols = dbTableColumns($pdo, 'institution_media');
    if (!isset($cols['institution_id'])) {
        return null;
    }
    foreach (['media_url', 'image_url', 'url', 'file_path', 'image_path', 'path', 'src'] as $c) {
        if (isset($cols[$c])) {
            return $c;
        }
    }
    return null;
}

/** ORDER BY for media rows: primary first, then display_order, then id. */
function mediaOrderSql(PDO $pdo, string $alias = ''): string
{
    $cols = dbTableColumns($pdo, 'institution_media');
    $a = $alias !== '' ? $alias . '.' : '';
    $parts = [];
    if (isset($cols['is_primary'])) {
        $parts[] = "{$a}`is_primary` DESC";
    }
    if (isset($cols['display_order'])) {
        $parts[] = "{$a}`display_order` ASC";
    }
    if (isset($cols['id'])) {
        $parts[] = "{$a}`id` ASC";
    }
    return $parts ? ' ORDER BY ' . implode(', ', $parts) : '';
}

/** First non-empty value of a row among candidate column names. */
function mediaField(array $row, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (isset($row[$c]) && trim((string) $row[$c]) !== '') {
            return (string) $row[$c];
        }
    }
    return null;
}

/** Only http(s) URLs or our own uploaded files (/uploads/...) may be used as an image address. */
function safeImageSrc(?string $src): ?string
{
    $src = trim((string) $src);
    if ($src === '' || strlen($src) > 2000) {
        return null;
    }
    if (preg_match('#^https?://[^\s<>"\']+$#i', $src)) {
        return $src;
    }
    if (preg_match('#^/uploads/[A-Za-z0-9/_.-]+$#', $src) && !str_contains($src, '..')) {
        return $src;
    }
    return null;
}

/**
 * Display-ready media for one institution (primary first). Rows without a usable image are skipped.
 *
 * @return list<array{id:int,src:string,alt:string,source:?string,credit:?string,is_primary:bool,local:bool}>
 */
function fetchInstitutionMedia(PDO $pdo, int $institutionId, string $fallbackAlt = 'Campus photograph'): array
{
    $urlCol = mediaUrlColumn($pdo);
    if ($urlCol === null) {
        return [];
    }
    $stmt = $pdo->prepare(
        'SELECT * FROM `institution_media` WHERE `institution_id` = :id' . mediaOrderSql($pdo) . ' LIMIT 40'
    );
    $stmt->execute([':id' => $institutionId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $src = safeImageSrc($row[$urlCol] ?? null);
        if ($src === null) {
            continue;
        }
        $out[] = [
            'id' => (int) ($row['id'] ?? 0),
            'src' => $src,
            'alt' => mediaField($row, ['alt_text', 'caption', 'title', 'description']) ?? $fallbackAlt,
            'source' => displayableWebsite(mediaField($row, ['source_url', 'source_link', 'source'])),
            'credit' => mediaField($row, ['credit', 'attribution', 'photographer']),
            'is_primary' => !empty($row['is_primary']),
            'local' => str_starts_with($src, '/uploads/'),
        ];
    }
    return $out;
}

/** All media rows (raw) for the admin photo manager. @return list<array<string,mixed>> */
function fetchMediaRowsAdmin(PDO $pdo, int $institutionId): array
{
    if (mediaUrlColumn($pdo) === null) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT * FROM `institution_media` WHERE `institution_id` = :id' . mediaOrderSql($pdo));
    $stmt->execute([':id' => $institutionId]);
    return $stmt->fetchAll();
}

/* ---------- Directory ---------- */

/** Escape LIKE wildcards; paired with ESCAPE '|' in the queries below. */
function likeTerm(string $term): string
{
    return '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $term) . '%';
}

/** Text-like columns of institution_programs that are searched for programme/branch names. */
function programSearchColumns(PDO $pdo): array
{
    $cols = dbTableColumns($pdo, 'institution_programs');
    if (!isset($cols['institution_id'])) {
        return [];
    }
    $out = [];
    foreach ($cols as $name => $info) {
        if (in_array($info['type'], ['varchar', 'char', 'text', 'tinytext', 'mediumtext'], true)
            && !in_array($name, ['source_url', 'url', 'website'], true)) {
            $out[] = $name;
        }
    }
    return $out;
}

/**
 * @param array{q?:string,category?:string,city?:string,include_inactive?:bool} $filters
 * @return list<array<string,mixed>>
 */
function fetchInstitutions(PDO $pdo, array $filters = []): array
{
    $instCols = dbTableColumns($pdo, 'institutions');
    $where = [];
    $params = [];

    if (isset($instCols['is_active']) && empty($filters['include_inactive'])) {
        $where[] = 'i.is_active = 1';
    }

    $progCols = programSearchColumns($pdo);
    $terms = preg_split('/\s+/u', trim((string) ($filters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach (array_slice($terms, 0, 6) as $n => $term) {
        $term = clip($term, 60);
        $like = likeTerm($term);
        $ors = [
            "i.name LIKE :t{$n}_name ESCAPE '|'",
            "l.city LIKE :t{$n}_city ESCAPE '|'",
            "c.name LIKE :t{$n}_cat ESCAPE '|'",
        ];
        $params[":t{$n}_name"] = $like;
        $params[":t{$n}_city"] = $like;
        $params[":t{$n}_cat"] = $like;

        if ($progCols !== []) {
            $progOr = [];
            foreach ($progCols as $k => $col) {
                $progOr[] = "p.`{$col}` LIKE :t{$n}_p{$k} ESCAPE '|'";
                $params[":t{$n}_p{$k}"] = $like;
            }
            $ors[] = 'EXISTS (SELECT 1 FROM `institution_programs` p WHERE p.`institution_id` = i.id AND ('
                . implode(' OR ', $progOr) . '))';
        }
        $where[] = '(' . implode(' OR ', $ors) . ')';
    }

    $category = trim((string) ($filters['category'] ?? ''));
    if ($category !== '') {
        $where[] = 'c.name = :category';
        $params[':category'] = $category;
    }
    $city = trim((string) ($filters['city'] ?? ''));
    if ($city !== '') {
        $where[] = 'l.city = :city';
        $params[':city'] = $city;
    }

    $extra = isset($instCols['is_active']) ? ', i.is_active' : '';
    if (isset(dbTableColumns($pdo, 'institution_programs')['institution_id'])) {
        $extra .= ', (SELECT COUNT(*) FROM `institution_programs` pc WHERE pc.`institution_id` = i.id) AS program_count';
    }

    $urlCol = mediaUrlColumn($pdo);
    if ($urlCol !== null) {
        $mediaWhere = ' WHERE m.`institution_id` = i.id AND m.`' . $urlCol . '` IS NOT NULL AND m.`' . $urlCol . "` <> ''"
            . mediaOrderSql($pdo, 'm') . ' LIMIT 1';
        $extra .= ', (SELECT m.`' . $urlCol . '` FROM `institution_media` m' . $mediaWhere . ') AS image_url';
        if (isset(dbTableColumns($pdo, 'institution_media')['alt_text'])) {
            $extra .= ', (SELECT m.`alt_text` FROM `institution_media` m' . $mediaWhere . ') AS image_alt';
        }
    }

    $sql = 'SELECT i.id, i.name, i.ownership, i.description, i.fee_range, i.website,
                   l.city, c.name AS category' . $extra . '
              FROM institutions i
              INNER JOIN locations l ON l.id = i.city_id
              INNER JOIN categories c ON c.id = i.category_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY i.name ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** @return list<string> */
function fetchCategoryNames(PDO $pdo): array
{
    return $pdo->query('SELECT name FROM categories ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN);
}

/** Cities that actually have (active) institutions. @return list<string> */
function fetchCityNames(PDO $pdo): array
{
    $active = isset(dbTableColumns($pdo, 'institutions')['is_active']) ? ' AND i.is_active = 1' : '';
    return $pdo->query(
        'SELECT DISTINCT l.city FROM locations l
           INNER JOIN institutions i ON i.city_id = l.id' . $active . ' ORDER BY l.city ASC'
    )->fetchAll(PDO::FETCH_COLUMN);
}

/** @return array{institutions:int,cities:int,categories:int} */
function fetchMetrics(PDO $pdo): array
{
    $active = isset(dbTableColumns($pdo, 'institutions')['is_active']) ? ' WHERE is_active = 1' : '';
    $cityActive = $active === '' ? '' : ' AND i.is_active = 1';
    return [
        'institutions' => (int) $pdo->query('SELECT COUNT(*) FROM institutions' . $active)->fetchColumn(),
        'cities' => (int) $pdo->query(
            'SELECT COUNT(DISTINCT i.city_id) FROM institutions i WHERE 1=1' . $cityActive
        )->fetchColumn(),
        'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    ];
}

/* ---------- Single institution ---------- */

/** @return array<string,mixed>|null */
function fetchInstitution(PDO $pdo, int $id, bool $includeInactive = false): ?array
{
    $active = (!$includeInactive && isset(dbTableColumns($pdo, 'institutions')['is_active']))
        ? ' AND i.is_active = 1' : '';
    $stmt = $pdo->prepare(
        'SELECT i.*, l.city, l.state, c.name AS category
           FROM institutions i
           INNER JOIN locations l ON l.id = i.city_id
           INNER JOIN categories c ON c.id = i.category_id
          WHERE i.id = :id' . $active . ' LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

const RELATED_TABLES = ['institution_profiles', 'institution_programs', 'placement_stats', 'institution_media'];

/**
 * Rows of an optional child table (profiles, programmes, placements, media).
 * Returns [] when the table or its institution_id column does not exist.
 *
 * @return list<array<string,mixed>>
 */
function fetchRelatedRows(PDO $pdo, string $table, int $institutionId, int $limit = 300): array
{
    if (!in_array($table, RELATED_TABLES, true)) {
        throw new InvalidArgumentException('Unknown table');
    }
    $cols = dbTableColumns($pdo, $table);
    if (!isset($cols['institution_id'])) {
        return [];
    }
    $order = isset($cols['id']) ? ' ORDER BY `id` ASC' : '';
    $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE `institution_id` = :id' . $order . ' LIMIT ' . (int) $limit);
    $stmt->execute([':id' => $institutionId]);
    return $stmt->fetchAll();
}

/** Columns that are bookkeeping, not content. */
function hiddenColumns(): array
{
    return ['id', 'institution_id', 'created_at', 'updated_at'];
}

/** Display name of a programme row (the first of the usual name columns that exists). */
function programLabel(array $row): string
{
    foreach (['programme_name', 'program_name', 'programme', 'program', 'course_name', 'course', 'branch', 'name', 'title', 'label'] as $c) {
        if (isset($row[$c]) && trim((string) $row[$c]) !== '') {
            return (string) $row[$c];
        }
    }
    foreach ($row as $k => $v) {
        if (!isHiddenForPublic((string) $k) && is_string($v) && trim($v) !== '' && !is_numeric($v)) {
            return $v;
        }
    }
    return '';
}

/** @return list<array<string,mixed>> */
function fetchRelatedInstitutions(PDO $pdo, array $inst, int $limit = 4): array
{
    $active = isset(dbTableColumns($pdo, 'institutions')['is_active']) ? ' AND i.is_active = 1' : '';
    $stmt = $pdo->prepare(
        'SELECT i.id, i.name, l.city, c.name AS category
           FROM institutions i
           INNER JOIN locations l ON l.id = i.city_id
           INNER JOIN categories c ON c.id = i.category_id
          WHERE i.id <> :id' . $active . '
            AND (i.category_id = :cat OR i.city_id = :city)
          ORDER BY (i.category_id = :cat2) DESC, (i.city_id = :city2) DESC, i.name ASC
          LIMIT ' . (int) $limit
    );
    $stmt->execute([
        ':id' => $inst['id'], ':cat' => $inst['category_id'], ':city' => $inst['city_id'],
        ':cat2' => $inst['category_id'], ':city2' => $inst['city_id'],
    ]);
    return $stmt->fetchAll();
}

/* ---------- Comparison ---------- */

/**
 * @param list<int> $ids
 * @return list<array<string,mixed>> institutions in the order requested, each with profile/programs/placements
 */
function fetchComparison(PDO $pdo, array $ids): array
{
    $out = [];
    foreach ($ids as $id) {
        $inst = fetchInstitution($pdo, $id);
        if ($inst === null) {
            continue;
        }
        $profile = fetchRelatedRows($pdo, 'institution_profiles', $id, 1);
        $inst['_profile'] = $profile[0] ?? [];
        $inst['_programs'] = fetchRelatedRows($pdo, 'institution_programs', $id);
        $inst['_placements'] = fetchRelatedRows($pdo, 'placement_stats', $id);
        $out[] = $inst;
    }
    return $out;
}

/* ---------- Suggestions ---------- */

function insertSuggestion(PDO $pdo, string $institution, string $location, string $details, ?int $userId = null): void
{
    if ($userId !== null && isset(dbTableColumns($pdo, 'suggestions')['user_id'])) {
        $stmt = $pdo->prepare(
            "INSERT INTO suggestions (institution_name, location, details, status, user_id)
             VALUES (:institution, :location, :details, 'pending', :uid)"
        );
        $stmt->execute([':institution' => $institution, ':location' => $location, ':details' => $details, ':uid' => $userId]);
        return;
    }
    $stmt = $pdo->prepare(
        "INSERT INTO suggestions (institution_name, location, details, status)
         VALUES (:institution, :location, :details, 'pending')"
    );
    $stmt->execute([':institution' => $institution, ':location' => $location, ':details' => $details]);
}

/** @return list<array<string,mixed>> */
function fetchSuggestions(PDO $pdo, ?string $status = null): array
{
    if ($status !== null) {
        $stmt = $pdo->prepare('SELECT * FROM suggestions WHERE status = :s ORDER BY created_at DESC, id DESC');
        $stmt->execute([':s' => $status]);
        return $stmt->fetchAll();
    }
    return $pdo->query('SELECT * FROM suggestions ORDER BY created_at DESC, id DESC')->fetchAll();
}

function setSuggestionStatus(PDO $pdo, int $id, string $status): void
{
    if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
        throw new InvalidArgumentException('Bad status');
    }
    $stmt = $pdo->prepare('UPDATE suggestions SET status = :s WHERE id = :id');
    $stmt->execute([':s' => $status, ':id' => $id]);
}

/* ---------- Admin: institutions CRUD ---------- */

/** @return list<array<string,mixed>> */
function fetchAllInstitutionsAdmin(PDO $pdo): array
{
    return fetchInstitutions($pdo, ['include_inactive' => true]);
}

/** @return list<array{id:int|string,city:string}> */
function fetchLocations(PDO $pdo): array
{
    return $pdo->query('SELECT id, city FROM locations ORDER BY city ASC')->fetchAll();
}

/** @return list<array{id:int|string,name:string}> */
function fetchCategories(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
}

/**
 * @param array{name:string,city_id:int,category_id:int,ownership:string,description:?string,fee_range:?string,website:?string} $d
 */
function createInstitution(PDO $pdo, array $d): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO institutions (name, city_id, category_id, ownership, description, fee_range, website)
         VALUES (:name, :city_id, :category_id, :ownership, :description, :fee_range, :website)'
    );
    $stmt->execute($d);
    return (int) $pdo->lastInsertId();
}

function updateInstitution(PDO $pdo, int $id, array $d): void
{
    $stmt = $pdo->prepare(
        'UPDATE institutions
            SET name = :name, city_id = :city_id, category_id = :category_id, ownership = :ownership,
                description = :description, fee_range = :fee_range, website = :website
          WHERE id = :id'
    );
    $stmt->execute($d + [':id' => $id]);
}

/** Soft delete: the row stays in the database but disappears from the public site. */
function setInstitutionActive(PDO $pdo, int $id, bool $active): void
{
    $stmt = $pdo->prepare('UPDATE institutions SET is_active = :a WHERE id = :id');
    $stmt->execute([':a' => $active ? 1 : 0, ':id' => $id]);
}
