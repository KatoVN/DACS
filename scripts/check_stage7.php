<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script nay chi duoc chay tu command line.\n");
}

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/ai_service.php';
require_once dirname(__DIR__) . '/admin/_functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$passed = 0;
$failed = 0;

$test = static function (string $name, callable $assertion) use (&$passed, &$failed): void {
    try {
        $result = $assertion();
        if ($result !== true) {
            throw new RuntimeException('Assertion returned false.');
        }
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (Throwable $exception) {
        echo "[FAIL] {$name}: {$exception->getMessage()}\n";
        $failed++;
    }
};

$throws = static function (callable $callback, string $class = Throwable::class): bool {
    try {
        $callback();
    } catch (Throwable $exception) {
        return $exception instanceof $class;
    }
    return false;
};

$projectRoot = dirname(__DIR__);

// 1. Input parsing and recommendation logic.
$test('Nhận diện ngân sách 50k', static fn (): bool => foodieai_chat_extract_budget('Gợi ý món dưới 50k') === 50000);
$test('Nhận diện ngân sách 100.000đ', static fn (): bool => foodieai_chat_extract_budget('Bữa trưa dưới 100.000đ') === 100000);
$test('Nhận diện ngân sách 80 nghìn', static fn (): bool => foodieai_chat_extract_budget('Ngân sách 80 nghìn') === 80000);
$test('Không tự suy diễn ngân sách từ mã số không có đơn vị', static fn (): bool => foodieai_chat_extract_budget('Mình muốn ăn món số 123') === null);
$test('Nhận diện danh mục đồ uống', static fn (): bool => foodieai_chat_category_hint('Mình muốn uống trà đào') === 'do-uong');
$test('Nhận diện danh mục món nước', static fn (): bool => foodieai_chat_category_hint('Gợi ý món nước') === 'mon-nuoc');

$sampleCatalog = [
    ['id' => 1, 'name' => 'Phở bò', 'slug' => 'pho-bo', 'description' => 'Nước dùng đậm đà', 'price' => 65000, 'image' => '', 'stock' => 8, 'category_name' => 'Món nước', 'category_slug' => 'mon-nuoc', 'average_rating' => 4.8, 'review_count' => 10, 'sold_count' => 20],
    ['id' => 2, 'name' => 'Trà đào', 'slug' => 'tra-dao', 'description' => 'Đồ uống thanh mát', 'price' => 39000, 'image' => '', 'stock' => 12, 'category_name' => 'Đồ uống', 'category_slug' => 'do-uong', 'average_rating' => 4.5, 'review_count' => 6, 'sold_count' => 11],
    ['id' => 3, 'name' => 'Pizza gà', 'slug' => 'pizza-ga', 'description' => 'Pizza với gà', 'price' => 129000, 'image' => '', 'stock' => 4, 'category_name' => 'Đồ ăn nhanh', 'category_slug' => 'do-an-nhanh', 'average_rating' => 4.7, 'review_count' => 5, 'sold_count' => 8],
    ['id' => 4, 'name' => 'Nước ép cam', 'slug' => 'nuoc-ep-cam', 'description' => 'Nước cam tươi', 'price' => 35000, 'image' => '', 'stock' => 0, 'category_name' => 'Đồ uống', 'category_slug' => 'do-uong', 'average_rating' => 4.9, 'review_count' => 9, 'sold_count' => 25],
];
$under100 = foodieai_chat_suggestions('Gợi ý món dưới 100k', $sampleCatalog);
$test('Lọc món không vượt ngân sách', static fn (): bool => array_map(static fn (array $row): int => (int) $row['id'], $under100) === [1, 2]);
$drinks = foodieai_chat_suggestions('Gợi ý đồ uống', $sampleCatalog);
$test('Lọc món đúng danh mục', static fn (): bool => array_map(static fn (array $row): int => (int) $row['id'], $drinks) === [2]);
$test('Không gợi ý món đã hết hàng', static fn (): bool => !in_array(4, array_map(static fn (array $row): int => (int) $row['id'], $drinks), true));

// 2. Shared helpers and validation.
$test('Escape HTML ngăn chèn thẻ script', static fn (): bool => e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
$test('URL nội bộ bám APP_BASE_URL', static fn (): bool => url('menu.php') === '/foodieai/menu.php');
$test('Slug tiếng Việt được chuẩn hóa', static fn (): bool => admin_slugify('Món ngon FoodieAI') === 'mon-ngon-foodieai');
$test('Ngày lịch hợp lệ được chấp nhận', static fn (): bool => admin_valid_date('2026-12-05') === '2026-12-05');
$test('Ngày không tồn tại bị từ chối', static fn (): bool => admin_valid_date('2026-02-30') === null);
$test('Ảnh Pexels HTTPS hợp lệ được chấp nhận', static fn (): bool => admin_validate_image_reference('https://images.pexels.com/photos/1/food.jpg') === 'https://images.pexels.com/photos/1/food.jpg');
$test('Ảnh từ host ngoài danh sách bị từ chối', static fn (): bool => $throws(static fn () => admin_validate_image_reference('https://example.com/food.jpg'), RuntimeException::class));
$test('Đường dẫn ảnh traversal bị từ chối', static fn (): bool => $throws(static fn () => admin_validate_image_reference('uploads/../config/.env'), RuntimeException::class));
$test('Ảnh từ Pexels được giữ nguyên', static fn (): bool => food_image_src('https://images.pexels.com/photos/1/food.jpg') === 'https://images.pexels.com/photos/1/food.jpg');
$test('Ảnh từ host lạ chuyển về ảnh dự phòng', static fn (): bool => food_image_src('https://example.com/x.jpg') === url('assets/images/food-placeholder.svg'));
$test('CSRF token xác thực đúng trong session', static function (): bool {
    $token = csrf_token();
    return strlen($token) === 64 && verify_csrf_token($token) && !verify_csrf_token('invalid-token');
});

// 3. Database schema and seed consistency (static checks; not a live MySQL test).
$schema = file_get_contents($projectRoot . '/database/foodieai.sql');
$seed = file_get_contents($projectRoot . '/database/seed.sql');
$expectedTables = ['users', 'categories', 'foods', 'cart_items', 'orders', 'discount_codes', 'order_items', 'favorites', 'reviews', 'chat_sessions', 'chat_messages'];
preg_match_all('/CREATE TABLE IF NOT EXISTS `([a-z_]+)`/i', (string) $schema, $tableMatches);
$actualTables = $tableMatches[1] ?? [];
$test('Schema khai báo đủ 11 bảng (bao gồm mã giảm giá)', static fn (): bool => array_values(array_unique($actualTables)) === $expectedTables);
$test('Các bảng sử dụng InnoDB và có khóa ngoại', static fn (): bool => substr_count((string) $schema, 'ENGINE=InnoDB') === 11 && substr_count((string) $schema, 'FOREIGN KEY') >= 10);
$test('Seed có đủ 6 danh mục và 24 món mẫu', static function () use ($seed): bool {
    $categoryBlock = preg_match('/INSERT INTO `categories`.*?VALUES(.*?)ON DUPLICATE KEY UPDATE/s', (string) $seed, $categoryMatch);
    $foodBlock = preg_match('/INSERT INTO `foods`.*?VALUES(.*?)ON DUPLICATE KEY UPDATE/s', (string) $seed, $foodMatch);
    if (!$categoryBlock || !$foodBlock) return false;
    preg_match_all('/^\s*\(\d+,/m', $categoryMatch[1], $categoryRows);
    preg_match_all('/^\s*\(\d+,/m', $foodMatch[1], $foodRows);
    return count($categoryRows[0]) === 6 && count($foodRows[0]) === 24;
});

$read = static function (string $relative) use ($projectRoot): string {
    $content = file_get_contents($projectRoot . '/' . $relative);
    return is_string($content) ? $content : '';
};

// 4. Discount-code feature static checks.
$discountService = file_get_contents($projectRoot . '/includes/discount_service.php');
$checkoutSource = file_get_contents($projectRoot . '/checkout.php');
$adminCouponsSource = file_get_contents($projectRoot . '/admin/coupons.php');
$migrationSource = file_get_contents($projectRoot . '/database/add_discount_codes.sql');
$test('Có bảng và migration cho mã giảm giá', static fn (): bool => str_contains((string) $schema, 'CREATE TABLE IF NOT EXISTS `discount_codes`') && str_contains((string) $migrationSource, 'ALTER TABLE `orders`'));
$test('Checkout kiểm tra lại mã trong transaction và lưu số tiền giảm', static fn (): bool => str_contains((string) $checkoutSource, 'discount_quote($pdo, $sessionCouponCode, $totalCents, true)') && str_contains((string) $checkoutSource, 'discount_amount'));
$test('Admin có trang quản lý mã giảm giá', static fn (): bool => str_contains((string) $adminCouponsSource, 'discount_codes') && str_contains((string) $adminCouponsSource, 'action" value="save'));
$test('Dịch vụ mã giảm giá khóa lượt dùng khi đặt hàng', static fn (): bool => str_contains((string) $discountService, 'FOR UPDATE') && str_contains((string) $discountService, 'usage_limit'));
$test('Hủy đơn hoàn lại lượt sử dụng mã giảm giá', static fn (): bool => str_contains((string) $read('order_action.php'), 'used_count = GREATEST(used_count - 1, 0)') && str_contains((string) $read('admin/orders.php'), 'used_count = GREATEST(used_count - 1, 0)'));
$test('Phông chữ Be Vietnam Pro được thống nhất trên website và admin', static fn (): bool => str_contains((string) $read('assets/css/base.css'), 'Be Vietnam Pro') && str_contains((string) $read('assets/css/site.css'), 'Be Vietnam Pro') && str_contains((string) $read('admin/assets/admin.css'), 'Be Vietnam Pro'));

// 5. Security controls expected in the shipped source.
$test('Endpoint chatbot chỉ nhận POST và xác minh CSRF', static function () use ($read): bool {
    $source = $read('api/chat.php');
    return str_contains($source, "\$_SERVER['REQUEST_METHOD'] !== 'POST'") && str_contains($source, 'verify_csrf_token(');
});
$test('Endpoint chatbot giới hạn dung lượng request JSON', static fn (): bool => str_contains($read('api/chat.php'), '$maxRequestBytes = 32768'));
$test('Admin guard kiểm tra vai trò phía server', static fn (): bool => str_contains($read('admin/_guard.php'), "require_role('admin')"));
$test('Admin POST có kiểm tra CSRF', static fn (): bool => str_contains($read('admin/_functions.php'), 'verify_csrf_token('));
$test('API key không nằm trong JavaScript chatbot', static fn (): bool => !str_contains($read('assets/js/chatbot.js'), 'AI_API_KEY'));
$test('File .env nằm trong .gitignore', static fn (): bool => preg_match('/^\.env$/m', $read('.gitignore')) === 1);
$test('Thư mục uploads chặn thực thi PHP', static fn (): bool => str_contains($read('uploads/.htaccess'), 'Require all denied') && str_contains($read('uploads/.htaccess'), 'php'));
$test('Trang chẩn đoán chỉ cho localhost ở môi trường local', static fn (): bool => str_contains($read('test_connection.php'), "APP_ENV !== 'local'") && str_contains($read('test_connection.php'), "['127.0.0.1', '::1']"));
$test('Script kiểm tra chỉ chạy bằng PHP CLI', static function () use ($read): bool {
    foreach (['scripts/check_schema.php', 'scripts/check_stage4.php', 'scripts/check_stage5.php', 'scripts/check_stage6.php', 'scripts/check_stage7.php'] as $file) {
        if (!str_contains($read($file), "PHP_SAPI !== 'cli'")) return false;
    }
    return true;
});

fwrite(STDOUT, "\nFoodieAI – GIAI DOAN 7 QA\n");
fwrite(STDOUT, str_repeat('=', 36) . "\n");
fwrite(STDOUT, "Passed: {$passed}\nFailed: {$failed}\n");
fwrite(STDOUT, "Note: Schema tests are static; live MySQL/OpenAI tests require XAMPP and valid configuration.\n");

exit($failed === 0 ? 0 : 1);
