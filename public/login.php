<?php

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';

$next = safeNext($_GET['next'] ?? $_POST['next'] ?? null);

if (isUser()) {
    redirect($next);
}

$error = null;
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
    $email = clip(strtolower(trim((string) ($_POST['email'] ?? ''))), 190);
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        try {
            $error = attemptUserLogin(getDbConnection(), $email, $password);
        } catch (Throwable $e) {
            error_log('EduTricity user login error: ' . $e->getMessage());
            $error = 'Sign-in is not available right now. Please try again later.';
        }
        if ($error === null) {
            flashSet('success', 'Welcome back, ' . currentUserName() . '!');
            redirect($next);
        }
    }
}

renderHeader('Sign in | EduTricity');
?>
<main class="page narrow">
    <section class="panel">
        <p class="eyebrow">Welcome back</p>
        <h1>Sign in</h1>
        <p class="muted">You can browse, search and compare without an account. Sign in to suggest an institution or share feedback.</p>

        <?php renderFlash(); ?>
        <?php if ($error): ?><div class="flash error" role="alert"><?= e($error); ?></div><?php endif; ?>

        <form method="post" action="/login.php" class="suggest-form">
            <?= csrfField(); ?>
            <input type="hidden" name="next" value="<?= e($next); ?>">
            <label>
                Email
                <input type="email" name="email" value="<?= e($email); ?>" autocomplete="email" maxlength="190" required autofocus>
            </label>
            <label>
                Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit" class="primary-btn">Sign in</button>
        </form>
        <p class="auth-switch">New to EduTricity? <a href="/register.php?next=<?= e(rawurlencode($next)); ?>">Create an account</a></p>
    </section>
</main>
<?php renderFooter(); ?>
