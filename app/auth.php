<?php
declare(strict_types=1);

/**
 * Minimal administrator authentication.
 *
 * Admins live in the `admin_users` table (created by scripts/migrate.php,
 * added with scripts/create-admin.php). Passwords are stored with
 * password_hash(); nothing is hard-coded in source.
 */

function isAdmin(): bool
{
    return !empty($_SESSION['admin_id']) && is_int($_SESSION['admin_id']);
}

function currentAdminName(): string
{
    return isAdmin() ? (string) ($_SESSION['admin_name'] ?? 'admin') : '';
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        flashSet('error', 'Please sign in to continue.');
        redirect('/admin/login.php');
    }
}

/** @return string|null error message, or null on success */
function attemptLogin(PDO $pdo, string $username, string $password): ?string
{
    $now = time();
    $attempts = array_filter(
        (array) ($_SESSION['login_attempts'] ?? []),
        static fn ($t) => is_int($t) && $t > $now - 600
    );
    if (count($attempts) >= 5) {
        return 'Too many failed attempts. Please wait a few minutes and try again.';
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    // Always run a hash check so timing does not reveal whether the user exists.
    $hash = $user['password_hash'] ?? '$2y$10$08DM1W.iEqaf5zhcsRybQOpOmbcEEGJJsXCWDPRE08gkSSIaN.Zvi';
    $ok = password_verify($password, $hash) && $user;

    if (!$ok) {
        $attempts[] = $now;
        $_SESSION['login_attempts'] = array_values($attempts);
        usleep(300000);
        return 'Incorrect username or password.';
    }

    session_regenerate_id(true);
    unset($_SESSION['login_attempts']);
    $_SESSION['admin_id'] = (int) $user['id'];
    $_SESSION['admin_name'] = (string) $user['username'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $up = $pdo->prepare('UPDATE admin_users SET password_hash = :h WHERE id = :id');
        $up->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
    }
    $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);

    return null;
}

function logoutSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $p['path'],
            'domain' => $p['domain'],
            'secure' => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

/** Kept for older callers. */
function logoutAdmin(): void
{
    logoutSession();
}

/* ---------- Visitor accounts (needed only to submit suggestions / feedback) ---------- */

function isUser(): bool
{
    return !empty($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function currentUserId(): ?int
{
    return isUser() ? $_SESSION['user_id'] : null;
}

function currentUserName(): string
{
    return isUser() ? (string) ($_SESSION['user_name'] ?? '') : '';
}

/** Only same-site paths are allowed as a post-login destination (no open redirects). */
function safeNext(?string $next, string $fallback = '/index.php'): string
{
    $next = trim((string) $next);
    if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\')
        || preg_match('/[\x00-\x1f]/', $next)) {
        return $fallback;
    }
    return $next;
}

function requireUser(string $next = '/index.php'): void
{
    if (!isUser()) {
        flashSet('error', 'Please sign in or create an account to do that.');
        redirect('/login.php?next=' . rawurlencode(safeNext($next)));
    }
}

function startUserSession(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['login_attempts']);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = (string) $user['name'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/** @return string|null error message, or null on success */
function attemptUserLogin(PDO $pdo, string $email, string $password): ?string
{
    $now = time();
    $attempts = array_filter(
        (array) ($_SESSION['login_attempts'] ?? []),
        static fn ($t) => is_int($t) && $t > $now - 600
    );
    if (count($attempts) >= 5) {
        return 'Too many failed attempts. Please wait a few minutes and try again.';
    }

    $stmt = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = :e LIMIT 1');
    $stmt->execute([':e' => $email]);
    $user = $stmt->fetch();

    $hash = $user['password_hash'] ?? '$2y$10$08DM1W.iEqaf5zhcsRybQOpOmbcEEGJJsXCWDPRE08gkSSIaN.Zvi';
    $ok = password_verify($password, $hash) && $user;
    if (!$ok) {
        $attempts[] = $now;
        $_SESSION['login_attempts'] = array_values($attempts);
        usleep(300000);
        return 'Incorrect email or password.';
    }

    startUserSession($user);
    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);
    return null;
}

/** @return string|null error message, or null on success (user is then signed in) */
function registerUser(PDO $pdo, string $name, string $email, string $password): ?string
{
    $exists = $pdo->prepare('SELECT 1 FROM users WHERE email = :e LIMIT 1');
    $exists->execute([':e' => $email]);
    if ($exists->fetchColumn()) {
        return 'An account with that email already exists. Try signing in instead.';
    }
    $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (:n, :e, :h)');
    $ins->execute([':n' => $name, ':e' => $email, ':h' => password_hash($password, PASSWORD_DEFAULT)]);
    startUserSession(['id' => (int) $pdo->lastInsertId(), 'name' => $name]);
    return null;
}
