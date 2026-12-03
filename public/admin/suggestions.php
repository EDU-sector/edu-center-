<?php

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/footer.php';

requireAdmin();

try {
    $pdo = getDbConnection();

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        requireCsrf();
        $sid = positiveInt($_POST['id'] ?? null);
        $status = (string) ($_POST['status'] ?? '');
        if ($sid !== null && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            setSuggestionStatus($pdo, $sid, $status);
            flashSet('success', 'Suggestion marked as ' . $status . '.');
        } else {
            flashSet('error', 'Invalid request.');
        }
        redirect('/admin/suggestions.php');
    }

    $suggestions = fetchSuggestions($pdo);
    $error = null;
} catch (Throwable $e) {
    error_log('EduTricity suggestions error: ' . $e->getMessage());
    $suggestions = [];
    $error = 'Could not load suggestions.';
}

renderHeader('Suggestions | EduTricity');
?>
<main class="page">
    <nav class="breadcrumb"><a href="/admin/index.php">Admin</a> <span>/</span> <span>Suggestions</span></nav>
    <div class="section-heading"><div><p class="eyebrow">Review queue</p><h1>Suggestions</h1></div></div>
    <?php renderFlash(); ?>
    <?php if ($error): ?><div class="flash error"><?= e($error); ?></div><?php endif; ?>
    <p class="muted">Suggestions never become public automatically. “Approve” only marks the suggestion as reviewed; use “Create institution” to add a verified record.</p>

    <section class="panel">
        <?php if (!$suggestions): ?>
            <p class="na">No suggestions yet.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Institution</th><th>Location</th><th>Details</th><th>Received</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($suggestions as $s): ?>
                    <tr>
                        <td data-label="Institution"><?= e($s['institution_name']); ?></td>
                        <td data-label="Location"><?= e($s['location']); ?></td>
                        <td data-label="Details"><?= showValue($s['details']); ?></td>
                        <td data-label="Received"><?= e($s['created_at']); ?></td>
                        <td data-label="Status"><span class="badge <?= $s['status'] === 'approved' ? 'success' : ($s['status'] === 'rejected' ? 'accent' : 'neutral'); ?>"><?= e($s['status']); ?></span></td>
                        <td class="actions">
                            <?php foreach (['approved' => 'Approve', 'rejected' => 'Reject', 'pending' => 'Reset'] as $st => $label): if ($st === $s['status']) { continue; } ?>
                                <form method="post" action="/admin/suggestions.php" class="inline-form">
                                    <?= csrfField(); ?>
                                    <input type="hidden" name="id" value="<?= (int) $s['id']; ?>">
                                    <input type="hidden" name="status" value="<?= e($st); ?>">
                                    <button type="submit" class="ghost-btn dark-ghost small"><?= e($label); ?></button>
                                </form>
                            <?php endforeach; ?>
                            <a class="ghost-btn dark-ghost small" href="/admin/institution.php?name=<?= urlencode((string) $s['institution_name']); ?>">Create institution</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>
<?php renderFooter(); ?>
