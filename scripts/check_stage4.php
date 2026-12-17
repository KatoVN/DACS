<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script này chỉ được chạy từ command line.\n");
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$requiredColumns = [
    'users' => ['id', 'full_name', 'email', 'phone', 'password_hash', 'role', 'status'],
    'foods' => ['id', 'category_id', 'name', 'slug', 'price', 'stock', 'status'],
    'cart_items' => ['id', 'user_id', 'food_id', 'quantity'],
    'orders' => ['id', 'order_code', 'user_id', 'customer_name', 'customer_phone', 'delivery_address', 'total_amount', 'payment_method', 'payment_status', 'order_status'],
    'order_items' => ['id', 'order_id', 'food_id', 'food_name', 'unit_price', 'quantity', 'subtotal'],
    'favorites' => ['id', 'user_id', 'food_id'],
    'reviews' => ['id', 'user_id', 'food_id', 'order_item_id', 'rating', 'comment', 'status'],
];

try {
    $pdo = db();
    $allOk = true;
    echo "FoodieAI – Giai đoạn 4 schema check\n";

    foreach ($requiredColumns as $table => $expectedColumns) {
        $actualColumns = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_values(array_diff($expectedColumns, $actualColumns));
        if ($missing === []) {
            echo "[OK] {$table}\n";
        } else {
            $allOk = false;
            echo "[MISSING] {$table}: " . implode(', ', $missing) . "\n";
        }
    }

    if (!$allOk) {
        fwrite(STDERR, "\nSchema chưa đáp ứng đầy đủ Giai đoạn 4.\n");
        exit(1);
    }

    echo "\nCác bảng và cột cần thiết cho Giai đoạn 4 đã tồn tại.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Không thể kiểm tra schema: " . $exception->getMessage() . "\n");
    exit(1);
}
