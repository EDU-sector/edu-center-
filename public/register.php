<?php

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';

$next = safeNext($_GET['next'] ?? $_POST['next'] ?? null);

if (isUser()) {
    redirect($next);
}

$error = null;
$name = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
    $name = clip(trim((string) ($_POST['name'] ?? '')), 100);
    $email = clip(strtolower(trim((string) ($_POST['email'] ?? ''))), 190);
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (trim((string) ($_POST['website_url_confirm'] ?? '')) !== '') {
        redirect('/index.php'); // honeypot
    }

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Please fill in every field.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'That email address does not look valid.';
    } elseif (strLength($password) < 8) {
        $error = 'Choose a password with at least 8 characters.';
    } elseif (strlen($password) > 200) {
        $error = 'That password is too long.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        try {
            $error = registerUser(getDbConnection(), $name, $email, $password);
        } catch (Throwable $e) {
            error_log('EduTricity register error: ' . $e->getMessage());
            $error = 'We could not create your account right now. Please try again later.';
        }
        if ($error === null) {
            flashSet('success', 'Your account is ready, ' . currentUserName() . '. You are signed in.');
            redirect($next);
        }
    }
}

renderHeader('Create account | EduTricity');
?>
<main class="page narrow">
    <section class="panel">
        <p class="eyebrow">Join EduTricity</p>
        <h1>Create an account</h1>
        <p class="muted">An account lets you suggest missing institutions and share feedback. It is free, and you never need one to browse or compare.</p>

        <?php if ($error): ?><div class="flash error" role="alert"><?= e($error); ?></div><?php endif; ?>

        <form method="post" action="/register.php" class="suggest-form">
            <?= csrfField(); ?>
            <input type="hidden" name="next" value="<?= e($next); ?>">
            <div class="hp" aria-hidden="true">
                <label>Leave this empty <input type="text" name="website_url_confirm" tabindex="-1" autocomplete="off"></label>
            </div>
            <label>
                Full name
                <input type="text" name="name" value="<?= e($name); ?>" autocomplete="name" maxlength="100" required autofocus>
            </label>
            <label>
                Email
                <input type="email" name="email" value="<?= e($email); ?>" autocomplete="email" maxlength="190" required>
            </label>
            <div class="field-row">
                <label>
                    Password (8+ characters)
                    <input type="password" name="password" autocomplete="new-password" minlength="8" required>
                </label>
                <label>
                    Confirm password
                    <input type="password" name="password_confirm" autocomplete="new-password" minlength="8" required>
                </label>
            </div>
            <button type="submit" class="primary-btn">Create account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="/login.php?next=<?= e(rawurlencode($next)); ?>">Sign in</a></p>
    </section>
</main>
<?php renderFooter(); ?>
