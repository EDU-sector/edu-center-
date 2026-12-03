<?php
declare(strict_types=1);

/**
 * Write operations for `institution_media` (admin only - callers must run requireAdmin()).
 * Columns are discovered from information_schema, so the code works with the table as it
 * really exists (media_url, source_url, alt_text, is_primary, display_order, ...).
 */

const UPLOAD_URL_PREFIX = '/uploads/institutions/';
const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;

function uploadRoot(): string
{
    return dirname(__DIR__) . '/public/uploads/institutions';
}

/** Credit column name if the table has one. */
function mediaCreditColumn(PDO $pdo): ?string
{
    $cols = dbTableColumns($pdo, 'institution_media');
    foreach (['credit', 'attribution', 'photographer'] as $c) {
        if (isset($cols[$c])) {
            return $c;
        }
    }
    return null;
}

/** Absolute path of one of OUR uploaded files, or null for remote / unsafe values. */
function localUploadPath(string $mediaUrl): ?string
{
    if (!str_starts_with($mediaUrl, UPLOAD_URL_PREFIX) || str_contains($mediaUrl, '..')) {
        return null;
    }
    $path = dirname(__DIR__) . '/public' . $mediaUrl;
    $root = realpath(uploadRoot());
    $real = realpath($path);
    if ($root === false || $real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR) || !is_file($real)) {
        return null;
    }
    return $real;
}

function deleteLocalFile(string $mediaUrl): void
{
    $path = localUploadPath($mediaUrl);
    if ($path !== null) {
        @unlink($path);
    }
}

/**
 * Validate and store an uploaded image.
 *
 * @param array<string,mixed> $file one entry of $_FILES
 * @return array{0:?string,1:?string} [public URL path, error message]
 */
function saveUploadedImage(array $file, int $institutionId): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return [null, 'Choose an image file to upload.'];
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'That file is larger than the server allows (php.ini upload_max_filesize is ' . ini_get('upload_max_filesize') . ').'];
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        return [null, 'The upload failed. Please try again.'];
    }
    if ((int) $file['size'] > UPLOAD_MAX_BYTES) {
        return [null, 'Images can be at most 5 MB.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        return [null, 'Only JPEG, PNG or WebP images are accepted.'];
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] > 10000 || $info[1] > 10000) {
        return [null, 'That file is not a valid image (or is too large in pixels).'];
    }

    $dir = uploadRoot() . '/' . $institutionId;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return [null, 'The server cannot create the uploads folder (check write permission on public/uploads).'];
    }
    $name = bin2hex(random_bytes(10)) . '.' . $extensions[$mime];
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'The server could not save the file (check write permission on public/uploads).'];
    }
    return [UPLOAD_URL_PREFIX . $institutionId . '/' . $name, null];
}

/** @return array<string,mixed>|null the row, only if it belongs to this institution */
function fetchMediaRow(PDO $pdo, int $institutionId, int $mediaId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM `institution_media` WHERE `id` = :m AND `institution_id` = :i LIMIT 1');
    $stmt->execute([':m' => $mediaId, ':i' => $institutionId]);
    return $stmt->fetch() ?: null;
}

