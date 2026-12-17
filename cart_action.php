<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Method Not Allowed');
}

if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.');
}

$action = (string) ($_POST['action'] ?? '');
$foodId = filter_var($_POST['food_id'] ?? null, FILTER_VALIDATE_INT);
if (!$foodId || $foodId < 1) {
    set_flash('danger', 'Món ăn không hợp lệ.');
    redirect('cart.php');
}

try {
    $pdo = db();
    if ($action === 'add') {
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        $result = cart_add($pdo, (int) $foodId, $quantity !== false ? (int) $quantity : 1);
        set_flash($result['ok'] ? 'success' : 'warning', $result['message']);
    } elseif ($action === 'update') {
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $result = cart_update_quantity($pdo, (int) $foodId, $quantity !== false ? (int) $quantity : 0);
        set_flash($result['ok'] ? 'success' : 'warning', $result['message']);
    } elseif ($action === 'remove') {
        cart_remove($pdo, (int) $foodId);
        set_flash('success', 'Đã xóa món khỏi giỏ hàng.');
    } else {
        set_flash('warning', 'Thao tác giỏ hàng không hợp lệ.');
    }
} catch (Throwable $exception) {
    error_log('[FoodieAI cart] ' . $exception->getMessage());
    set_flash('danger', APP_DEBUG ? $exception->getMessage() : 'Không thể cập nhật giỏ hàng. Vui lòng thử lại.');
}

redirect('cart.php');
