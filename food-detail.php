<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$food = null;
$reviews = [];
$relatedFoods = [];
$isFavorite = false;
$databaseNotice = '';
$databaseReady = false;

try {
    $pdo = db();
    $databaseReady = true;
    if ($slug !== '') {
        $food = catalog_food_by_slug($pdo, $slug);
    }
    if ($food !== null) {
        $reviews = catalog_reviews($pdo, (int) $food['id']);
        $relatedFoods = catalog_related_foods($pdo, (int) $food['category_id'], (int) $food['id']);
        if (is_logged_in()) {
            $favoriteStmt = $pdo->prepare('SELECT id FROM favorites WHERE user_id = :user_id AND food_id = :food_id LIMIT 1');
            $favoriteStmt->execute(['user_id' => (int) current_user()['id'], 'food_id' => (int) $food['id']]);
            $isFavorite = (bool) $favoriteStmt->fetchColumn();
        }
    }
} catch (Throwable $exception) {
    $databaseReady = false;
    $databaseNotice = APP_DEBUG
        ? $exception->getMessage()
        : 'Không thể tải dữ liệu món ăn. Vui lòng kiểm tra kết nối MySQL.';
}

if ($databaseReady && $food === null) {
    http_response_code(404);
}

$activePage = 'menu';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Thông tin chi tiết món ăn tại FoodieAI.">
    <meta name="theme-color" content="#fff8f2">
    <title><?= $food ? e($food['name']) . ' | FoodieAI' : 'Chi tiết món ăn | FoodieAI' ?></title>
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
<main class="detail-page">
    <div class="container site-container">
        <div class="breadcrumb-line detail-breadcrumb"><a href="<?= e(url()) ?>">Trang chủ</a><i class="bi bi-chevron-right"></i><a href="<?= e(url('menu.php')) ?>">Thực đơn</a><i class="bi bi-chevron-right"></i><span><?= $food ? e($food['name']) : 'Chi tiết món ăn' ?></span></div>

        <?php if (!$databaseReady): ?>
            <div class="database-alert"><i class="bi bi-info-circle-fill"></i><div><strong>Chưa tải được dữ liệu món ăn</strong><span><?= e($databaseNotice) ?></span></div><?php if (APP_ENV === 'local' && APP_DEBUG): ?><a href="<?= e(url('test_connection.php')) ?>">Kiểm tra</a><?php endif; ?></div>
        <?php elseif ($food === null): ?>
            <div class="empty-state detail-not-found"><div class="empty-state-icon">🍽️</div><h1>Không tìm thấy món ăn</h1><p>Món ăn có thể đã bị ẩn hoặc đường dẫn không còn tồn tại.</p><a class="btn btn-foodie" href="<?= e(url('menu.php')) ?>">Quay lại thực đơn</a></div>
        <?php else: ?>
            <section class="food-detail-layout">
                <div class="detail-image-column">
                    <div class="detail-main-image"><img src="<?= e(food_image_src($food['image'] ?? null)) ?>" alt="<?= e($food['name']) ?>" onerror="this.onerror=null;this.src='<?= e(url('assets/images/food-placeholder.svg')) ?>';"><span class="detail-image-tag"><i class="bi bi-patch-check-fill"></i> Món ngon từ thực đơn</span></div>
                    <div class="detail-image-caption"><i class="bi bi-camera"></i><span>Hình ảnh minh họa món ăn</span></div>
                </div>
                <div class="detail-info-column">
                    <a class="detail-category-link" href="<?= e(url('menu.php?category=' . rawurlencode((string) $food['category_slug']))) ?>"><i class="bi bi-grid"></i> <?= e($food['category_name']) ?></a>
                    <h1><?= e($food['name']) ?></h1>
                    <div class="detail-rating-row">
                        <?php if ((int) $food['review_count'] > 0): ?>
                            <span class="detail-stars"><i class="bi bi-star-fill"></i> <?= number_format((float) $food['average_rating'], 1) ?>/5</span>
                            <span><?= number_format((int) $food['review_count']) ?> đánh giá</span>
                        <?php else: ?>
                            <span class="detail-stars"><i class="bi bi-sparkle"></i> Món ăn đang chờ đánh giá đầu tiên</span>
                        <?php endif; ?>
                        <span class="detail-dot"></span><span><?= (int) $food['stock'] > 0 ? 'Đang phục vụ' : 'Tạm hết món' ?></span>
                    </div>
                    <div class="detail-price"><?= e(format_vnd($food['price'])) ?></div>
                    <p class="detail-description"><?= e($food['description'] ?: 'Một món ăn hấp dẫn trong thực đơn FoodieAI, được giới thiệu để bạn khám phá thêm lựa chọn phù hợp.') ?></p>

                    <div class="detail-highlights">
                        <div><span><i class="bi bi-bag-check"></i></span><p><strong>Thông tin rõ ràng</strong><small>Giá và mô tả được lấy từ thực đơn</small></p></div>
                        <div><span><i class="bi bi-stars"></i></span><p><strong>Khám phá cùng AI</strong><small>Gợi ý món theo sở thích ở giai đoạn tiếp theo</small></p></div>
                    </div>

                    <div class="detail-buy-panel">
                        <form action="<?= e(url('cart_action.php')) ?>" method="post" class="detail-add-cart-form">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="food_id" value="<?= (int) $food['id'] ?>">
                            <label for="detail-quantity">Số lượng</label>
                            <input id="detail-quantity" type="number" name="quantity" min="1" max="<?= max(1, min(99, (int) $food['stock'])) ?>" value="1" <?= (int) $food['stock'] <= 0 ? 'disabled' : '' ?>>
                            <button class="btn btn-foodie btn-foodie-lg" type="submit" <?= (int) $food['stock'] <= 0 ? 'disabled' : '' ?>><i class="bi bi-bag-plus me-2"></i> Thêm vào giỏ</button>
                        </form>
                        <?php if (is_logged_in()): ?>
                            <form action="<?= e(url('favorite_action.php')) ?>" method="post" class="detail-favorite-form">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="food_id" value="<?= (int) $food['id'] ?>"><input type="hidden" name="return_slug" value="<?= e($food['slug']) ?>">
                                <button class="btn btn-soft btn-foodie-lg" type="submit"><i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?> me-2"></i><?= $isFavorite ? 'Bỏ yêu thích' : 'Yêu thích' ?></button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-soft btn-foodie-lg detail-favorite-form" href="<?= e(url('login.php')) ?>"><i class="bi bi-heart me-2"></i> Đăng nhập để yêu thích</a>
                        <?php endif; ?>
                    </div>
                    <div class="detail-stage-note"><i class="bi bi-info-circle"></i> Bạn có thể thêm món vào giỏ ngay cả khi chưa đăng nhập; cần đăng nhập khi xác nhận đặt hàng.</div>
                </div>
            </section>

            <section class="review-section">
                <div class="section-heading section-heading-inline"><div><span class="section-eyebrow">CUSTOMER FEEDBACK</span><h2>Đánh giá từ <span>khách hàng</span></h2><p>Những chia sẻ đã được ghi nhận trong hệ thống.</p></div><div class="review-summary"><strong><?= number_format((float) $food['average_rating'], 1) ?></strong><span><i class="bi bi-star-fill"></i> / 5</span><small><?= number_format((int) $food['review_count']) ?> lượt đánh giá</small></div></div>
                <?php if ($reviews !== []): ?>
                    <div class="review-grid">
                        <?php foreach ($reviews as $review): ?>
                            <?php $reviewInitial = function_exists('mb_substr') ? mb_substr((string) $review['full_name'], 0, 1, 'UTF-8') : substr((string) $review['full_name'], 0, 1); ?>
                            <article class="review-card"><div class="review-card-top"><span class="review-avatar"><?= e($reviewInitial) ?></span><div><strong><?= e($review['full_name']) ?></strong><small><?= e(date('d/m/Y', strtotime((string) $review['created_at']))) ?></small></div><span class="review-stars"><?= str_repeat('★', max(0, min(5, (int) $review['rating']))) ?></span></div><p><?= e($review['comment'] ?: 'Khách hàng đã đánh giá món ăn này.') ?></p></article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="review-empty"><span>💬</span><div><strong>Chưa có đánh giá cho món ăn này</strong><p>Đánh giá sẽ hiển thị tại đây sau khi khách hàng hoàn tất đơn hàng và gửi nhận xét.</p></div></div>
                <?php endif; ?>
            </section>

            <?php if ($relatedFoods !== []): ?>
                <section class="related-section">
                    <div class="section-heading section-heading-inline"><div><span class="section-eyebrow">YOU MAY ALSO LIKE</span><h2>Có thể bạn cũng <span>sẽ thích</span></h2></div><a class="text-link" href="<?= e(url('menu.php?category=' . rawurlencode((string) $food['category_slug']))) ?>">Xem danh mục <i class="bi bi-arrow-up-right"></i></a></div>
                    <div class="food-grid related-food-grid"><?php foreach ($relatedFoods as $food): ?><?php require __DIR__ . '/includes/partials/food-card.php'; ?><?php endforeach; ?></div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
<script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body>
</html>
