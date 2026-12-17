<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('orders.php');
$user = current_user();
$orders = [];
$databaseError = '';

try {
    $pdo = db();
    $stmt = $pdo->prepare(<<<'SQL'
        SELECT id, order_code, total_amount, payment_method, payment_status, order_status, created_at
        FROM orders
        WHERE user_id = :user_id
        ORDER BY created_at DESC, id DESC
        LIMIT 50
    SQL);
    $stmt->execute(['user_id' => (int) $user['id']]);
    $orders = $stmt->fetchAll();
} catch (Throwable $exception) {
    error_log('[FoodieAI orders] ' . $exception->getMessage());
    $databaseError = APP_DEBUG ? $exception->getMessage() : 'Không thể tải lịch sử đơn hàng.';
}

$statusLabels = [
    'pending' => ['Chờ xác nhận', 'status-pending'],
    'confirmed' => ['Đã xác nhận', 'status-confirmed'],
    'preparing' => ['Đang chuẩn bị', 'status-preparing'],
    'shipping' => ['Đang giao', 'status-shipping'],
    'completed' => ['Hoàn thành', 'status-completed'],
    'cancelled' => ['Đã hủy', 'status-cancelled'],
];
$activePage = 'orders';
$flash = get_flash();
?>
<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff8f2"><title>Lịch sử đơn hàng | FoodieAI</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head><body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="account-page"><div class="container site-container">
    <div class="page-intro-row"><div><span class="section-eyebrow">ORDER HISTORY</span><h1>Đơn hàng <span>của tôi</span></h1><p>Theo dõi trạng thái và xem lại các lần đặt món của bạn.</p></div><a class="btn btn-foodie" href="<?= e(url('menu.php')) ?>"><i class="bi bi-plus-lg me-2"></i>Đặt món mới</a></div>
    <?php if ($flash): ?><div class="form-alert form-alert-<?= e($flash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($flash['message']) ?></span></div><?php endif; ?>
    <?php if ($databaseError !== ''): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><span><?= e($databaseError) ?></span></div>
    <?php elseif ($orders === []): ?>
        <div class="empty-state account-empty-state"><div class="empty-state-icon">📦</div><h2>Bạn chưa có đơn hàng nào</h2><p>Những đơn hàng bạn đặt sẽ được lưu lại tại đây để tiện theo dõi.</p><a class="btn btn-foodie btn-foodie-lg" href="<?= e(url('menu.php')) ?>">Khám phá thực đơn</a></div>
    <?php else: ?>
        <section class="orders-list-panel"><div class="panel-title-row"><div><strong>Lịch sử đặt hàng</strong><span><?= count($orders) ?> đơn gần đây</span></div><span class="cart-panel-tag"><i class="bi bi-clock-history"></i> Order tracking</span></div>
            <?php foreach ($orders as $order): ?>
                <?php [$statusText, $statusClass] = $statusLabels[$order['order_status']] ?? ['Không xác định', 'status-pending']; ?>
                <article class="order-list-card"><div class="order-list-main"><div class="order-list-heading"><strong><?= e($order['order_code']) ?></strong><span class="order-status-badge <?= e($statusClass) ?>"><?= e($statusText) ?></span></div><div class="order-list-meta"><span><i class="bi bi-calendar3"></i> <?= e(date('d/m/Y · H:i', strtotime((string) $order['created_at']))) ?></span><span><i class="bi bi-credit-card"></i> <?= $order['payment_method'] === 'cod' ? 'COD' : 'QR minh họa' ?></span></div></div><div class="order-list-total"><small>Tổng tiền</small><strong><?= e(format_vnd($order['total_amount'])) ?></strong></div><a class="order-list-view" href="<?= e(url('order-detail.php?id=' . (int) $order['id'])) ?>" aria-label="Xem đơn hàng <?= e($order['order_code']) ?>"><i class="bi bi-arrow-up-right"></i></a></article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div></main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(url('assets/js/site.js')) ?>"></script><script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body></html>
