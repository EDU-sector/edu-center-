<?php

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/footer.php';

requireAdmin();

$id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
$pdo = null;
$errors = [];
$inst = null;

try {
    $pdo = getDbConnection();
} catch (Throwable $e) {
    error_log('EduTricity admin form DB error: ' . $e->getMessage());
    flashSet('error', 'Could not connect to the database.');
    redirect('/admin/index.php');
}

$hasActive = isset(dbTableColumns($pdo, 'institutions')['is_active']);
$ownershipOptions = dbEnumValues($pdo, 'institutions', 'ownership'); // null => free text
$locations = fetchLocations($pdo);
$categories = fetchCategories($pdo);

if ($id !== null) {
    $inst = fetchInstitution($pdo, $id, true);
    if ($inst === null) {
        flashSet('error', 'That institution does not exist.');
        redirect('/admin/index.php');
    }
}

$form = [
    'name' => $inst['name'] ?? clip(trim((string) ($_GET['name'] ?? '')), 255),
    'city_id' => (string) ($inst['city_id'] ?? ''),
    'category_id' => (string) ($inst['category_id'] ?? ''),
    'ownership' => (string) ($inst['ownership'] ?? ''),
    'description' => (string) ($inst['description'] ?? ''),
    'fee_range' => (string) ($inst['fee_range'] ?? ''),
    'website' => (string) ($inst['website'] ?? ''),
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? 'save');

    if (in_array($action, ['archive', 'restore'], true)) {
        if ($id === null || !$hasActive) {
            flashSet('error', 'Archiving is not available yet. Run "php scripts/migrate.php" first.');
            redirect('/admin/index.php');
        }
        try {
            setInstitutionActive($pdo, $id, $action === 'restore');
            flashSet('success', $action === 'restore' ? 'Institution restored to the public site.' : 'Institution archived. It is hidden from the public site but its data is kept.');
        } catch (Throwable $e) {
            error_log('EduTricity archive error: ' . $e->getMessage());
            flashSet('error', 'Could not update the institution.');
        }
        redirect('/admin/index.php');
    }

    foreach (array_keys($form) as $k) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    if ($form['name'] === '' || strLength($form['name']) > 255) {
        $errors[] = 'Name is required (max 255 characters).';
    }
    $cityId = positiveInt($form['city_id']);
    if ($cityId === null || !in_array($cityId, array_map(static fn ($l) => (int) $l['id'], $locations), true)) {
        $errors[] = 'Choose a valid city.';
    }
    $catId = positiveInt($form['category_id']);
    if ($catId === null || !in_array($catId, array_map(static fn ($c) => (int) $c['id'], $categories), true)) {
        $errors[] = 'Choose a valid category.';
    }
    if ($ownershipOptions !== null) {
        if (!in_array($form['ownership'], $ownershipOptions, true)) {
            $errors[] = 'Choose a valid ownership type.';
        }
    } elseif ($form['ownership'] === '' || strLength($form['ownership']) > 100) {
        $errors[] = 'Ownership is required (max 100 characters).';
    }
    if (strLength($form['description']) > 5000) {
        $errors[] = 'Description is too long (max 5000 characters).';
    }
    if (strLength($form['fee_range']) > 100) {
        $errors[] = 'Fee range is too long (max 100 characters).';
    }
    if ($form['website'] !== '' && (strLength($form['website']) > 255 || displayableWebsite($form['website']) === null)) {
        $errors[] = 'Website must be a real http(s) address (leave it empty if not verified). Placeholder domains such as example.edu are not accepted.';
    }

    if (!$errors) {
        $data = [
            ':name' => $form['name'],
            ':city_id' => $cityId,
            ':category_id' => $catId,
            ':ownership' => $form['ownership'],
            ':description' => $form['description'] !== '' ? $form['description'] : null,
            ':fee_range' => $form['fee_range'] !== '' ? $form['fee_range'] : null,
            ':website' => $form['website'] !== '' ? $form['website'] : null,
        ];
        try {
            if ($id === null) {
                $newId = createInstitution($pdo, $data);
                flashSet('success', 'Institution created.');
                redirect('/institution.php?id=' . $newId);
            }
            updateInstitution($pdo, $id, $data);
            flashSet('success', 'Institution updated.');
            redirect('/institution.php?id=' . $id);
        } catch (PDOException $e) {
            error_log('EduTricity save institution error: ' . $e->getMessage());
            $errors[] = 'The database rejected this record. Check the values and try again.';
        }
    }
}

