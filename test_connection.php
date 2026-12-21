<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$isLoopbackRequest = in_array($remoteAddress, ['127.0.0.1', '::1'], true);
$isAdminUser = function_exists('current_user') && ((current_user()['role'] ?? '') === 'admin');

if (APP_ENV !== 'local' || !$isLoopbackRequest || (!APP_DEBUG && !$isAdminUser)) {
    http_response_code(404);
    exit('Not Found');
}

$connectionOk = false;
$errorMessage = null;
$databaseName = null;
$serverVersion = null;
$tableCounts = [];
$expectedTables = [
    'users', 'categories', 'foods', 'cart_items', 'orders',
    'discount_codes', 'order_items', 'favorites', 'reviews', 'chat_sessions', 'chat_messages',
];

try {
    $pdo = db();
    $connectionOk = true;
    $databaseName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $serverVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();

    $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($expectedTables as $tableName) {
        if (in_array($tableName, $existingTables, true)) {
            // Ten bang duoc lay tu danh sach co dinh o tren, khong tu dau vao nguoi dung.
            $tableCounts[$tableName] = (int) $pdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
        } else {
            $tableCounts[$tableName] = null;
        }
    }
} catch (Throwable $exception) {
    $errorMessage = APP_DEBUG
        ? $exception->getMessage()
        : 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình và nhật ký hệ thống.';
}

$allTablesExist = $connectionOk && !in_array(null, $tableCounts, true);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kiểm tra kết nối | FoodieAI</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>">
</head>
<body class="diagnostic-page">
    <main class="diagnostic-shell">
        <div class="brand-mark">F</div>
        <p class="eyebrow">FOODIEAI · GIAI ĐOẠN 2</p>
        <h1>Kiểm tra nền tảng hệ thống</h1>
        <p class="intro">Trang kiểm tra kết nối PHP – PDO – MySQL và dữ liệu khởi tạo.</p>

        <section class="status-card">
            <div class="status-heading">
                <div>
                    <span class="muted-label">KẾT NỐI DATABASE</span>
                    <h2><?= $connectionOk ? 'Đã kết nối' : 'Chưa kết nối được' ?></h2>
                </div>
                <span class="status-pill <?= $connectionOk ? 'success' : 'danger' ?>">
                    <?= $connectionOk ? 'CONNECTED' : 'FAILED' ?>
                </span>
            </div>

            <?php if ($connectionOk): ?>
                <dl class="info-grid">
                    <div><dt>Database</dt><dd><?= e($databaseName) ?></dd></div>
                    <div><dt>MySQL / MariaDB</dt><dd><?= e($serverVersion) ?></dd></div>
                    <div><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd></div>
                    <div><dt>Timezone</dt><dd><?= e(APP_TIMEZONE) ?></dd></div>
                </dl>
            <?php else: ?>
                <div class="error-box">
                    <strong>Chi tiết lỗi</strong>
                    <p><?= e($errorMessage) ?></p>
                    <p class="small-help">Hãy kiểm tra Apache/MySQL trong XAMPP, file .env và extension pdo_mysql.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="status-card">
            <div class="status-heading">
                <div>
                    <span class="muted-label">CẤU TRÚC DỮ LIỆU</span>
                    <h2>11 bảng theo ERD (có mã giảm giá)</h2>
                </div>
                <?php if ($connectionOk): ?>
                    <span class="status-pill <?= $allTablesExist ? 'success' : 'warning' ?>">
                        <?= $allTablesExist ? 'READY' : 'INCOMPLETE' ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="table-list">
                <?php foreach ($tableCounts as $tableName => $count): ?>
                    <div class="table-row">
                        <span><?= e($tableName) ?></span>
                        <?php if ($count === null): ?>
                            <span class="table-missing">Chưa có bảng</span>
                        <?php else: ?>
                            <strong><?= number_format($count) ?> dòng</strong>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($connectionOk && $allTablesExist): ?>
            <div class="notice success-notice">Cấu trúc 11 bảng đã được tìm thấy. Nếu số dòng bằng 0, hãy import thêm file <code>database/seed.sql</code>.</div>
        <?php elseif ($connectionOk): ?>
            <div class="notice warning-notice">Database kết nối được nhưng còn thiếu bảng. Nếu bạn đang nâng cấp từ bản cũ, hãy chạy <code>database/add_discount_codes.sql</code>; nếu cài mới, hãy import <code>database/foodieai.sql</code>.</div>
        <?php endif; ?>

        <a class="back-link" href="<?= e(url()) ?>">← Quay lại trang FoodieAI</a>
        <p class="footer-note">Trang chẩn đoán chỉ dùng trong môi trường phát triển local.</p>
    </main>
</body>
</html>
