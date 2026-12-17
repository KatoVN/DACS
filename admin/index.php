<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';

$pdo = db();
$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$previousMonthStart = date('Y-m-01', strtotime('first day of previous month'));
$previousMonthEnd = date('Y-m-t', strtotime('last month'));

$stats = [
    'revenue' => 0,
    'orders' => 0,
    'customers' => 0,
    'foods' => 0,
    'pending' => 0,
    'low_stock' => 0,
    'revenue_this_month' => 0,
    'revenue_previous_month' => 0,
];
$stats['revenue'] = (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND order_status='completed'")->fetchColumn();
$stats['orders'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status <> 'cancelled'")->fetchColumn();
$stats['customers'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$stats['foods'] = (int) $pdo->query("SELECT COUNT(*) FROM foods WHERE status='available'")->fetchColumn();
$stats['pending'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status='pending'")->fetchColumn();
$stats['low_stock'] = (int) $pdo->query("SELECT COUNT(*) FROM foods WHERE status='available' AND stock <= 5")->fetchColumn();
$revenueStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND order_status='completed' AND DATE(created_at) BETWEEN :start_date AND :end_date");
$revenueStmt->execute(['start_date' => $monthStart, 'end_date' => $today]);
$stats['revenue_this_month'] = (float) $revenueStmt->fetchColumn();
$revenueStmt->execute(['start_date' => $previousMonthStart, 'end_date' => $previousMonthEnd]);
$stats['revenue_previous_month'] = (float) $revenueStmt->fetchColumn();

$chartLabels = [];
$chartValues = [];
$dailyMap = [];
for ($offset = 6; $offset >= 0; $offset--) {
    $date = date('Y-m-d', strtotime('-' . $offset . ' days'));
    $dailyMap[$date] = 0.0;
    $chartLabels[] = date('d/m', strtotime($date));
}
$chartStmt = $pdo->prepare("SELECT DATE(created_at) AS order_date, SUM(total_amount) AS revenue FROM orders WHERE payment_status='paid' AND order_status='completed' AND created_at >= :start_date GROUP BY DATE(created_at) ORDER BY order_date");
$chartStmt->execute(['start_date' => date('Y-m-d 00:00:00', strtotime('-6 days'))]);
foreach ($chartStmt->fetchAll() as $row) {
    $key = (string) $row['order_date'];
    if (array_key_exists($key, $dailyMap)) {
        $dailyMap[$key] = (float) $row['revenue'];
    }
}
$chartValues = array_values($dailyMap);

$recentOrders = $pdo->query("SELECT o.id, o.order_code, o.customer_name, o.total_amount, o.order_status, o.created_at FROM orders o ORDER BY o.created_at DESC LIMIT 6")->fetchAll();
$topFoods = $pdo->query("SELECT oi.food_id, oi.food_name, SUM(oi.quantity) AS sold, SUM(oi.subtotal) AS gross FROM order_items oi INNER JOIN orders o ON o.id=oi.order_id WHERE o.order_status <> 'cancelled' GROUP BY oi.food_id, oi.food_name ORDER BY sold DESC, gross DESC LIMIT 5")->fetchAll();

$pageTitle = 'Tổng quan';
$activeMenu = 'dashboard';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>';
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div><div class="admin-eyebrow">GOOD TO SEE YOU AGAIN</div><h1>Tổng quan hoạt động</h1><p>Theo dõi tình hình kinh doanh và các hoạt động mới nhất trên FoodieAI.</p></div>
    <div class="admin-actions"><a class="admin-btn admin-btn-light" href="<?= e(url('admin/statistics.php')) ?>"><i class="bi bi-bar-chart-line"></i> Báo cáo chi tiết</a><a class="admin-btn admin-btn-primary" href="<?= e(url('admin/foods.php?action=create')) ?>"><i class="bi bi-plus-lg"></i> Thêm món ăn</a></div>
</div>
<div class="admin-stats-grid admin-grid">
    <article class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-orange"><i class="bi bi-wallet2"></i></span><span class="stat-soft">Đã thu</span></div><div class="admin-stat-label">Doanh thu thực thu</div><div class="admin-stat-value"><?= e(format_vnd($stats['revenue'])) ?></div><div class="admin-stat-note">Đơn hoàn thành và đã thanh toán</div></article>
    <article class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-blue"><i class="bi bi-receipt"></i></span><span class="stat-soft">Đơn hàng</span></div><div class="admin-stat-label">Tổng đơn hợp lệ</div><div class="admin-stat-value"><?= number_format($stats['orders']) ?></div><div class="admin-stat-note"><?= number_format($stats['pending']) ?> đơn đang chờ xác nhận</div></article>
    <article class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-purple"><i class="bi bi-people"></i></span><span class="stat-soft">Khách hàng</span></div><div class="admin-stat-label">Tài khoản khách hàng</div><div class="admin-stat-value"><?= number_format($stats['customers']) ?></div><div class="admin-stat-note">Không bao gồm tài khoản quản trị</div></article>
    <article class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-green"><i class="bi bi-egg-fried"></i></span><span class="stat-soft">Thực đơn</span></div><div class="admin-stat-label">Món đang hiển thị</div><div class="admin-stat-value"><?= number_format($stats['foods']) ?></div><div class="admin-stat-note"><?= number_format($stats['low_stock']) ?> món có tồn kho ≤ 5</div></article>
</div>
<div class="admin-dashboard-grid">
    <section class="admin-panel">
        <div class="admin-panel-head"><div><h2>Doanh thu 7 ngày gần nhất</h2><p>Chỉ tính đơn đã hoàn thành và đã xác nhận thanh toán</p></div><span class="admin-badge badge-success"><i class="bi bi-activity"></i> Theo ngày</span></div>
        <div class="admin-panel-body"><div class="admin-chart-wrap"><canvas id="revenueChart" aria-label="Biểu đồ doanh thu 7 ngày" role="img"></canvas></div></div>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head"><div><h2>Đơn hàng gần đây</h2><p>Các đơn được tạo mới nhất</p></div><a class="admin-btn admin-btn-light admin-btn-sm" href="<?= e(url('admin/orders.php')) ?>">Xem tất cả <i class="bi bi-arrow-right"></i></a></div>
        <div class="admin-panel-body"><div class="admin-order-list">
            <?php if ($recentOrders === []): ?><div class="admin-empty"><i class="bi bi-receipt"></i><strong>Chưa có đơn hàng</strong><p>Đơn hàng mới sẽ xuất hiện tại đây.</p></div><?php endif; ?>
            <?php foreach ($recentOrders as $order): ?><div class="admin-order-row"><span class="order-avatar"><i class="bi bi-bag-check"></i></span><div class="order-row-copy"><strong><?= e($order['customer_name']) ?></strong><small><?= e($order['order_code']) ?> · <?= e(date('H:i d/m', strtotime((string) $order['created_at']))) ?></small></div><div class="order-row-value"><strong><?= e(format_vnd($order['total_amount'])) ?></strong><small><span class="admin-badge badge-<?= e(admin_status_class((string) $order['order_status'])) ?>"><?= e(admin_status_label((string) $order['order_status'])) ?></span></small></div></div><?php endforeach; ?>
        </div></div>
    </section>
</div>
<div class="admin-dashboard-grid">
    <section class="admin-panel">
        <div class="admin-panel-head"><div><h2>Món ăn bán chạy</h2><p>Tổng số lượng món trong các đơn chưa bị hủy</p></div><a class="admin-btn admin-btn-light admin-btn-sm" href="<?= e(url('admin/foods.php')) ?>">Quản lý món <i class="bi bi-arrow-right"></i></a></div>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Món ăn</th><th>Đã bán</th><th>Giá trị dòng hàng</th></tr></thead><tbody>
            <?php if ($topFoods === []): ?><tr><td colspan="3"><div class="admin-empty"><strong>Chưa có dữ liệu bán hàng</strong><p>Số liệu sẽ cập nhật sau khi có đơn hàng.</p></div></td></tr><?php endif; ?>
            <?php foreach ($topFoods as $food): ?><tr><td><span class="table-primary-text"><?= e($food['food_name']) ?></span></td><td><strong><?= number_format((int) $food['sold']) ?></strong></td><td><?= e(format_vnd($food['gross'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head"><div><h2>Việc cần chú ý</h2><p>Các chỉ số cần theo dõi</p></div><span class="admin-stat-icon stat-orange"><i class="bi bi-bell"></i></span></div>
        <div class="admin-panel-body"><div class="admin-timeline">
            <div class="timeline-line"><i class="bi bi-clock-history"></i><span><strong><?= number_format($stats['pending']) ?> đơn hàng</strong> đang chờ xác nhận. <a href="<?= e(url('admin/orders.php?status=pending')) ?>">Xử lý ngay</a></span></div>
            <div class="timeline-line"><i class="bi bi-box-seam"></i><span><strong><?= number_format($stats['low_stock']) ?> món</strong> có tồn kho thấp (≤ 5). <a href="<?= e(url('admin/foods.php?stock=low')) ?>">Kiểm tra tồn kho</a></span></div>
            <div class="timeline-line"><i class="bi bi-chat-square-heart"></i><span>Quản lý nhận xét của khách tại mục <a href="<?= e(url('admin/reviews.php')) ?>">Đánh giá</a>.</span></div>
            <div class="timeline-line"><i class="bi bi-graph-up-arrow"></i><span>Doanh thu tháng này: <strong><?= e(format_vnd($stats['revenue_this_month'])) ?></strong>.</span></div>
        </div></div>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('revenueChart');
    if (!canvas || !window.Chart) return;
    const labels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const values = <?= json_encode($chartValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    new Chart(canvas, {
        type: 'line',
        data: { labels, datasets: [{ data: values, borderColor: '#f97316', backgroundColor: 'rgba(249,115,22,.10)', fill: true, tension: .38, borderWidth: 2.5, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: '#fff', pointBorderColor: '#f97316' }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(ctx.parsed.y) } } }, scales: { x: { grid: { display: false }, ticks: { color: '#9aa4b2', font: { family: 'Be Vietnam Pro', size: 9 } } }, y: { beginAtZero: true, grid: { color: '#f1f3f6' }, ticks: { color: '#9aa4b2', font: { family: 'Be Vietnam Pro', size: 9 }, callback: (value) => value >= 1000000 ? (value / 1000000).toFixed(1) + 'tr' : (value / 1000) + 'k' } } } }
    });
});
</script>
<?php require __DIR__ . '/_footer.php'; ?>
