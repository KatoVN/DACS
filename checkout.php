<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/discount_service.php';
require_login('checkout.php');

$user = current_user();
$errors = [];
$customerName = (string) ($user['full_name'] ?? '');
$customerPhone = '';
$deliveryAddress = '';
$notes = '';
$paymentMethod = 'cod';
$items = [];
$subtotal = 0.0;
$subtotalCents = 0;
$itemsAvailable = false;
$databaseError = '';
$couponInput = (string) ($_SESSION['checkout_coupon_code'] ?? '');
$appliedCouponCode = '';
$discountCents = 0;
$couponFeedback = null;

try {
    $pdo = db();
    $userStmt = $pdo->prepare('SELECT full_name, phone FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute(['id' => (int) $user['id']]);
    $userRecord = $userStmt->fetch();
    if ($userRecord) {
        $customerName = (string) $userRecord['full_name'];
        $customerPhone = (string) ($userRecord['phone'] ?? '');
    }
    $addressStmt = $pdo->prepare("SELECT delivery_address FROM orders WHERE user_id = :user_id AND delivery_address <> '' ORDER BY created_at DESC LIMIT 1");
    $addressStmt->execute(['user_id' => (int) $user['id']]);
    $deliveryAddress = (string) ($addressStmt->fetchColumn() ?: '');
    $items = cart_get_items($pdo);
    $itemsAvailable = $items !== [] && count(array_filter($items, static fn ($item) => (bool) $item['can_checkout'])) === count($items);
    foreach ($items as $item) {
        $subtotal += (float) $item['price'] * (int) $item['quantity'];
    }
    $subtotalCents = (int) round($subtotal * 100);
} catch (Throwable $exception) {
    error_log('[FoodieAI checkout load] ' . $exception->getMessage());
    $databaseError = APP_DEBUG ? $exception->getMessage() : 'Không thể tải thông tin đặt hàng. Vui lòng thử lại.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $databaseError === '') {
    if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
        $errors[] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $customerName = trim((string) ($_POST['customer_name'] ?? $customerName));
        $customerPhone = trim((string) ($_POST['customer_phone'] ?? $customerPhone));
        $deliveryAddress = trim((string) ($_POST['delivery_address'] ?? $deliveryAddress));
        $notes = trim((string) ($_POST['notes'] ?? $notes));
        $paymentMethod = (string) ($_POST['payment_method'] ?? 'cod');
        $checkoutAction = (string) ($_POST['checkout_action'] ?? 'place_order');
        $couponInput = discount_normalize_code((string) ($_POST['coupon_code'] ?? $couponInput));

        if ($checkoutAction === 'apply_coupon') {
            if (!$itemsAvailable) {
                $couponFeedback = ['type' => 'warning', 'message' => 'Vui lòng kiểm tra giỏ hàng trước khi áp dụng mã.'];
            } elseif ($couponInput === '') {
                $couponFeedback = ['type' => 'warning', 'message' => 'Bạn chưa nhập mã giảm giá.'];
            } else {
                try {
                    $quote = discount_quote($pdo, $couponInput, $subtotalCents);
                    if ($quote['valid']) {
                        $_SESSION['checkout_coupon_code'] = $quote['code'];
                        $couponFeedback = ['type' => 'success', 'message' => 'Đã áp dụng mã ' . $quote['code'] . '. Bạn được giảm ' . format_vnd($quote['discount_cents'] / 100) . '.'];
                    } else {
                        $couponFeedback = ['type' => 'danger', 'message' => $quote['message']];
                    }
                } catch (Throwable $exception) {
                    error_log('[FoodieAI apply coupon] ' . $exception->getMessage());
                    $couponFeedback = ['type' => 'danger', 'message' => APP_DEBUG ? $exception->getMessage() : 'Chưa thể kiểm tra mã giảm giá. Hãy chạy file database/add_discount_codes.sql rồi thử lại.'];
                }
            }
        } elseif ($checkoutAction === 'remove_coupon') {
            unset($_SESSION['checkout_coupon_code']);
            $couponInput = '';
            $couponFeedback = ['type' => 'info', 'message' => 'Đã gỡ mã giảm giá khỏi đơn hàng.'];
        } elseif ($checkoutAction === 'place_order') {
            if ($customerName === '' || text_length($customerName) > 120) {
                $errors[] = 'Vui lòng nhập họ tên người nhận (tối đa 120 ký tự).';
            }
            if (!preg_match('/^[0-9+().\s-]{9,20}$/', $customerPhone)) {
                $errors[] = 'Số điện thoại nhận hàng chưa hợp lệ.';
            }
            if ($deliveryAddress === '' || text_length($deliveryAddress) > 500) {
                $errors[] = 'Vui lòng nhập địa chỉ giao hàng (tối đa 500 ký tự).';
            }
            if (text_length($notes) > 2000) {
                $errors[] = 'Ghi chú không được vượt quá 2.000 ký tự.';
            }
            if (!in_array($paymentMethod, ['cod', 'qr_demo'], true)) {
                $errors[] = 'Phương thức thanh toán không hợp lệ.';
            }

            if ($errors === []) {
                try {
                    $pdo->beginTransaction();
                    $cartStmt = $pdo->prepare(<<<'SQL'
                        SELECT
                            ci.food_id,
                            ci.quantity,
                            f.name,
                            f.price,
                            f.stock,
                            f.status AS food_status,
                            c.status AS category_status
                        FROM cart_items ci
                        INNER JOIN foods f ON f.id = ci.food_id
                        INNER JOIN categories c ON c.id = f.category_id
                        WHERE ci.user_id = :user_id
                        ORDER BY ci.id ASC
                        FOR UPDATE
                    SQL);
                    $cartStmt->execute(['user_id' => (int) $user['id']]);
                    $lockedItems = $cartStmt->fetchAll();

                    if ($lockedItems === []) {
                        throw new RuntimeException('Giỏ hàng đang trống. Vui lòng thêm món trước khi đặt hàng.');
                    }

                    $totalCents = 0;
                    foreach ($lockedItems as $item) {
                        if ($item['food_status'] !== 'available' || $item['category_status'] !== 'active') {
                            throw new RuntimeException('Một món trong giỏ đã tạm ngưng. Vui lòng quay lại giỏ hàng để cập nhật.');
                        }
                        if ((int) $item['quantity'] < 1 || (int) $item['quantity'] > (int) $item['stock']) {
                            throw new RuntimeException('Tồn kho của món "' . $item['name'] . '" không đủ. Vui lòng cập nhật giỏ hàng.');
                        }
                        $priceCents = (int) round((float) $item['price'] * 100);
                        $totalCents += $priceCents * (int) $item['quantity'];
                    }

                    if ($totalCents <= 0) {
                        throw new RuntimeException('Tổng giá trị đơn hàng không hợp lệ.');
                    }

                    $orderCouponCode = '';
                    $couponId = 0;
                    $orderDiscountCents = 0;
                    $storedCouponCode = discount_normalize_code((string) ($_SESSION['checkout_coupon_code'] ?? ''));
                    $sessionCouponCode = $couponInput !== '' ? $couponInput : $storedCouponCode;
                    if ($sessionCouponCode !== '') {
                        $lockedQuote = discount_quote($pdo, $sessionCouponCode, $totalCents, true);
                        if (!$lockedQuote['valid']) {
                            $couponErrorPrefix = ($couponInput !== '' && $couponInput !== $storedCouponCode)
                                ? 'Mã giảm giá "' . $sessionCouponCode . '" chưa thể áp dụng: '
                                : 'Mã giảm giá không còn sử dụng được: ';
                            throw new RuntimeException($couponErrorPrefix . $lockedQuote['message'] . ' Vui lòng kiểm tra lại hoặc xóa mã khỏi ô nhập.');
                        }
                        $orderCouponCode = $lockedQuote['code'];
                        $couponId = (int) $lockedQuote['coupon']['id'];
                        $orderDiscountCents = (int) $lockedQuote['discount_cents'];
                    }

                    $finalTotalCents = max(0, $totalCents - $orderDiscountCents);
                    $orderCode = 'FD' . date('YmdHis') . strtoupper(bin2hex(random_bytes(2)));
                    $subtotalAmount = number_format($totalCents / 100, 2, '.', '');
                    $discountAmount = number_format($orderDiscountCents / 100, 2, '.', '');
                    $totalAmount = number_format($finalTotalCents / 100, 2, '.', '');
                    $orderStmt = $pdo->prepare(<<<'SQL'
                        INSERT INTO orders
                            (order_code, user_id, customer_name, customer_phone, delivery_address, notes,
                             subtotal_amount, discount_amount, coupon_code, total_amount,
                             payment_method, payment_status, order_status)
                        VALUES
                            (:order_code, :user_id, :customer_name, :customer_phone, :delivery_address, :notes,
                             :subtotal_amount, :discount_amount, :coupon_code, :total_amount,
                             :payment_method, 'pending', 'pending')
                    SQL);
                    $orderStmt->execute([
                        'order_code' => $orderCode,
                        'user_id' => (int) $user['id'],
                        'customer_name' => $customerName,
                        'customer_phone' => $customerPhone,
                        'delivery_address' => $deliveryAddress,
                        'notes' => $notes !== '' ? $notes : null,
                        'subtotal_amount' => $subtotalAmount,
                        'discount_amount' => $discountAmount,
                        'coupon_code' => $orderCouponCode !== '' ? $orderCouponCode : null,
                        'total_amount' => $totalAmount,
                        'payment_method' => $paymentMethod,
                    ]);
                    $orderId = (int) $pdo->lastInsertId();

                    $itemStmt = $pdo->prepare(<<<'SQL'
                        INSERT INTO order_items (order_id, food_id, food_name, unit_price, quantity, subtotal)
                        VALUES (:order_id, :food_id, :food_name, :unit_price, :quantity, :subtotal)
                    SQL);
                    $stockStmt = $pdo->prepare(<<<'SQL'
                        UPDATE foods
                        SET stock = stock - :quantity
                        WHERE id = :food_id AND stock >= :required_quantity AND status = 'available'
                    SQL);

                    foreach ($lockedItems as $item) {
                        $quantity = (int) $item['quantity'];
                        $unitPrice = number_format((float) $item['price'], 2, '.', '');
                        $lineTotal = number_format(((int) round((float) $item['price'] * 100) * $quantity) / 100, 2, '.', '');

                        $stockStmt->execute([
                            'quantity' => $quantity,
                            'food_id' => (int) $item['food_id'],
                            'required_quantity' => $quantity,
                        ]);
                        if ($stockStmt->rowCount() !== 1) {
                            throw new RuntimeException('Tồn kho vừa thay đổi. Vui lòng kiểm tra giỏ hàng và thử lại.');
                        }

                        $itemStmt->execute([
                            'order_id' => $orderId,
                            'food_id' => (int) $item['food_id'],
                            'food_name' => (string) $item['name'],
                            'unit_price' => $unitPrice,
                            'quantity' => $quantity,
                            'subtotal' => $lineTotal,
                        ]);
                    }

                    if ($couponId > 0) {
                        $useCoupon = $pdo->prepare('UPDATE discount_codes SET used_count = used_count + 1 WHERE id = :id AND (usage_limit IS NULL OR used_count < usage_limit)');
                        $useCoupon->execute(['id' => $couponId]);
                        if ($useCoupon->rowCount() !== 1) {
                            throw new RuntimeException('Mã giảm giá vừa hết lượt sử dụng. Vui lòng gỡ mã và thử lại.');
                        }
                    }

                    $clearCart = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id');
                    $clearCart->execute(['user_id' => (int) $user['id']]);
                    $pdo->commit();
                    unset($_SESSION['checkout_coupon_code']);

                    $couponNotice = $orderCouponCode !== ''
                        ? ' Đã áp dụng mã ' . $orderCouponCode . ' (giảm ' . format_vnd($orderDiscountCents / 100) . ').'
                        : '';
                    set_flash('success', 'Đặt hàng thành công! Mã đơn hàng của bạn là ' . $orderCode . '.' . $couponNotice);
                    redirect('order-detail.php?id=' . $orderId . '&placed=1');
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[FoodieAI checkout] ' . $exception->getMessage());
                    $errors[] = APP_DEBUG || $exception instanceof RuntimeException
                        ? $exception->getMessage()
                        : 'Không thể tạo đơn hàng. Vui lòng thử lại.';
                    $items = cart_get_items($pdo);
                    $itemsAvailable = $items !== [] && count(array_filter($items, static fn ($item) => (bool) $item['can_checkout'])) === count($items);
                    $subtotal = 0.0;
                    foreach ($items as $item) {
                        $subtotal += (float) $item['price'] * (int) $item['quantity'];
                    }
                    $subtotalCents = (int) round($subtotal * 100);
                }
            }
        } else {
            $errors[] = 'Thao tác thanh toán không hợp lệ. Vui lòng thử lại.';
        }
    }
}

