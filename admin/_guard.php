<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

// Re-check the admin account on every request so a locked account loses access immediately.
$adminUser = current_user();
try {
    $adminCheck = db()->prepare("SELECT id, full_name, email, role, status FROM users WHERE id = :id LIMIT 1");
    $adminCheck->execute(['id' => (int) ($adminUser['id'] ?? 0)]);
    $freshAdmin = $adminCheck->fetch();
    if (!$freshAdmin || $freshAdmin['role'] !== 'admin' || $freshAdmin['status'] !== 'active') {
        logout_user();
        header('Location: ' . url('login.php'));
        exit;
    }
    // Refresh display fields in the session.
    $_SESSION['user']['full_name'] = (string) $freshAdmin['full_name'];
    $_SESSION['user']['email'] = (string) $freshAdmin['email'];
} catch (Throwable $exception) {
    error_log('[FoodieAI admin guard] ' . $exception->getMessage());
    http_response_code(503);
    exit('Không thể xác minh quyền quản trị lúc này. Vui lòng thử lại sau.');
}
