<?php

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/partials.php';

$id = positiveInt($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(404);
    renderHeader('Institution not found | EduTricity');
    echo '<main class="page"><div class="panel empty-state"><h1>Institution not found</h1><p>That link is not valid.</p><p><a class="primary-btn" href="/index.php#institutions">Back to institutions</a></p></div></main>';
    renderFooter();
    exit;
}

$inst = null;
$profile = $programs = $placements = $media = $related = [];
$dbError = false;

try {
    $pdo = getDbConnection();
    $inst = fetchInstitution($pdo, $id, isAdmin());
    if ($inst !== null) {
        $profileRows = fetchRelatedRows($pdo, 'institution_profiles', $id, 1);
        $profile = $profileRows[0] ?? [];
        $programs = fetchRelatedRows($pdo, 'institution_programs', $id);
        $placements = fetchRelatedRows($pdo, 'placement_stats', $id);
        $media = fetchInstitutionMedia($pdo, $id, $inst['name'] . ' campus');
        $related = fetchRelatedInstitutions($pdo, $inst);
    }
} catch (Throwable $e) {
    error_log('EduTricity institution page error: ' . $e->getMessage());
    $dbError = true;
}

if ($dbError) {
    http_response_code(500);
    renderHeader('Something went wrong | EduTricity');
    echo '<main class="page"><div class="panel empty-state"><h1>We could not load this institution</h1><p>The database is not reachable right now. Please try again shortly.</p><p><a class="primary-btn" href="/index.php">Back home</a></p></div></main>';
    renderFooter();
    exit;
}

if ($inst === null) {
    http_response_code(404);
    renderHeader('Institution not found | EduTricity');
    echo '<main class="page"><div class="panel empty-state"><h1>Institution not found</h1><p>It may have been removed or the link is wrong.</p><p><a class="primary-btn" href="/index.php#institutions">Back to institutions</a></p></div></main>';
    renderFooter();
    exit;
}

$site = displayableWebsite($inst['website'] ?? null);
$archived = isset($inst['is_active']) && (int) $inst['is_active'] === 0;

$heroImage = $media[0] ?? null;            // primary image first (query orders it)
$moreImages = array_slice($media, 1);

renderHeader($inst['name'] . ' | EduTricity');
?>

