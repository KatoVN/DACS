<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('orders.php');
$user = current_user();
$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$order = null;
$items = [];
$itemsSubtotal = 0.0;
$displaySubtotal = 0.0;
$discountAmount = 0.0;
$databaseError = '';

try {
    $pdo = db();
    if ($orderId && $orderId > 0) {
        $orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :user_id LIMIT 1');
        $orderStmt->execute(['id' => (int) $orderId, 'user_id' => (int) $user['id']]);
        $order = $orderStmt->fetch() ?: null;
        if ($order) {
            $itemStmt = $pdo->prepare(<<<'SQL'
                SELECT
                    oi.id AS order_item_id,
                    oi.food_id,
                    oi.food_name,
                    oi.unit_price,
                    oi.quantity,
                    oi.subtotal,
                    r.id AS review_id,
                    r.rating AS review_rating,
                    r.comment AS review_comment,
                    r.status AS review_status
                FROM order_items oi
                LEFT JOIN reviews r
                    ON r.order_item_id = oi.id
                    AND r.user_id = :user_id
                WHERE oi.order_id = :order_id
                ORDER BY oi.id ASC
            SQL);
            $itemStmt->execute([
                'user_id' => (int) $user['id'],
                'order_id' => (int) $order['id'],
            ]);
            $items = $itemStmt->fetchAll();
            foreach ($items as $orderItem) {
                $itemsSubtotal += (float) $orderItem['subtotal'];
            }
            $displaySubtotal = (float) ($order['subtotal_amount'] ?? 0);
            if ($displaySubtotal <= 0) {
                $displaySubtotal = $itemsSubtotal;
            }
            $discountAmount = (float) ($order['discount_amount'] ?? 0);
        }
    }
} catch (Throwable $exception) {
    error_log('[FoodieAI order detail] ' . $exception->getMessage());
    $databaseError = APP_DEBUG ? $exception->getMessage() : 'Không thể tải chi tiết đơn hàng.';
}

if ($databaseError === '' && $order === null) {
    http_response_code(404);
}

