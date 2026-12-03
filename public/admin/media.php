<?php

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/footer.php';

requireAdmin();

$id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
if ($id === null) {
    redirect('/admin/index.php');
}

try {
    $pdo = getDbConnection();
    $inst = fetchInstitution($pdo, $id, true);
} catch (Throwable $e) {
    error_log('EduTricity admin media DB error: ' . $e->getMessage());
    flashSet('error', 'Could not connect to the database.');
    redirect('/admin/index.php');
}
if ($inst === null) {
    flashSet('error', 'That institution does not exist.');
    redirect('/admin/index.php');
}

$urlCol = mediaUrlColumn($pdo);
$self = '/admin/media.php?id=' . $id;
$hasCredit = mediaCreditColumn($pdo) !== null;
$cols = dbTableColumns($pdo, 'institution_media');

/** Optional text field -> trimmed, length-limited string or null. */
function optText(string $key, int $max): ?string
{
    $v = clip(trim((string) ($_POST[$key] ?? '')), $max);
    return $v === '' ? null : $v;
}

/** Optional URL field: null when empty, false when invalid. */
function optUrl(string $key): string|null|false
{
    $v = trim((string) ($_POST[$key] ?? ''));
    if ($v === '') {
        return null;
    }
    return displayableWebsite($v) !== null && strlen($v) <= 1000 ? $v : false;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $mediaId = positiveInt($_POST['media_id'] ?? null);

    try {
        if ($urlCol === null) {
            throw new RuntimeException('The institution_media table is missing or has no image column.');
        }

        switch ($action) {
            case 'add_url':
                $url = trim((string) ($_POST['image_url'] ?? ''));
                $source = optUrl('source_url');
                if (preg_match('#^https?://#i', $url) !== 1 || safeImageSrc($url) === null || strlen($url) > 1000) {
                    flashSet('error', 'Enter a valid http(s) image address.');
                } elseif ($source === false) {
                    flashSet('error', 'The source page must be a valid http(s) address.');
                } else {
                    addMedia($pdo, $id, $url, optText('alt_text', 500), $source, optText('credit', 255), !empty($_POST['make_primary']));
                    flashSet('success', 'Image added.');
                }
                break;

            case 'upload':
                [$path, $err] = saveUploadedImage($_FILES['image'] ?? [], $id);
                $source = optUrl('source_url');
                if ($err !== null) {
                    flashSet('error', $err);
                } elseif ($source === false) {
                    deleteLocalFile($path);
                    flashSet('error', 'The source page must be a valid http(s) address.');
                } else {
                    addMedia($pdo, $id, $path, optText('alt_text', 500) ?? ($inst['name'] . ' campus'), $source, optText('credit', 255), !empty($_POST['make_primary']));
                    flashSet('success', 'Image uploaded.');
                }
                break;

            case 'replace':
                $row = $mediaId ? fetchMediaRow($pdo, $id, $mediaId) : null;
                if ($row === null) {
                    flashSet('error', 'That image no longer exists.');
                    break;
                }
                [$path, $err] = saveUploadedImage($_FILES['image'] ?? [], $id);
                if ($err !== null) {
                    flashSet('error', $err);
                } else {
                    replaceMediaSource($pdo, $id, $mediaId, $path);
                    flashSet('success', 'Image replaced.');
                }
                break;

            case 'set_primary':
                if ($mediaId && fetchMediaRow($pdo, $id, $mediaId)) {
                    setPrimaryMedia($pdo, $id, $mediaId);
                    flashSet('success', 'Primary image updated. It now appears on the directory card.');
                }
                break;

            case 'move_up':
            case 'move_down':
                if ($mediaId) {
                    moveMedia($pdo, $id, $mediaId, $action === 'move_up' ? -1 : 1);
                }
                break;

            case 'update_meta':
                $source = optUrl('source_url');
                if (!$mediaId || !fetchMediaRow($pdo, $id, $mediaId)) {
                    flashSet('error', 'That image no longer exists.');
                } elseif ($source === false) {
                    flashSet('error', 'The source page must be a valid http(s) address.');
                } else {
                    updateMediaMeta($pdo, $id, $mediaId, optText('alt_text', 500), $source, optText('credit', 255));
                    flashSet('success', 'Details saved.');
                }
                break;

            case 'delete':
                if ($mediaId && fetchMediaRow($pdo, $id, $mediaId)) {
                    deleteMedia($pdo, $id, $mediaId);
                    flashSet('success', 'Image deleted.');
                }
                break;

            default:
                flashSet('error', 'Unknown action.');
        }
    } catch (Throwable $e) {
        error_log('EduTricity admin media error: ' . $e->getMessage());
        flashSet('error', 'Something went wrong while saving. Nothing was changed.');
    }
    redirect($self);
}

