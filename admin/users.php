<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $action = (string) ($_POST['action'] ?? '');
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    try {
        if ($action !== 'toggle_status' || !$userId || $userId < 1) {
            throw new RuntimeException('Thao tác tài khoản không hợp lệ.');
        }
        if ((int) $userId === (int) (current_user()['id'] ?? 0)) {
            throw new RuntimeException('Bạn không thể khóa tài khoản quản trị đang sử dụng.');
        }
        $stmt = $pdo->prepare('SELECT id, role, status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $userId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('Không tìm thấy tài khoản.');
        }
        if ($target['role'] !== 'customer') {
            throw new RuntimeException('Để bảo vệ quyền quản trị, trang này chỉ cho phép khóa hoặc mở khóa tài khoản khách hàng.');
        }
        $next = $target['status'] === 'active' ? 'locked' : 'active';
        $update = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id AND role = 'customer'");
        $update->execute(['status' => $next, 'id' => (int) $userId]);
        set_flash('success', $next === 'locked' ? 'Đã khóa tài khoản khách hàng.' : 'Đã mở khóa tài khoản khách hàng.');
    } catch (Throwable $exception) {
        error_log('[FoodieAI admin users] ' . $exception->getMessage());
        set_flash(
            'danger',
            (APP_DEBUG || $exception instanceof RuntimeException)
                ? $exception->getMessage()
                : 'Không thể cập nhật trạng thái tài khoản. Vui lòng thử lại sau.'
        );
    }

    $returnParams = [];
    $returnSearch = trim((string) ($_POST['q'] ?? $_GET['q'] ?? ''));
    $returnRole = (string) ($_POST['role'] ?? $_GET['role'] ?? '');
    $returnStatus = (string) ($_POST['status'] ?? $_GET['status'] ?? '');
    $returnPage = max(1, (int) ($_POST['page'] ?? $_GET['page'] ?? 1));
    if ($returnSearch !== '') {
        $returnParams['q'] = $returnSearch;
    }
    if (in_array($returnRole, ['customer', 'admin'], true)) {
        $returnParams['role'] = $returnRole;
    }
    if (in_array($returnStatus, ['active', 'locked'], true)) {
        $returnParams['status'] = $returnStatus;
    }
    if ($returnPage > 1) {
        $returnParams['page'] = $returnPage;
    }
    redirect('admin/users.php' . ($returnParams !== [] ? '?' . http_build_query($returnParams) : ''));
}

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$roleFilter = (string) ($_GET['role'] ?? '');
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(full_name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3)';
    $needle = '%' . $search . '%';
    $params['q1'] = $needle;
    $params['q2'] = $needle;
    $params['q3'] = $needle;
}
if (in_array($statusFilter, ['active', 'locked'], true)) {
    $where[] = 'status = :status';
    $params['status'] = $statusFilter;
}
if (in_array($roleFilter, ['customer', 'admin'], true)) {
    $where[] = 'role = :role';
    $params['role'] = $roleFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$count = $pdo->prepare("SELECT COUNT(*) FROM users {$whereSql}");
$count->execute($params);
$total = (int) $count->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$list = $pdo->prepare("SELECT id, full_name, email, phone, role, status, created_at FROM users {$whereSql} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}");
$list->execute($params);
$users = $list->fetchAll();

$pageTitle = 'Quản lý người dùng';
$activeMenu = 'users';
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading">
    <div>
        <div class="admin-eyebrow">CUSTOMER MANAGEMENT</div>
        <h1>Quản lý người dùng</h1>
        <p>Quản lý tài khoản khách hàng và kiểm soát trạng thái truy cập hệ thống.</p>
    </div>
    <div class="admin-actions">
        <span class="admin-badge badge-info"><i class="bi bi-shield-check"></i> <?= number_format((int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn()) ?> khách hàng</span>
    </div>
</div>
<div class="admin-callout mb-3"><i class="bi bi-shield-lock"></i><span>Thông tin mật khẩu không được hiển thị. Để bảo vệ hệ thống, quản trị viên không thể khóa hoặc chỉnh sửa tài khoản admin từ màn hình này.</span></div>
<section class="admin-panel">
    <form class="admin-filterbar" method="get">
        <div class="admin-search"><i class="bi bi-search"></i><input class="admin-input" name="q" value="<?= e($search) ?>" placeholder="Tên, email hoặc số điện thoại..."></div>
        <select class="admin-select" name="role">
            <option value="">Tất cả vai trò</option>
            <option value="customer" <?= $roleFilter === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
        </select>
        <select class="admin-select" name="status">
            <option value="">Tất cả trạng thái</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
            <option value="locked" <?= $statusFilter === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
        </select>
        <button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button>
        <a class="admin-btn admin-btn-light" href="<?= e(url('admin/users.php')) ?>">Đặt lại</a>
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Người dùng</th>
                    <th>Số điện thoại</th>
                    <th>Vai trò</th>
                    <th>Ngày tham gia</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr>
                        <td colspan="6">
                            <div class="admin-empty">
                                <i class="bi bi-people"></i>
                                <strong>Không tìm thấy tài khoản</strong>
                                <p>Thử thay đổi từ khóa hoặc bộ lọc.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <?php
                    $trimmedName = trim((string) $user['full_name']);
                    $initial = $trimmedName === ''
                        ? '?'
                        : (function_exists('mb_substr')
                            ? mb_substr($trimmedName, 0, 1, 'UTF-8')
                            : substr($trimmedName, 0, 1));
                    $initialUpper = function_exists('mb_strtoupper')
                        ? mb_strtoupper($initial, 'UTF-8')
                        : strtoupper($initial);
                    ?>
                    <tr>
                        <td>
                            <div class="table-user">
                                <span class="table-user-avatar"><?= e($initialUpper) ?></span>
                                <div>
                                    <strong><?= e($user['full_name']) ?></strong>
                                    <div class="table-muted"><?= e($user['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($user['phone'] ?: '—') ?></td>
                        <td><span class="admin-badge <?= $user['role'] === 'admin' ? 'badge-violet' : 'badge-info' ?>"><?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Khách hàng' ?></span></td>
                        <td><?= e(date('d/m/Y', strtotime((string) $user['created_at']))) ?></td>
                        <td><span class="admin-badge badge-<?= e(admin_status_class((string) $user['status'])) ?>"><?= e(admin_status_label((string) $user['status'])) ?></span></td>
                        <td>
                            <?php if ($user['role'] === 'customer'): ?>
                                <form method="post" data-confirm="<?= $user['status'] === 'active' ? 'Khóa tài khoản này? Người dùng sẽ không thể đăng nhập.' : 'Mở khóa tài khoản này?' ?>">
                                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="q" value="<?= e($search) ?>">
                                    <input type="hidden" name="role" value="<?= e($roleFilter) ?>">
                                    <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                                    <input type="hidden" name="page" value="<?= (int) $page ?>">
                                    <button class="admin-btn admin-btn-sm <?= $user['status'] === 'active' ? 'admin-btn-danger' : 'admin-btn-light' ?>" type="submit">
                                        <i class="bi <?= $user['status'] === 'active' ? 'bi-lock' : 'bi-unlock' ?>"></i><?= $user['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="table-muted">Bảo vệ tài khoản</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="admin-table-foot">
        <span>Hiển thị <?= $total ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $total) ?> trong <?= number_format($total) ?> tài khoản</span>
        <?php admin_pagination($page, $totalPages, url('admin/users.php?' . http_build_query(array_filter(['q' => $search, 'role' => $roleFilter, 'status' => $statusFilter], static fn ($value): bool => $value !== '')))); ?>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>