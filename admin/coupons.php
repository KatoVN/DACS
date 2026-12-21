<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';
require_once dirname(__DIR__) . '/includes/discount_service.php';

$pdo = db();
$error = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$form = [
    'id' => 0,
    'code' => '',
    'description' => '',
    'discount_type' => 'percent',
    'discount_value' => '10',
    'min_order_amount' => '50000',
    'max_discount_amount' => '30000',
    'usage_limit' => '100',
    'starts_at' => '',
    'expires_at' => '',
    'status' => 'active',
];

$toLocalDateTime = static function (?string $value): string {
    if ($value === null || $value === '') {
        return '';
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? '' : date('Y-m-d\TH:i', $timestamp);
};

$parseLocalDateTime = static function (string $value, string $label): ?string {
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if ($date === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
        throw new RuntimeException($label . ' không hợp lệ.');
    }
    return $date->format('Y-m-d H:i:s');
};

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM discount_codes WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $found = $stmt->fetch();
    if ($found) {
        $form = array_merge($form, $found);
        $form['starts_at'] = $toLocalDateTime($found['starts_at'] ?? null);
        $form['expires_at'] = $toLocalDateTime($found['expires_at'] ?? null);
    } else {
        set_flash('warning', 'Không tìm thấy mã giảm giá.');
        redirect('admin/coupons.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;

    try {
        if ($action === 'save') {
            $code = discount_normalize_code((string) ($_POST['code'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $discountType = (string) ($_POST['discount_type'] ?? 'percent');
            $discountValue = filter_var($_POST['discount_value'] ?? null, FILTER_VALIDATE_FLOAT);
            $minimumOrder = filter_var($_POST['min_order_amount'] ?? null, FILTER_VALIDATE_FLOAT);
            $maximumDiscountRaw = trim((string) ($_POST['max_discount_amount'] ?? ''));
            $usageLimitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'active');

            if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
                throw new RuntimeException('Mã chỉ gồm 3–40 ký tự chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.');
            }
            if (text_length($description) > 255) {
                throw new RuntimeException('Mô tả không được vượt quá 255 ký tự.');
            }
            if (!in_array($discountType, ['percent', 'fixed'], true)) {
                throw new RuntimeException('Loại giảm giá không hợp lệ.');
            }
            if ($discountValue === false || $discountValue <= 0 || ($discountType === 'percent' && $discountValue > 100)) {
                throw new RuntimeException($discountType === 'percent' ? 'Phần trăm giảm phải lớn hơn 0 và không quá 100.' : 'Số tiền giảm phải lớn hơn 0.');
            }
            if ($minimumOrder === false || $minimumOrder < 0) {
                throw new RuntimeException('Giá trị đơn hàng tối thiểu không hợp lệ.');
            }

            $maximumDiscount = null;
            if ($maximumDiscountRaw !== '') {
                $maximumDiscount = filter_var($maximumDiscountRaw, FILTER_VALIDATE_FLOAT);
                if ($maximumDiscount === false || $maximumDiscount <= 0) {
                    throw new RuntimeException('Mức giảm tối đa phải là số lớn hơn 0.');
                }
            }
            if ($discountType === 'fixed') {
                $maximumDiscount = null;
            }

            $usageLimit = null;
            if ($usageLimitRaw !== '') {
                $usageLimit = filter_var($usageLimitRaw, FILTER_VALIDATE_INT);
                if ($usageLimit === false || $usageLimit < 1) {
                    throw new RuntimeException('Số lượt sử dụng phải là số nguyên lớn hơn 0 hoặc để trống nếu không giới hạn.');
                }
            }

            $startsAt = $parseLocalDateTime((string) ($_POST['starts_at'] ?? ''), 'Thời gian bắt đầu');
            $expiresAt = $parseLocalDateTime((string) ($_POST['expires_at'] ?? ''), 'Thời gian kết thúc');
            if ($startsAt !== null && $expiresAt !== null && $expiresAt <= $startsAt) {
                throw new RuntimeException('Thời gian kết thúc phải sau thời gian bắt đầu.');
            }
            if (!in_array($status, ['active', 'inactive'], true)) {
                throw new RuntimeException('Trạng thái mã giảm giá không hợp lệ.');
            }

            $params = [
                'code' => $code,
                'description' => $description !== '' ? $description : null,
                'discount_type' => $discountType,
                'discount_value' => number_format((float) $discountValue, 2, '.', ''),
                'min_order_amount' => number_format((float) $minimumOrder, 2, '.', ''),
                'max_discount_amount' => $maximumDiscount !== null ? number_format((float) $maximumDiscount, 2, '.', '') : null,
                'usage_limit' => $usageLimit,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'status' => $status,
            ];

            if ($id > 0) {
                $currentCouponStmt = $pdo->prepare('SELECT code, used_count FROM discount_codes WHERE id = :id LIMIT 1');
                $currentCouponStmt->execute(['id' => $id]);
                $currentCoupon = $currentCouponStmt->fetch();
                if (!$currentCoupon) {
                    throw new RuntimeException('Không tìm thấy mã giảm giá cần cập nhật.');
                }
                if ((int) $currentCoupon['used_count'] > 0 && (string) $currentCoupon['code'] !== $code) {
                    throw new RuntimeException('Không thể đổi mã sau khi mã đã được sử dụng trong đơn hàng.');
                }
                if ($usageLimit !== null && $usageLimit < (int) $currentCoupon['used_count']) {
                    throw new RuntimeException('Giới hạn lượt dùng không thể thấp hơn số lượt đã sử dụng.');
                }
                $params['id'] = $id;
                $update = $pdo->prepare(<<<'SQL'
                    UPDATE discount_codes
                    SET code = :code,
                        description = :description,
                        discount_type = :discount_type,
                        discount_value = :discount_value,
                        min_order_amount = :min_order_amount,
                        max_discount_amount = :max_discount_amount,
                        usage_limit = :usage_limit,
                        starts_at = :starts_at,
                        expires_at = :expires_at,
                        status = :status
                    WHERE id = :id
                SQL);
                $update->execute($params);
                set_flash('success', 'Đã cập nhật mã giảm giá.');
            } else {
                $insert = $pdo->prepare(<<<'SQL'
                    INSERT INTO discount_codes
                        (code, description, discount_type, discount_value, min_order_amount,
                         max_discount_amount, usage_limit, starts_at, expires_at, status)
                    VALUES
                        (:code, :description, :discount_type, :discount_value, :min_order_amount,
                         :max_discount_amount, :usage_limit, :starts_at, :expires_at, :status)
                SQL);
                $insert->execute($params);
                set_flash('success', 'Đã tạo mã giảm giá mới.');
            }
            redirect('admin/coupons.php');
        }

        if ($action === 'toggle' && $id > 0) {
            $toggle = $pdo->prepare("UPDATE discount_codes SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = :id");
            $toggle->execute(['id' => $id]);
            set_flash('success', 'Đã cập nhật trạng thái mã giảm giá.');
            redirect('admin/coupons.php');
        }

        if ($action === 'delete' && $id > 0) {
            $lookup = $pdo->prepare('SELECT code FROM discount_codes WHERE id = :id LIMIT 1');
            $lookup->execute(['id' => $id]);
            $codeToDelete = (string) ($lookup->fetchColumn() ?: '');
            if ($codeToDelete === '') {
                throw new RuntimeException('Không tìm thấy mã giảm giá cần xóa.');
            }
            $used = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE coupon_code = :code');
            $used->execute(['code' => $codeToDelete]);
            if ((int) $used->fetchColumn() > 0) {
                $deactivate = $pdo->prepare("UPDATE discount_codes SET status = 'inactive' WHERE id = :id");
                $deactivate->execute(['id' => $id]);
                set_flash('warning', 'Mã đã xuất hiện trong đơn hàng nên được ngừng hoạt động thay vì xóa để giữ lịch sử.');
            } else {
                $delete = $pdo->prepare('DELETE FROM discount_codes WHERE id = :id');
                $delete->execute(['id' => $id]);
                set_flash('success', 'Đã xóa mã giảm giá.');
            }
            redirect('admin/coupons.php');
        }

        throw new RuntimeException('Thao tác không hợp lệ.');
    } catch (Throwable $exception) {
        error_log('[FoodieAI admin coupons] ' . $exception->getMessage());
        $error = (APP_DEBUG || $exception instanceof RuntimeException)
    ? (string) $exception->getMessage()
    : 'Không thể xử lý mã giảm giá. Vui lòng thử lại sau.';
        if ($action === 'save') {
            $form = [
                'id' => $id,
                'code' => $_POST['code'] ?? '',
                'description' => $_POST['description'] ?? '',
                'discount_type' => $_POST['discount_type'] ?? 'percent',
                'discount_value' => $_POST['discount_value'] ?? '',
                'min_order_amount' => $_POST['min_order_amount'] ?? '0',
                'max_discount_amount' => $_POST['max_discount_amount'] ?? '',
                'usage_limit' => $_POST['usage_limit'] ?? '',
                'starts_at' => $_POST['starts_at'] ?? '',
                'expires_at' => $_POST['expires_at'] ?? '',
                'status' => $_POST['status'] ?? 'active',
            ];
        }
    }
}

$stats = $pdo->query("SELECT COUNT(*) AS total, SUM(status = 'active') AS active_count, COALESCE(SUM(used_count), 0) AS used_count FROM discount_codes")->fetch();
$coupons = $pdo->query(<<<'SQL'
    SELECT c.*,
        (SELECT COUNT(*) FROM orders o WHERE o.coupon_code = c.code) AS order_count
    FROM discount_codes c
    ORDER BY c.created_at DESC, c.id DESC
SQL)->fetchAll();

$pageTitle = 'Mã giảm giá';
$activeMenu = 'coupons';
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div><div class="admin-eyebrow">PROMOTION MANAGEMENT</div><h1>Quản lý mã giảm giá</h1><p>Tạo ưu đãi để khách hàng nhập mã khi thanh toán đơn hàng.</p></div>
    <div class="admin-actions"><a class="admin-btn admin-btn-primary" href="<?= e(url('admin/coupons.php?action=create')) ?>"><i class="bi bi-plus-lg"></i> Tạo mã giảm giá</a></div>
</div>
<div class="admin-grid admin-stats-grid coupon-stats-grid">
    <div class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-orange"><i class="bi bi-ticket-perforated"></i></span><span class="stat-soft">Tất cả</span></div><div class="admin-stat-label">Tổng mã giảm giá</div><div class="admin-stat-value"><?= number_format((int) ($stats['total'] ?? 0)) ?></div><div class="admin-stat-note">Mã đã tạo trong hệ thống</div></div>
    <div class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-green"><i class="bi bi-check-circle"></i></span><span class="stat-soft">Đang dùng</span></div><div class="admin-stat-label">Mã đang hoạt động</div><div class="admin-stat-value"><?= number_format((int) ($stats['active_count'] ?? 0)) ?></div><div class="admin-stat-note">Có thể áp dụng nếu đủ điều kiện</div></div>
    <div class="admin-stat-card"><div class="admin-stat-top"><span class="admin-stat-icon stat-purple"><i class="bi bi-cart-check"></i></span><span class="stat-soft">Lượt dùng</span></div><div class="admin-stat-label">Tổng lượt sử dụng</div><div class="admin-stat-value"><?= number_format((int) ($stats['used_count'] ?? 0)) ?></div><div class="admin-stat-note">Lượt sử dụng được ghi nhận</div></div>
</div>
<?php if ($error !== ''): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($error) ?></span></div><?php endif; ?>
<?php $showForm = (string) ($_GET['action'] ?? '') === 'create' || $editId > 0 || $error !== ''; if ($showForm): ?>
<section class="admin-panel mb-3">
    <div class="admin-panel-head"><div><h2><?= (int) $form['id'] > 0 ? 'Chỉnh sửa mã giảm giá' : 'Tạo mã giảm giá mới' ?></h2><p>Thiết lập mức ưu đãi, điều kiện đơn hàng và thời hạn sử dụng.</p></div><a class="admin-btn admin-btn-light admin-btn-sm" href="<?= e(url('admin/coupons.php')) ?>"><i class="bi bi-x-lg"></i> Đóng</a></div>
    <div class="admin-panel-body">
        <form method="post" action="<?= e(url('admin/coupons.php')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="admin-form-grid">
                <div class="admin-field"><label for="couponCode">Mã giảm giá *</label><input class="admin-input coupon-code-input" id="couponCode" name="code" required maxlength="40" value="<?= e($form['code']) ?>" placeholder="Ví dụ: WELCOME10" autocomplete="off"><span class="hint">Dùng chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.</span></div>
                <div class="admin-field"><label for="couponDescription">Mô tả</label><input class="admin-input" id="couponDescription" name="description" maxlength="255" value="<?= e($form['description']) ?>" placeholder="Ví dụ: Ưu đãi khách hàng mới"></div>
                <div class="admin-field"><label for="discountType">Hình thức giảm *</label><select class="admin-select" id="discountType" name="discount_type"><option value="percent" <?= $form['discount_type'] === 'percent' ? 'selected' : '' ?>>Theo phần trăm (%)</option><option value="fixed" <?= $form['discount_type'] === 'fixed' ? 'selected' : '' ?>>Theo số tiền (đ)</option></select></div>
                <div class="admin-field"><label for="discountValue">Giá trị giảm *</label><input class="admin-input" id="discountValue" type="number" name="discount_value" min="0.01" step="0.01" required value="<?= e($form['discount_value']) ?>"></div>
                <div class="admin-field"><label for="minOrderAmount">Đơn hàng tối thiểu (đ)</label><input class="admin-input" id="minOrderAmount" type="number" name="min_order_amount" min="0" step="1000" value="<?= e($form['min_order_amount']) ?>"></div>
                <div class="admin-field"><label for="maxDiscountAmount">Giảm tối đa (đ, tùy chọn)</label><input class="admin-input" id="maxDiscountAmount" type="number" name="max_discount_amount" min="1" step="1" value="<?= e($form['max_discount_amount']) ?>"><span class="hint">Chỉ áp dụng khi chọn giảm theo phần trăm.</span></div>
                <div class="admin-field"><label for="usageLimit">Giới hạn lượt sử dụng</label><input class="admin-input" id="usageLimit" type="number" name="usage_limit" min="1" step="1" value="<?= e($form['usage_limit']) ?>" placeholder="Để trống nếu không giới hạn"></div>
                <div class="admin-field"><label for="couponStatus">Trạng thái</label><select class="admin-select" id="couponStatus" name="status"><option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Đang hoạt động</option><option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option></select></div>
                <div class="admin-field"><label for="startsAt">Bắt đầu từ</label><input class="admin-input" id="startsAt" type="datetime-local" name="starts_at" value="<?= e($form['starts_at']) ?>"></div>
                <div class="admin-field"><label for="expiresAt">Kết thúc lúc</label><input class="admin-input" id="expiresAt" type="datetime-local" name="expires_at" value="<?= e($form['expires_at']) ?>"></div>
            </div>
            <div class="admin-actions mt-4"><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu mã giảm giá</button><a class="admin-btn admin-btn-light" href="<?= e(url('admin/coupons.php')) ?>">Hủy</a></div>
        </form>
    </div>
</section>
<?php endif; ?>
<section class="admin-panel">
    <div class="admin-panel-head"><div><h2>Danh sách mã giảm giá</h2><p>Khách hàng chỉ dùng được mã đang hoạt động, còn hạn và đủ giá trị đơn hàng tối thiểu.</p></div></div>
    <div class="admin-table-wrap"><table class="admin-table coupon-table"><thead><tr><th>Mã ưu đãi</th><th>Mức giảm</th><th>Điều kiện</th><th>Lượt dùng</th><th>Thời hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
    <?php if ($coupons === []): ?><tr><td colspan="7"><div class="admin-empty"><i class="bi bi-ticket-perforated"></i><strong>Chưa có mã giảm giá</strong><p>Tạo mã đầu tiên để khách hàng sử dụng khi thanh toán.</p></div></td></tr><?php endif; ?>
    <?php foreach ($coupons as $coupon): ?>
        <tr>
            <td><strong class="coupon-code-label"><?= e($coupon['code']) ?></strong><?php if (!empty($coupon['description'])): ?><div class="table-muted"><?= e($coupon['description']) ?></div><?php endif; ?></td>
            <td><strong><?= $coupon['discount_type'] === 'percent' ? e(rtrim(rtrim(number_format((float) $coupon['discount_value'], 2, '.', ''), '0'), '.') . '%') : e(format_vnd($coupon['discount_value'])) ?></strong><?php if ($coupon['discount_type'] === 'percent' && $coupon['max_discount_amount'] !== null): ?><div class="table-muted">Tối đa <?= e(format_vnd($coupon['max_discount_amount'])) ?></div><?php endif; ?></td>
            <td><span>Từ <?= e(format_vnd($coupon['min_order_amount'])) ?></span></td>
            <td><strong><?= number_format((int) $coupon['used_count']) ?></strong><span class="table-muted"> / <?= $coupon['usage_limit'] === null ? '∞' : number_format((int) $coupon['usage_limit']) ?></span><div class="table-muted"><?= number_format((int) $coupon['order_count']) ?> đơn đã ghi nhận</div></td>
            <td><?php if ($coupon['starts_at'] || $coupon['expires_at']): ?><span><?= $coupon['starts_at'] ? e(date('d/m/Y H:i', strtotime((string) $coupon['starts_at']))) : 'Không giới hạn đầu' ?></span><div class="table-muted">đến <?= $coupon['expires_at'] ? e(date('d/m/Y H:i', strtotime((string) $coupon['expires_at']))) : 'không giới hạn' ?></div><?php else: ?>Không giới hạn<?php endif; ?></td>
            <td><span class="admin-badge badge-<?= $coupon['status'] === 'active' ? 'success' : 'muted' ?>"><?= $coupon['status'] === 'active' ? 'Đang hoạt động' : 'Tạm ngưng' ?></span></td>
            <td><div class="table-actions"><a class="icon-action" href="<?= e(url('admin/coupons.php?edit=' . (int) $coupon['id'])) ?>" title="Chỉnh sửa"><i class="bi bi-pencil"></i></a><form method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>"><button class="icon-action" type="submit" title="Bật/tắt mã"><i class="bi bi-power"></i></button></form><form method="post" data-confirm="Bạn chắc chắn muốn xóa hoặc ngừng mã này?"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>"><button class="icon-action danger" type="submit" title="Xóa"><i class="bi bi-trash3"></i></button></form></div></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <div class="admin-table-foot"><span><?= count($coupons) ?> mã giảm giá</span><span>Mã đã được dùng trong đơn hàng sẽ được ngừng hoạt động thay vì xóa.</span></div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
