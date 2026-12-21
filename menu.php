<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';

$activePage = 'menu';
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'min_price' => trim((string) ($_GET['min_price'] ?? '')),
    'max_price' => trim((string) ($_GET['max_price'] ?? '')),
    'sort' => trim((string) ($_GET['sort'] ?? 'recommended')),
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
    'per_page' => 9,
];

$databaseReady = false;
$databaseNotice = '';
$categories = [];
$result = ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 9, 'pages' => 1];
$selectedCategoryName = '';

try {
    $pdo = db();
    $databaseReady = true;
    $categories = catalog_categories($pdo);
    $result = catalog_foods($pdo, $filters);
    foreach ($categories as $category) {
        if ($category['slug'] === $filters['category']) {
            $selectedCategoryName = (string) $category['name'];
            break;
        }
    }
} catch (Throwable $exception) {
    $databaseReady = false;
    $databaseNotice = APP_DEBUG
        ? $exception->getMessage()
        : 'Không thể tải thực đơn. Vui lòng kiểm tra kết nối MySQL.';
}

$sortLabels = [
    'recommended' => 'Đề xuất phù hợp',
    'price_asc' => 'Giá: thấp đến cao',
    'price_desc' => 'Giá: cao đến thấp',
    'name_asc' => 'Tên món: A – Z',
    'newest' => 'Mới cập nhật',
];
if (!isset($sortLabels[$filters['sort']])) {
    $filters['sort'] = 'recommended';
}

$activeFilterCount = (int) ($filters['q'] !== '')
    + (int) ($filters['category'] !== '')
    + (int) ($filters['min_price'] !== '')
    + (int) ($filters['max_price'] !== '');

$paginationQuery = [
    'q' => $filters['q'],
    'category' => $filters['category'],
    'min_price' => $filters['min_price'],
    'max_price' => $filters['max_price'],
    'sort' => $filters['sort'],
];
$paginationQuery = array_filter($paginationQuery, static fn ($value) => $value !== '');

?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Khám phá thực đơn FoodieAI, tìm kiếm và lọc món ăn theo danh mục, giá và sở thích.">
    <meta name="theme-color" content="#fff8f2">
    <title>Thực đơn | FoodieAI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head>
