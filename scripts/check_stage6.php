<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script nay chi duoc chay tu command line.\n");
}

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/ai_service.php';

$tests = [];
$tests[] = ['name' => 'Budget 50k', 'expected' => 50000, 'actual' => foodieai_chat_extract_budget('Gợi ý món ăn dưới 50k')];
$tests[] = ['name' => 'Budget 100.000đ', 'expected' => 100000, 'actual' => foodieai_chat_extract_budget('Gợi ý bữa trưa dưới 100.000đ')];
$tests[] = ['name' => 'Budget 80 nghìn', 'expected' => 80000, 'actual' => foodieai_chat_extract_budget('Ngân sách 80 nghìn')];
$tests[] = ['name' => 'Category đồ uống', 'expected' => 'do-uong', 'actual' => foodieai_chat_category_hint('Mình muốn uống trà đào')];
$tests[] = ['name' => 'Category món nước', 'expected' => 'mon-nuoc', 'actual' => foodieai_chat_category_hint('Gợi ý món nước')];

$sampleCatalog = [
    ['id' => 1, 'name' => 'Phở bò', 'slug' => 'pho-bo', 'description' => 'Nước dùng đậm đà', 'price' => 65000, 'image' => '', 'stock' => 8, 'category_name' => 'Món nước', 'category_slug' => 'mon-nuoc', 'average_rating' => 4.8, 'review_count' => 10, 'sold_count' => 20],
    ['id' => 2, 'name' => 'Trà đào', 'slug' => 'tra-dao', 'description' => 'Đồ uống thanh mát', 'price' => 39000, 'image' => '', 'stock' => 12, 'category_name' => 'Đồ uống', 'category_slug' => 'do-uong', 'average_rating' => 4.5, 'review_count' => 6, 'sold_count' => 11],
    ['id' => 3, 'name' => 'Pizza gà', 'slug' => 'pizza-ga', 'description' => 'Pizza với gà', 'price' => 129000, 'image' => '', 'stock' => 4, 'category_name' => 'Đồ ăn nhanh', 'category_slug' => 'do-an-nhanh', 'average_rating' => 4.7, 'review_count' => 5, 'sold_count' => 8],
];
$under100 = foodieai_chat_suggestions('Gợi ý món dưới 100k', $sampleCatalog);
$tests[] = ['name' => 'Budget filter returns only in-budget items', 'expected' => [1, 2], 'actual' => array_map(static fn (array $row): int => (int) $row['id'], $under100)];
$drinks = foodieai_chat_suggestions('Gợi ý đồ uống', $sampleCatalog);
$tests[] = ['name' => 'Category filter returns drinks only', 'expected' => [2], 'actual' => array_map(static fn (array $row): int => (int) $row['id'], $drinks)];

$failed = 0;
foreach ($tests as $test) {
    $passed = $test['expected'] === $test['actual'];
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $test['name'] . PHP_EOL;
    if (!$passed) {
        echo '       Expected: ' . var_export($test['expected'], true) . PHP_EOL;
        echo '       Actual:   ' . var_export($test['actual'], true) . PHP_EOL;
        $failed++;
    }
}

echo PHP_EOL . 'Passed: ' . (count($tests) - $failed) . '/' . count($tests) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
