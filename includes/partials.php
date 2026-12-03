<?php
/**
 * Small rendering helpers shared by the detail and compare pages.
 *
 * Visitors only see useful information: internal columns (source notes,
 * confidence flags ...) are never shown, and a column that has no value in
 * any row (e.g. "Program level" when none is known) is left out entirely
 * instead of repeating "Not available" on every line.
 */

/**
 * Columns of a row set that should be shown to visitors.
 *
 * @param list<array<string,mixed>> $rows
 * @return list<string>
 */
function visibleColumns(array $rows): array
{
    if ($rows === []) {
        return [];
    }
    $out = [];
    foreach (array_keys($rows[0]) as $c) {
        $c = (string) $c;
        if (isHiddenForPublic($c)) {
            continue;
        }
        foreach ($rows as $row) {
            if (!isMissing($row[$c] ?? null)) {
                $out[] = $c;
                break;
            }
        }
    }
    return $out;
}

/**
 * Renders rows of a child table (programmes, placements). Only columns that
 * carry information are shown. When just one column remains (typically the
 * programme name) a tidy list of chips is shown instead of a table.
 *
 * @param list<array<string,mixed>> $rows
 */
function renderRowsTable(array $rows): void
{
    $cols = visibleColumns($rows);
    if ($cols === []) {
        echo '<p class="na">Details for this section are not available yet.</p>';
        return;
    }

    if (count($cols) === 1) {
        $c = $cols[0];
        $seen = [];
        echo '<ul class="chip-list">';
        foreach ($rows as $row) {
            $v = $row[$c] ?? null;
            if (isMissing($v) || isset($seen[(string) $v])) {
                continue;
            }
            $seen[(string) $v] = true;
            echo '<li>' . e($v) . '</li>';
        }
        echo '</ul>';
        return;
    }
    ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><?php foreach ($cols as $c): ?><th scope="col"><?= e(humanLabel($c)); ?></th><?php endforeach; ?></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($cols as $c): ?>
                            <td data-label="<?= e(humanLabel($c)); ?>"><?= cellValue($c, $row[$c] ?? null); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/** A table cell: links for http(s) URLs, a quiet dash for missing values. */
function cellValue(string $column, mixed $value): string
{
    if (isMissing($value)) {
        return '<span class="na">—</span>';
    }
    $s = (string) $value;
    if (preg_match('#^https?://#i', $s)) {
        $safe = displayableWebsite($s);
        if ($safe !== null) {
            return '<a href="' . e($safe) . '" target="_blank" rel="noopener noreferrer">Source</a>';
        }
        return '<span class="na">—</span>';
    }
    return e($s);
}

/**
 * Pairs of a single row (e.g. institution_profiles) that visitors should see:
 * no internal columns and no empty values.
 *
 * @param array<string,mixed> $row
 * @return array<string,mixed>
 */
function visiblePairs(array $row): array
{
    $out = [];
    foreach ($row as $col => $val) {
        if (!isHiddenForPublic((string) $col) && !isMissing($val)) {
            $out[(string) $col] = $val;
        }
    }
    return $out;
}

/** Key/value list; skips anything without a value. */
function renderKeyValues(array $row): void
{
    $pairs = visiblePairs($row);
    if ($pairs === []) {
        echo '<p class="na">No additional details are available yet.</p>';
        return;
    }
    ?>
    <dl class="kv">
        <?php foreach ($pairs as $col => $val): ?>
            <div>
                <dt><?= e(humanLabel($col)); ?></dt>
                <dd><?= cellValue($col, $val); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <?php
}
