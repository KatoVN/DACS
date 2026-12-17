<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('profile.php');
$user = current_user();
$errors = [];
$flash = get_flash();
$fullName = (string) ($user['full_name'] ?? '');
$phone = '';
$email = (string) ($user['email'] ?? '');
$latestAddress = '';
$databaseError = '';

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT full_name, email, phone FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $user['id']]);
    $profile = $stmt->fetch();
    if ($profile) {
        $fullName = (string) $profile['full_name'];
        $email = (string) $profile['email'];
        $phone = (string) ($profile['phone'] ?? '');
    }
    $addressStmt = $pdo->prepare("SELECT delivery_address FROM orders WHERE user_id = :user_id AND delivery_address <> '' ORDER BY created_at DESC LIMIT 1");
    $addressStmt->execute(['user_id' => (int) $user['id']]);
    $latestAddress = (string) ($addressStmt->fetchColumn() ?: '');
} catch (Throwable $exception) {
    error_log('[FoodieAI profile load] ' . $exception->getMessage());
    $databaseError = APP_DEBUG ? $exception->getMessage() : 'Không thể tải thông tin tài khoản.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $databaseError === '') {
    if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
        $errors[] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $action = (string) ($_POST['action'] ?? 'profile');
        if ($action === 'profile') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            if ($fullName === '' || text_length($fullName) > 120) {
                $errors[] = 'Họ tên không được để trống và tối đa 120 ký tự.';
            }
            if ($phone !== '' && !preg_match('/^[0-9+().\s-]{9,20}$/', $phone)) {
                $errors[] = 'Số điện thoại chưa hợp lệ.';
            }
            if ($errors === []) {
                $update = $pdo->prepare('UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id');
                $update->execute(['full_name' => $fullName, 'phone' => $phone !== '' ? $phone : null, 'id' => (int) $user['id']]);
                $_SESSION['user']['full_name'] = $fullName;
                set_flash('success', 'Thông tin cá nhân đã được cập nhật.');
                redirect('profile.php');
            }
        } elseif ($action === 'password') {
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
            $passwordStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
            $passwordStmt->execute(['id' => (int) $user['id']]);
            $passwordHash = (string) $passwordStmt->fetchColumn();

            if (!password_verify($currentPassword, $passwordHash)) {
                $errors[] = 'Mật khẩu hiện tại chưa chính xác.';
            }
            if (strlen($newPassword) < 8) {
                $errors[] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Mật khẩu xác nhận không khớp.';
            }
            if ($errors === []) {
                $update = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                $update->execute(['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => (int) $user['id']]);
                set_flash('success', 'Mật khẩu đã được thay đổi.');
                redirect('profile.php');
            }
        } else {
            $errors[] = 'Thao tác không hợp lệ.';
        }
    }
}

$activePage = 'profile';
?>
<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff8f2"><title>Tài khoản của tôi | FoodieAI</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head><body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="account-page"><div class="container site-container">
    <div class="page-intro-row"><div><span class="section-eyebrow">ACCOUNT SETTINGS</span><h1>Tài khoản <span>của tôi</span></h1><p>Quản lý thông tin cá nhân và bảo mật tài khoản FoodieAI.</p></div><a class="btn btn-soft" href="<?= e(url('orders.php')) ?>"><i class="bi bi-receipt me-2"></i>Đơn hàng của tôi</a></div>
    <?php if ($flash): ?><div class="form-alert form-alert-<?= e($flash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($flash['message']) ?></span></div><?php endif; ?>
    <?php if ($databaseError !== ''): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><span><?= e($databaseError) ?></span></div><?php endif; ?>
    <?php if ($errors !== []): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><div><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div></div><?php endif; ?>
    <div class="profile-layout">
        <aside class="profile-sidebar-card"><div class="profile-avatar-large"><i class="bi bi-person-fill"></i></div><h2><?= e($fullName) ?></h2><p><?= e($email) ?></p><span class="profile-role-pill"><i class="bi bi-patch-check"></i> Khách hàng FoodieAI</span><div class="profile-sidebar-links"><a class="active" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person"></i> Thông tin cá nhân</a><a href="<?= e(url('orders.php')) ?>"><i class="bi bi-receipt"></i> Lịch sử đơn hàng</a><a href="<?= e(url('favorites.php')) ?>"><i class="bi bi-heart"></i> Món yêu thích</a></div></aside>
        <div class="profile-content-column">
            <section class="profile-form-card"><div class="profile-card-heading"><div><span class="section-eyebrow">PERSONAL INFORMATION</span><h2>Thông tin cá nhân</h2><p>Cập nhật thông tin để thuận tiện khi đặt món.</p></div><span class="profile-card-icon"><i class="bi bi-person-lines-fill"></i></span></div>
                <form method="post" action="<?= e(url('profile.php')) ?>" class="profile-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="profile">
                    <label class="form-field"><span>Họ và tên</span><input class="form-control" type="text" name="full_name" value="<?= e($fullName) ?>" required maxlength="120"></label>
                    <label class="form-field"><span>Email</span><input class="form-control" type="email" value="<?= e($email) ?>" disabled><small>Email dùng để đăng nhập và hiện chưa thể thay đổi.</small></label>
                    <label class="form-field"><span>Số điện thoại</span><input class="form-control" type="tel" name="phone" value="<?= e($phone) ?>" maxlength="20" placeholder="09xxxxxxxx"></label>
                    <div class="profile-saved-address"><i class="bi bi-geo-alt"></i><div><small>Địa chỉ giao hàng gần nhất</small><strong><?= $latestAddress !== '' ? e($latestAddress) : 'Chưa có địa chỉ. Địa chỉ sẽ được lưu theo từng đơn hàng.' ?></strong></div></div>
                    <button class="btn btn-foodie" type="submit">Lưu thay đổi <i class="bi bi-check2 ms-2"></i></button>
                </form>
            </section>
            <section class="profile-form-card"><div class="profile-card-heading"><div><span class="section-eyebrow">SECURITY</span><h2>Đổi mật khẩu</h2><p>Sử dụng mật khẩu dài và không dùng chung với tài khoản khác.</p></div><span class="profile-card-icon"><i class="bi bi-shield-lock"></i></span></div>
                <form method="post" action="<?= e(url('profile.php')) ?>" class="profile-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="password">
                    <label class="form-field"><span>Mật khẩu hiện tại</span><input class="form-control" type="password" name="current_password" autocomplete="current-password" required></label>
                    <div class="profile-form-grid"><label class="form-field"><span>Mật khẩu mới</span><input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password" required></label><label class="form-field"><span>Xác nhận mật khẩu mới</span><input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></label></div>
                    <button class="btn btn-soft" type="submit">Cập nhật mật khẩu <i class="bi bi-key ms-2"></i></button>
                </form>
            </section>
        </div>
    </div>
</div></main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(url('assets/js/site.js')) ?>"></script><script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body></html>