function addMedia(PDO $pdo, int $institutionId, string $src, ?string $alt, ?string $source, ?string $credit, bool $makePrimary): void
{
    $urlCol = mediaUrlColumn($pdo);
    if ($urlCol === null) {
        throw new RuntimeException('institution_media has no usable image column');
    }
    $cols = dbTableColumns($pdo, 'institution_media');
    $existing = (int) $pdo->query('SELECT COUNT(*) FROM `institution_media` WHERE `institution_id` = ' . (int) $institutionId)->fetchColumn();

    $fields = ['`institution_id`' => $institutionId, '`' . $urlCol . '`' => $src];
    if (isset($cols['alt_text'])) {
        $fields['`alt_text`'] = $alt;
    }
    if (isset($cols['source_url'])) {
        $fields['`source_url`'] = $source;
    }
    if (($c = mediaCreditColumn($pdo)) !== null) {
        $fields['`' . $c . '`'] = $credit;
    }
    $primary = $existing === 0 || $makePrimary;
    if (isset($cols['is_primary'])) {
        $fields['`is_primary`'] = 0; // set below, together with clearing the others
    }
    if (isset($cols['display_order'])) {
        $max = $pdo->prepare('SELECT COALESCE(MAX(`display_order`), 0) FROM `institution_media` WHERE `institution_id` = :i');
        $max->execute([':i' => $institutionId]);
        $fields['`display_order`'] = (int) $max->fetchColumn() + 1;
    }

    $pdo->beginTransaction();
    try {
        $names = array_keys($fields);
        $params = [];
        foreach (array_values($fields) as $k => $v) {
            $params[':p' . $k] = $v;
        }
        $stmt = $pdo->prepare('INSERT INTO `institution_media` (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_keys($params)) . ')');
        $stmt->execute($params);
        $newId = (int) $pdo->lastInsertId();
        if ($primary && isset($cols['is_primary']) && $newId > 0) {
            setPrimaryMedia($pdo, $institutionId, $newId, false);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function setPrimaryMedia(PDO $pdo, int $institutionId, int $mediaId, bool $ownTransaction = true): void
{
    if (!isset(dbTableColumns($pdo, 'institution_media')['is_primary'])) {
        return;
    }
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->prepare('UPDATE `institution_media` SET `is_primary` = 0 WHERE `institution_id` = :i')->execute([':i' => $institutionId]);
        $pdo->prepare('UPDATE `institution_media` SET `is_primary` = 1 WHERE `id` = :m AND `institution_id` = :i')->execute([':m' => $mediaId, ':i' => $institutionId]);
        if ($ownTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Move one image up (-1) or down (+1) in the display order. */
function moveMedia(PDO $pdo, int $institutionId, int $mediaId, int $direction): void
{
    if (!isset(dbTableColumns($pdo, 'institution_media')['display_order'])) {
        return;
    }
    $rows = $pdo->prepare('SELECT `id` FROM `institution_media` WHERE `institution_id` = :i ORDER BY `display_order` ASC, `id` ASC');
    $rows->execute([':i' => $institutionId]);
    $ids = array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN));
    $pos = array_search($mediaId, $ids, true);
    $swap = $pos === false ? false : $pos + ($direction < 0 ? -1 : 1);
    if ($pos === false || $swap < 0 || $swap >= count($ids)) {
        return;
    }
    [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
    $pdo->beginTransaction();
    try {
        $up = $pdo->prepare('UPDATE `institution_media` SET `display_order` = :o WHERE `id` = :m AND `institution_id` = :i');
        foreach ($ids as $n => $id) {
            $up->execute([':o' => $n + 1, ':m' => $id, ':i' => $institutionId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function deleteMedia(PDO $pdo, int $institutionId, int $mediaId): void
{
    $row = fetchMediaRow($pdo, $institutionId, $mediaId);
    $urlCol = mediaUrlColumn($pdo);
    if ($row === null || $urlCol === null) {
        return;
    }
    $pdo->prepare('DELETE FROM `institution_media` WHERE `id` = :m AND `institution_id` = :i')->execute([':m' => $mediaId, ':i' => $institutionId]);
    deleteLocalFile((string) $row[$urlCol]);

    // If the primary image was removed, promote the next one so the card still shows a photo.
    if (!empty($row['is_primary'])) {
        $next = $pdo->prepare('SELECT `id` FROM `institution_media` WHERE `institution_id` = :i' . mediaOrderSql($pdo) . ' LIMIT 1');
        $next->execute([':i' => $institutionId]);
        $nextId = $next->fetchColumn();
        if ($nextId !== false) {
            setPrimaryMedia($pdo, $institutionId, (int) $nextId);
        }
    }
}

function updateMediaMeta(PDO $pdo, int $institutionId, int $mediaId, ?string $alt, ?string $source, ?string $credit): void
{
    $cols = dbTableColumns($pdo, 'institution_media');
    $set = [];
    $params = [':m' => $mediaId, ':i' => $institutionId];
    if (isset($cols['alt_text'])) {
        $set[] = '`alt_text` = :alt';
        $params[':alt'] = $alt;
    }
    if (isset($cols['source_url'])) {
        $set[] = '`source_url` = :src';
        $params[':src'] = $source;
    }
    if (($c = mediaCreditColumn($pdo)) !== null) {
        $set[] = '`' . $c . '` = :cr';
        $params[':cr'] = $credit;
    }
    if ($set) {
        $pdo->prepare('UPDATE `institution_media` SET ' . implode(', ', $set) . ' WHERE `id` = :m AND `institution_id` = :i')->execute($params);
    }
}

/** Point an existing row at a new image (uploaded file or URL) and remove the old local file. */
function replaceMediaSource(PDO $pdo, int $institutionId, int $mediaId, string $newSrc): void
{
    $row = fetchMediaRow($pdo, $institutionId, $mediaId);
    $urlCol = mediaUrlColumn($pdo);
    if ($row === null || $urlCol === null) {
        return;
    }
    $pdo->prepare('UPDATE `institution_media` SET `' . $urlCol . '` = :u WHERE `id` = :m AND `institution_id` = :i')
        ->execute([':u' => $newSrc, ':m' => $mediaId, ':i' => $institutionId]);
    if ($newSrc !== (string) $row[$urlCol]) {
        deleteLocalFile((string) $row[$urlCol]);
    }
}
