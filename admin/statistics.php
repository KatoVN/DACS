<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';

$pdo = db();
$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
$from = admin_valid_date($from) ?? date('Y-m-01');
$to = admin_valid_date($to) ?? date('Y-m-d');
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$periodStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(CASE WHEN order_status = 'completed' AND payment_status = 'paid' THEN total_amount ELSE 0 END), 0) AS revenue,
            SUM(order_status = 'completed') AS completed_orders,
            SUM(order_status = 'cancelled') AS cancelled_orders,
            SUM(order_status = 'pending') AS pending_orders
     FROM orders
     WHERE DATE(created_at) BETWEEN :from_date AND :to_date"
);
$periodStmt->execute(['from_date' => $from, 'to_date' => $to]);
$summary = $periodStmt->fetch() ?: [];

$revenueStmt = $pdo->prepare(
    "SELECT DATE(created_at) AS day, SUM(total_amount) AS revenue
     FROM orders
     WHERE order_status = 'completed' AND payment_status = 'paid'
       AND DATE(created_at) BETWEEN :from_date AND :to_date
     GROUP BY DATE(created_at)
     ORDER BY day"
);
$revenueStmt->execute(['from_date' => $from, 'to_date' => $to]);
$revenueRows = $revenueStmt->fetchAll();

$chartMap = [];
foreach ($revenueRows as $row) {
    $chartMap[(string) $row['day']] = (float) $row['revenue'];
}

$labels = [];
$values = [];
$start = new DateTimeImmutable($from);
$end = new DateTimeImmutable($to);
$days = (int) $start->diff($end)->days;
$step = max(1, (int) ceil(($days + 1) / 31));
$labelFormat = $start->format('Y') !== $end->format('Y') ? 'd/m/y' : 'd/m';

for ($i = 0; $i <= $days; $i += $step) {
    $bucketStart = $start->modify('+' . $i . ' days');
    $bucketEndOffset = min($days, $i + $step - 1);
    $bucketEnd = $start->modify('+' . $bucketEndOffset . ' days');

    $bucketTotal = 0.0;
    for ($offset = $i; $offset <= $bucketEndOffset; $offset++) {
        $dayKey = $start->modify('+' . $offset . ' days')->format('Y-m-d');
        $bucketTotal += $chartMap[$dayKey] ?? 0.0;
    }

    $labels[] = $bucketEndOffset > $i
        ? $bucketStart->format($labelFormat) . '–' . $bucketEnd->format($labelFormat)
        : $bucketStart->format($labelFormat);
    $values[] = round($bucketTotal, 2);
}

$topStmt = $pdo->prepare(
    "SELECT oi.food_name, SUM(oi.quantity) AS sold, SUM(oi.subtotal) AS amount
     FROM order_items oi
     INNER JOIN orders o ON o.id = oi.order_id
     WHERE o.order_status <> 'cancelled'
       AND DATE(o.created_at) BETWEEN :from_date AND :to_date
     GROUP BY oi.food_id, oi.food_name
     ORDER BY sold DESC, amount DESC
     LIMIT 8"
);
$topStmt->execute(['from_date' => $from, 'to_date' => $to]);
$topFoods = $topStmt->fetchAll();

$statusStmt = $pdo->prepare(
    'SELECT order_status, COUNT(*) AS total
     FROM orders
     WHERE DATE(created_at) BETWEEN :from_date AND :to_date
     GROUP BY order_status'
);
$statusStmt->execute(['from_date' => $from, 'to_date' => $to]);
$statusMap = [];
foreach ($statusStmt->fetchAll() as $row) {
    $statusMap[(string) $row['order_status']] = (int) $row['total'];
}

$statusColorMap = [
    'pending' => '#f59e0b',
    'confirmed' => '#3b82f6',
    'preparing' => '#6366f1',
    'shipping' => '#8b5cf6',
    'completed' => '#16a34a',
    'cancelled' => '#ef4444',
];
$statusLabels = [];
$statusValues = [];
$statusColors = [];
foreach ($statusColorMap as $statusKey => $color) {
    if (!empty($statusMap[$statusKey])) {
        $statusLabels[] = admin_status_label($statusKey);
        $statusValues[] = $statusMap[$statusKey];
        $statusColors[] = $color;
    }
    unset($statusMap[$statusKey]);
}
foreach ($statusMap as $statusKey => $count) {
    if ($count > 0) {
        $statusLabels[] = admin_status_label((string) $statusKey);
        $statusValues[] = $count;
        $statusColors[] = '#94a3b8';
    }
}

$pageTitle = 'Thống kê';
$activeMenu = 'statistics';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>';
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <div class="admin-eyebrow">BUSINESS ANALYTICS</div>
        <h1>Thống kê & báo cáo</h1>
        <p>Theo dõi doanh thu đã thu, tình hình đơn hàng và các món được khách lựa chọn.</p>
    </div>
    <div class="admin-actions">
        <a class="admin-btn admin-btn-light" href="<?= e(url('admin/statistics.php')) ?>"><i class="bi bi-arrow-counterclockwise"></i> Tháng này</a>
    </div>
</div>

