<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script nay chi duoc chay tu command line.\n");
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (APP_ENV !== 'local') {
    http_response_code(403);
    exit("Script kiểm tra chỉ được chạy trong môi trường local.\n");
}

try {
    $pdo = db();
    $requiredTables = ['users','categories','foods','orders','order_items','reviews'];
    $missing = [];
    $tableCheck = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name');
    foreach ($requiredTables as $table) {
        $tableCheck->execute(['table_name'=>$table]);
        if ((int)$tableCheck->fetchColumn() !== 1) $missing[] = $table;
    }

    echo "FOODIEAI - KIEM TRA GIAI DOAN 5\n";
    echo str_repeat('=', 42) . "\n";
    echo "Ket noi MySQL: OK\n";
    echo "Database: " . DB_NAME . "\n";
    echo "Bang phuc vu Admin: " . (count($requiredTables)-count($missing)) . '/' . count($requiredTables) . "\n";
    if ($missing !== []) {
        echo "Bang con thieu: " . implode(', ', $missing) . "\n";
        exit(1);
    }

    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND status='active'")->fetchColumn();
    $foodCount = (int)$pdo->query('SELECT COUNT(*) FROM foods')->fetchColumn();
    $categoryCount = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $orderCount = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $reviewCount = (int)$pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    echo "Admin dang hoat dong: {$adminCount}\n";
    echo "Mon an: {$foodCount}\n";
    echo "Danh muc: {$categoryCount}\n";
    echo "Don hang: {$orderCount}\n";
    echo "Danh gia: {$reviewCount}\n";
    if ($adminCount < 1) {
        echo "CANH BAO: Chua co tai khoan admin dang hoat dong.\n";
        exit(1);
    }
    echo "Ket qua: Database san sang cho Admin Dashboard.\n";
} catch (Throwable $exception) {
    error_log('[FoodieAI check stage 5] ' . $exception->getMessage());
    http_response_code(500);
    echo "Khong the kiem tra database. Hay xem lai .env va MySQL/PDO MySQL.\n";
    if (APP_DEBUG) echo $exception->getMessage() . "\n";
    exit(1);
}
