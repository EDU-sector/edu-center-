<?php
declare(strict_types=1);

/**
 * Safe, non-destructive migration for the application layer.
 *
 *   php scripts/migrate.php
 *
 * - creates `admin_users` (for the sign-in / admin area) if it is missing
 * - adds `institutions.is_active` (soft archive flag) if it is missing
 * - creates `users` (visitor accounts, needed to submit suggestions) and adds `suggestions.user_id`
 *
 * It never drops, truncates or rewrites existing data and can be re-run safely.
 */

require_once __DIR__ . '/../app/db.php';

try {
    $pdo = getDbConnection();

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login_at TIMESTAMP NULL DEFAULT NULL
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    echo "admin_users: ok\n";

    $has = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'institutions' AND COLUMN_NAME = 'is_active'"
    );
    $has->execute();
    if ((int) $has->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE institutions ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1');
        echo "institutions.is_active: added (all existing rows are active)\n";
    } else {
        echo "institutions.is_active: already present\n";
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login_at TIMESTAMP NULL DEFAULT NULL
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    echo "users: ok\n";

    $has = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'suggestions' AND COLUMN_NAME = 'user_id'"
    );
    $has->execute();
    if ((int) $has->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE suggestions ADD COLUMN user_id INT NULL DEFAULT NULL');
        echo "suggestions.user_id: added\n";
    } else {
        echo "suggestions.user_id: already present\n";
    }

    // Photo credit for images (institution_media), so attribution can be shown and edited in the admin area.
    $mediaCols = $pdo->prepare(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'institution_media'"
    );
    $mediaCols->execute();
    $existingMedia = $mediaCols->fetchAll(PDO::FETCH_COLUMN);
    if ($existingMedia === []) {
        echo "institution_media: table not found (skipped)\n";
    } elseif (array_intersect(['credit', 'attribution', 'photographer'], $existingMedia) === []) {
        $pdo->exec('ALTER TABLE institution_media ADD COLUMN credit VARCHAR(255) NULL DEFAULT NULL');
        echo "institution_media.credit: added\n";
    } else {
        echo "institution_media credit column: already present\n";
    }

    echo "Migration finished.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
