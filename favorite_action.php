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

require_login('favorites.php');
$user = current_user();
$foodId = filter_var($_POST['food_id'] ?? null, FILTER_VALIDATE_INT);
$returnSlug = trim((string) ($_POST['return_slug'] ?? ''));

if (!$foodId || $foodId < 1) {
    set_flash('danger', 'Món ăn không hợp lệ.');
    redirect('favorites.php');
}

try {
    $pdo = db();
    $foodStmt = $pdo->prepare("SELECT id FROM foods WHERE id = :id AND status = 'available' LIMIT 1");
    $foodStmt->execute(['id' => (int) $foodId]);
    if (!$foodStmt->fetchColumn()) {
        set_flash('warning', 'Món ăn không còn khả dụng.');
        redirect('favorites.php');
    }

    $checkStmt = $pdo->prepare('SELECT id FROM favorites WHERE user_id = :user_id AND food_id = :food_id LIMIT 1');
    $checkStmt->execute(['user_id' => (int) $user['id'], 'food_id' => (int) $foodId]);
    $favoriteId = $checkStmt->fetchColumn();

    if ($favoriteId) {
        $deleteStmt = $pdo->prepare('DELETE FROM favorites WHERE id = :id AND user_id = :user_id');
        $deleteStmt->execute(['id' => (int) $favoriteId, 'user_id' => (int) $user['id']]);
        set_flash('success', 'Đã bỏ món ăn khỏi danh sách yêu thích.');
    } else {
        $insertStmt = $pdo->prepare('INSERT INTO favorites (user_id, food_id) VALUES (:user_id, :food_id)');
        $insertStmt->execute(['user_id' => (int) $user['id'], 'food_id' => (int) $foodId]);
        set_flash('success', 'Đã thêm món vào danh sách yêu thích.');
    }
} catch (Throwable $exception) {
    error_log('[FoodieAI favorite] ' . $exception->getMessage());
    set_flash('danger', APP_DEBUG ? $exception->getMessage() : 'Không thể cập nhật danh sách yêu thích.');
}

if ($returnSlug !== '' && preg_match('/^[a-z0-9-]+$/', $returnSlug)) {
    redirect('food-detail.php?slug=' . rawurlencode($returnSlug));
}
redirect('favorites.php');
