<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';

$databaseReady = false;
$databaseNotice = '';
$categories = [];
$featuredFoods = [];
$heroFood = null;
$wheelFoods = [];
$wheelCategories = [];
$homeReviews = [];
$pendingReviewItems = [];
$reviewStats = [
    'total' => 0,
    'average' => 0.0,
    'breakdown' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
];

$currentUser = current_user();
$isLoggedIn = $currentUser !== null;

// Tự động nhận diện file chi tiết món ăn đang có trên dự án
$foodDetailBase = null;
foreach (['food-detail.php', 'food.php', 'dish.php', 'product-detail.php'] as $candidateScript) {
    if (file_exists(__DIR__ . '/' . $candidateScript)) {
        $foodDetailBase = $candidateScript;
        break;
    }
}

try {
    $pdo = db();
    $databaseReady = true;
    $categories = catalog_categories($pdo);

    // Lấy toàn bộ danh sách món đề xuất cho mục 8 món nổi bật và vòng quay random
    $allFoods = [];
    $seenFoodIds = [];
    for ($page = 1; $page <= 10; $page++) {
        $batchResult = catalog_foods($pdo, [
            'sort' => 'recommended',
            'page' => $page,
            'per_page' => 50,
        ]);
        $batchItems = $batchResult['items'] ?? [];
        if ($batchItems === []) {
            break;
        }

        $addedCount = 0;
        foreach ($batchItems as $foodItem) {
            $foodId = (int) ($foodItem['id'] ?? 0);
            if ($foodId > 0 && isset($seenFoodIds[$foodId])) {
                continue;
            }
            if ($foodId > 0) {
                $seenFoodIds[$foodId] = true;
            }
            $allFoods[] = $foodItem;
            $addedCount++;
        }

        if ($addedCount === 0) {
            break;
        }

        $totalPages = (int) ($batchResult['total_pages'] ?? $batchResult['pagination']['total_pages'] ?? 0);
        if ($totalPages > 0 && $page >= $totalPages) {
            break;
        }
    }

    $normalizeCat = static fn (string $value): string => function_exists('mb_strtolower')
        ? mb_strtolower(trim($value), 'UTF-8')
        : strtolower(trim($value));

    $isMainCategory = static function (string $slug, string $name) use ($normalizeCat): bool {
        $s = $normalizeCat($slug);
        $n = $normalizeCat($name);
        return $s === 'mon-chinh'
            || str_contains($s, 'mon-chinh')
            || $n === 'món chính'
            || str_contains($n, 'món chính');
    };

    $catById = [];
    $catByName = [];
    $catOrder = [];
    $mainCatKeys = [];

    foreach ($categories as $cat) {
        $slug = $normalizeCat((string) ($cat['slug'] ?? ''));
        $name = $normalizeCat((string) ($cat['name'] ?? ''));
        $key = $slug !== '' ? $slug : ($name !== '' ? $name : 'cat-' . (int) ($cat['id'] ?? count($catOrder)));

        if (!in_array($key, $catOrder, true)) {
            $catOrder[] = $key;
        }
        if (!empty($cat['id'])) {
            $catById[(int) $cat['id']] = $key;
        }
        if ($name !== '') {
            $catByName[$name] = $key;
        }
        if ($isMainCategory((string) ($cat['slug'] ?? ''), (string) ($cat['name'] ?? ''))) {
            $mainCatKeys[$key] = true;
        }
        $wheelCategories[] = [
            'key' => $key,
            'name' => (string) ($cat['name'] ?? 'Khác'),
            'emoji' => category_emoji((string) ($cat['slug'] ?? $key)),
        ];
    }

    $foodsByCategory = [];
    foreach ($allFoods as $foodItem) {
        if (!empty($foodItem['category_slug'])) {
            $key = $normalizeCat((string) $foodItem['category_slug']);
        } elseif (!empty($foodItem['category_id']) && isset($catById[(int) $foodItem['category_id']])) {
            $key = $catById[(int) $foodItem['category_id']];
        } elseif (!empty($foodItem['category_name'])) {
            $nameKey = $normalizeCat((string) $foodItem['category_name']);
            $key = $catByName[$nameKey] ?? $nameKey;
        } else {
            $key = 'other';
        }

        if (!in_array($key, $catOrder, true)) {
            $catOrder[] = $key;
        }
        if ($isMainCategory((string) ($foodItem['category_slug'] ?? $key), (string) ($foodItem['category_name'] ?? ''))) {
            $mainCatKeys[$key] = true;
        }
        $foodsByCategory[$key][] = $foodItem;

        $slugVal = (string) ($foodItem['slug'] ?? '');
        $dishUrl = ($foodDetailBase !== null && $slugVal !== '')
            ? url($foodDetailBase . '?slug=' . rawurlencode($slugVal))
            : url('menu.php?q=' . rawurlencode((string) ($foodItem['name'] ?? '')));

        $wheelFoods[] = [
            'id' => (int) ($foodItem['id'] ?? 0),
            'slug' => $slugVal,
            'name' => (string) ($foodItem['name'] ?? 'Món ngon FoodieAI'),
            'category_key' => $key,
            'category_name' => (string) ($foodItem['category_name'] ?? 'Thực đơn'),
            'emoji' => category_emoji($key),
            'price' => format_vnd($foodItem['price'] ?? 0),
            'description' => trim((string) ($foodItem['description'] ?? 'Lựa chọn thơm ngon từ thực đơn FoodieAI.')),
            'image' => food_image_src($foodItem['image'] ?? null),
            'url' => $dishUrl,
        ];
    }

    $pickedFirst = [];
    $pickedExtraMain = [];
    $pickedFoodIds = [];

    foreach ($catOrder as $catKey) {
        $bucket = $foodsByCategory[$catKey] ?? [];
        if ($bucket === []) {
            continue;
        }

        $firstDish = $bucket[0];
        $pickedFirst[] = $firstDish;
        if (!empty($firstDish['id'])) {
            $pickedFoodIds[(int) $firstDish['id']] = true;
        }

        if (isset($mainCatKeys[$catKey])) {
            foreach (array_slice($bucket, 1, 2) as $extraDish) {
                $pickedExtraMain[] = $extraDish;
                if (!empty($extraDish['id'])) {
                    $pickedFoodIds[(int) $extraDish['id']] = true;
                }
            }
        }
    }

    if (count($pickedFirst) >= 4 && count($pickedExtraMain) >= 2) {
        $featuredFoods = array_merge(
            array_slice($pickedFirst, 0, 4),
            [$pickedExtraMain[0]],
            array_slice($pickedFirst, 4),
            array_slice($pickedExtraMain, 1)
        );
    } else {
        $featuredFoods = array_merge($pickedFirst, $pickedExtraMain);
    }

    if (count($featuredFoods) < 8) {
        foreach ($allFoods as $foodItem) {
            $foodId = (int) ($foodItem['id'] ?? 0);
            if ($foodId > 0 && isset($pickedFoodIds[$foodId])) {
                continue;
            }
            $featuredFoods[] = $foodItem;
            if ($foodId > 0) {
                $pickedFoodIds[$foodId] = true;
            }
            if (count($featuredFoods) >= 8) {
                break;
            }
        }
    }

    $featuredFoods = array_slice($featuredFoods, 0, 8);
    $heroFood = catalog_food_by_slug($pdo, 'pho-bo-truyen-thong') ?? ($featuredFoods[0] ?? null);

    // Lấy dữ liệu đánh giá thật từ bảng reviews
    try {
        $reviewColumns = [];
        foreach ($pdo->query('SHOW COLUMNS FROM reviews')->fetchAll() as $colRow) {
            if (!empty($colRow['Field'])) {
                $reviewColumns[(string) $colRow['Field']] = true;
            }
        }

        $hasStatus = isset($reviewColumns['status']);
        $hasFoodId = isset($reviewColumns['food_id']);
        $hasOrderItemId = isset($reviewColumns['order_item_id']);
        $hasCreatedAt = isset($reviewColumns['created_at']);
        $whereVisible = $hasStatus ? "WHERE r.status = 'visible'" : '';

        $statsRow = $pdo->query(
            "SELECT
                COUNT(*) AS total_reviews,
                COALESCE(AVG(r.rating), 0) AS avg_rating,
                SUM(CASE WHEN r.rating = 5 THEN 1 ELSE 0 END) AS star_5,
                SUM(CASE WHEN r.rating = 4 THEN 1 ELSE 0 END) AS star_4,
                SUM(CASE WHEN r.rating = 3 THEN 1 ELSE 0 END) AS star_3,
                SUM(CASE WHEN r.rating = 2 THEN 1 ELSE 0 END) AS star_2,
                SUM(CASE WHEN r.rating = 1 THEN 1 ELSE 0 END) AS star_1
             FROM reviews r
             {$whereVisible}"
        )->fetch();

        if (is_array($statsRow)) {
            $reviewStats['total'] = (int) ($statsRow['total_reviews'] ?? 0);
            $reviewStats['average'] = round((float) ($statsRow['avg_rating'] ?? 0), 1);
            $reviewStats['breakdown'] = [
                5 => (int) ($statsRow['star_5'] ?? 0),
                4 => (int) ($statsRow['star_4'] ?? 0),
                3 => (int) ($statsRow['star_3'] ?? 0),
                2 => (int) ($statsRow['star_2'] ?? 0),
                1 => (int) ($statsRow['star_1'] ?? 0),
            ];
        }

        $selectCreated = $hasCreatedAt ? 'r.created_at' : 'NULL AS created_at';
        $orderBy = $hasCreatedAt ? 'ORDER BY r.created_at DESC, r.id DESC' : 'ORDER BY r.id DESC';

        if ($hasFoodId && $hasOrderItemId) {
            $joinFood = 'LEFT JOIN order_items oi ON oi.id = r.order_item_id LEFT JOIN foods f ON f.id = COALESCE(r.food_id, oi.food_id)';
            $selectFoodName = 'COALESCE(f.name, oi.food_name) AS food_name';
        } elseif ($hasFoodId) {
            $joinFood = 'LEFT JOIN foods f ON f.id = r.food_id';
            $selectFoodName = 'f.name AS food_name';
        } elseif ($hasOrderItemId) {
            $joinFood = 'LEFT JOIN order_items oi ON oi.id = r.order_item_id LEFT JOIN foods f ON f.id = oi.food_id';
            $selectFoodName = 'COALESCE(f.name, oi.food_name) AS food_name';
        } else {
            $joinFood = 'LEFT JOIN foods f ON 1 = 0';
            $selectFoodName = 'NULL AS food_name';
        }

        $reviewRows = $pdo->query(
            "SELECT
                r.id,
                r.rating,
                r.comment,
                {$selectCreated},
                u.full_name AS reviewer_name,
                f.id AS food_id,
                f.slug AS food_slug,
                {$selectFoodName}
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             {$joinFood}
             {$whereVisible}
             {$orderBy}
             LIMIT 20"
        )->fetchAll();

        foreach ($reviewRows as $row) {
            $reviewerName = trim((string) ($row['reviewer_name'] ?? 'Khách hàng'));
            if ($reviewerName === '') {
                $reviewerName = 'Khách hàng';
            }
            $initial = function_exists('mb_substr')
                ? mb_strtoupper(mb_substr($reviewerName, 0, 1, 'UTF-8'), 'UTF-8')
                : strtoupper(substr($reviewerName, 0, 1));

            $fSlug = (string) ($row['food_slug'] ?? '');
            $fName = trim((string) ($row['food_name'] ?? ''));
            $fUrl = ($foodDetailBase !== null && $fSlug !== '')
                ? url($foodDetailBase . '?slug=' . rawurlencode($fSlug))
                : ($fName !== '' ? url('menu.php?q=' . rawurlencode($fName)) : url('menu.php'));

            $homeReviews[] = [
                'id' => (int) ($row['id'] ?? 0),
                'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
                'comment' => trim((string) ($row['comment'] ?? '')),
                'created_at' => !empty($row['created_at']) ? date('d/m/Y H:i', strtotime((string) $row['created_at'])) : '',
                'reviewer_name' => $reviewerName,
                'initial' => $initial,
                'food_id' => (int) ($row['food_id'] ?? 0),
                'food_slug' => $fSlug,
                'food_name' => $fName,
                'food_url' => $fUrl,
            ];
        }

        // Nếu đang đăng nhập, tìm các món thuộc đơn đã hoàn thành nhưng chưa đánh giá để hiển thị form gửi trực tiếp
        if ($isLoggedIn && !empty($currentUser['id']) && $hasOrderItemId) {
            $pendingStmt = $pdo->prepare(
                "SELECT
                    o.id AS order_id,
                    o.order_code,
                    oi.id AS order_item_id,
                    oi.food_name
                 FROM orders o
                 INNER JOIN order_items oi ON oi.order_id = o.id
                 LEFT JOIN reviews r ON r.order_item_id = oi.id AND r.user_id = :review_user_id
                 WHERE o.user_id = :order_user_id
                   AND o.order_status = 'completed'
                   AND r.id IS NULL
                 ORDER BY o.created_at DESC, oi.id ASC
                 LIMIT 20"
            );
            $pendingStmt->execute([
                'review_user_id' => (int) $currentUser['id'],
                'order_user_id' => (int) $currentUser['id'],
            ]);
            $pendingReviewItems = $pendingStmt->fetchAll() ?: [];
        }
    } catch (Throwable $reviewException) {
        error_log('[FoodieAI home reviews] ' . $reviewException->getMessage());
    }
} catch (Throwable $exception) {
    $databaseReady = false;
    $databaseNotice = APP_DEBUG
        ? $exception->getMessage()
        : 'Chưa tải được dữ liệu thực đơn. Vui lòng kiểm tra cấu hình database.';
}

