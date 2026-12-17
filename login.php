<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$requestedNext = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
$next = in_array($requestedNext, ['checkout.php', 'orders.php', 'profile.php', 'favorites.php', 'admin/index.php'], true) ? $requestedNext : 'index.php';
$nextQuery = $next !== 'index.php' ? '?next=' . rawurlencode($next) : '';
$errors = [];
$email = '';

if (is_logged_in()) {
    $alreadyLoggedIn = current_user();
    $destination = (($alreadyLoggedIn['role'] ?? '') === 'admin' && $requestedNext === '') ? 'admin/index.php' : $next;
    if (($alreadyLoggedIn['role'] ?? '') !== 'admin' && $destination === 'admin/index.php') {
        $destination = 'index.php';
    }
    redirect($destination);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
        $errors[] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ.';
        }
        if ($password === '') {
            $errors[] = 'Vui lòng nhập mật khẩu.';
        }

        if ($errors === []) {
            try {
                $pdo = db();
                $stmt = $pdo->prepare('SELECT id, full_name, email, phone, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch();

                if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                    $errors[] = 'Email hoặc mật khẩu chưa chính xác.';
                } elseif ($user['status'] !== 'active') {
                    $errors[] = 'Tài khoản hiện đang bị khóa. Vui lòng liên hệ quản trị viên.';
                } else {
                    $destination = $next;
                    if ($user['role'] === 'admin' && $requestedNext === '') {
                        $destination = 'admin/index.php';
                    } elseif ($user['role'] !== 'admin' && $destination === 'admin/index.php') {
                        $destination = 'index.php';
                    }
                    login_user($user);
                    try {
                        cart_merge_guest_cart($pdo, (int) $user['id']);
                    } catch (Throwable $cartException) {
                        error_log('[FoodieAI cart merge] ' . $cartException->getMessage());
                        set_flash('warning', 'Đăng nhập thành công, nhưng chưa thể đồng bộ giỏ hàng tạm.');
                    }

                    if (!isset($_SESSION['_flash'])) {
                        set_flash('success', 'Chào mừng bạn quay lại FoodieAI!');
                    }
                    redirect($destination);
                }
            } catch (Throwable $exception) {
                error_log('[FoodieAI login] ' . $exception->getMessage());
                $errors[] = APP_DEBUG ? $exception->getMessage() : 'Hệ thống chưa thể đăng nhập. Vui lòng thử lại.';
            }
        }
    }
}

$pageTitle = 'Đăng nhập';
$authSubtitle = 'Đăng nhập để quản lý đơn hàng và lưu lại những món bạn yêu thích.';
require __DIR__ . '/includes/partials/auth-page-top.php';
?>
<div class="auth-card">
    <div class="auth-card-heading">
        <span class="auth-icon"><i class="bi bi-person-check"></i></span>
        <span class="section-eyebrow">WELCOME BACK</span>
        <h1>Chào mừng <span>bạn trở lại</span></h1>
        <p>Đăng nhập để tiếp tục hành trình khám phá món ngon.</p>
    </div>

    <?php if ($errors !== []): ?>
        <div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><div><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="auth-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label class="form-field"><span>Email</span><div class="input-with-icon"><i class="bi bi-envelope"></i><input type="email" name="email" value="<?= e($email) ?>" placeholder="name@example.com" autocomplete="email" required maxlength="190"></div></label>
        <label class="form-field"><span>Mật khẩu</span><div class="input-with-icon"><i class="bi bi-lock"></i><input type="password" name="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required><button type="button" class="password-toggle" data-password-toggle aria-label="Hiện mật khẩu"><i class="bi bi-eye"></i></button></div></label>
        <button class="btn btn-foodie btn-foodie-lg w-100" type="submit">Đăng nhập <i class="bi bi-arrow-right ms-2"></i></button>
    </form>

    <div class="auth-divider"><span>hoặc</span></div>
    <p class="auth-switch">Chưa có tài khoản? <a href="<?= e(url('register.php' . $nextQuery)) ?>">Tạo tài khoản</a></p>
    <div class="demo-account-note"><i class="bi bi-info-circle"></i><span>Tài khoản demo: <strong>customer@foodieai.local</strong> · Mật khẩu: <strong>Foodie@123</strong></span></div>
</div>
<?php require __DIR__ . '/includes/partials/auth-page-bottom.php'; ?>
