<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';

$databaseReady = false;
$databaseNotice = '';
$categories = [];
$featuredFoods = [];
$summary = ['food_count' => 0, 'category_count' => 0];
$heroFood = null;

try {
    $pdo = db();
    $databaseReady = true;
    $categories = catalog_categories($pdo);
    $summary = catalog_summary($pdo);
    $featuredFoods = catalog_foods($pdo, [
        'sort' => 'recommended',
        'page' => 1,
        'per_page' => 4,
    ])['items'];
    $heroFood = catalog_food_by_slug($pdo, 'pho-bo-truyen-thong') ?? ($featuredFoods[0] ?? null);
} catch (Throwable $exception) {
    $databaseReady = false;
    $databaseNotice = APP_DEBUG
        ? $exception->getMessage()
        : 'Chưa tải được dữ liệu thực đơn. Vui lòng kiểm tra cấu hình database.';
}

$heroImage = food_image_src($heroFood['image'] ?? null);
$heroPrice = $heroFood ? format_vnd($heroFood['price']) : '65.000đ';
$activePage = 'home';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="FoodieAI - Khám phá món ngon và nhận gợi ý thông minh theo khẩu vị, sở thích và ngân sách của bạn.">
    <meta name="theme-color" content="#fff8f2">
    <title>FoodieAI – Ăn ngon, chọn thông minh</title>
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

