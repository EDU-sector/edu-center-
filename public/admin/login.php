<?php

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/footer.php';

if (isAdmin()) {
    redirect('/admin/index.php');
}

$error = null;
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
    $username = clip(trim((string) ($_POST['username'] ?? '')), 60);
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        try {
            $error = attemptLogin(getDbConnection(), $username, $password);
        } catch (Throwable $e) {
            error_log('EduTricity login error: ' . $e->getMessage());
            $error = 'Sign-in is not available yet. Ask the site owner to run "php scripts/migrate.php" and create an administrator account.';
        }
        if ($error === null) {
            redirect('/admin/index.php');
        }
    }
}

renderHeader('Staff sign in | EduTricity');
?>
<main class="page narrow">
    <section class="panel">
        <p class="eyebrow">Staff only</p>
        <h1>Admin sign in</h1>
        <p class="muted">This area is only for EduTricity administrators who manage institution records and review suggestions. Visitors should use the regular <a href="/login.php">Sign in</a> page.</p>

        <?php renderFlash(); ?>
        <?php if ($error): ?><div class="flash error" role="alert"><?= e($error); ?></div><?php endif; ?>

        <form method="post" action="/admin/login.php" class="suggest-form">
            <?= csrfField(); ?>
            <label>
                Username
                <input type="text" name="username" value="<?= e($username); ?>" autocomplete="username" maxlength="60" required autofocus>
            </label>
            <label>
                Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit" class="primary-btn">Sign in</button>
        </form>
    </section>
</main>
<?php renderFooter(); ?>
