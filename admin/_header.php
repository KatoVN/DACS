<?php
$pageTitle = $pageTitle ?? 'Tổng quan';
$activeMenu = $activeMenu ?? 'dashboard';
$adminName = current_user()['full_name'] ?? 'Quản trị viên';
$adminInitial = strtoupper(function_exists('mb_substr') ? mb_substr((string) $adminName, 0, 1, 'UTF-8') : substr((string) $adminName, 0, 1));
$adminFlash = get_flash();
$adminMenu = [
    'dashboard' => ['label' => 'Tổng quan', 'icon' => 'bi-grid-1x2', 'href' => 'admin/index.php'],
    'foods' => ['label' => 'Món ăn', 'icon' => 'bi-egg-fried', 'href' => 'admin/foods.php'],
    'categories' => ['label' => 'Danh mục', 'icon' => 'bi-collection', 'href' => 'admin/categories.php'],
    'coupons' => ['label' => 'Mã giảm giá', 'icon' => 'bi-ticket-perforated', 'href' => 'admin/coupons.php'],
    'orders' => ['label' => 'Đơn hàng', 'icon' => 'bi-receipt', 'href' => 'admin/orders.php'],
    'users' => ['label' => 'Người dùng', 'icon' => 'bi-people', 'href' => 'admin/users.php'],
    'reviews' => ['label' => 'Đánh giá', 'icon' => 'bi-chat-square-heart', 'href' => 'admin/reviews.php'],
    'statistics' => ['label' => 'Thống kê', 'icon' => 'bi-bar-chart-line', 'href' => 'admin/statistics.php'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f97316">
    <title><?= e($pageTitle) ?> · FoodieAI Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('admin/assets/admin.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>"><span class="admin-brand-mark"><i class="bi bi-egg-fried"></i></span><span><strong>foodie<span>ai</span></strong><small>ADMIN CONSOLE</small></span></a>
        <div class="sidebar-caption">WORKSPACE</div>
        <nav class="admin-nav" aria-label="Điều hướng quản trị">
            <?php foreach ($adminMenu as $key => $item): ?>
                <a class="admin-nav-link <?= $activeMenu === $key ? 'active' : '' ?>" href="<?= e(url($item['href'])) ?>"><i class="bi <?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom-card"><div class="sidebar-bottom-icon"><i class="bi bi-stars"></i></div><strong>FoodieAI Assistant</strong><p>Quản trị trải nghiệm đặt món thông minh.</p><a href="<?= e(url()) ?>" target="_blank" rel="noopener">Mở website <i class="bi bi-arrow-up-right"></i></a></div>
        <div class="sidebar-footer"><span class="sidebar-avatar"><?= e($adminInitial) ?></span><span class="sidebar-user-copy"><strong><?= e($adminName) ?></strong><small>Administrator</small></span><form action="<?= e(url('logout.php')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="sidebar-logout" type="submit" title="Đăng xuất"><i class="bi bi-box-arrow-right"></i></button></form></div>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-label="Mở menu"><i class="bi bi-list"></i></button>
            <div class="topbar-heading"><span>FOODIEAI / ADMIN</span><strong><?= e($pageTitle) ?></strong></div>
            <div class="topbar-actions"><a class="topbar-site-link" href="<?= e(url()) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>Xem website</span></a><div class="topbar-user"><span class="topbar-avatar"><?= e($adminInitial) ?></span><span><strong><?= e($adminName) ?></strong><small>Quản trị viên</small></span></div></div>
        </header>
        <div class="admin-content">
            <?php if ($adminFlash): ?>
                <div class="admin-alert alert-<?= e($adminFlash['type']) ?>"><i class="bi bi-info-circle-fill"></i><span><?= e($adminFlash['message']) ?></span><button type="button" data-alert-close aria-label="Đóng"><i class="bi bi-x-lg"></i></button></div>
            <?php endif; ?>