$steps = [
    'pending' => 1,
    'confirmed' => 2,
    'preparing' => 3,
    'shipping' => 4,
    'completed' => 5,
];
$currentStep = $order ? ($steps[$order['order_status']] ?? 0) : 0;
$statusLabels = [
    'pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị',
    'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy',
];
$flash = get_flash();
?>
<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff8f2"><title>Chi tiết đơn hàng | FoodieAI</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head><body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="account-page"><div class="container site-container">
    <div class="page-intro-row"><div><span class="section-eyebrow">ORDER DETAILS</span><h1>Chi tiết <span>đơn hàng</span></h1><p>Thông tin đơn đặt món và tiến trình xử lý.</p></div><a class="btn btn-soft" href="<?= e(url('orders.php')) ?>"><i class="bi bi-arrow-left me-2"></i>Quay lại đơn hàng</a></div>
    <?php if ($flash): ?><div class="form-alert form-alert-<?= e($flash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($flash['message']) ?></span></div><?php endif; ?>
    <?php if ($databaseError !== ''): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><span><?= e($databaseError) ?></span></div>
    <?php elseif ($order === null): ?><div class="empty-state account-empty-state"><div class="empty-state-icon">🔎</div><h2>Không tìm thấy đơn hàng</h2><p>Đơn hàng không tồn tại hoặc không thuộc tài khoản của bạn.</p><a class="btn btn-foodie" href="<?= e(url('orders.php')) ?>">Về lịch sử đơn hàng</a></div>
    <?php else: ?>
        <?php if (isset($_GET['placed'])): ?><div class="order-success-banner"><span><i class="bi bi-check-circle-fill"></i></span><div><strong>Đặt hàng thành công!</strong><p>FoodieAI đã ghi nhận đơn hàng. Bạn có thể theo dõi trạng thái tại trang này.</p></div></div><?php endif; ?>
        <div class="order-detail-grid">
            <section class="order-detail-main">
                <div class="order-detail-card">
                    <div class="order-detail-card-heading"><div><span class="section-eyebrow">ORDER CODE</span><h2><?= e($order['order_code']) ?></h2><p>Đặt lúc <?= e(date('H:i · d/m/Y', strtotime((string) $order['created_at']))) ?></p></div><span class="order-status-badge status-<?= e($order['order_status']) ?>"><?= e($statusLabels[$order['order_status']] ?? 'Không xác định') ?></span></div>
                    <?php if ($order['order_status'] === 'cancelled'): ?><div class="order-cancelled-note"><i class="bi bi-x-circle"></i> Đơn hàng này đã được hủy.</div>
                    <?php else: ?><div class="order-progress"><div class="order-progress-line"><span style="width: <?= max(0, (int) (($currentStep - 1) / 4 * 100)) ?>%"></span></div><?php foreach (['Đã đặt', 'Xác nhận', 'Chuẩn bị', 'Đang giao', 'Hoàn thành'] as $index => $stepLabel): ?><div class="order-progress-step <?= ($index + 1) <= $currentStep ? 'done' : '' ?>"><span><?= ($index + 1) < $currentStep ? '<i class="bi bi-check"></i>' : ($index + 1) ?></span><small><?= e($stepLabel) ?></small></div><?php endforeach; ?></div><?php endif; ?>
                </div>
                <div class="order-detail-card"><div class="panel-title-row"><div><strong>Món ăn đã đặt</strong><span><?= count($items) ?> dòng sản phẩm</span></div></div>
                    <?php foreach ($items as $item): ?>
                        <div class="order-detail-item"><div class="order-item-thumb"><i class="bi bi-egg-fried"></i></div><div class="order-detail-item-copy"><strong><?= e($item['food_name']) ?></strong><small><?= (int) $item['quantity'] ?> × <?= e(format_vnd($item['unit_price'])) ?></small></div><b><?= e(format_vnd($item['subtotal'])) ?></b></div>
                        <?php if ($order['order_status'] === 'completed'): ?>
                            <?php if ($item['review_id']): ?>
                                <div class="order-review-status">
                                    <div><strong>Đánh giá của bạn</strong><span class="review-stars"><?= str_repeat('★', max(0, min(5, (int) $item['review_rating']))) ?></span></div>
                                    <p><?= e($item['review_comment'] ?: 'Bạn đã gửi đánh giá cho món ăn này.') ?></p>
                                    <small><?= $item['review_status'] === 'visible' ? 'Đánh giá đã được hiển thị.' : 'Đánh giá đang được ẩn để kiểm duyệt.' ?></small>
                                </div>
                            <?php else: ?>
                                <form class="order-review-form" method="post" action="<?= e(url('review_action.php')) ?>">
                                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <input type="hidden" name="order_item_id" value="<?= (int) $item['order_item_id'] ?>">
                                    <strong>Đánh giá món ăn này</strong>
                                    <label class="form-field"><span>Mức độ hài lòng</span>
                                        <select class="form-select" name="rating" required>
                                            <option value="5" selected>★★★★★ – Rất hài lòng</option>
                                            <option value="4">★★★★☆ – Hài lòng</option>
                                            <option value="3">★★★☆☆ – Bình thường</option>
                                            <option value="2">★★☆☆☆ – Chưa hài lòng</option>
                                            <option value="1">★☆☆☆☆ – Không hài lòng</option>
                                        </select>
                                    </label>
                                    <label class="form-field"><span>Nhận xét <small>(không bắt buộc)</small></span><textarea class="form-control" name="comment" rows="2" maxlength="1200" placeholder="Chia sẻ trải nghiệm của bạn về món ăn..."></textarea></label>
                                    <button class="btn btn-soft" type="submit"><i class="bi bi-star me-2"></i>Gửi đánh giá</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <div class="order-price-breakdown">
                        <div><span>Tạm tính</span><strong><?= e(format_vnd($displaySubtotal)) ?></strong></div>
                        <?php if (!empty($order['coupon_code']) && $discountAmount > 0): ?><div class="order-price-discount"><span>Mã giảm giá <b><?= e($order['coupon_code']) ?></b></span><strong>−<?= e(format_vnd($discountAmount)) ?></strong></div><?php endif; ?>
                        <div class="order-price-final"><span>Tổng thanh toán</span><strong><?= e(format_vnd($order['total_amount'])) ?></strong></div>
                    </div>
                </div>
                <div class="order-detail-card"><div class="panel-title-row"><div><strong>Thông tin giao hàng</strong><span>Địa chỉ nhận đơn</span></div></div><div class="order-address-grid"><div><small>Người nhận</small><strong><?= e($order['customer_name']) ?></strong></div><div><small>Số điện thoại</small><strong><?= e($order['customer_phone']) ?></strong></div><div class="address-span"><small>Địa chỉ</small><strong><?= e($order['delivery_address']) ?></strong></div><?php if (!empty($order['notes'])): ?><div class="address-span"><small>Ghi chú</small><strong><?= e($order['notes']) ?></strong></div><?php endif; ?></div></div>
            </section>
            <aside class="order-detail-side">
                <div class="order-detail-card">
                    <span class="section-eyebrow">PAYMENT</span>
                    <h3>Thanh toán</h3>
                    <div class="payment-info-row">
                        <span>Phương thức</span>
                        <strong><?= $order['payment_method'] === 'cod' ? 'Thanh toán khi nhận (COD)' : 'Chuyển khoản QR (Demo)' ?></strong>
                    </div>
                    <div class="payment-info-row">
                        <span>Trạng thái</span>
                        <strong class="<?= $order['payment_status'] === 'paid' ? 'text-success' : 'payment-pending' ?>"><?= $order['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa xác nhận thanh toán' ?></strong>
                    </div>
                    <?php if ($order['payment_method'] === 'qr_demo'): ?>
                        <?php if ($order['payment_status'] === 'paid'): ?>
                            <div class="mt-3 p-3 rounded-3 border border-success-subtle bg-success-subtle text-success small">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                <strong>Đã xác nhận thanh toán QR.</strong> Cảm ơn bạn đã đặt món tại FoodieAI.
                            </div>
                        <?php elseif ($order['order_status'] === 'cancelled'): ?>
                            <div class="mt-3 p-3 rounded-3 border bg-light text-muted small">
                                <i class="bi bi-info-circle me-1"></i>
                                Đơn hàng đã hủy — không cần thực hiện chuyển khoản.
                            </div>
                        <?php else: ?>
                            <div class="mt-3 p-3 rounded-4 border bg-white text-center">
                                <p class="fw-semibold mb-2">Quét mã QR để thanh toán</p>
                                <img
                                    src="<?= e(url('assets/images/qr-payment.jpg')) ?>"
                                    alt="Mã QR VietinBank thanh toán đơn <?= e($order['order_code']) ?>"
                                    class="img-fluid rounded-3 border"
                                    style="max-width: 240px; width: 100%; height: auto;"
                                    onerror="this.classList.add('d-none');this.nextElementSibling?.classList.remove('d-none');"
                                >
                                <div class="d-none small text-danger py-3">
                                    Chưa tìm thấy ảnh <code>assets/images/qr-payment.jpg</code>. Vui lòng chép file ảnh QR vào đúng đường dẫn này.
                                </div>
                                <div class="mt-3 p-2 rounded-3 bg-light text-start small">
                                    <div class="mb-1"><span class="text-muted">Ngân hàng:</span> <strong>VietinBank - CN SONG HAN - HOI SO</strong></div>
                                    <div class="mb-1"><span class="text-muted">Chủ TK:</span> <strong>TRAN DANG DUY AN</strong></div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <span><span class="text-muted">Số TK:</span> <strong>105885111321</strong></span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-copy-text="105885111321">Sao chép</button>
                                    </div>
                                    <div class="mb-1"><span class="text-muted">Số tiền:</span> <strong class="text-danger"><?= e(format_vnd($order['total_amount'])) ?></strong></div>
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span><span class="text-muted">Nội dung:</span> <strong><?= e($order['order_code']) ?></strong></span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-copy-text="<?= e($order['order_code']) ?>">Sao chép</button>
                                    </div>
                                </div>
                                <p class="text-muted mb-0 mt-2" style="font-size: 11px;">
                                    Bản đồ án chưa đối soát tự động với ngân hàng — quản trị viên sẽ xác nhận sau khi kiểm tra giao dịch.
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php if ($order['order_status'] === 'pending'): ?><div class="order-detail-card order-actions-card"><strong>Cần thay đổi đơn hàng?</strong><p>Bạn có thể hủy đơn khi cửa hàng chưa xác nhận.</p><form action="<?= e(url('order_action.php')) ?>" method="post" data-confirm="Bạn có chắc chắn muốn hủy đơn hàng này? Tồn kho sẽ được hoàn lại."><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><button type="submit" class="btn btn-outline-danger w-100">Hủy đơn hàng</button></form></div><?php endif; ?>
                <a class="btn btn-foodie w-100" href="<?= e(url('menu.php')) ?>">Đặt thêm món <i class="bi bi-arrow-up-right ms-2"></i></a>
            </aside>
        </div>
    <?php endif; ?>
</div></main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(url('assets/js/site.js')) ?>"></script><script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        button.addEventListener('click', async () => {
            const text = button.getAttribute('data-copy-text') || '';
            if (!text) return;
            const originalLabel = button.textContent;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const tempInput = document.createElement('textarea');
                    tempInput.value = text;
                    tempInput.setAttribute('readonly', '');
                    tempInput.style.position = 'fixed';
                    tempInput.style.opacity = '0';
                    document.body.appendChild(tempInput);
                    tempInput.select();
                    document.execCommand('copy');
                    document.body.removeChild(tempInput);
                }
                button.textContent = 'Đã chép';
                setTimeout(() => { button.textContent = originalLabel; }, 1500);
            } catch (err) {
                button.textContent = 'Lỗi chép';
                setTimeout(() => { button.textContent = originalLabel; }, 1500);
            }
        });
    });
});
</script>
</body></html>