$rows = fetchMediaRowsAdmin($pdo, $id);

renderHeader('Photos – ' . $inst['name'] . ' | EduTricity');
?>
<main class="page">
    <nav class="breadcrumb"><a href="/admin/index.php">Admin</a> <span>/</span> <a href="/admin/institution.php?id=<?= (int) $id; ?>"><?= e($inst['name']); ?></a> <span>/</span> <span>Photos</span></nav>

    <div class="section-heading">
        <div>
            <p class="eyebrow">Photos</p>
            <h1><?= e($inst['name']); ?></h1>
            <p class="muted">The <strong>primary</strong> image appears on the directory card and at the top of the institution page. The others form its gallery, in the order shown here.</p>
        </div>
        <a class="ghost-btn dark-ghost" href="/institution.php?id=<?= (int) $id; ?>">View public page</a>
    </div>

    <?php renderFlash(); ?>
    <?php if ($urlCol === null): ?>
        <div class="flash error">The <code>institution_media</code> table is missing or has no image column, so photos cannot be managed.</div>
    <?php endif; ?>

    <section class="media-admin">
        <?php if (!$rows): ?>
            <div class="panel empty-state"><p>No photos yet for this institution. Add one below.</p></div>
        <?php endif; ?>

        <?php foreach ($rows as $n => $r):
            $src = safeImageSrc($r[$urlCol] ?? null);
            $mid = (int) $r['id'];
            $isPrimary = !empty($r['is_primary']);
            $local = $src !== null && str_starts_with($src, '/uploads/');
            ?>
            <article class="media-item<?= $isPrimary ? ' is-primary' : ''; ?>">
                <div>
                    <?php if ($isPrimary): ?><span class="badge success">Primary</span><?php endif; ?>
                    <img src="<?= e($src ?? '/assets/img/placeholder-campus.svg'); ?>" alt="<?= e($r['alt_text'] ?? ''); ?>" loading="lazy" referrerpolicy="no-referrer" data-fallback>
                    <p class="media-url"><?= $local ? 'Stored on this server' : 'Remote image'; ?> · #<?= $n + 1; ?></p>
                </div>
                <div class="media-forms">
                    <form method="post" action="<?= e($self); ?>" class="suggest-form">
                        <?= csrfField(); ?>
                        <input type="hidden" name="action" value="update_meta">
                        <input type="hidden" name="media_id" value="<?= $mid; ?>">
                        <?php if (isset($cols['alt_text'])): ?>
                            <label>Description (alt text)
                                <input type="text" name="alt_text" maxlength="500" value="<?= e($r['alt_text'] ?? ''); ?>">
                            </label>
                        <?php endif; ?>
                        <div class="field-row">
                            <?php if (isset($cols['source_url'])): ?>
                                <label>Source page
                                    <input type="url" name="source_url" maxlength="1000" value="<?= e($r['source_url'] ?? ''); ?>" placeholder="https://…">
                                </label>
                            <?php endif; ?>
                            <?php if ($hasCredit): $cc = mediaCreditColumn($pdo); ?>
                                <label>Photo credit
                                    <input type="text" name="credit" maxlength="255" value="<?= e($r[$cc] ?? ''); ?>" placeholder="Photographer / owner">
                                </label>
                            <?php endif; ?>
                        </div>
                        <div><button type="submit" class="ghost-btn dark-ghost small">Save details</button></div>
                    </form>

                    <div class="media-actions">
                        <?php if (!$isPrimary && isset($cols['is_primary'])): ?>
                            <form method="post" action="<?= e($self); ?>"><?= csrfField(); ?>
                                <input type="hidden" name="action" value="set_primary"><input type="hidden" name="media_id" value="<?= $mid; ?>">
                                <button class="primary-btn small" type="submit">Make primary</button></form>
                        <?php endif; ?>
                        <?php if (isset($cols['display_order'])): ?>
                            <form method="post" action="<?= e($self); ?>"><?= csrfField(); ?>
                                <input type="hidden" name="action" value="move_up"><input type="hidden" name="media_id" value="<?= $mid; ?>">
                                <button class="ghost-btn dark-ghost small" type="submit" <?= $n === 0 ? 'disabled' : ''; ?> aria-label="Move up">↑</button></form>
                            <form method="post" action="<?= e($self); ?>"><?= csrfField(); ?>
                                <input type="hidden" name="action" value="move_down"><input type="hidden" name="media_id" value="<?= $mid; ?>">
                                <button class="ghost-btn dark-ghost small" type="submit" <?= $n === count($rows) - 1 ? 'disabled' : ''; ?> aria-label="Move down">↓</button></form>
                        <?php endif; ?>
                        <form method="post" action="<?= e($self); ?>" onsubmit="return confirm('Delete this image?<?= $local ? ' The uploaded file will be removed.' : ''; ?>');"><?= csrfField(); ?>
                            <input type="hidden" name="action" value="delete"><input type="hidden" name="media_id" value="<?= $mid; ?>">
                            <button class="ghost-btn dark-ghost danger small" type="submit">Delete</button></form>
                    </div>

                    <form method="post" action="<?= e($self); ?>" enctype="multipart/form-data" class="media-actions"><?= csrfField(); ?>
                        <input type="hidden" name="action" value="replace"><input type="hidden" name="media_id" value="<?= $mid; ?>">
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
                        <button class="ghost-btn dark-ghost small" type="submit">Replace with upload</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <?php if ($urlCol !== null): ?>
    <section class="panel">
        <h2>Upload a photo</h2>
        <p class="muted">JPEG, PNG or WebP, up to 5 MB. Only upload photos you own or have permission to use, and add the credit.</p>
        <form method="post" action="<?= e($self); ?>" enctype="multipart/form-data" class="suggest-form">
            <?= csrfField(); ?>
            <input type="hidden" name="action" value="upload">
            <label>Image file <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
            <label>Description (alt text) <input type="text" name="alt_text" maxlength="500" placeholder="e.g. Main entrance of the campus"></label>
            <div class="field-row">
                <label>Source page (optional) <input type="url" name="source_url" maxlength="1000" placeholder="https://…"></label>
                <label>Photo credit (optional) <input type="text" name="credit" maxlength="255"></label>
            </div>
            <label class="compare-check"><input type="checkbox" name="make_primary" value="1"> <span>Make this the primary image</span></label>
            <div><button type="submit" class="primary-btn">Upload</button></div>
        </form>
    </section>

    <section class="panel">
        <h2>Add by web address</h2>
        <form method="post" action="<?= e($self); ?>" class="suggest-form">
            <?= csrfField(); ?>
            <input type="hidden" name="action" value="add_url">
            <label>Direct image URL <input type="url" name="image_url" maxlength="1000" placeholder="https://…/photo.jpg" required></label>
            <label>Description (alt text) <input type="text" name="alt_text" maxlength="500"></label>
            <div class="field-row">
                <label>Source page <input type="url" name="source_url" maxlength="1000" placeholder="https://…"></label>
                <label>Photo credit <input type="text" name="credit" maxlength="255"></label>
            </div>
            <label class="compare-check"><input type="checkbox" name="make_primary" value="1"> <span>Make this the primary image</span></label>
            <div><button type="submit" class="primary-btn">Add image</button></div>
        </form>
        <p class="muted">Remote images can disappear or block other sites. Uploading a local copy is more reliable.</p>
    </section>
    <?php endif; ?>
</main>
<?php renderFooter(); ?>