if ($items === [] && $databaseError === '') {
    set_flash('warning', 'Giỏ hàng đang trống. Hãy chọn món trước khi thanh toán.');
    redirect('cart.php');
}

$subtotalCents = (int) round($subtotal * 100);
$appliedCouponCode = discount_normalize_code((string) ($_SESSION['checkout_coupon_code'] ?? ''));
if ($appliedCouponCode !== '' && $databaseError === '') {
    try {
        $currentQuote = discount_quote($pdo, $appliedCouponCode, $subtotalCents);
        if ($currentQuote['valid']) {
            $discountCents = (int) $currentQuote['discount_cents'];
            if ($couponFeedback === null) {
                $couponFeedback = ['type' => 'success', 'message' => 'Mã ' . $appliedCouponCode . ' đang được áp dụng cho đơn hàng.'];
            }
        } else {
            unset($_SESSION['checkout_coupon_code']);
            $appliedCouponCode = '';
            $discountCents = 0;
            if ($couponFeedback === null) {
                $couponFeedback = ['type' => 'warning', 'message' => $currentQuote['message'] . ' Mã đã được gỡ khỏi đơn hàng.'];
            }
        }
    } catch (Throwable $exception) {
        error_log('[FoodieAI checkout coupon refresh] ' . $exception->getMessage());
        if ($couponFeedback === null) {
            $couponFeedback = ['type' => 'warning', 'message' => 'Không thể kiểm tra mã giảm giá. Hãy chạy file database/add_discount_codes.sql trong phpMyAdmin.'];
        }
        $discountCents = 0;
    }
}
if ($couponInput === '' && $appliedCouponCode !== '') {
    $couponInput = $appliedCouponCode;
}
$finalTotalCents = max(0, $subtotalCents - $discountCents);
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff8f2"><title>Đặt hàng | FoodieAI</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head><body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="account-page"><div class="container site-container">
    <div class="page-intro-row"><div><span class="section-eyebrow">SECURE CHECKOUT</span><h1>Hoàn tất <span>đặt hàng</span></h1><p>Điền thông tin nhận hàng và xác nhận các món bạn đã chọn.</p></div><a href="<?= e(url('cart.php')) ?>" class="btn btn-soft"><i class="bi bi-arrow-left me-2"></i>Quay lại giỏ hàng</a></div>
    <?php if ($databaseError !== ''): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><span><?= e($databaseError) ?></span></div><?php endif; ?>
    <?php if ($errors !== []): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><div><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div></div><?php endif; ?>
    <?php if ($couponFeedback !== null): ?><div class="form-alert form-alert-<?= e($couponFeedback['type']) ?>"><i class="bi bi-ticket-perforated"></i><span><?= e($couponFeedback['message']) ?></span></div><?php endif; ?>
    <?php if ($items !== [] && !$itemsAvailable): ?><div class="form-alert form-alert-warning"><i class="bi bi-exclamation-triangle"></i><span>Có món trong giỏ không đủ tồn kho hoặc đã tạm ngưng. Vui lòng <a href="<?= e(url('cart.php')) ?>">quay lại giỏ hàng</a> để điều chỉnh trước khi đặt.</span></div><?php endif; ?>
    <form method="post" action="<?= e(url('checkout.php')) ?>" class="checkout-layout" novalidate>
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <section class="checkout-form-panel">
            <div class="checkout-section-heading"><span>01</span><div><h2>Thông tin nhận hàng</h2><p>Đơn hàng sẽ được giao đến địa chỉ bạn cung cấp.</p></div></div>
            <div class="checkout-fields-grid">
                <label class="form-field"><span>Họ tên người nhận <b>*</b></span><input class="form-control" type="text" name="customer_name" value="<?= e($customerName) ?>" maxlength="120" required></label>
                <label class="form-field"><span>Số điện thoại <b>*</b></span><input class="form-control" type="tel" name="customer_phone" value="<?= e($customerPhone) ?>" maxlength="20" placeholder="09xxxxxxxx" required></label>
                <label class="form-field field-span-2"><span>Địa chỉ giao hàng <b>*</b></span><textarea class="form-control" name="delivery_address" rows="3" maxlength="500" placeholder="Số nhà, đường, phường/xã, quận/huyện, thành phố" required><?= e($deliveryAddress) ?></textarea></label>
                <label class="form-field field-span-2"><span>Ghi chú cho cửa hàng <small>(không bắt buộc)</small></span><textarea class="form-control" name="notes" rows="2" maxlength="2000" placeholder="Ví dụ: ít cay, không hành, gọi trước khi giao..."><?= e($notes) ?></textarea></label>
            </div>
            <div class="checkout-section-heading checkout-payment-heading"><span>02</span><div><h2>Phương thức thanh toán</h2><p>Chọn cách thanh toán phù hợp với bạn.</p></div></div>
            <div class="payment-method-list">
                <label class="payment-method-card <?= $paymentMethod === 'cod' ? 'selected' : '' ?>"><input type="radio" name="payment_method" value="cod" <?= $paymentMethod === 'cod' ? 'checked' : '' ?>><span class="payment-method-icon"><i class="bi bi-cash-coin"></i></span><span class="payment-method-copy"><strong>Thanh toán khi nhận hàng (COD)</strong><small>Thanh toán trực tiếp khi nhận món.</small></span><i class="bi bi-check-circle-fill payment-check"></i></label>
                <label class="payment-method-card <?= $paymentMethod === 'qr_demo' ? 'selected' : '' ?>"><input type="radio" name="payment_method" value="qr_demo" <?= $paymentMethod === 'qr_demo' ? 'checked' : '' ?>><span class="payment-method-icon payment-qr-icon"><i class="bi bi-qr-code"></i></span><span class="payment-method-copy"><strong>QR thanh toán minh họa</strong><small>Chỉ mô phỏng giao diện, chưa kết nối ngân hàng.</small></span><i class="bi bi-check-circle-fill payment-check"></i></label>
            </div>
            <div class="checkout-trust-note"><i class="bi bi-shield-check"></i><span>Thông tin đơn hàng được ghi nhận trong hệ thống. Giá và tồn kho được kiểm tra lại ở phía máy chủ khi đặt hàng.</span></div>
        </section>
        <aside class="checkout-summary-panel">
            <span class="section-eyebrow">YOUR ORDER</span><h2>Đơn hàng của bạn</h2>
            <div class="checkout-mini-items">
                <?php foreach ($items as $item): ?>
                    <div class="checkout-mini-item"><img src="<?= e(food_image_src($item['image'])) ?>" alt="<?= e($item['name']) ?>" onerror="this.onerror=null;this.src='<?= e(url('assets/images/food-placeholder.svg')) ?>';"><div><strong><?= e($item['name']) ?></strong><small><?= (int) $item['quantity'] ?> × <?= e(format_vnd($item['price'])) ?></small></div><b><?= e(format_vnd((float) $item['price'] * (int) $item['quantity'])) ?></b></div>
                <?php endforeach; ?>
            </div>
            <div class="checkout-coupon-box">
                <div class="checkout-coupon-heading"><i class="bi bi-ticket-perforated"></i><div><strong>Mã giảm giá</strong><small>Nhập mã ưu đãi nếu bạn có.</small></div></div>
                <div class="checkout-coupon-controls">
                    <input class="form-control" type="text" name="coupon_code" value="<?= e($couponInput) ?>" maxlength="40" placeholder="Ví dụ: WELCOME10" autocomplete="off" aria-label="Mã giảm giá">
                    <button class="btn btn-coupon-apply" type="submit" name="checkout_action" value="apply_coupon" formnovalidate>Áp dụng</button>
                </div>
                <?php if ($appliedCouponCode !== ''): ?>
                    <div class="checkout-coupon-applied"><span><i class="bi bi-check-circle-fill"></i> Đang dùng mã <strong><?= e($appliedCouponCode) ?></strong></span><button type="submit" name="checkout_action" value="remove_coupon" formnovalidate>Gỡ mã</button></div>
                <?php endif; ?>
            </div>
            <div class="summary-line"><span>Tạm tính</span><strong><?= e(format_vnd($subtotalCents / 100)) ?></strong></div>
            <?php if ($appliedCouponCode !== '' && $discountCents > 0): ?><div class="summary-line summary-discount"><span>Giảm giá (<?= e($appliedCouponCode) ?>)</span><strong>−<?= e(format_vnd($discountCents / 100)) ?></strong></div><?php endif; ?>
            <div class="summary-line"><span>Phí giao hàng</span><strong class="summary-free">Miễn phí</strong></div>
            <div class="summary-total"><span>Tổng thanh toán</span><strong><?= e(format_vnd($finalTotalCents / 100)) ?></strong></div>
            <p class="summary-hint"><i class="bi bi-truck"></i> Miễn phí giao hàng cho mọi đơn đặt món tại FoodieAI.</p>
            <button class="btn btn-foodie btn-foodie-lg w-100" type="submit" name="checkout_action" value="place_order" <?= $databaseError !== '' || !$itemsAvailable ? 'disabled' : '' ?>>Xác nhận đặt hàng <i class="bi bi-check2-circle ms-2"></i></button>
            <p class="checkout-terms">Bằng việc đặt hàng, bạn xác nhận thông tin nhận hàng là chính xác.</p>
        </aside>
    </form>
</div></main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(url('assets/js/site.js')) ?>"></script><script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body></html>