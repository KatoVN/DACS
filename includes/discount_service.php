<?php
declare(strict_types=1);

/** Chuan hoa ma giam gia de so sanh va luu tru nhat quan. */
function discount_normalize_code(string $code): string
{
    return strtoupper(trim($code));
}

/**
 * Kiem tra ma giam gia va tinh so tien duoc giam theo don vi xu (1/100 VND).
 * Khi $forUpdate = true, ban ghi ma giam gia se duoc khoa trong transaction dat hang.
 */
function discount_quote(PDO $pdo, string $code, int $subtotalCents, bool $forUpdate = false): array
{
    $code = discount_normalize_code($code);
    if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
        return ['valid' => false, 'message' => 'Mã giảm giá không đúng định dạng.'];
    }

    $sql = 'SELECT * FROM discount_codes WHERE code = :code LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['code' => $code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'message' => 'Mã giảm giá không tồn tại.'];
    }
    if (($coupon['status'] ?? '') !== 'active') {
        return ['valid' => false, 'message' => 'Mã giảm giá hiện không hoạt động.'];
    }

    $now = new DateTimeImmutable('now');
    if (!empty($coupon['starts_at']) && new DateTimeImmutable((string) $coupon['starts_at']) > $now) {
        return ['valid' => false, 'message' => 'Mã giảm giá chưa đến thời gian sử dụng.'];
    }
    if (!empty($coupon['expires_at']) && new DateTimeImmutable((string) $coupon['expires_at']) < $now) {
        return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn.'];
    }

    $usageLimit = $coupon['usage_limit'] !== null ? (int) $coupon['usage_limit'] : null;
    if ($usageLimit !== null && (int) $coupon['used_count'] >= $usageLimit) {
        return ['valid' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng.'];
    }

    $minimumCents = (int) round((float) $coupon['min_order_amount'] * 100);
    if ($subtotalCents < $minimumCents) {
        return [
            'valid' => false,
            'message' => 'Đơn hàng cần đạt tối thiểu ' . format_vnd($coupon['min_order_amount']) . ' để dùng mã này.',
        ];
    }

    $value = (float) $coupon['discount_value'];
    if ($coupon['discount_type'] === 'percent') {
        $discountCents = (int) round($subtotalCents * $value / 100);
        if ($coupon['max_discount_amount'] !== null) {
            $maximumDiscountCents = (int) round((float) $coupon['max_discount_amount'] * 100);
            $discountCents = min($discountCents, $maximumDiscountCents);
        }
    } else {
        $discountCents = (int) round($value * 100);
    }

    $discountCents = max(0, min($subtotalCents, $discountCents));
    if ($discountCents <= 0) {
        return ['valid' => false, 'message' => 'Mã giảm giá không tạo ra khoản giảm hợp lệ.'];
    }

    return [
        'valid' => true,
        'message' => 'Áp dụng mã giảm giá thành công.',
        'coupon' => $coupon,
        'code' => $code,
        'discount_cents' => $discountCents,
    ];
}
