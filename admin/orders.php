<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $action = (string) ($_POST['action'] ?? '');
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    try {
        if (!$orderId || $orderId < 1) {
            throw new RuntimeException('Yêu cầu cập nhật đơn hàng không hợp lệ.');
        }

        if ($action === 'mark_paid') {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, order_code, order_status, payment_status, payment_method FROM orders WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => (int) $orderId]);
            $order = $lock->fetch();
            if (!$order) {
                throw new RuntimeException('Không tìm thấy đơn hàng.');
            }
            if ($order['payment_method'] !== 'qr_demo') {
                throw new RuntimeException('Chỉ áp dụng xác nhận chuyển khoản cho đơn QR minh họa.');
            }
            if ($order['order_status'] === 'cancelled') {
                throw new RuntimeException('Không thể xác nhận thanh toán cho đơn đã hủy.');
            }
            if ($order['payment_status'] === 'paid') {
                throw new RuntimeException('Đơn hàng này đã được xác nhận thanh toán trước đó.');
            }
            $payUpdate = $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = :id");
            $payUpdate->execute(['id' => (int) $orderId]);
            $pdo->commit();
            set_flash('success', 'Đã xác nhận thanh toán QR cho đơn ' . $order['order_code'] . '.');
        } elseif ($action === 'update_status') {
            $nextStatus = (string) ($_POST['order_status'] ?? '');
            $allowed = ['pending', 'confirmed', 'preparing', 'shipping', 'completed', 'cancelled'];
            if (!in_array($nextStatus, $allowed, true)) {
                throw new RuntimeException('Trạng thái đơn hàng không hợp lệ.');
            }
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, order_code, order_status, payment_status, payment_method, coupon_code FROM orders WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => (int) $orderId]);
            $order = $lock->fetch();
            if (!$order) {
                throw new RuntimeException('Không tìm thấy đơn hàng.');
            }
            $transitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['preparing', 'cancelled'],
                'preparing' => ['shipping', 'cancelled'],
                'shipping' => ['completed'],
                'completed' => [],
                'cancelled' => [],
            ];
            if (!in_array($nextStatus, $transitions[$order['order_status']] ?? [], true)) {
                throw new RuntimeException('Không thể chuyển từ trạng thái "' . admin_status_label((string) $order['order_status']) . '" sang "' . admin_status_label($nextStatus) . '".');
            }
            if ($nextStatus === 'cancelled') {
                if ($order['payment_status'] === 'paid') {
                    throw new RuntimeException('Đơn đã thanh toán không thể hủy trực tiếp trong bảng quản trị.');
                }
                $itemsStmt = $pdo->prepare('SELECT food_id, quantity FROM order_items WHERE order_id = :order_id');
                $itemsStmt->execute(['order_id' => (int) $orderId]);
                $restore = $pdo->prepare('UPDATE foods SET stock = stock + :quantity WHERE id = :food_id');
                foreach ($itemsStmt->fetchAll() as $item) {
                    $restore->execute(['quantity' => (int) $item['quantity'], 'food_id' => (int) $item['food_id']]);
                }
                if (!empty($order['coupon_code'])) {
                    $releaseCoupon = $pdo->prepare('UPDATE discount_codes SET used_count = GREATEST(used_count - 1, 0) WHERE code = :code');
                    $releaseCoupon->execute(['code' => (string) $order['coupon_code']]);
                }
            }
            $paymentStatusSql = "payment_status = CASE WHEN :mark_paid = 1 THEN 'paid' ELSE payment_status END";
            $markPaid = ($nextStatus === 'completed' && in_array($order['payment_method'], ['cod', 'qr_demo'], true)) ? 1 : 0;
            $update = $pdo->prepare("UPDATE orders SET order_status = :status, {$paymentStatusSql} WHERE id = :id");
            $update->execute(['status' => $nextStatus, 'mark_paid' => $markPaid, 'id' => (int) $orderId]);
            $pdo->commit();
            set_flash('success', 'Đơn ' . $order['order_code'] . ' đã chuyển sang trạng thái: ' . admin_status_label($nextStatus) . '.');
        } else {
            throw new RuntimeException('Yêu cầu cập nhật đơn hàng không hợp lệ.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[FoodieAI admin orders] ' . $exception->getMessage());
        set_flash(
            'danger',
            (APP_DEBUG || $exception instanceof RuntimeException)
                ? $exception->getMessage()
                : 'Không thể cập nhật đơn hàng. Vui lòng thử lại sau.'
        );
    }
    redirect('admin/orders.php' . ($orderId ? '?view=' . (int) $orderId : ''));
}

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$fromDate = (string) ($_GET['from'] ?? '');
$toDate = (string) ($_GET['to'] ?? '');
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(o.order_code LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_phone LIKE :q3)';
    $needle = '%' . $search . '%';
    $params['q1'] = $needle;
    $params['q2'] = $needle;
    $params['q3'] = $needle;
}
if (in_array($statusFilter, ['pending', 'confirmed', 'preparing', 'shipping', 'completed', 'cancelled'], true)) {
    $where[] = 'o.order_status = :status';
    $params['status'] = $statusFilter;
}
if (($validFrom = admin_valid_date($fromDate)) !== null) {
    $where[] = 'DATE(o.created_at) >= :from_date';
    $params['from_date'] = $validFrom;
}
if (($validTo = admin_valid_date($toDate)) !== null) {
    $where[] = 'DATE(o.created_at) <= :to_date';
    $params['to_date'] = $validTo;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$count = $pdo->prepare("SELECT COUNT(*) FROM orders o {$whereSql}");
$count->execute($params);
$total = (int) $count->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$list = $pdo->prepare("SELECT o.* FROM orders o {$whereSql} ORDER BY o.created_at DESC LIMIT {$perPage} OFFSET {$offset}");
$list->execute($params);
$orders = $list->fetchAll();

$viewId = filter_var($_GET['view'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$viewOrder = null;
$viewItems = [];
$viewSubtotal = 0.0;
$viewDiscount = 0.0;
if ($viewId > 0) {
    $detail = $pdo->prepare('SELECT o.*, u.email AS customer_email FROM orders o INNER JOIN users u ON u.id = o.user_id WHERE o.id = :id LIMIT 1');
    $detail->execute(['id' => $viewId]);
    $viewOrder = $detail->fetch() ?: null;
    if ($viewOrder) {
        $items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id');
        $items->execute(['id' => $viewId]);
        $viewItems = $items->fetchAll();
        foreach ($viewItems as $orderItem) {
            $viewSubtotal += (float) $orderItem['subtotal'];
        }
        $storedSubtotal = (float) ($viewOrder['subtotal_amount'] ?? 0);
        if ($storedSubtotal > 0) {
            $viewSubtotal = $storedSubtotal;
        }
        $viewDiscount = (float) ($viewOrder['discount_amount'] ?? 0);
    }
}

$pageTitle = 'Quản lý đơn hàng';
$activeMenu = 'orders';
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <div class="admin-eyebrow">ORDER MANAGEMENT</div>
        <h1>Quản lý đơn hàng</h1>
        <p>Theo dõi đơn mới, cập nhật tiến trình xử lý và xem thông tin giao nhận.</p>
    </div>
    <div class="admin-actions">
        <span class="admin-badge badge-warning"><i class="bi bi-clock"></i><?= number_format((int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status='pending'")->fetchColumn()) ?> đơn chờ xác nhận</span>
    </div>
</div>

<?php if ($viewOrder): ?>
<section class="admin-panel mb-3">
    <div class="admin-panel-head">
        <div>
            <h2>Chi tiết đơn <?= e($viewOrder['order_code']) ?></h2>
            <p>Đặt lúc <?= e(date('H:i · d/m/Y', strtotime((string) $viewOrder['created_at']))) ?></p>
        </div>
        <div class="admin-actions">
            <span class="admin-badge badge-<?= e(admin_status_class((string) $viewOrder['order_status'])) ?>"><?= e(admin_status_label((string) $viewOrder['order_status'])) ?></span>
            <a class="admin-btn admin-btn-light admin-btn-sm" href="<?= e(url('admin/orders.php')) ?>"><i class="bi bi-x-lg"></i> Đóng</a>
        </div>
    </div>
    <div class="admin-panel-body">
        <div class="detail-grid">
            <div>
                <h3 class="mb-3" style="font-size:11px;font-weight:800">Thông tin người nhận</h3>
                <div class="detail-info-grid">
                    <div class="detail-info-item"><small>Họ tên</small><strong><?= e($viewOrder['customer_name']) ?></strong></div>
                    <div class="detail-info-item"><small>Số điện thoại</small><strong><?= e($viewOrder['customer_phone']) ?></strong></div>
                    <div class="detail-info-item"><small>Email tài khoản</small><strong><?= e($viewOrder['customer_email']) ?></strong></div>
                    <div class="detail-info-item"><small>Địa chỉ giao hàng</small><strong><?= e($viewOrder['delivery_address']) ?></strong></div>
                    <div class="detail-info-item"><small>Phương thức thanh toán</small><strong><?= $viewOrder['payment_method'] === 'cod' ? 'Tiền mặt khi nhận (COD)' : 'QR minh họa' ?></strong></div>
                    <div class="detail-info-item"><small>Trạng thái thanh toán</small><strong><?= $viewOrder['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa xác nhận thanh toán' ?></strong></div>
                </div>
                <?php if (!empty($viewOrder['notes'])): ?>
                    <div class="admin-callout mt-3"><i class="bi bi-chat-left-text"></i><span><strong>Ghi chú:</strong> <?= e($viewOrder['notes']) ?></span></div>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="mb-3" style="font-size:11px;font-weight:800">Cập nhật trạng thái</h3>
                <div class="admin-callout mb-3"><i class="bi bi-info-circle"></i><span>Chỉ được chuyển theo đúng quy trình: Chờ xác nhận → Đã xác nhận → Đang chuẩn bị → Đang giao → Hoàn thành. Đơn chưa hoàn thành có thể bị hủy ở các bước đầu.</span></div>
                <?php
                $nextStatuses = [
                    'pending' => ['confirmed' => 'Xác nhận đơn', 'cancelled' => 'Hủy đơn'],
                    'confirmed' => ['preparing' => 'Bắt đầu chuẩn bị', 'cancelled' => 'Hủy đơn'],
                    'preparing' => ['shipping' => 'Bàn giao vận chuyển', 'cancelled' => 'Hủy đơn'],
                    'shipping' => ['completed' => 'Đánh dấu hoàn thành'],
                ];
                $options = $nextStatuses[$viewOrder['order_status']] ?? [];
                ?>
                <?php if ($options): ?>
                    <form method="post" action="<?= e(url('admin/orders.php?view=' . (int) $viewOrder['id'])) ?>">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="order_id" value="<?= (int) $viewOrder['id'] ?>">
                        <div class="d-grid gap-2">
                            <?php foreach ($options as $status => $label): ?>
                                <button class="admin-btn <?= $status === 'cancelled' ? 'admin-btn-danger' : 'admin-btn-primary' ?>" type="submit" name="order_status" value="<?= e($status) ?>" <?= $status === 'cancelled' ? 'data-confirm="Bạn chắc chắn muốn hủy đơn? Tồn kho các món sẽ được hoàn lại."' : '' ?>>
                                    <i class="bi <?= $status === 'cancelled' ? 'bi-x-circle' : 'bi-arrow-right-circle' ?>"></i><?= e($label) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </form>
                <?php else: ?>
                    <span class="admin-badge badge-muted">Đơn đã kết thúc, không thể cập nhật thêm</span>
                <?php endif; ?>

                <?php if ($viewOrder['payment_method'] === 'qr_demo' && $viewOrder['payment_status'] !== 'paid' && $viewOrder['order_status'] !== 'cancelled'): ?>
                    <form class="mt-2" method="post" action="<?= e(url('admin/orders.php?view=' . (int) $viewOrder['id'])) ?>" data-confirm="Xác nhận khách đã chuyển khoản QR cho đơn này?">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="mark_paid">
                        <input type="hidden" name="order_id" value="<?= (int) $viewOrder['id'] ?>">
                        <button class="admin-btn admin-btn-light w-100" type="submit">
                            <i class="bi bi-qr-code-scan"></i> Xác nhận đã thanh toán QR
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-4">
            <h3 style="font-size:11px;font-weight:800;margin-bottom:12px">Các món trong đơn</h3>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Món ăn</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Tạm tính</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($viewItems as $item): ?>
                            <tr>
                                <td><strong><?= e($item['food_name']) ?></strong></td>
                                <td><?= e(format_vnd($item['unit_price'])) ?></td>
                                <td><?= number_format((int) $item['quantity']) ?></td>
                                <td><strong><?= e(format_vnd($item['subtotal'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Tạm tính</strong></td>
                            <td><strong><?= e(format_vnd($viewSubtotal)) ?></strong></td>
                        </tr>
                        <?php if (!empty($viewOrder['coupon_code']) && $viewDiscount > 0): ?>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Mã giảm giá (<?= e($viewOrder['coupon_code']) ?>)</strong></td>
                                <td><strong class="text-success">−<?= e(format_vnd($viewDiscount)) ?></strong></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Tổng thanh toán</strong></td>
                            <td><strong class="fs-6"><?= e(format_vnd($viewOrder['total_amount'])) ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</section>
<?php elseif ($viewId > 0): ?>
<div class="admin-alert alert-warning"><i class="bi bi-exclamation-triangle"></i><span>Không tìm thấy đơn hàng.</span></div>
<?php endif; ?>

<section class="admin-panel">
    <form class="admin-filterbar" method="get">
        <div class="admin-search">
            <i class="bi bi-search"></i>
            <input class="admin-input" name="q" value="<?= e($search) ?>" placeholder="Mã đơn, tên hoặc số điện thoại...">
        </div>
        <select class="admin-select" name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach (['pending', 'confirmed', 'preparing', 'shipping', 'completed', 'cancelled'] as $s): ?>
                <option value="<?= e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= e(admin_status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="admin-input" style="max-width:140px" type="date" name="from" value="<?= e($fromDate) ?>" aria-label="Từ ngày">
        <input class="admin-input" style="max-width:140px" type="date" name="to" value="<?= e($toDate) ?>" aria-label="Đến ngày">
        <button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button>
        <a class="admin-btn admin-btn-light" href="<?= e(url('admin/orders.php')) ?>">Đặt lại</a>
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Ngày đặt</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders === []): ?>
                    <tr>
                        <td colspan="7">
                            <div class="admin-empty">
                                <i class="bi bi-receipt"></i>
                                <strong>Không tìm thấy đơn hàng</strong>
                                <p>Đơn hàng phù hợp bộ lọc sẽ hiển thị tại đây.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                            <a class="table-primary-text text-decoration-none" href="<?= e(url('admin/orders.php?view=' . (int) $order['id'])) ?>"><?= e($order['order_code']) ?></a>
                            <div class="table-muted">#<?= (int) $order['id'] ?></div>
                        </td>
                        <td>
                            <strong><?= e($order['customer_name']) ?></strong>
                            <div class="table-muted"><?= e($order['customer_phone']) ?></div>
                        </td>
                        <td><?= e(date('H:i d/m/Y', strtotime((string) $order['created_at']))) ?></td>
                        <td><strong><?= e(format_vnd($order['total_amount'])) ?></strong></td>
                        <td>
                            <span class="payment-pill"><?= $order['payment_method'] === 'cod' ? 'COD' : 'QR demo' ?></span>
                            <div class="table-muted"><?= $order['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' ?></div>
                        </td>
                        <td><span class="admin-badge badge-<?= e(admin_status_class((string) $order['order_status'])) ?>"><?= e(admin_status_label((string) $order['order_status'])) ?></span></td>
                        <td><a class="icon-action" href="<?= e(url('admin/orders.php?view=' . (int) $order['id'])) ?>" title="Xem chi tiết"><i class="bi bi-arrow-up-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="admin-table-foot">
        <span>Hiển thị <?= $total ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $total) ?> trong <?= number_format($total) ?> đơn hàng</span>
        <?php admin_pagination($page, $totalPages, url('admin/orders.php?' . http_build_query(array_filter(['q' => $search, 'status' => $statusFilter, 'from' => $fromDate, 'to' => $toDate])))); ?>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>