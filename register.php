<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$requestedNext = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
$next = in_array($requestedNext, ['checkout.php', 'orders.php', 'profile.php', 'favorites.php'], true) ? $requestedNext : 'index.php';
$nextQuery = $next !== 'index.php' ? '?next=' . rawurlencode($next) : '';
$errors = [];
$fullName = '';
$email = '';
$phone = '';

if (is_logged_in()) {
    redirect($next);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
        $errors[] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($fullName === '' || text_length($fullName) > 120) {
            $errors[] = 'Họ tên không được để trống và tối đa 120 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Email không hợp lệ.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+().\s-]{9,20}$/', $phone)) {
            $errors[] = 'Số điện thoại phải có từ 9 đến 20 ký tự hợp lệ.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }

        if ($errors === []) {
            try {
                $pdo = db();
                $stmt = $pdo->prepare(<<<'SQL'
                    INSERT INTO users (full_name, email, phone, password_hash, role, status)
                    VALUES (:full_name, :email, :phone, :password_hash, 'customer', 'active')
                SQL);
                $stmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                $user = [
                    'id' => (int) $pdo->lastInsertId(),
                    'full_name' => $fullName,
                    'email' => $email,
                    'role' => 'customer',
                    'status' => 'active',
                ];
                login_user($user);
                try {
                    cart_merge_guest_cart($pdo, (int) $user['id']);
                } catch (Throwable $cartException) {
                    error_log('[FoodieAI register cart merge] ' . $cartException->getMessage());
                    set_flash('warning', 'Tài khoản đã được tạo, nhưng giỏ hàng tạm chưa thể đồng bộ.');
                }
                if (!isset($_SESSION['_flash'])) {
                    set_flash('success', 'Tạo tài khoản thành công. Chào mừng bạn đến với FoodieAI!');
                }
                redirect($next);
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $errors[] = 'Email này đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.';
                } else {
                    error_log('[FoodieAI register] ' . $exception->getMessage());
                    $errors[] = APP_DEBUG ? $exception->getMessage() : 'Không thể tạo tài khoản. Vui lòng thử lại.';
                }
            } catch (Throwable $exception) {
                error_log('[FoodieAI register] ' . $exception->getMessage());
                $errors[] = APP_DEBUG ? $exception->getMessage() : 'Không thể tạo tài khoản. Vui lòng thử lại.';
            }
        }
    }
}

$pageTitle = 'Đăng ký';
$authSubtitle = 'Tạo tài khoản miễn phí để lưu món yêu thích và theo dõi đơn hàng.';
require __DIR__ . '/includes/partials/auth-page-top.php';
?>
<div class="auth-card">
    <div class="auth-card-heading">
        <span class="auth-icon"><i class="bi bi-person-plus"></i></span>
        <span class="section-eyebrow">JOIN FOODIEAI</span>
        <h1>Tạo tài khoản <span>của bạn</span></h1>
        <p>Chỉ vài thông tin đơn giản để bắt đầu đặt món.</p>
    </div>

    <?php if ($errors !== []): ?>
        <div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><div><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register.php')) ?>" class="auth-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label class="form-field"><span>Họ và tên</span><div class="input-with-icon"><i class="bi bi-person"></i><input type="text" name="full_name" value="<?= e($fullName) ?>" placeholder="Nguyễn Văn An" autocomplete="name" required maxlength="120"></div></label>
        <label class="form-field"><span>Email</span><div class="input-with-icon"><i class="bi bi-envelope"></i><input type="email" name="email" value="<?= e($email) ?>" placeholder="name@example.com" autocomplete="email" required maxlength="190"></div></label>
        <label class="form-field"><span>Số điện thoại <small>(không bắt buộc)</small></span><div class="input-with-icon"><i class="bi bi-telephone"></i><input type="tel" name="phone" value="<?= e($phone) ?>" placeholder="09xxxxxxxx" autocomplete="tel" maxlength="20"></div></label>
        <label class="form-field"><span>Mật khẩu</span><div class="input-with-icon"><i class="bi bi-lock"></i><input type="password" name="password" placeholder="Ít nhất 8 ký tự" autocomplete="new-password" required minlength="8" data-password-field><button type="button" class="password-toggle" data-password-toggle aria-label="Hiện mật khẩu"><i class="bi bi-eye"></i></button></div></label>
        <label class="form-field"><span>Xác nhận mật khẩu</span><div class="input-with-icon"><i class="bi bi-shield-lock"></i><input type="password" name="password_confirm" placeholder="Nhập lại mật khẩu" autocomplete="new-password" required minlength="8"></div></label>
        <button class="btn btn-foodie btn-foodie-lg w-100" type="submit">Tạo tài khoản <i class="bi bi-arrow-right ms-2"></i></button>
    </form>

    <p class="auth-switch">Đã có tài khoản? <a href="<?= e(url('login.php' . $nextQuery)) ?>">Đăng nhập</a></p>
    <p class="auth-terms">Bằng việc đăng ký, bạn đồng ý sử dụng FoodieAI đúng mục đích và cung cấp thông tin chính xác.</p>
</div>
<?php require __DIR__ . '/includes/partials/auth-page-bottom.php'; ?>