$isEdit = $id !== null;
$archived = $isEdit && $hasActive && isset($inst['is_active']) && (int) $inst['is_active'] === 0;

renderHeader(($isEdit ? 'Edit institution' : 'Add institution') . ' | EduTricity');
?>
<main class="page narrow">
    <nav class="breadcrumb"><a href="/admin/index.php">Admin</a> <span>/</span> <span><?= $isEdit ? 'Edit' : 'Add'; ?> institution</span></nav>
    <section class="panel">
        <h1><?= $isEdit ? 'Edit institution' : 'Add institution'; ?></h1>

        <?php foreach ($errors as $err): ?><div class="flash error" role="alert"><?= e($err); ?></div><?php endforeach; ?>

        <form method="post" action="/admin/institution.php<?= $isEdit ? '?id=' . (int) $id : ''; ?>" class="suggest-form">
            <?= csrfField(); ?>
            <input type="hidden" name="action" value="save">
            <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $id; ?>"><?php endif; ?>

            <label>Name
                <input type="text" name="name" maxlength="255" value="<?= e($form['name']); ?>" required>
            </label>

            <div class="field-row">
                <label>City
                    <select name="city_id" required>
                        <option value="">Select…</option>
                        <?php foreach ($locations as $l): ?>
                            <option value="<?= (int) $l['id']; ?>" <?= (string) $l['id'] === $form['city_id'] ? 'selected' : ''; ?>><?= e($l['city']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Category
                    <select name="category_id" required>
                        <option value="">Select…</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id']; ?>" <?= (string) $c['id'] === $form['category_id'] ? 'selected' : ''; ?>><?= e($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="field-row">
                <label>Ownership
                    <?php if ($ownershipOptions !== null): ?>
                        <select name="ownership" required>
                            <option value="">Select…</option>
                            <?php foreach ($ownershipOptions as $o): ?>
                                <option value="<?= e($o); ?>" <?= $o === $form['ownership'] ? 'selected' : ''; ?>><?= e($o); ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" name="ownership" maxlength="100" value="<?= e($form['ownership']); ?>" required>
                    <?php endif; ?>
                </label>
                <label>Fee range
                    <input type="text" name="fee_range" maxlength="100" value="<?= e($form['fee_range']); ?>" placeholder="Leave empty if unknown">
                </label>
            </div>

            <label>Official website (only if verified)
                <input type="url" name="website" maxlength="255" value="<?= e($form['website']); ?>" placeholder="https://…">
            </label>

            <label>Description
                <textarea name="description" rows="5" maxlength="5000"><?= e($form['description']); ?></textarea>
            </label>

            <div class="hero-actions no-margin">
                <button type="submit" class="primary-btn"><?= $isEdit ? 'Save changes' : 'Create institution'; ?></button>
                <a class="ghost-btn dark-ghost" href="/admin/index.php">Cancel</a>
                <?php if ($isEdit): ?><a class="ghost-btn dark-ghost" href="/admin/media.php?id=<?= (int) $id; ?>">Manage photos</a><?php endif; ?>
            </div>
        </form>

        <?php if ($isEdit && $hasActive): ?>
            <hr>
            <form method="post" action="/admin/institution.php?id=<?= (int) $id; ?>" class="inline-form"
                  <?= $archived ? '' : 'onsubmit="return confirm(\'Archive this institution? It will be hidden from the public site (data is kept).\');"'; ?>>
                <?= csrfField(); ?>
                <input type="hidden" name="id" value="<?= (int) $id; ?>">
                <input type="hidden" name="action" value="<?= $archived ? 'restore' : 'archive'; ?>">
                <button type="submit" class="ghost-btn dark-ghost danger"><?= $archived ? 'Restore to public site' : 'Archive institution'; ?></button>
            </form>
        <?php elseif ($isEdit): ?>
            <p class="muted">Archiving becomes available after running <code>php scripts/migrate.php</code>.</p>
        <?php endif; ?>
    </section>
</main>
<?php renderFooter(); ?>
