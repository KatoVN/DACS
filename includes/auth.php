<?php
declare(strict_types=1);

/** Lay thong tin tai khoan dang dang nhap tu session. */
function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;
    return is_array($user) ? $user : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Ghi nhan tai khoan sau khi mat khau da duoc xac minh. */
function login_user(array $user): void
{
    session_regenerate_id(true);

    // Chi luu cac truong can thiet vao session, khong luu password hash.
    $_SESSION['user'] = [
        'id' => (int) ($user['id'] ?? 0),
        'full_name' => (string) ($user['full_name'] ?? ''),
        'email' => (string) ($user['email'] ?? ''),
        'role' => (string) ($user['role'] ?? 'customer'),
        'status' => (string) ($user['status'] ?? 'active'),
    ];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

function require_login(string $next = ''): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        $query = $next !== '' ? '?next=' . rawurlencode($next) : '';
        redirect('login.php' . $query);
    }

    // Refresh account status and role before any protected action.
    // This makes an admin-locked account lose access on its next protected request.
    $sessionUser = current_user();
    try {
        $stmt = db()->prepare('SELECT id, full_name, email, role, status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) ($sessionUser['id'] ?? 0)]);
        $freshUser = $stmt->fetch();
        if (!$freshUser || $freshUser['status'] !== 'active') {
            logout_user();
            header('Location: ' . url('login.php'));
            exit;
        }
        $_SESSION['user'] = [
            'id' => (int) $freshUser['id'],
            'full_name' => (string) $freshUser['full_name'],
            'email' => (string) $freshUser['email'],
            'role' => (string) $freshUser['role'],
            'status' => (string) $freshUser['status'],
        ];
    } catch (Throwable $exception) {
        error_log('[FoodieAI auth] ' . $exception->getMessage());
        http_response_code(503);
        exit('Không thể xác minh tài khoản lúc này. Vui lòng thử lại sau.');
    }
}

/** Kiem tra quyen tai server, khong chi an menu tren giao dien. */
function require_role(string $requiredRole): void
{
    require_login();

    $user = current_user();
    if (($user['role'] ?? '') !== $requiredRole) {
        http_response_code(403);
        exit('403 - Bạn không có quyền truy cập chức năng này.');
    }
}
