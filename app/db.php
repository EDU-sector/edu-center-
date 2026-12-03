<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Returns one shared PDO connection per request.
 *
 * Settings come from real environment variables first, then from the
 * git-ignored .env file in the project root (see .env.example).
 */
function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getEnvValue('DB_HOST', '127.0.0.1');
    $port = getEnvValue('DB_PORT', '3307');
    $dbname = getEnvValue('DB_NAME', 'edutricity');
    $username = getEnvValue('DB_USER', 'root');
    $password = getEnvValue('DB_PASS', '');
    $charset = getEnvValue('DB_CHARSET', 'utf8mb4');

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

    try {
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        // Do not leak credentials or hostnames to visitors; log the detail instead.
        error_log('EduTricity DB connection failed: ' . $e->getMessage());
        throw new RuntimeException('Database connection failed. Check DB_* settings in .env and that MySQL is running.');
    }

    return $pdo;
}