<main class="page detail">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="/index.php">Home</a> <span>/</span>
        <a href="/index.php?category=<?= urlencode((string) $inst['category']); ?>#institutions"><?= e($inst['category']); ?></a> <span>/</span>
        <span aria-current="page"><?= e($inst['name']); ?></span>
    </nav>

    <?php if ($archived): ?>
        <div class="flash error">This institution is archived and hidden from the public site (you can see it because you are signed in as admin).</div>
    <?php endif; ?>

    <figure class="hero-photo">
        <?php if ($heroImage): ?>
            <img src="<?= e($heroImage['src']); ?>" alt="<?= e($heroImage['alt']); ?>" width="1200" height="514"
                 fetchpriority="high" decoding="async" referrerpolicy="no-referrer" data-fallback>
            <?php if ($heroImage['credit'] || $heroImage['source']): ?>
                <figcaption>
                    <?php if ($heroImage['credit']): ?><span>Photo: <?= e($heroImage['credit']); ?></span><?php endif; ?>
                    <?php if ($heroImage['source']): ?><a href="<?= e($heroImage['source']); ?>" target="_blank" rel="noopener noreferrer">Image source ↗</a><?php endif; ?>
                </figcaption>
            <?php endif; ?>
        <?php else: ?>
            <img src="/assets/img/placeholder-campus.svg" alt="Campus photograph not available yet" width="1200" height="514" decoding="async">
        <?php endif; ?>
    </figure>

    <section class="panel detail-hero">
        <div>
            <div class="card-top">
                <span class="badge neutral"><?= e($inst['category']); ?></span>
                <?php if (!inTricity($inst['city'])): ?><span class="badge accent">Outside Tricity</span><?php endif; ?>
            </div>
            <h1><?= e($inst['name']); ?></h1>
            <p class="meta"><?= e($inst['city']); ?>, <?= e($inst['state']); ?> · <?= e($inst['ownership']); ?></p>
        </div>
        <div class="detail-actions">
            <a class="primary-btn" href="/compare.php?ids[]=<?= (int) $inst['id']; ?>">Compare this institution</a>
            <?php if ($site): ?><a class="ghost-btn dark-ghost" href="<?= e($site); ?>" target="_blank" rel="noopener noreferrer">Official website ↗</a><?php endif; ?>
            <?php if (isAdmin()): ?><a class="ghost-btn dark-ghost" href="/admin/institution.php?id=<?= (int) $inst['id']; ?>">Edit</a> <a class="ghost-btn dark-ghost" href="/admin/media.php?id=<?= (int) $inst['id']; ?>">Photos</a><?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <h2>Overview</h2>
        <p><?= isMissing($inst['description']) ? '<span class="na">No description available yet.</span>' : e($inst['description']); ?></p>
        <dl class="kv">
            <div><dt>Category</dt><dd><?= showValue($inst['category']); ?></dd></div>
            <div><dt>Location</dt><dd><?= showValue($inst['city'] . ', ' . $inst['state']); ?></dd></div>
            <div><dt>Ownership</dt><dd><?= showValue($inst['ownership']); ?></dd></div>
            <div><dt>Fee range</dt><dd><?= showValue($inst['fee_range']); ?></dd></div>
            <div><dt>Official website</dt><dd><?= $site ? '<a href="' . e($site) . '" target="_blank" rel="noopener noreferrer">' . e(parse_url($site, PHP_URL_HOST)) . '</a>' : '<span class="na">Not verified</span>'; ?></dd></div>
        </dl>
    </section>

    <section class="panel">
        <h2>Rankings &amp; institutional details</h2>
        <?php if ($profile !== []): ?>
            <?php renderKeyValues($profile); ?>
        <?php else: ?>
            <p class="na">No NIRF or additional profile information is available for this institution yet.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Courses &amp; programmes</h2>
        <?php if ($programs !== []): ?>
            <?php renderRowsTable($programs); ?>
        <?php else: ?>
            <p class="na">No programme list is available for this institution yet.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Placement information</h2>
        <p class="muted">Supplementary information only. Figures come from aggregator sites, press releases and a few official reports and may differ between sources — confirm with the institution's own placement report.</p>
        <?php if ($placements !== []): ?>
            <?php renderRowsTable($placements); ?>
        <?php else: ?>
            <p class="na">No placement data has been collected for this institution.</p>
        <?php endif; ?>
    </section>

    <?php if ($moreImages): ?>
    <section class="panel">
        <h2>More photographs</h2>
        <div class="gallery">
            <?php foreach ($moreImages as $m): ?>
                <figure>
                    <img src="<?= e($m['src']); ?>" alt="<?= e($m['alt']); ?>" loading="lazy" decoding="async" width="600" height="400" referrerpolicy="no-referrer" data-fallback="remove">
                    <?php if ($m['credit'] || $m['source']): ?>
                        <figcaption>
                            <?php if ($m['credit']): ?><small>Photo: <?= e($m['credit']); ?></small><?php endif; ?>
                            <?php if ($m['source']): ?><small><a href="<?= e($m['source']); ?>" target="_blank" rel="noopener noreferrer">Image source</a></small><?php endif; ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($related): ?>
    <section>
        <h2>Related institutions</h2>
        <div class="institution-grid">
            <?php foreach ($related as $r): ?>
                <article class="institution-card">
                    <div class="card-body">
                        <span class="badge neutral"><?= e($r['category']); ?></span>
                        <h3><a class="card-link" href="/institution.php?id=<?= (int) $r['id']; ?>"><?= e($r['name']); ?></a></h3>
                        <p class="meta"><?= e($r['city']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php renderFooter(); ?>
