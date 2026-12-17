<?php
$activePage = $activePage ?? '';
$headerSearch = trim((string) ($_GET['q'] ?? ''));
$headerUser = current_user();
$headerCartCount = 0;
if ($headerUser === null) {
    $headerCartCount = array_sum(cart_guest_items());
} else {
    try {
        $headerCartCount = cart_count(db());
    } catch (Throwable $headerException) {
        $headerCartCount = 0;
    }
}
?>
<div class="announcement-bar"><div class="container site-container announcement-inner"><span><i class="bi bi-stars"></i> Chọn món thông minh hơn cùng FoodieAI</span><span class="announcement-right">Ngon miệng mỗi ngày <span aria-hidden="true">✦</span></span></div></div>
<header class="site-header">
    <nav class="navbar navbar-expand-lg container site-container" aria-label="Điều hướng chính">
        <a class="navbar-brand foodie-brand" href="<?= e(url()) ?>" aria-label="FoodieAI - Trang chủ"><span class="brand-symbol"><i class="bi bi-egg-fried"></i></span><span class="brand-copy"><strong>foodie<span>ai</span></strong><small>Ăn ngon, chọn thông minh</small></span></a>
        <button class="navbar-toggler site-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#foodieNavbar" aria-controls="foodieNavbar" aria-expanded="false" aria-label="Mở menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="foodieNavbar">
            <ul class="navbar-nav mx-auto site-nav-links">
                <li class="nav-item"><a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="<?= e(url()) ?>">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'menu' ? 'active' : '' ?>" href="<?= e(url('menu.php')) ?>">Thực đơn</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php#why-foodie')) ?>">Về FoodieAI</a></li>
            </ul>
            <div class="header-actions">
                <form class="header-search" action="<?= e(url('menu.php')) ?>" method="get" role="search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" value="<?= e($headerSearch) ?>" placeholder="Tìm món ngon..." aria-label="Tìm món ăn"><button type="submit" aria-label="Tìm kiếm"><i class="bi bi-arrow-right"></i></button></form>
                <a class="header-icon-link <?= $activePage === 'cart' ? 'active' : '' ?>" href="<?= e(url('cart.php')) ?>" aria-label="Giỏ hàng"><i class="bi bi-bag"></i><?php if ($headerCartCount > 0): ?><span class="header-count-badge"><?= $headerCartCount > 99 ? '99+' : $headerCartCount ?></span><?php endif; ?></a>
                <?php if ($headerUser): ?>
                    <?php if (($headerUser['role'] ?? '') === 'admin'): ?><a class="header-login-link" href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-speedometer2 me-1"></i>Quản trị</a><?php endif; ?>
                    <div class="dropdown account-dropdown"><button class="account-menu-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><span class="account-menu-avatar"><i class="bi bi-person-fill"></i></span><span class="account-menu-name"><?= e($headerUser['full_name']) ?></span></button><ul class="dropdown-menu dropdown-menu-end account-dropdown-menu"><li><span class="dropdown-header">Xin chào, <?= e($headerUser['full_name']) ?></span></li><li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person me-2"></i>Tài khoản của tôi</a></li><li><a class="dropdown-item" href="<?= e(url('orders.php')) ?>"><i class="bi bi-receipt me-2"></i>Đơn hàng</a></li><li><a class="dropdown-item" href="<?= e(url('favorites.php')) ?>"><i class="bi bi-heart me-2"></i>Món yêu thích</a></li><li><hr class="dropdown-divider"></li><li><form action="<?= e(url('logout.php')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="dropdown-item dropdown-logout" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</button></form></li></ul></div>
                <?php else: ?>
                    <a class="header-login-link" href="<?= e(url('login.php')) ?>">Đăng nhập</a><a class="btn btn-foodie btn-foodie-small header-register-link" href="<?= e(url('register.php')) ?>">Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
<?php $siteFlash = get_flash(); ?>
<?php if ($siteFlash): ?><div class="container site-container site-flash-wrap"><div class="form-alert form-alert-<?= e($siteFlash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($siteFlash['message']) ?></span><button type="button" class="flash-close" data-flash-close aria-label="Đóng"><i class="bi bi-x-lg"></i></button></div></div><?php endif; ?>
