<?php
declare(strict_types=1);

/**
 * Create or reset an administrator account.
 *
 *   php scripts/create-admin.php <username>
 *
 * The password is read from the prompt (or from the ADMIN_PASSWORD environment
 * variable for automation) and is stored only as a password_hash().
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

require_once __DIR__ . '/../app/db.php';

$username = trim($argv[1] ?? '');
if ($username === '' || !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
    fwrite(STDERR, "Usage: php scripts/create-admin.php <username>   (3-60 chars: letters, digits . _ -)\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: '';
if ($password === '') {
    fwrite(STDOUT, 'Password (min 10 characters; typing is visible): ');
    $password = trim((string) fgets(STDIN));
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO admin_users (username, password_hash) VALUES (:u, :h)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
    );
    $stmt->execute([':u' => $username, ':h' => password_hash($password, PASSWORD_DEFAULT)]);
    echo "Administrator '{$username}' saved. Sign in at /admin/login.php\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n(Did you run: php scripts/migrate.php ?)\n");
    exit(1);
}
