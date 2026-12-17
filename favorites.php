<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';
require_login('favorites.php');
$user = current_user();
$favorites = [];
$databaseError = '';

try {
    $pdo = db();
    $stmt = $pdo->prepare(<<<'SQL'
        SELECT
            f.id, f.category_id, f.name, f.slug, f.description,
            f.price, f.image, f.stock, f.status,
            c.name AS category_name,
            c.slug AS category_slug,
            COALESCE(AVG(r.rating), 0) AS average_rating,
            COUNT(r.id) AS review_count
        FROM favorites fav
        INNER JOIN foods f ON f.id = fav.food_id
        INNER JOIN categories c ON c.id = f.category_id
        LEFT JOIN reviews r ON r.food_id = f.id AND r.status = 'visible'
        WHERE fav.user_id = :user_id AND f.status = 'available' AND c.status = 'active'
        GROUP BY f.id, c.name, c.slug
        ORDER BY fav.created_at DESC
    SQL);
    $stmt->execute(['user_id' => (int) $user['id']]);
    $favorites = $stmt->fetchAll();
} catch (Throwable $exception) {
    error_log('[FoodieAI favorites] ' . $exception->getMessage());
    $databaseError = APP_DEBUG ? $exception->getMessage() : 'Không thể tải danh sách yêu thích.';
}

$activePage = 'favorites';
$flash = get_flash();
?>
<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff8f2"><title>Món yêu thích | FoodieAI</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head><body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>
<main class="account-page"><div class="container site-container">
    <div class="page-intro-row"><div><span class="section-eyebrow">YOUR FAVORITES</span><h1>Món ăn <span>yêu thích</span></h1><p>Lưu lại những món ngon để bạn dễ dàng tìm lại lần sau.</p></div><a class="btn btn-foodie" href="<?= e(url('menu.php')) ?>"><i class="bi bi-search me-2"></i>Khám phá thêm</a></div>
    <?php if ($flash): ?><div class="form-alert form-alert-<?= e($flash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($flash['message']) ?></span></div><?php endif; ?>
    <?php if ($databaseError !== ''): ?><div class="form-alert form-alert-danger"><i class="bi bi-exclamation-circle"></i><span><?= e($databaseError) ?></span></div>
    <?php elseif ($favorites === []): ?><div class="empty-state account-empty-state"><div class="empty-state-icon">💛</div><h2>Chưa có món yêu thích</h2><p>Nhấn vào biểu tượng trái tim ở món ăn để lưu lại những lựa chọn của bạn.</p><a class="btn btn-foodie btn-foodie-lg" href="<?= e(url('menu.php')) ?>">Xem thực đơn</a></div>
    <?php else: ?><div class="food-grid menu-food-grid favorite-food-grid"><?php foreach ($favorites as $food): ?><?php require __DIR__ . '/includes/partials/food-card.php'; ?><?php endforeach; ?></div><?php endif; ?>
</div></main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(url('assets/js/site.js')) ?>"></script><script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body></html>
