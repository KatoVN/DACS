<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$items = [];
$databaseError = '';
$subtotal = 0.0;
$quantityTotal = 0;
$flash = get_flash();

try {
    $pdo = db();
    $items = cart_get_items($pdo);
    foreach ($items as $item) {
        $subtotal += (float) $item['price'] * (int) $item['quantity'];
        $quantityTotal += (int) $item['quantity'];
    }
} catch (Throwable $exception) {
    error_log('[FoodieAI cart page] ' . $exception->getMessage());
    $databaseError = APP_DEBUG ? $exception->getMessage() : 'Không thể tải giỏ hàng. Vui lòng kiểm tra kết nối database.';
}

$activePage = 'cart';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f2"><title>Giỏ hàng | FoodieAI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head>
<body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="account-page">
    <div class="container site-container">
        <div class="page-intro-row"><div><span class="section-eyebrow">YOUR SELECTION</span><h1>Giỏ hàng <span>của bạn</span></h1><p>Kiểm tra lại món ăn trước khi gửi đơn đặt hàng.</p></div><a class="btn btn-soft" href="<?= e(url('menu.php')) ?>"><i class="bi bi-arrow-left me-2"></i>Tiếp tục chọn món</a></div>
        <?php if ($flash): ?><div class="form-alert form-alert-<?= e($flash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($flash['message']) ?></span></div><?php endif; ?>
        <?php if ($databaseError !== ''): ?>
            <div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><span><?= e($databaseError) ?></span></div>
        <?php elseif ($items === []): ?>
            <div class="empty-state account-empty-state"><div class="empty-state-icon">🛒</div><h2>Giỏ hàng đang trống</h2><p>Khám phá thực đơn và thêm những món bạn yêu thích vào đây nhé.</p><a class="btn btn-foodie btn-foodie-lg" href="<?= e(url('menu.php')) ?>">Khám phá thực đơn <i class="bi bi-arrow-up-right ms-2"></i></a></div>
        <?php else: ?>
            <div class="cart-layout">
                <section class="cart-list-panel">
                    <div class="panel-title-row"><div><strong>Món ăn đã chọn</strong><span><?= number_format($quantityTotal) ?> sản phẩm</span></div><span class="cart-panel-tag"><i class="bi bi-bag-check"></i> FoodieAI Cart</span></div>
                    <?php foreach ($items as $item): ?>
                        <?php $canCheckout = (bool) $item['can_checkout']; $canAdjust = (bool) ($item['can_adjust'] ?? false); ?>
                        <article class="cart-item-row">
                            <a class="cart-item-image" href="<?= e(url('food-detail.php?slug=' . rawurlencode((string) $item['slug']))) ?>"><img src="<?= e(food_image_src($item['image'])) ?>" alt="<?= e($item['name']) ?>" onerror="this.onerror=null;this.src='<?= e(url('assets/images/food-placeholder.svg')) ?>';"></a>
                            <div class="cart-item-main"><div class="cart-item-top"><div><span class="cart-item-category"><?= e($item['category_name']) ?></span><h2><a href="<?= e(url('food-detail.php?slug=' . rawurlencode((string) $item['slug']))) ?>"><?= e($item['name']) ?></a></h2></div><strong class="cart-item-price"><?= e(format_vnd($item['price'])) ?></strong></div>
                                <?php if (!$canCheckout): ?><div class="cart-unavailable"><i class="bi bi-exclamation-triangle"></i> <?php if ($canAdjust): ?>Số lượng đang vượt tồn kho. Hiện còn <?= (int) $item['stock'] ?> phần, hãy giảm số lượng hoặc xóa món.<?php else: ?>Món đã tạm ngưng hoặc hết hàng. Vui lòng xóa món này.<?php endif; ?></div><?php else: ?><span class="cart-stock-note"><i class="bi bi-check-circle"></i> Còn <?= (int) $item['stock'] ?> phần</span><?php endif; ?>
                                <div class="cart-item-actions">
                                    <form action="<?= e(url('cart_action.php')) ?>" method="post" class="cart-quantity-form">
                                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="food_id" value="<?= (int) $item['food_id'] ?>">
                                        <label for="quantity-<?= (int) $item['food_id'] ?>">Số lượng</label><input id="quantity-<?= (int) $item['food_id'] ?>" type="number" name="quantity" min="1" max="99" value="<?= (int) $item['quantity'] ?>" <?= !$canAdjust ? 'disabled' : '' ?>><button type="submit" class="btn btn-soft btn-update-cart" <?= !$canAdjust ? 'disabled' : '' ?>>Cập nhật</button>
                                    </form>
                                    <form action="<?= e(url('cart_action.php')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="food_id" value="<?= (int) $item['food_id'] ?>"><button type="submit" class="cart-remove-button"><i class="bi bi-trash3"></i> Xóa</button></form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <aside class="cart-summary-panel">
                    <span class="section-eyebrow">ORDER SUMMARY</span><h2>Tóm tắt đơn hàng</h2>
                    <div class="summary-line"><span>Tạm tính (<?= number_format($quantityTotal) ?> món)</span><strong><?= e(format_vnd($subtotal)) ?></strong></div>
                    <div class="summary-line"><span>Phí giao hàng</span><strong class="summary-free">Tính sau</strong></div>
                    <div class="summary-total"><span>Tổng tạm tính</span><strong><?= e(format_vnd($subtotal)) ?></strong></div>
                    <p class="summary-hint"><i class="bi bi-shield-check"></i> Tổng tiền sẽ được xác nhận ở bước đặt hàng. Giá được lấy trực tiếp từ thực đơn.</p>
                    <?php $hasUnavailable = count(array_filter($items, static fn ($item) => !(bool) $item['can_checkout'])) > 0; ?>
                    <a class="btn btn-foodie btn-foodie-lg w-100 <?= $hasUnavailable ? 'disabled' : '' ?>" href="<?= e(url('checkout.php')) ?>" <?= $hasUnavailable ? 'aria-disabled="true" onclick="return false;"' : '' ?>>Tiến hành đặt hàng <i class="bi bi-arrow-right ms-2"></i></a>
                    <?php if (!is_logged_in()): ?><p class="cart-login-note">Bạn có thể thêm món trước khi đăng nhập. Hãy đăng nhập khi tiến hành đặt hàng.</p><?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(url('assets/js/site.js')) ?>"></script><script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body></html>