<body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="menu-page">
    <section class="menu-page-hero">
        <div class="container site-container">
            <div class="breadcrumb-line"><a href="<?= e(url()) ?>">Trang chủ</a><i class="bi bi-chevron-right"></i><span>Thực đơn</span></div>
            <div class="menu-title-row"><div><span class="section-eyebrow">FOODIEAI MENU</span><h1>Khám phá <span>thực đơn</span></h1><p>Tìm món ngon hợp khẩu vị, phù hợp ngân sách và đúng tâm trạng của bạn.</p></div><div class="menu-title-art" aria-hidden="true">🍜<span>🥢</span></div></div>
        </div>
    </section>

    <section class="menu-content-section">
        <div class="container site-container">
            <?php if (!$databaseReady): ?>
                <div class="database-alert mb-4"><i class="bi bi-info-circle-fill"></i><div><strong>Chưa tải được thực đơn</strong><span><?= e($databaseNotice) ?></span></div><?php if (APP_ENV === 'local' && APP_DEBUG): ?><a href="<?= e(url('test_connection.php')) ?>">Kiểm tra</a><?php endif; ?></div>
            <?php endif; ?>

            <form class="menu-filter-panel" action="<?= e(url('menu.php')) ?>" method="get">
                <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
                <div class="filter-heading"><div><span class="filter-mini-label"><i class="bi bi-sliders"></i> TÙY CHỈNH THỰC ĐƠN</span><strong>Lọc món ăn</strong></div><span class="filter-count"><?= number_format($activeFilterCount) ?> bộ lọc</span></div>
                <div class="filter-controls">
                    <label class="filter-field"><span>Danh mục</span><select name="category" class="form-select"><option value="">Tất cả danh mục</option><?php foreach ($categories as $category): ?><option value="<?= e($category['slug']) ?>" <?= $filters['category'] === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
                    <label class="filter-field"><span>Giá từ (đ)</span><input type="number" min="0" step="1000" name="min_price" class="form-control" value="<?= e($filters['min_price']) ?>" placeholder="0"></label>
                    <label class="filter-field"><span>Đến giá (đ)</span><input type="number" min="0" step="1000" name="max_price" class="form-control" value="<?= e($filters['max_price']) ?>" placeholder="Không giới hạn"></label>
                    <label class="filter-field filter-sort"><span>Sắp xếp</span><select name="sort" class="form-select"><?php foreach ($sortLabels as $sortKey => $sortLabel): ?><option value="<?= e($sortKey) ?>" <?= $filters['sort'] === $sortKey ? 'selected' : '' ?>><?= e($sortLabel) ?></option><?php endforeach; ?></select></label>
                    <div class="filter-submit"><button class="btn btn-foodie" type="submit"><i class="bi bi-funnel me-1"></i> Áp dụng</button></div>
                </div>
                <?php if ($filters['q'] !== '' || $activeFilterCount > 0): ?>
                    <div class="active-filters"><span>Đang lọc:</span><?php if ($filters['q'] !== ''): ?><span class="filter-chip">Từ khóa: “<?= e($filters['q']) ?>”</span><?php endif; ?><?php if ($selectedCategoryName !== ''): ?><span class="filter-chip"><?= e($selectedCategoryName) ?></span><?php endif; ?><?php if ($filters['min_price'] !== ''): ?><span class="filter-chip">Từ <?= e(number_format((float) $filters['min_price'], 0, ',', '.')) ?>đ</span><?php endif; ?><?php if ($filters['max_price'] !== ''): ?><span class="filter-chip">Đến <?= e(number_format((float) $filters['max_price'], 0, ',', '.')) ?>đ</span><?php endif; ?><a href="<?= e(url('menu.php')) ?>">Xóa bộ lọc</a></div>
                <?php endif; ?>
            </form>

            <div class="menu-results-heading"><div><span class="section-eyebrow">CHỌN MÓN BẠN YÊU THÍCH</span><h2><?= $selectedCategoryName !== '' ? e($selectedCategoryName) : 'Tất cả món ngon' ?></h2><p>Hiển thị <strong><?= number_format((int) $result['total']) ?></strong> món phù hợp với lựa chọn của bạn.</p></div><div class="result-view-note"><i class="bi bi-grid-3x3-gap"></i> Danh sách món ăn</div></div>

            <?php if ($result['items'] !== []): ?>
                <div class="food-grid menu-food-grid">
                    <?php foreach ($result['items'] as $food): ?>
                        <?php require __DIR__ . '/includes/partials/food-card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($result['pages'] > 1): ?>
                    <nav class="pagination-wrap" aria-label="Phân trang thực đơn">
                        <a class="page-arrow <?= $result['page'] <= 1 ? 'disabled' : '' ?>" href="<?= e(url('menu.php?' . http_build_query($paginationQuery + ['page' => max(1, $result['page'] - 1)]))) ?>" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a>
                        <?php for ($pageNumber = 1; $pageNumber <= $result['pages']; $pageNumber++): ?>
                            <a class="page-number <?= $pageNumber === $result['page'] ? 'active' : '' ?>" href="<?= e(url('menu.php?' . http_build_query($paginationQuery + ['page' => $pageNumber]))) ?>" <?= $pageNumber === $result['page'] ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
                        <?php endfor; ?>
                        <a class="page-arrow <?= $result['page'] >= $result['pages'] ? 'disabled' : '' ?>" href="<?= e(url('menu.php?' . http_build_query($paginationQuery + ['page' => min($result['pages'], $result['page'] + 1)]))) ?>" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state menu-empty-state"><div class="empty-state-icon">🔎</div><h3>Chưa tìm thấy món phù hợp</h3><p>Thử đổi từ khóa, danh mục hoặc khoảng giá để khám phá thêm món ngon nhé.</p><a class="btn btn-foodie" href="<?= e(url('menu.php')) ?>">Xem tất cả món ăn</a></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
<script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body>
</html>
