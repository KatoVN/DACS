<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Method Not Allowed');
}

require_login('orders.php');

if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
}

$user = current_user();
$orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
$orderItemId = filter_var($_POST['order_item_id'] ?? null, FILTER_VALIDATE_INT);
$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
$comment = trim((string) ($_POST['comment'] ?? ''));

if (!$orderId || $orderId < 1 || !$orderItemId || $orderItemId < 1 || !$rating || $rating < 1 || $rating > 5) {
    set_flash('warning', 'Thông tin đánh giá không hợp lệ.');
    redirect('orders.php');
}

if (text_length($comment) > 1200) {
    set_flash('warning', 'Nhận xét không được vượt quá 1.200 ký tự.');
    redirect('order-detail.php?id=' . (int) $orderId);
}

try {
    $pdo = db();
    $itemStmt = $pdo->prepare(<<<'SQL'
        SELECT oi.id, oi.food_id
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        WHERE oi.id = :order_item_id
            AND o.id = :order_id
            AND o.user_id = :user_id
            AND o.order_status = 'completed'
        LIMIT 1
    SQL);
    $itemStmt->execute([
        'order_item_id' => (int) $orderItemId,
        'order_id' => (int) $orderId,
        'user_id' => (int) $user['id'],
    ]);
    $item = $itemStmt->fetch();

    if (!$item) {
        set_flash('warning', 'Chỉ có thể đánh giá món thuộc đơn hàng đã hoàn thành của bạn.');
        redirect('order-detail.php?id=' . (int) $orderId);
    }

    $existingStmt = $pdo->prepare('SELECT id FROM reviews WHERE order_item_id = :order_item_id LIMIT 1');
    $existingStmt->execute(['order_item_id' => (int) $orderItemId]);
    if ($existingStmt->fetchColumn()) {
        set_flash('warning', 'Bạn đã gửi đánh giá cho món này trong đơn hàng.');
        redirect('order-detail.php?id=' . (int) $orderId);
    }

    $insertStmt = $pdo->prepare(<<<'SQL'
        INSERT INTO reviews (user_id, food_id, order_item_id, rating, comment, status)
        VALUES (:user_id, :food_id, :order_item_id, :rating, :comment, 'visible')
    SQL);
    $insertStmt->execute([
        'user_id' => (int) $user['id'],
        'food_id' => (int) $item['food_id'],
        'order_item_id' => (int) $orderItemId,
        'rating' => (int) $rating,
        'comment' => $comment !== '' ? $comment : null,
    ]);

    set_flash('success', 'Cảm ơn bạn! Đánh giá đã được ghi nhận.');
} catch (PDOException $exception) {
    error_log('[FoodieAI review] ' . $exception->getMessage());
    if ((string) $exception->getCode() === '23000') {
        set_flash('warning', 'Món ăn này đã được đánh giá trước đó.');
    } else {
        set_flash('danger', APP_DEBUG ? $exception->getMessage() : 'Chưa thể gửi đánh giá. Vui lòng thử lại.');
    }
} catch (Throwable $exception) {
    error_log('[FoodieAI review] ' . $exception->getMessage());
    set_flash('danger', APP_DEBUG ? $exception->getMessage() : 'Chưa thể gửi đánh giá. Vui lòng thử lại.');
}

redirect('order-detail.php?id=' . (int) $orderId);