<section class="admin-panel mb-3">
    <form class="admin-filterbar" method="get">
        <span style="font-size:10px;font-weight:700;color:#657185">Khoảng thời gian</span>
        <input class="admin-input" style="max-width:155px" type="date" name="from" value="<?= e($from) ?>">
        <span class="table-muted">đến</span>
        <input class="admin-input" style="max-width:155px" type="date" name="to" value="<?= e($to) ?>">
        <button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-filter"></i> Áp dụng</button>
    </form>
</section>

<div class="admin-stats-grid admin-grid">
    <article class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-icon stat-orange"><i class="bi bi-wallet2"></i></span>
            <span class="stat-soft">Đã thu</span>
        </div>
        <div class="admin-stat-label">Doanh thu thực thu</div>
        <div class="admin-stat-value"><?= e(format_vnd($summary['revenue'] ?? 0)) ?></div>
        <div class="admin-stat-note">Đơn hoàn thành và đã thanh toán</div>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-icon stat-blue"><i class="bi bi-receipt"></i></span>
            <span class="stat-soft">Trong kỳ</span>
        </div>
        <div class="admin-stat-label">Tổng số đơn hàng</div>
        <div class="admin-stat-value"><?= number_format((int) ($summary['total_orders'] ?? 0)) ?></div>
        <div class="admin-stat-note">Bao gồm cả đơn đã hủy</div>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-icon stat-green"><i class="bi bi-check2-circle"></i></span>
            <span class="stat-soft">Hoàn tất</span>
        </div>
        <div class="admin-stat-label">Đơn hoàn thành</div>
        <div class="admin-stat-value"><?= number_format((int) ($summary['completed_orders'] ?? 0)) ?></div>
        <div class="admin-stat-note">Theo trạng thái đơn hàng</div>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-top">
            <span class="admin-stat-icon stat-purple"><i class="bi bi-hourglass-split"></i></span>
            <span class="stat-soft">Đang chờ</span>
        </div>
        <div class="admin-stat-label">Đơn chờ xác nhận</div>
        <div class="admin-stat-value"><?= number_format((int) ($summary['pending_orders'] ?? 0)) ?></div>
        <div class="admin-stat-note"><?= number_format((int) ($summary['cancelled_orders'] ?? 0)) ?> đơn đã hủy trong kỳ</div>
    </article>
</div>

<div class="admin-dashboard-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Doanh thu theo ngày</h2>
                <p><?= e(date('d/m/Y', strtotime($from))) ?> – <?= e(date('d/m/Y', strtotime($to))) ?><?= $step > 1 ? ' · gộp mỗi ' . (int) $step . ' ngày' : '' ?></p>
            </div>
            <span class="admin-badge badge-success">Doanh thu đã thu</span>
        </div>
        <div class="admin-panel-body">
            <div class="admin-chart-wrap">
                <canvas id="periodRevenueChart" role="img" aria-label="Biểu đồ doanh thu trong khoảng thời gian đã chọn"></canvas>
            </div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Cơ cấu trạng thái đơn</h2>
                <p>Số lượng đơn theo trạng thái</p>
            </div>
        </div>
        <div class="admin-panel-body">
            <?php if ($statusValues === []): ?>
                <div class="admin-empty">
                    <strong>Chưa có dữ liệu</strong>
                    <p>Chưa có đơn hàng trong khoảng thời gian này.</p>
                </div>
            <?php else: ?>
                <div class="admin-chart-wrap">
                    <canvas id="statusChart" role="img" aria-label="Biểu đồ trạng thái đơn hàng"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Món ăn được đặt nhiều</h2>
            <p>Tính theo số lượng trong các đơn không bị hủy</p>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Món ăn</th>
                    <th>Số lượng đã đặt</th>
                    <th>Giá trị</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($topFoods === []): ?>
                    <tr>
                        <td colspan="4">
                            <div class="admin-empty">
                                <strong>Chưa có dữ liệu</strong>
                                <p>Chưa có đơn hàng phù hợp khoảng thời gian này.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($topFoods as $index => $food): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><strong><?= e($food['food_name']) ?></strong></td>
                        <td><?= number_format((int) $food['sold']) ?></td>
                        <td><?= e(format_vnd($food['amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    const labels = <?= json_encode($labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const revenue = <?= json_encode($values, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const statusLabels = <?= json_encode($statusLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const statusValues = <?= json_encode($statusValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const statusColors = <?= json_encode($statusColors, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const money = (n) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(n);

    const revenueCanvas = document.getElementById('periodRevenueChart');
    if (revenueCanvas) {
        new Chart(revenueCanvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    data: revenue,
                    backgroundColor: 'rgba(249,115,22,.78)',
                    borderRadius: 7,
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => money(ctx.parsed.y) } }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#9aa4b2', font: { size: 9 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f3f6' },
                        ticks: {
                            color: '#9aa4b2',
                            callback: (v) => v >= 1000000 ? (v / 1000000).toFixed(1) + 'tr' : (v / 1000) + 'k'
                        }
                    }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas && statusValues.length > 0) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    backgroundColor: statusColors,
                    borderWidth: 0,
                    hoverOffset: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 8,
                            boxHeight: 8,
                            usePointStyle: true,
                            padding: 14,
                            font: { size: 9 }
                        }
                    }
                }
            }
        });
    }
});
</script>
<?php require __DIR__ . '/_footer.php'; ?>