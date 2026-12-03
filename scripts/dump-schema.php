<?php
declare(strict_types=1);

/**
 * Prints the real structure of the connected database (tables, views, columns,
 * row counts) so it can be pasted into a conversation / code review.
 *
 *   php scripts/dump-schema.php
 */

require_once __DIR__ . '/../app/db.php';

try {
    $pdo = getDbConnection();
    $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
    echo "Database: {$db}\n\n";

    $tables = $pdo->query(
        'SELECT TABLE_NAME AS n, TABLE_TYPE AS t FROM information_schema.TABLES
          WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_TYPE, TABLE_NAME'
    )->fetchAll();

    foreach ($tables as $t) {
        $name = $t['n'];
        $kind = $t['t'] === 'VIEW' ? 'VIEW' : 'TABLE';
        $count = '';
        if ($kind === 'TABLE') {
            $count = ' (' . $pdo->query('SELECT COUNT(*) FROM `' . $name . '`')->fetchColumn() . ' rows)';
        }
        echo "== {$kind} {$name}{$count}\n";
        $cols = $pdo->prepare(
            'SELECT COLUMN_NAME AS c, COLUMN_TYPE AS ty, IS_NULLABLE AS nl, COLUMN_KEY AS k
               FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t
              ORDER BY ORDINAL_POSITION'
        );
        $cols->execute([':t' => $name]);
        foreach ($cols->fetchAll() as $c) {
            printf("   %-28s %-28s %s %s\n", $c['c'], $c['ty'], $c['nl'] === 'YES' ? 'NULL' : 'NOT NULL', $c['k']);
        }
        echo "\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
