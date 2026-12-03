<?php

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/partials.php';

const COMPARE_MAX = 3;

// ids[]=1&ids[]=2 (also tolerates ?ids=1,2)
$raw = $_GET['ids'] ?? [];
if (is_string($raw)) {
    $raw = explode(',', $raw);
}
$ids = [];
$truncated = false;
foreach ((array) $raw as $value) {
    $n = positiveInt(is_string($value) ? trim($value) : $value);
    if ($n !== null && !in_array($n, $ids, true)) {
        if (count($ids) >= COMPARE_MAX) {
            $truncated = true;
            break;
        }
        $ids[] = $n;
    }
}

$items = [];
$all = [];
$dbError = false;
try {
    $pdo = getDbConnection();
    $items = $ids ? fetchComparison($pdo, $ids) : [];
    $all = fetchInstitutions($pdo);
} catch (Throwable $e) {
    error_log('EduTricity compare error: ' . $e->getMessage());
    $dbError = true;
}

$ids = array_map(static fn ($i) => (int) $i['id'], $items); // only ids that really exist

function compareUrl(array $ids): string
{
    return '/compare.php' . ($ids ? '?' . http_build_query(['ids' => array_values($ids)]) : '');
}

// Profile columns present on at least one selected institution
$profileCols = [];
foreach ($items as $it) {
    foreach (visiblePairs($it['_profile']) as $c => $_) {
        if (!in_array($c, $profileCols, true)) {
            $profileCols[] = $c;
        }
    }
}

$n = count($items);
renderHeader('Compare institutions | EduTricity');
?>

<main class="page compare-page">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="/index.php">Home</a> <span>/</span> <span aria-current="page">Compare</span></nav>

    <div class="section-heading">
        <div>
            <p class="eyebrow">Compare</p>
            <h1>Compare institutions</h1>
        </div>
        <a class="ghost-btn dark-ghost" href="/index.php#institutions">Choose more</a>
    </div>

    <?php if ($dbError): ?>
        <div class="flash error" role="alert">The database could not be reached, so the comparison cannot be shown right now.</div>
    <?php endif; ?>
    <?php if ($truncated): ?>
        <div class="flash error" role="alert">You can compare up to <?= COMPARE_MAX; ?> institutions at a time. Only the first <?= COMPARE_MAX; ?> are shown.</div>
    <?php endif; ?>

    <?php if (!$dbError && $n < COMPARE_MAX): ?>
        <form class="panel add-compare" method="get" action="/compare.php">
            <?php foreach ($ids as $keep): ?><input type="hidden" name="ids[]" value="<?= (int) $keep; ?>"><?php endforeach; ?>
            <label>
                Add an institution to compare
                <select name="ids[]" required>
                    <option value="" disabled selected>Select…</option>
                    <?php foreach ($all as $opt): if (in_array((int) $opt['id'], $ids, true)) { continue; } ?>
                        <option value="<?= (int) $opt['id']; ?>"><?= e($opt['name']); ?> — <?= e($opt['city']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="primary-btn" type="submit">Add</button>
        </form>
    <?php endif; ?>

    <?php if (!$dbError && $n === 0): ?>
        <div class="panel empty-state">
            <p>No institutions selected yet. Pick two or three from the directory, or use the selector above.</p>
            <p><a class="primary-btn" href="/index.php#institutions">Browse institutions</a></p>
        </div>
    <?php elseif ($n > 0): ?>
        <?php if ($n === 1): ?>
            <div class="flash success" role="status">Add at least one more institution to see a side-by-side comparison.</div>
        <?php endif; ?>

        <div class="table-wrap compare-wrap">
            <table class="compare-table" style="--cols: <?= (int) $n; ?>">
                <thead>
                    <tr>
                        <th scope="col" class="row-head">&nbsp;</th>
                        <?php foreach ($items as $it): ?>
                            <th scope="col">
                                <a href="/institution.php?id=<?= (int) $it['id']; ?>"><?= e($it['name']); ?></a>
                                <a class="remove" href="<?= e(compareUrl(array_values(array_diff($ids, [(int) $it['id']])))); ?>" aria-label="Remove <?= e($it['name']); ?> from comparison">Remove ✕</a>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr><th scope="row">Location</th><?php foreach ($items as $it): ?><td><?= e($it['city']); ?>, <?= e($it['state']); ?><?= inTricity($it['city']) ? '' : ' <span class="badge accent">Outside Tricity</span>'; ?></td><?php endforeach; ?></tr>
                    <tr><th scope="row">Category</th><?php foreach ($items as $it): ?><td><?= showValue($it['category']); ?></td><?php endforeach; ?></tr>
                    <tr><th scope="row">Ownership</th><?php foreach ($items as $it): ?><td><?= showValue($it['ownership']); ?></td><?php endforeach; ?></tr>
                    <tr><th scope="row">Fee range</th><?php foreach ($items as $it): ?><td><?= showValue($it['fee_range']); ?></td><?php endforeach; ?></tr>
                    <tr><th scope="row">Official website</th>
                        <?php foreach ($items as $it): $site = displayableWebsite($it['website'] ?? null); ?>
                            <td><?= $site ? '<a href="' . e($site) . '" target="_blank" rel="noopener noreferrer">' . e(parse_url($site, PHP_URL_HOST)) . '</a>' : '<span class="na">Not verified</span>'; ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php foreach ($profileCols as $c): ?>
                        <tr><th scope="row"><?= e(humanLabel($c)); ?></th><?php foreach ($items as $it): ?><td><?= isMissing($it['_profile'][$c] ?? null) ? '<span class="na">Not available</span>' : cellValue($c, $it['_profile'][$c]); ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    <tr>
                        <th scope="row">Programmes</th>
                        <?php foreach ($items as $it): ?>
                            <td>
                                <?php
                                $labels = array_values(array_unique(array_filter(array_map('programLabel', $it['_programs']))));
                                if ($labels): ?>
                                    <ul class="compact-list">
                                        <?php foreach (array_slice($labels, 0, 12) as $label): ?><li><?= e($label); ?></li><?php endforeach; ?>
                                    </ul>
                                    <?php if (count($labels) > 12): ?><a href="/institution.php?id=<?= (int) $it['id']; ?>">+<?= count($labels) - 12; ?> more</a><?php endif; ?>
                                <?php else: ?><span class="na">Not available</span><?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <th scope="row">Placement records</th>
                        <?php foreach ($items as $it): ?>
                            <td><?= $it['_placements'] ? count($it['_placements']) . ' record' . (count($it['_placements']) === 1 ? '' : 's') . ' — <a href="/institution.php?id=' . (int) $it['id'] . '">see details</a>' : '<span class="na">Not available</span>'; ?></td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="muted">Fees, rankings and placement figures are collected from public sources and may differ between sources. Confirm with each institution.</p>
    <?php endif; ?>
</main>

<?php renderFooter(); ?>
