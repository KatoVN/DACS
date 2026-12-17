<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('orders.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Method Not Allowed');
}
if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit('Phiên biểu mẫu đã hết hạn.');
}

$user = current_user();
$orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId || $orderId < 1 || ($_POST['action'] ?? '') !== 'cancel') {
    set_flash('warning', 'Yêu cầu không hợp lệ.');
    redirect('orders.php');
}

try {
    $pdo = db();
    $pdo->beginTransaction();
    $orderStmt = $pdo->prepare('SELECT id, order_status, payment_status, coupon_code FROM orders WHERE id = :id AND user_id = :user_id LIMIT 1 FOR UPDATE');
    $orderStmt->execute(['id' => (int) $orderId, 'user_id' => (int) $user['id']]);
    $order = $orderStmt->fetch();

    if (!$order) {
        throw new RuntimeException('Không tìm thấy đơn hàng.');
    }
    if ($order['order_status'] !== 'pending') {
        throw new RuntimeException('Chỉ có thể hủy đơn khi đơn hàng đang chờ xác nhận.');
    }
    if ($order['payment_status'] === 'paid') {
        throw new RuntimeException('Đơn hàng đã được thanh toán, vui lòng liên hệ cửa hàng để được hỗ trợ.');
    }

    $itemsStmt = $pdo->prepare('SELECT food_id, quantity FROM order_items WHERE order_id = :order_id');
    $itemsStmt->execute(['order_id' => (int) $orderId]);
    $items = $itemsStmt->fetchAll();

    $cancelStmt = $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = :id AND user_id = :user_id AND order_status = 'pending'");
    $cancelStmt->execute(['id' => (int) $orderId, 'user_id' => (int) $user['id']]);
    if ($cancelStmt->rowCount() !== 1) {
        throw new RuntimeException('Đơn hàng đã thay đổi trạng thái. Vui lòng tải lại trang.');
    }

    $restoreStmt = $pdo->prepare('UPDATE foods SET stock = stock + :quantity WHERE id = :food_id');
    foreach ($items as $item) {
        $restoreStmt->execute(['quantity' => (int) $item['quantity'], 'food_id' => (int) $item['food_id']]);
    }
    if (!empty($order['coupon_code'])) {
        $releaseCoupon = $pdo->prepare('UPDATE discount_codes SET used_count = GREATEST(used_count - 1, 0) WHERE code = :code');
        $releaseCoupon->execute(['code' => (string) $order['coupon_code']]);
    }

    $pdo->commit();
    set_flash('success', 'Đơn hàng đã được hủy. Số lượng tồn kho đã được hoàn lại.');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[FoodieAI cancel order] ' . $exception->getMessage());
    set_flash('warning', APP_DEBUG || $exception instanceof RuntimeException ? $exception->getMessage() : 'Không thể hủy đơn hàng.');
}

redirect('order-detail.php?id=' . (int) $orderId);