$heroImage = food_image_src($heroFood['image'] ?? null);
$heroPrice = $heroFood ? format_vnd($heroFood['price']) : '65.000đ';
$previewCategories = array_slice($categories, 0, 4);
$wheelPayloadJson = json_encode(
    [
        'foods' => $wheelFoods,
        'placeholder' => url('assets/images/food-placeholder.svg'),
        'menuUrl' => url('menu.php'),
    ],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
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
    <link rel="stylesheet" href="<?= e(url('assets/css/stage4.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/chatbot.css')) ?>">
</head>
<body class="foodie-site">
<?php require __DIR__ . '/includes/partials/site-header.php'; ?>

<main>
    <?php if (!$databaseReady): ?>
        <div class="container site-container">
            <div class="database-alert"><i class="bi bi-info-circle-fill"></i><div><strong>Website đang ở chế độ chờ dữ liệu</strong><span><?= e($databaseNotice) ?></span></div><?php if (APP_ENV === 'local' && APP_DEBUG): ?><a href="<?= e(url('test_connection.php')) ?>">Kiểm tra</a><?php endif; ?></div>
        </div>
    <?php endif; ?>

<section class="hero-section hero-section-banner" style="--hero-bg: url('<?= e(url('assets/images/anhbia.jpg')) ?>');">
        <div class="container site-container hero-grid">
            <div class="hero-copy">
                <div class="hero-kicker"><span class="kicker-sparkle"><i class="bi bi-stars"></i></span> SMART FOOD · HAPPY MOOD</div>
                <h1>Mỗi bữa ăn ngon<br>là một <span>lựa chọn</span> đúng vị.</h1>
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
                <div class="empty-state"><div class="empty-state-icon">🍽️</div><h3>Thực đơn đang được chuẩn bị</h3><p>Hãy kết nối database và thêm dữ liệu mẫu để hiển thị món ăn tại đây.</p><?php if (APP_ENV === 'local' && APP_DEBUG): ?><a class="btn btn-foodie" href="<?= e(url('test_connection.php')) ?>">Kiểm tra database</a><?php endif; ?></div>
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

    <section class="section-block wheel-section" id="food-wheel">
        <div class="container site-container">
            <div class="wheel-shell">
                <div class="wheel-stage-col">
                    <div class="wheel-pointer" id="wheelPointer" aria-hidden="true">
                        <svg viewBox="0 0 36 44" width="36" height="44" fill="none">
                            <path d="M18 42L4 14C1.5 9 5.1 2 11 2H25C30.9 2 34.5 9 32 14L18 42Z" fill="#f36b24" stroke="#ffffff" stroke-width="3.2"/>
                            <circle cx="18" cy="14" r="4.5" fill="#fff8f2"/>
                        </svg>
                    </div>
                    <div class="wheel-frame">
                        <canvas id="foodieWheelCanvas" width="420" height="420" aria-label="Vòng quay chọn món ăn ngẫu nhiên"></canvas>
                        <button type="button" class="wheel-center-btn" id="wheelCenterBtn" <?= $wheelFoods === [] ? 'disabled' : '' ?>>
                            <span>QUAY</span>
                        </button>
                    </div>
                    <div class="wheel-ticker" id="wheelTicker" aria-live="polite">
                        <i class="bi bi-dice-5-fill"></i>
                        <span>Bấm QUAY để chọn món ngẫu nhiên</span>
                    </div>
                </div>

                <div class="wheel-panel-col">
                    <div class="wheel-panel-head">
                        <span class="about-pill-badge"><i class="bi bi-magic"></i> VÒNG QUAY MAY MẮN</span>
                        <h2>Khó chọn món quá?<br><span>Quay thử một vòng nhé!</span></h2>
                        <p>Chọn nhóm món bạn muốn rồi nhấn quay — FoodieAI sẽ chốt ngẫu nhiên một món ngon từ thực đơn hiện có.</p>
                    </div>

                    <?php if ($wheelFoods !== []): ?>
                        <div class="wheel-filters" id="wheelFilters" role="group" aria-label="Lọc danh mục vòng quay">
                            <button type="button" class="wheel-filter-btn active" data-wheel-cat="all">✨ Tất cả</button>
                            <?php foreach ($wheelCategories as $wCat): ?>
                                <button type="button" class="wheel-filter-btn" data-wheel-cat="<?= e($wCat['key']) ?>">
                                    <?= e($wCat['emoji']) ?> <?= e($wCat['name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div class="wheel-result-card" id="wheelResultCard">
                            <div class="wheel-confetti-layer" id="wheelConfetti" aria-hidden="true"></div>
                            <div class="wheel-result-empty" id="wheelResultEmpty">
                                <span class="wheel-result-icon">🎯</span>
                                <div>
                                    <strong>Sẵn sàng chốt kèo bữa nay</strong>
                                    <p>Nhấn nút <b>Quay ngay</b> hoặc chạm thẳng vào tâm vòng quay để nhận gợi ý bất ngờ.</p>
                                </div>
                            </div>
                            <div class="wheel-result-winner d-none" id="wheelResultWinner">
                                <div class="wheel-winner-thumb">
                                    <img id="wheelWinnerImg" src="<?= e(url('assets/images/food-placeholder.svg')) ?>" alt="Món ăn trúng thưởng">
                                </div>
                                <div class="wheel-winner-info">
                                    <div class="wheel-winner-badges">
                                        <span class="wheel-winner-tag"><i class="bi bi-trophy-fill me-1"></i>Món của bạn</span>
                                        <span class="wheel-winner-cat" id="wheelWinnerCat"></span>
                                    </div>
                                    <h3 id="wheelWinnerName"></h3>
                                    <p id="wheelWinnerDesc"></p>
                                    <div class="wheel-winner-bottom">
                                        <strong id="wheelWinnerPrice"></strong>
                                        <a class="btn btn-foodie btn-sm" id="wheelWinnerLink" href="<?= e(url('menu.php')) ?>">
                                            Xem món &amp; đặt ngay <i class="bi bi-arrow-up-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="wheel-actions">
                            <button type="button" class="btn btn-foodie btn-foodie-lg" id="wheelSpinBtn">
                                <i class="bi bi-play-circle-fill me-2"></i>Quay ngay
                            </button>
                            <button type="button" class="btn btn-soft btn-foodie-lg" id="wheelShuffleBtn" title="Đổi bộ món khác lên vòng quay">
                                <i class="bi bi-shuffle me-2"></i>Đổi bộ món
                            </button>
                            <button type="button" class="wheel-sound-btn" id="wheelSoundBtn" aria-label="Bật hoặc tắt âm thanh vòng quay" title="Bật/Tắt âm thanh">
                                <i class="bi bi-volume-up-fill"></i>
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="empty-inline">
                            <i class="bi bi-exclamation-circle"></i>
                            <span>Chưa có dữ liệu món ăn để tạo vòng quay. Hãy kết nối database trước nhé.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="section-block why-section about-modern-section" id="why-foodie">
        <div class="container site-container">
            <div class="about-modern-head">
                <div class="about-modern-title">
                    <span class="about-pill-badge"><i class="bi bi-stars"></i> VỀ FOODIEAI</span>
                    <h2>Đặt món thông minh.<br><span>Trải nghiệm hiện đại hơn.</span></h2>
                </div>
                <div class="about-modern-summary">
                    <div class="about-tag-list">
                        <span><i class="bi bi-check2-circle"></i> Gợi ý theo khẩu vị</span>
                        <span><i class="bi bi-check2-circle"></i> Mã giảm giá tức thì</span>
                        <span><i class="bi bi-check2-circle"></i> Thanh toán COD &amp; QR</span>
                    </div>
                </div>
            </div>

            <div class="about-bento-grid">
                <article class="bento-card bento-ai">
                    <button class="bento-stretched-trigger" type="button" data-open-chat aria-label="Mở trợ lý AI FoodieAI"></button>
                    <div class="bento-card-top">
                        <span class="bento-badge-dark"><i class="bi bi-robot"></i> AI ASSISTANT</span>
                        <span class="bento-live-pill"><span class="live-dot"></span> Sẵn sàng 24/7</span>
                    </div>
                    <div class="bento-ai-body">
                        <h3>Tư vấn thực đơn cá nhân hóa bằng AI</h3>
                        <p>Chỉ cần nhập sở thích hoặc ngân sách, trợ lý ảo đối chiếu trực tiếp dữ liệu món đang bán và tồn kho để đề xuất lựa chọn sát nhu cầu nhất.</p>
                    </div>
                    <div class="bento-prompt-strip" aria-hidden="true">
                        <span>"Bữa trưa dưới 60k"</span>
                        <span>"Món nước nóng hổi"</span>
                        <span>"Đồ uống giải khát"</span>
                    </div>
                    <div class="bento-card-foot">
                        <span class="btn btn-white btn-sm" aria-hidden="true">
                            <i class="bi bi-chat-dots-fill me-2"></i>Mở trợ lý AI
                        </span>
                        <small>Kết nối OpenRouter AI &amp; bộ lọc dự phòng</small>
                    </div>
                </article>

                <article class="bento-card bento-discover">
                    <a class="bento-stretched-trigger" href="<?= e(url('menu.php')) ?>" aria-label="Khám phá thực đơn FoodieAI"></a>
                    <div class="bento-card-top">
                        <span class="bento-icon-chip chip-orange"><i class="bi bi-sliders2"></i></span>
                        <span class="bento-corner-link" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                    </div>
                    <h3>Lọc nhanh theo danh mục &amp; tầm giá</h3>
                    <p>Tìm chính xác món bạn thèm theo danh mục, mức giá, từ khóa và đánh giá thực tế từ người mua trước.</p>
                    <div class="bento-category-chips">
                        <?php if ($previewCategories !== []): ?>
                            <?php foreach ($previewCategories as $cat): ?>
                                <a href="<?= e(url('menu.php?category=' . rawurlencode((string) $cat['slug']))) ?>">
                                    <span><?= e(category_emoji((string) $cat['slug'])) ?></span>
                                    <?= e($cat['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <a href="<?= e(url('menu.php')) ?>"><span>🍜</span> Món chính</a>
                            <a href="<?= e(url('menu.php')) ?>"><span>🧋</span> Đồ uống</a>
                            <a href="<?= e(url('menu.php')) ?>"><span>🍰</span> Tráng miệng</a>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="bento-card bento-mini">
                    <a class="bento-stretched-trigger" href="<?= e(url('favorites.php')) ?>" aria-label="Xem danh sách món yêu thích"></a>
                    <div class="bento-card-top">
                        <span class="bento-icon-chip chip-rose"><i class="bi bi-heart-fill"></i></span>
                        <span class="bento-corner-link" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                    </div>
                    <h3>Lưu tủ món yêu thích</h3>
                    <p>Đánh dấu món tủ để mở lại và đặt nhanh trong những lần ghé sau mà không cần tìm kiếm lại từ đầu.</p>
                    <span class="bento-inline-link" aria-hidden="true">Xem món yêu thích <i class="bi bi-arrow-right"></i></span>
                </article>

                <article class="bento-card bento-mini">
                    <a class="bento-stretched-trigger" href="<?= e(url('checkout.php')) ?>" aria-label="Đi tới trang thanh toán"></a>
                    <div class="bento-card-top">
                        <span class="bento-icon-chip chip-amber"><i class="bi bi-qr-code-scan"></i></span>
                        <span class="bento-mini-tag">WELCOME10</span>
                    </div>
                    <h3>Ưu đãi &amp; thanh toán linh hoạt</h3>
                    <p>Hỗ trợ thanh toán khi nhận hàng (COD) lẫn chuyển khoản QR tiện lợi, tự động áp mã giảm giá khi đặt đơn.</p>
                    <span class="bento-inline-link" aria-hidden="true">Đi tới thanh toán <i class="bi bi-arrow-right"></i></span>
                </article>

                <article class="bento-card bento-mini">
                    <a class="bento-stretched-trigger" href="<?= e(url('orders.php')) ?>" aria-label="Theo dõi tiến trình đơn hàng"></a>
                    <div class="bento-card-top">
                        <span class="bento-icon-chip chip-green"><i class="bi bi-box-seam"></i></span>
                        <span class="bento-corner-link" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                    </div>
                    <h3>Theo dõi tiến trình minh bạch</h3>
                    <p>Cập nhật từng chặng từ lúc đặt món đến khi hoàn thành và gửi đánh giá trực tiếp cho từng món đã thưởng thức.</p>
                    <div class="bento-mini-steps" aria-hidden="true">
                        <span class="is-done">Đặt món</span>
                        <span class="is-done">Chuẩn bị</span>
                        <span class="is-active">Đang giao</span>
                        <span>Xong</span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="section-block classic-reviews-section" id="customer-reviews">
        <div class="container site-container">
            <div class="section-heading section-heading-inline">
                <div>
                    <span class="section-eyebrow">ĐÁNH GIÁ KHÁCH HÀNG</span>
                    <h2>Đánh giá <span>từ người mua</span></h2>
                    <p>Phản hồi thực tế sau khi thưởng thức món ăn tại FoodieAI.</p>
                </div>
            </div>

            <div class="classic-reviews-box">
                <div class="classic-reviews-summary">
                    <div class="classic-score-col">
                        <div class="classic-score-number">
                            <strong><?= number_format((float) $reviewStats['average'], 1) ?></strong>
                            <span>/ 5</span>
                        </div>
                        <div class="classic-score-stars" aria-label="Điểm trung bình <?= number_format((float) $reviewStats['average'], 1) ?> trên 5 sao">
                            <?php $roundedAvg = (int) round((float) $reviewStats['average']); ?>
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi <?= $s <= $roundedAvg ? 'bi-star-fill' : 'bi-star' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <small><?= number_format((int) $reviewStats['total']) ?> đánh giá</small>
                    </div>

                    <div class="classic-filter-col">
                        <div class="classic-filter-tabs" role="group" aria-label="Lọc đánh giá theo số sao">
                            <button type="button" class="classic-filter-tab active" data-review-filter="all">
                                Tất cả (<?= (int) $reviewStats['total'] ?>)
                            </button>
                            <button type="button" class="classic-filter-tab" data-review-filter="5">
                                5 sao (<?= (int) ($reviewStats['breakdown'][5] ?? 0) ?>)
                            </button>
                            <button type="button" class="classic-filter-tab" data-review-filter="4">
                                4 sao (<?= (int) ($reviewStats['breakdown'][4] ?? 0) ?>)
                            </button>
                            <button type="button" class="classic-filter-tab" data-review-filter="3">
                                3 sao (<?= (int) ($reviewStats['breakdown'][3] ?? 0) ?>)
                            </button>
                            <button type="button" class="classic-filter-tab" data-review-filter="low">
                                ≤ 2 sao (<?= (int) (($reviewStats['breakdown'][2] ?? 0) + ($reviewStats['breakdown'][1] ?? 0)) ?>)
                            </button>
                        </div>
                    </div>
                </div>

                <?php if ($homeReviews !== []): ?>
                    <div class="classic-review-list" id="classicReviewList">
                        <?php foreach ($homeReviews as $index => $rev): ?>
                            <article
                                class="classic-review-item <?= $index >= 5 ? 'd-none' : '' ?>"
                                data-review-rating="<?= (int) $rev['rating'] ?>"
                            >
                                <div class="classic-review-avatar" aria-hidden="true"><?= e($rev['initial']) ?></div>
                                <div class="classic-review-body">
                                    <div class="classic-review-meta">
                                        <strong><?= e($rev['reviewer_name']) ?></strong>
                                        <span class="classic-verified-badge"><i class="bi bi-check-circle-fill"></i> Đã mua hàng</span>
                                        <?php if ($rev['created_at'] !== ''): ?>
                                            <time><?= e($rev['created_at']) ?></time>
                                        <?php endif; ?>
                                    </div>

                                    <div class="classic-review-rating-row">
                                        <span class="classic-review-stars" aria-label="<?= (int) $rev['rating'] ?> trên 5 sao">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="bi <?= $s <= $rev['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                            <?php endfor; ?>
                                        </span>
                                        <?php if ($rev['food_name'] !== ''): ?>
                                            <span class="classic-review-dish-sep">|</span>
                                            <span class="classic-review-dish-line">
                                                Món ăn:
                                                <a
                                                    class="classic-review-dish-link"
                                                    href="<?= e($rev['food_url']) ?>"
                                                    data-dish-slug="<?= e($rev['food_slug']) ?>"
                                                    data-dish-id="<?= (int) $rev['food_id'] ?>"
                                                ><?= e($rev['food_name']) ?></a>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <p class="classic-review-text">
                                        <?= e($rev['comment'] !== '' ? $rev['comment'] : 'Khách hàng đã chấm ' . $rev['rating'] . '/5 sao cho món ăn này.') ?>
                                    </p>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="classic-review-empty d-none" id="classicReviewFilterEmpty">
                        Chưa có đánh giá nào ở mức sao này.
                    </div>

                    <?php if (count($homeReviews) > 5): ?>
                        <div class="classic-review-more" id="classicReviewMoreWrap">
                            <button type="button" class="btn btn-soft btn-sm" id="classicReviewMoreBtn">
                                Xem thêm đánh giá <i class="bi bi-chevron-down ms-1"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="classic-review-empty">
                        Chưa có đánh giá nào. Hãy đặt món và để lại cảm nhận đầu tiên của bạn!
                    </div>
                <?php endif; ?>

                <div class="classic-review-composer">
                    <?php if ($isLoggedIn && $pendingReviewItems !== []): ?>
                        <form class="classic-review-form" method="post" action="<?= e(url('review_action.php')) ?>" id="homeClassicReviewForm">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_id" id="classicReviewOrderId" value="<?= (int) $pendingReviewItems[0]['order_id'] ?>">
                            <input type="hidden" name="rating" id="classicReviewRatingInput" value="5">

                            <div class="classic-form-head">
                                <h3>Viết đánh giá của bạn</h3>
                                <span>Bạn có <?= count($pendingReviewItems) ?> món đã hoàn thành chờ đánh giá</span>
                            </div>

                            <div class="classic-form-grid">
                                <div class="classic-form-group">
                                    <label for="classicReviewItemSelect">Chọn món đã mua</label>
                                    <select class="form-select" id="classicReviewItemSelect" name="order_item_id" required>
                                        <?php foreach ($pendingReviewItems as $pending): ?>
                                            <option
                                                value="<?= (int) $pending['order_item_id'] ?>"
                                                data-order-id="<?= (int) $pending['order_id'] ?>"
                                            >
                                                <?= e($pending['food_name']) ?> (Đơn #<?= e($pending['order_code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="classic-form-group">
                                    <label>Mức độ hài lòng</label>
                                    <div class="classic-star-picker" id="classicStarPicker" role="radiogroup" aria-label="Chọn số sao đánh giá">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <button type="button" class="classic-star-btn is-active" data-star-value="<?= $s ?>" aria-label="<?= $s ?> sao">
                                                <i class="bi bi-star-fill"></i>
                                            </button>
                                        <?php endfor; ?>
                                        <span class="classic-star-label" id="classicStarLabel">Rất hài lòng (5/5)</span>
                                    </div>
                                </div>
                            </div>

                            <div class="classic-form-group">
                                <label for="classicReviewComment">Nhận xét của bạn</label>
                                <textarea
                                    class="form-control"
                                    id="classicReviewComment"
                                    name="comment"
                                    rows="3"
                                    maxlength="1200"
                                    placeholder="Hương vị món ăn, khẩu phần, tốc độ giao hàng như thế nào?..."
                                ></textarea>
                            </div>

                            <div class="classic-form-actions">
                                <button type="submit" class="btn btn-foodie">
                                    <i class="bi bi-send me-2"></i>Gửi đánh giá
                                </button>
                            </div>
                        </form>
                    <?php elseif ($isLoggedIn): ?>
                        <div class="classic-review-cta-row">
                            <div>
                                <strong>Bạn muốn viết đánh giá?</strong>
                                <p>Sau khi đơn hàng chuyển sang trạng thái <b>Hoàn thành</b>, bạn có thể chấm sao và gửi nhận xét cho từng món đã đặt.</p>
                            </div>
                            <a class="btn btn-soft" href="<?= e(url('orders.php')) ?>">
                                Xem đơn hàng của tôi <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="classic-review-cta-row">
                            <div>
                                <strong>Bạn đã thưởng thức món ăn tại FoodieAI?</strong>
                                <p>Đăng nhập vào tài khoản đã đặt hàng để gửi đánh giá và chia sẻ cảm nhận với mọi người.</p>
                            </div>
                            <a class="btn btn-foodie" href="<?= e(url('login.php')) ?>">
                                Đăng nhập để đánh giá
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="final-cta-section" id="how-it-works">
        <div class="container site-container">
            <div class="final-cta-card"><div><span class="section-eyebrow">YOUR NEXT FAVORITE MEAL</span><h2>Món ngon đang chờ<br>bạn khám phá.</h2><p>Bắt đầu với thực đơn FoodieAI ngay hôm nay.</p></div><a class="btn btn-foodie btn-foodie-lg" href="<?= e(url('menu.php')) ?>">Đi đến thực đơn <i class="bi bi-arrow-up-right ms-2"></i></a></div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/partials/site-footer.php'; ?>
<script id="foodieWheelData" type="application/json"><?= $wheelPayloadJson ?: '{"foods":[],"placeholder":"","menuUrl":"menu.php"}' ?></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
<script src="<?= e(url('assets/js/stage4.js')) ?>"></script>
<script>
(function () {
    // Tự động nhận diện kiểu link chi tiết món đang dùng trên thẻ món
    const sampleCardLink = document.querySelector('.food-card a[href]');
    let detectedPattern = null;
    if (sampleCardLink) {
        const href = sampleCardLink.getAttribute('href') || '';
        const slugMatch = href.match(/^([^?#]+\.php\?[^#]*slug=)[^&]+/i);
        const idMatch = href.match(/^([^?#]+\.php\?[^#]*id=)\d+/i);
        if (slugMatch) detectedPattern = { type: 'slug', prefix: slugMatch[1] };
        else if (idMatch) detectedPattern = { type: 'id', prefix: idMatch[1] };
    }

    const resolveDishHref = (slug, id, fallback) => {
        if (detectedPattern) {
            if (detectedPattern.type === 'slug' && slug) {
                return detectedPattern.prefix + encodeURIComponent(slug);
            }
            if (detectedPattern.type === 'id' && id) {
                return detectedPattern.prefix + encodeURIComponent(String(id));
            }
        }
        return fallback;
    };

    // Đồng bộ link chi tiết món trên danh sách đánh giá truyền thống
    document.querySelectorAll('.classic-review-dish-link').forEach((link) => {
        const slug = link.getAttribute('data-dish-slug') || '';
        const id = Number(link.getAttribute('data-dish-id') || '0');
        link.setAttribute('href', resolveDishHref(slug, id, link.getAttribute('href') || 'menu.php'));
    });

    // Bộ lọc sao & nút xem thêm cho danh sách đánh giá truyền thống
    const filterTabs = Array.from(document.querySelectorAll('[data-review-filter]'));
    const reviewRows = Array.from(document.querySelectorAll('#classicReviewList .classic-review-item'));
    const emptyNotice = document.getElementById('classicReviewFilterEmpty');
    const moreWrap = document.getElementById('classicReviewMoreWrap');
    const moreBtn = document.getElementById('classicReviewMoreBtn');

    if (filterTabs.length && reviewRows.length) {
        let activeFilter = 'all';
        let showAllRows = false;

        const applyClassicFilter = () => {
            let visibleCount = 0;
            let matchedTotal = 0;

            reviewRows.forEach((row) => {
                const rating = Number(row.getAttribute('data-review-rating') || '0');
                const matched = activeFilter === 'all'
                    || (activeFilter === 'low' ? rating <= 2 : rating === Number(activeFilter));

                if (!matched) {
                    row.classList.add('d-none');
                    return;
                }

                matchedTotal++;
                const visible = activeFilter !== 'all' || showAllRows || matchedTotal <= 5;
                row.classList.toggle('d-none', !visible);
                if (visible) visibleCount++;
            });

            if (emptyNotice) emptyNotice.classList.toggle('d-none', visibleCount > 0);
            if (moreWrap) {
                const shouldShowMore = activeFilter === 'all' && matchedTotal > 5 && !showAllRows;
                moreWrap.classList.toggle('d-none', !shouldShowMore);
            }
        };

        filterTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                activeFilter = tab.getAttribute('data-review-filter') || 'all';
                filterTabs.forEach((t) => t.classList.toggle('active', t === tab));
                applyClassicFilter();
            });
        });

        if (moreBtn) {
            moreBtn.addEventListener('click', () => {
                showAllRows = true;
                applyClassicFilter();
            });
        }
    }

    // Form chọn sao truyền thống + đồng bộ order_id khi đổi món
    const itemSelect = document.getElementById('classicReviewItemSelect');
    const orderIdInput = document.getElementById('classicReviewOrderId');
    if (itemSelect && orderIdInput) {
        const syncOrderId = () => {
            const selected = itemSelect.options[itemSelect.selectedIndex];
            if (selected) {
                orderIdInput.value = selected.getAttribute('data-order-id') || '';
            }
        };
        itemSelect.addEventListener('change', syncOrderId);
        syncOrderId();
    }

    const starPicker = document.getElementById('classicStarPicker');
    const ratingInput = document.getElementById('classicReviewRatingInput');
    const starLabel = document.getElementById('classicStarLabel');
    if (starPicker && ratingInput) {
        const starLabels = {
            1: 'Không hài lòng (1/5)',
            2: 'Chưa hài lòng (2/5)',
            3: 'Bình thường (3/5)',
            4: 'Hài lòng (4/5)',
            5: 'Rất hài lòng (5/5)',
        };
        const starButtons = Array.from(starPicker.querySelectorAll('[data-star-value]'));
        const setStars = (val) => {
            ratingInput.value = String(val);
            starButtons.forEach((btn) => {
                const starVal = Number(btn.getAttribute('data-star-value') || '0');
                btn.classList.toggle('is-active', starVal <= val);
            });
            if (starLabel) starLabel.textContent = starLabels[val] || '';
        };
        starButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                setStars(Number(btn.getAttribute('data-star-value') || '5'));
            });
        });
    }

    // Vòng quay random món
    const dataEl = document.getElementById('foodieWheelData');
    const canvas = document.getElementById('foodieWheelCanvas');
    if (!dataEl || !canvas) return;

    let payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
        return;
    }

    const allFoods = Array.isArray(payload.foods) ? payload.foods : [];
    const placeholderImg = payload.placeholder || '';
    if (!allFoods.length) return;

    const ctx = canvas.getContext('2d');
    const spinBtn = document.getElementById('wheelSpinBtn');
    const centerBtn = document.getElementById('wheelCenterBtn');
    const shuffleBtn = document.getElementById('wheelShuffleBtn');
    const soundBtn = document.getElementById('wheelSoundBtn');
    const pointerEl = document.getElementById('wheelPointer');
    const tickerEl = document.getElementById('wheelTicker')?.querySelector('span');
    const filterButtons = Array.from(document.querySelectorAll('[data-wheel-cat]'));

    const resultEmpty = document.getElementById('wheelResultEmpty');
    const resultWinner = document.getElementById('wheelResultWinner');
    const winnerImg = document.getElementById('wheelWinnerImg');
    const winnerCat = document.getElementById('wheelWinnerCat');
    const winnerName = document.getElementById('wheelWinnerName');
    const winnerDesc = document.getElementById('wheelWinnerDesc');
    const winnerPrice = document.getElementById('wheelWinnerPrice');
    const winnerLink = document.getElementById('wheelWinnerLink');
    const confettiLayer = document.getElementById('wheelConfetti');

    const PALETTE = [
        { bg: '#f36b24', text: '#ffffff' },
        { bg: '#fff4ea', text: '#35261d' },
        { bg: '#3a2920', text: '#fff5ec' },
        { bg: '#ffdcc2', text: '#4a2915' },
        { bg: '#ea580c', text: '#ffffff' },
        { bg: '#fef3c7', text: '#4a3110' },
        { bg: '#4d805b', text: '#ffffff' },
        { bg: '#ffedd5', text: '#4a2915' },
    ];

    const TWO_PI = Math.PI * 2;
    const POINTER_ANGLE = Math.PI * 1.5;
    const MAX_SLICES = 8;

    let activeCat = 'all';
    let wheelItems = [];
    let rotation = 0;
    let isSpinning = false;
    let soundEnabled = true;
    let audioCtx = null;

    const shuffleArray = (arr) => {
        const copy = arr.slice();
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    };

    const pickItemsForWheel = (catKey) => {
        const pool = catKey === 'all'
            ? allFoods
            : allFoods.filter((item) => item.category_key === catKey);

        if (!pool.length) return [];
        if (pool.length <= MAX_SLICES) return shuffleArray(pool);

        if (catKey === 'all') {
            const byCat = new Map();
            shuffleArray(pool).forEach((item) => {
                if (!byCat.has(item.category_key)) byCat.set(item.category_key, []);
                byCat.get(item.category_key).push(item);
            });
            const picked = [];
            const usedIds = new Set();
            byCat.forEach((list) => {
                if (picked.length < MAX_SLICES && list.length) {
                    picked.push(list[0]);
                    usedIds.add(list[0].id);
                }
            });
            for (const item of shuffleArray(pool)) {
                if (picked.length >= MAX_SLICES) break;
                if (!usedIds.has(item.id)) {
                    picked.push(item);
                    usedIds.add(item.id);
                }
            }
            return shuffleArray(picked);
        }
        return shuffleArray(pool).slice(0, MAX_SLICES);
    };

    const ensureAudio = () => {
        if (!soundEnabled) return null;
        try {
            if (!audioCtx) {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (AudioContextClass) audioCtx = new AudioContextClass();
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
            return audioCtx;
        } catch (err) {
            return null;
        }
    };

    const playTick = () => {
        const ac = ensureAudio();
        if (!ac) return;
        const osc = ac.createOscillator();
        const gain = ac.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(760, ac.currentTime);
        osc.frequency.exponentialRampToValueAtTime(340, ac.currentTime + 0.032);
        gain.gain.setValueAtTime(0.06, ac.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ac.currentTime + 0.035);
        osc.connect(gain);
        gain.connect(ac.destination);
        osc.start();
        osc.stop(ac.currentTime + 0.038);
    };

    const playWinChime = () => {
        const ac = ensureAudio();
        if (!ac) return;
        const notes = [523.25, 659.25, 783.99, 1046.5];
        notes.forEach((freq, idx) => {
            const osc = ac.createOscillator();
            const gain = ac.createGain();
            const start = ac.currentTime + idx * 0.08;
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, start);
            gain.gain.setValueAtTime(0.001, start);
            gain.gain.linearRampToValueAtTime(0.09, start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, start + 0.28);
            osc.connect(gain);
            gain.connect(ac.destination);
            osc.start(start);
            osc.stop(start + 0.3);
        });
    };

    const truncateText = (text, maxChars) => {
        if (!text) return '';
        return text.length > maxChars ? text.slice(0, maxChars - 1).trim() + '…' : text;
    };

    const getIndexAtPointer = (angle) => {
        const count = wheelItems.length;
        if (!count) return -1;
        const arc = TWO_PI / count;
        const rel = ((POINTER_ANGLE - angle) % TWO_PI + TWO_PI) % TWO_PI;
        return Math.floor(rel / arc) % count;
    };

    const drawWheel = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const cssSize = canvas.clientWidth || 360;
        if (canvas.width !== Math.round(cssSize * dpr) || canvas.height !== Math.round(cssSize * dpr)) {
            canvas.width = Math.round(cssSize * dpr);
            canvas.height = Math.round(cssSize * dpr);
        }

        ctx.save();
        ctx.scale(dpr, dpr);
        ctx.clearRect(0, 0, cssSize, cssSize);

        const cx = cssSize / 2;
        const cy = cssSize / 2;
        const outerR = cx - 6;
        const wheelR = outerR - 14;

        ctx.beginPath();
        ctx.arc(cx, cy, outerR, 0, TWO_PI);
        ctx.fillStyle = '#33241c';
        ctx.fill();

        const bulbCount = 16;
        for (let b = 0; b < bulbCount; b++) {
            const bAngle = (b / bulbCount) * TWO_PI + rotation * 0.2;
            const bx = cx + Math.cos(bAngle) * (outerR - 7);
            const by = cy + Math.sin(bAngle) * (outerR - 7);
            ctx.beginPath();
            ctx.arc(bx, by, 3, 0, TWO_PI);
            ctx.fillStyle = b % 2 === 0 ? '#ffcf9e' : '#f97316';
            ctx.fill();
        }

        const count = wheelItems.length;
        if (!count) {
            ctx.beginPath();
            ctx.arc(cx, cy, wheelR, 0, TWO_PI);
            ctx.fillStyle = '#fff4eb';
            ctx.fill();
            ctx.restore();
            return;
        }

        const arc = TWO_PI / count;
        const fontSize = cssSize < 310 ? 11 : 12.5;

        for (let i = 0; i < count; i++) {
            const start = rotation + i * arc;
            const end = start + arc;
            const theme = PALETTE[i % PALETTE.length];

            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, wheelR, start, end);
            ctx.closePath();
            ctx.fillStyle = theme.bg;
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.72)';
            ctx.stroke();

            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(start + arc / 2);
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = theme.text;
            ctx.font = `700 ${fontSize}px "Be Vietnam Pro", system-ui, sans-serif`;
            const label = truncateText(wheelItems[i].name, count >= 7 ? 16 : 20);
            ctx.fillText(label, wheelR - 14, 0);
            ctx.restore();
        }

        ctx.beginPath();
        ctx.arc(cx, cy, 40, 0, TWO_PI);
        ctx.fillStyle = '#ffffff';
        ctx.fill();

        ctx.restore();
    };

    const launchConfetti = () => {
        if (!confettiLayer) return;
        confettiLayer.innerHTML = '';
        const colors = ['#f36b24', '#fbbf24', '#4d805b', '#f43f5e', '#fb923c', '#38bdf8'];
        for (let i = 0; i < 24; i++) {
            const piece = document.createElement('span');
            piece.className = 'wheel-confetti-piece';
            piece.style.left = (8 + Math.random() * 84) + '%';
            piece.style.background = colors[i % colors.length];
            piece.style.animationDelay = (Math.random() * 0.25) + 's';
            piece.style.setProperty('--drift', ((Math.random() - 0.5) * 90) + 'px');
            confettiLayer.appendChild(piece);
        }
        setTimeout(() => { confettiLayer.innerHTML = ''; }, 1500);
    };

    const showWinner = (dish) => {
        if (!dish || !resultWinner || !resultEmpty) return;
        resultEmpty.classList.add('d-none');
        resultWinner.classList.remove('d-none');
        resultWinner.classList.remove('is-pop');
        void resultWinner.offsetWidth;
        resultWinner.classList.add('is-pop');

        winnerImg.src = dish.image || placeholderImg;
        winnerImg.alt = dish.name;
        winnerImg.onerror = () => {
            winnerImg.onerror = null;
            winnerImg.src = placeholderImg;
        };
        winnerCat.textContent = (dish.emoji ? dish.emoji + ' ' : '') + dish.category_name;
        winnerName.textContent = dish.name;
        winnerDesc.textContent = truncateText(dish.description || 'Món ăn hấp dẫn từ thực đơn FoodieAI.', 110);
        winnerPrice.textContent = dish.price;
        winnerLink.href = resolveDishHref(dish.slug, dish.id, dish.url || payload.menuUrl || 'menu.php');

        if (tickerEl) {
            tickerEl.textContent = 'Chốt món: ' + dish.name + ' (' + dish.price + ')';
        }
        launchConfetti();
        playWinChime();
    };

    const setControlsDisabled = (disabled) => {
        if (spinBtn) spinBtn.disabled = disabled;
        if (centerBtn) centerBtn.disabled = disabled;
        if (shuffleBtn) shuffleBtn.disabled = disabled;
        filterButtons.forEach((btn) => { btn.disabled = disabled; });
    };

    const spinWheel = () => {
        if (isSpinning || wheelItems.length < 1) return;
        isSpinning = true;
        setControlsDisabled(true);

        const count = wheelItems.length;
        const arc = TWO_PI / count;
        const targetIndex = Math.floor(Math.random() * count);
        const offset = 0.22 + Math.random() * 0.56;
        const fullSpins = 6 + Math.floor(Math.random() * 3);

        const currentMod = ((rotation % TWO_PI) + TWO_PI) % TWO_PI;
        const targetMod = ((POINTER_ANGLE - (targetIndex + offset) * arc) % TWO_PI + TWO_PI) % TWO_PI;
        const delta = (targetMod - currentMod + TWO_PI) % TWO_PI;

        const startRotation = rotation;
        const totalDelta = fullSpins * TWO_PI + delta;
        const duration = 4200;
        const startTime = performance.now();
        let lastSliceIndex = getIndexAtPointer(startRotation);

        const frame = (now) => {
            const elapsed = now - startTime;
            const t = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - t, 4);
            rotation = startRotation + totalDelta * eased;
            drawWheel();

            const currentIndex = getIndexAtPointer(rotation);
            if (currentIndex !== lastSliceIndex && currentIndex >= 0) {
                lastSliceIndex = currentIndex;
                playTick();
                if (pointerEl) {
                    pointerEl.classList.remove('is-ticking');
                    void pointerEl.offsetWidth;
                    pointerEl.classList.add('is-ticking');
                }
                if (tickerEl && wheelItems[currentIndex]) {
                    tickerEl.textContent = 'Đang quay: ' + wheelItems[currentIndex].name;
                }
            }

            if (t < 1) {
                requestAnimationFrame(frame);
            } else {
                rotation = ((rotation % TWO_PI) + TWO_PI) % TWO_PI;
                drawWheel();
                isSpinning = false;
                setControlsDisabled(false);
                const winningIndex = getIndexAtPointer(rotation);
                showWinner(wheelItems[winningIndex >= 0 ? winningIndex : targetIndex]);
            }
        };

        requestAnimationFrame(frame);
    };

    const loadCategory = (catKey) => {
        if (isSpinning) return;
        activeCat = catKey;
        wheelItems = pickItemsForWheel(catKey);
        filterButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.getAttribute('data-wheel-cat') === catKey);
        });
        drawWheel();

        const poolCount = catKey === 'all'
            ? allFoods.length
            : allFoods.filter((item) => item.category_key === catKey).length;
        if (shuffleBtn) {
            shuffleBtn.classList.toggle('d-none', poolCount <= MAX_SLICES);
        }
        if (tickerEl) {
            tickerEl.textContent = wheelItems.length
                ? `Đang có ${wheelItems.length} món trên vòng quay — bấm QUAY nhé!`
                : 'Danh mục này chưa có món ăn nào.';
        }
    };

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => loadCategory(btn.getAttribute('data-wheel-cat') || 'all'));
    });

    if (spinBtn) spinBtn.addEventListener('click', spinWheel);
    if (centerBtn) centerBtn.addEventListener('click', spinWheel);
    if (shuffleBtn) {
        shuffleBtn.addEventListener('click', () => {
            if (isSpinning) return;
            wheelItems = pickItemsForWheel(activeCat);
            drawWheel();
            if (tickerEl) tickerEl.textContent = 'Đã đổi bộ món mới lên vòng quay!';
        });
    }

    if (soundBtn) {
        soundBtn.addEventListener('click', () => {
            soundEnabled = !soundEnabled;
            soundBtn.classList.toggle('is-muted', !soundEnabled);
            const icon = soundBtn.querySelector('i');
            if (icon) {
                icon.className = soundEnabled ? 'bi bi-volume-up-fill' : 'bi bi-volume-mute-fill';
            }
        });
    }

    window.addEventListener('resize', drawWheel);
    loadCategory('all');
})();
</script>
</body>
</html>