<main>
    <?php if (!$databaseReady): ?>
        <div class="container site-container">
            <div class="database-alert"><i class="bi bi-info-circle-fill"></i><div><strong>Website đang ở chế độ chờ dữ liệu</strong><span><?= e($databaseNotice) ?> Import <code>database/foodieai.sql</code> và <code>database/seed.sql</code>, sau đó kiểm tra file <code>.env</code>.</span></div><a href="<?= e(url('test_connection.php')) ?>">Kiểm tra</a></div>
        </div>
    <?php endif; ?>

    <section class="hero-section">
        <div class="hero-orb hero-orb-one"></div>
        <div class="hero-orb hero-orb-two"></div>
        <div class="container site-container hero-grid">
            <div class="hero-copy">
                <div class="hero-kicker"><span class="kicker-sparkle"><i class="bi bi-stars"></i></span> SMART FOOD · HAPPY MOOD</div>
                <h1>Mỗi bữa ăn ngon<br>là một <span>lựa chọn</span><br>đúng vị.</h1>
                <p class="hero-description">Khám phá hàng loạt món ngon và tìm thấy lựa chọn dành riêng cho bạn. FoodieAI giúp việc chọn món trở nên dễ dàng, thú vị hơn mỗi ngày.</p>
                <div class="hero-actions">
                    <a class="btn btn-foodie btn-foodie-lg" href="<?= e(url('menu.php')) ?>">Khám phá thực đơn <i class="bi bi-arrow-up-right ms-2"></i></a>
                    <a class="btn btn-soft btn-foodie-lg" href="#ai-intro" data-open-chat><span class="btn-ai-icon"><i class="bi bi-stars"></i></span> Khám phá AI</a>
                </div>
                <div class="hero-trust-row">
                    <div class="trust-avatars" aria-hidden="true"><span>🍜</span><span>🍱</span><span>🥗</span></div>
                    <div><strong>Chọn món theo cách của bạn</strong><small>Từ khẩu vị đến ngân sách</small></div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="hero-image-backdrop"></div>
                <div class="hero-image-frame">
                    <img src="<?= e($heroImage) ?>" alt="Món ăn nổi bật từ thực đơn FoodieAI" onerror="this.onerror=null;this.src='<?= e(url('assets/images/food-placeholder.svg')) ?>';">
                </div>
                <div class="hero-floating-card hero-floating-top"><span class="floating-icon"><i class="bi bi-lightning-charge-fill"></i></span><div><strong>Chọn nhanh hơn</strong><small>Gợi ý theo sở thích</small></div></div>
                <div class="hero-floating-card hero-floating-bottom"><div class="floating-dish-icon">🍜</div><div><strong><?= e($heroFood['name'] ?? 'Món ngon hôm nay') ?></strong><small><?= e($heroFood['category_name'] ?? 'Gợi ý từ thực đơn') ?></small></div><b><?= e($heroPrice) ?></b></div>
                <div class="hero-sticker"><span>GOOD</span><strong>FOOD</strong><small>GOOD MOOD</small></div>
            </div>
        </div>
        <div class="hero-bottom-wave"></div>
    </section>

    <section class="section-block category-section" id="categories">
        <div class="container site-container">
            <div class="section-heading section-heading-inline">
                <div><span class="section-eyebrow">CHỌN THEO SỞ THÍCH</span><h2>Hôm nay bạn muốn <span>ăn gì?</span></h2><p>Khám phá những danh mục món ăn được chuẩn bị dành cho bạn.</p></div>
                <a class="text-link" href="<?= e(url('menu.php')) ?>">Tất cả danh mục <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if ($categories !== []): ?>
                <div class="category-grid">
                    <?php foreach ($categories as $category): ?>
                        <a class="category-tile" href="<?= e(url('menu.php?category=' . rawurlencode((string) $category['slug']))) ?>">
                            <span class="category-emoji"><?= e(category_emoji((string) $category['slug'])) ?></span>
                            <strong><?= e($category['name']) ?></strong>
                            <small><?= number_format((int) $category['food_count']) ?> món</small>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-inline"><i class="bi bi-grid"></i><span>Danh mục sẽ hiển thị tại đây sau khi kết nối database.</span></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section-block featured-section" id="featured-foods">
        <div class="container site-container">
            <div class="section-heading section-heading-inline">
                <div><span class="section-eyebrow">ĐƯỢC CHỌN TỪ THỰC ĐƠN</span><h2>Món ngon <span>không nên bỏ lỡ</span></h2><p>Một vài gợi ý hấp dẫn để bạn bắt đầu hành trình khám phá.</p></div>
                <a class="text-link" href="<?= e(url('menu.php')) ?>">Xem toàn bộ món <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if ($featuredFoods !== []): ?>
                <div class="food-grid food-grid-home">
                    <?php foreach ($featuredFoods as $food): ?>
                        <?php require __DIR__ . '/includes/partials/food-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="empty-state-icon">🍽️</div><h3>Thực đơn đang được chuẩn bị</h3><p>Hãy kết nối database và thêm dữ liệu mẫu để hiển thị món ăn tại đây.</p><a class="btn btn-foodie" href="<?= e(url('test_connection.php')) ?>">Kiểm tra database</a></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="ai-promo-section" id="ai-intro">
        <div class="container site-container">
            <div class="ai-promo-card">
                <div class="ai-promo-content">
                    <span class="ai-label"><i class="bi bi-stars"></i> YOUR PERSONAL FOOD ASSISTANT</span>
                    <h2>Chưa biết ăn gì?<br><span>Để AI gợi ý cho bạn.</span></h2>
                    <p>Chia sẻ khẩu vị, sở thích và mức ngân sách. FoodieAI được thiết kế để tìm những món phù hợp từ chính thực đơn của hệ thống.</p>
                    <button class="btn btn-white" type="button" data-open-chat><i class="bi bi-stars me-2"></i>Thử trợ lý AI ngay</button>
                    <small class="ai-promo-caption">Đã tích hợp trợ lý tư vấn. Khi chưa cấu hình API key, hệ thống vẫn hỗ trợ lọc món từ thực đơn.</small>
                </div>
                <div class="ai-promo-art" aria-hidden="true">
                    <div class="ai-glow"></div>
                    <div class="ai-orbit orbit-one"></div><div class="ai-orbit orbit-two"></div>
                    <div class="ai-core"><i class="bi bi-stars"></i><span>AI</span></div>
                    <span class="ai-food-bubble bubble-one">🍜</span><span class="ai-food-bubble bubble-two">🥑</span><span class="ai-food-bubble bubble-three">🍓</span>
                    <div class="ai-chat-bubble">Món nào hợp với bạn hôm nay? <i class="bi bi-sparkle"></i></div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-block why-section" id="why-foodie">
        <div class="container site-container">
            <div class="section-heading text-center-heading">
                <span class="section-eyebrow">WHY FOODIEAI</span>
                <h2>Chọn món dễ dàng.<br><span>Trải nghiệm trọn vẹn hơn.</span></h2>
                <p>Không chỉ là nơi khám phá món ngon, FoodieAI hướng đến trải nghiệm chọn món phù hợp với từng người.</p>
            </div>
            <div class="benefit-grid">
                <article class="benefit-card"><span class="benefit-icon benefit-orange"><i class="bi bi-search-heart"></i></span><h3>Dễ dàng khám phá</h3><p>Tìm kiếm và lọc món ăn theo danh mục, mức giá và sở thích.</p></article>
                <article class="benefit-card"><span class="benefit-icon benefit-yellow"><i class="bi bi-stars"></i></span><h3>Gợi ý thông minh</h3><p>Định hướng lựa chọn món theo khẩu vị và ngân sách của bạn.</p></article>
                <article class="benefit-card"><span class="benefit-icon benefit-green"><i class="bi bi-heart"></i></span><h3>Trải nghiệm cá nhân</h3><p>Lưu lại món yêu thích và khám phá những lựa chọn mới phù hợp.</p></article>
            </div>
        </div>
    </section>

    <section class="stats-strip">
        <div class="container site-container stats-grid">
            <div><strong><?= number_format((int) $summary['food_count']) ?>+</strong><span>Món ăn trong thực đơn</span></div>
            <div><strong><?= number_format((int) $summary['category_count']) ?></strong><span>Danh mục món ăn</span></div>
            <div><strong>AI</strong><span>Trợ lý gợi ý thông minh</span></div>
            <div><strong>24/7</strong><span>Khám phá mọi lúc</span></div>
        </div>
    </section>

    <section class="final-cta-section" id="how-it-works">
        <div class="container site-container">
            <div class="final-cta-card"><div><span class="section-eyebrow">YOUR NEXT FAVORITE MEAL</span><h2>Món ngon đang chờ<br>bạn khám phá.</h2><p>Bắt đầu với thực đơn FoodieAI ngay hôm nay.</p></div><a class="btn btn-foodie btn-foodie-lg" href="<?= e(url('menu.php')) ?>">Đi đến thực đơn <i class="bi bi-arrow-up-right ms-2"></i></a></div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
<script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
</body>
</html>
