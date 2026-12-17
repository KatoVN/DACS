<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script nay chi duoc chay tu command line.\n");
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$expectedTables = [
    'users', 'categories', 'foods', 'cart_items', 'orders',
    'discount_codes', 'order_items', 'favorites', 'reviews', 'chat_sessions', 'chat_messages',
];

try {
    $pdo = db();
    $actualTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missingTables = array_values(array_diff($expectedTables, $actualTables));

    echo "FoodieAI database check\n";
    echo "Database: " . $pdo->query('SELECT DATABASE()')->fetchColumn() . "\n";
    echo "Expected tables: " . count($expectedTables) . "\n\n";

    foreach ($expectedTables as $tableName) {
        if (!in_array($tableName, $actualTables, true)) {
            echo "[MISSING] {$tableName}\n";
            continue;
        }

        $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
        echo "[OK] {$tableName}: {$count} rows\n";
    }

    if ($missingTables !== []) {
        fwrite(STDERR, "\nSchema is incomplete. Missing: " . implode(', ', $missingTables) . "\n");
        exit(1);
    }

    echo "\nAll expected tables exist.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Database check failed: " . $exception->getMessage() . "\n");
    exit(1);
}
