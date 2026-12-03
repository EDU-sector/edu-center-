<?php

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/footer.php';

requireAdmin();

$institutions = [];
$pending = 0;
$needsMigration = false;
$error = null;

try {
    $pdo = getDbConnection();
    $needsMigration = !isset(dbTableColumns($pdo, 'institutions')['is_active']);
    $institutions = fetchAllInstitutionsAdmin($pdo);
    $pending = count(fetchSuggestions($pdo, 'pending'));
} catch (Throwable $e) {
    error_log('EduTricity admin index error: ' . $e->getMessage());
    $error = 'Could not load data from the database.';
}

renderHeader('Admin | EduTricity');
?>
<main class="page">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Signed in as <?= e(currentAdminName()); ?></p>
            <h1>Admin dashboard</h1>
        </div>
        <div class="hero-actions no-margin">
            <a class="primary-btn" href="/admin/institution.php">+ Add institution</a>
            <a class="ghost-btn dark-ghost" href="/admin/suggestions.php">Suggestions<?= $pending ? ' (' . (int) $pending . ' pending)' : ''; ?></a>
        </div>
    </div>

    <?php renderFlash(); ?>
    <?php if ($error): ?><div class="flash error"><?= e($error); ?></div><?php endif; ?>
    <?php if ($needsMigration): ?>
        <div class="flash error">Archiving needs one small database change. Run <code>php scripts/migrate.php</code> once (it only adds a column and never touches existing data).</div>
    <?php endif; ?>

    <section class="panel">
        <h2>Institutions (<?= count($institutions); ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Category</th><th>City</th><th>Ownership</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($institutions as $i): $archived = isset($i['is_active']) && (int) $i['is_active'] === 0; ?>
                    <tr>
                        <td data-label="Name"><a href="/institution.php?id=<?= (int) $i['id']; ?>"><?= e($i['name']); ?></a></td>
                        <td data-label="Category"><?= e($i['category']); ?></td>
                        <td data-label="City"><?= e($i['city']); ?></td>
                        <td data-label="Ownership"><?= e($i['ownership']); ?></td>
                        <td data-label="Status"><?= $archived ? '<span class="badge accent">Archived</span>' : '<span class="badge success">Published</span>'; ?></td>
                        <td><a class="ghost-btn dark-ghost small" href="/admin/institution.php?id=<?= (int) $i['id']; ?>">Edit</a> <a class="ghost-btn dark-ghost small" href="/admin/media.php?id=<?= (int) $i['id']; ?>">Photos</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php renderFooter(); ?>
