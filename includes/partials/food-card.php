<?php
$food = is_array($food ?? null) ? $food : [];
$activePage = (string) ($activePage ?? '');

$foodId = (int) ($food['id'] ?? 0);
$foodName = (string) ($food['name'] ?? 'Món ăn');
$foodSlug = (string) ($food['slug'] ?? '');
$foodStock = (int) ($food['stock'] ?? 0);
$foodCardImage = food_image_src($food['image'] ?? null);
$foodCardRatingCount = (int) ($food['review_count'] ?? 0);
$foodCardRating = (float) ($food['average_rating'] ?? 0);
$foodCardUrl = url(
    'food-detail.php?slug=' . rawurlencode($foodSlug)
);
?>

<article class="food-card">
    <a
        class="food-card-image"
        href="<?= e($foodCardUrl) ?>"
        aria-label="Xem <?= e($foodName) ?>"
    >
        <img
            src="<?= e($foodCardImage) ?>"
            alt="<?= e($foodName) ?>"
            loading="lazy"
            onerror="this.onerror=null;this.src='<?= e(url('assets/images/food-placeholder.svg')) ?>';"
        >

        <span class="food-card-category">
            <?= e($food['category_name'] ?? 'Món ngon') ?>
        </span>

        <?php if ($foodStock <= 0): ?>
            <span class="food-stock-badge">Tạm hết</span>
        <?php endif; ?>
    </a>

    <div class="food-card-content">
        <div class="food-card-rating">
            <?php if ($foodCardRatingCount > 0): ?>
                <span>
                    <i class="bi bi-star-fill"></i>
                    <?= number_format($foodCardRating, 1) ?>
                </span>

                <span class="rating-count">
                    (<?= $foodCardRatingCount ?> đánh giá)
                </span>
            <?php else: ?>
                <span class="rating-new">
                    <i class="bi bi-sparkle"></i>
                    Khám phá món ngon
                </span>
            <?php endif; ?>
        </div>

        <h3>
            <a href="<?= e($foodCardUrl) ?>">
                <?= e($foodName) ?>
            </a>
        </h3>

        <p>
            <?= e($food['description'] ?? 'Một lựa chọn hấp dẫn dành cho bạn.') ?>
        </p>

        <div class="food-card-bottom">
            <strong class="food-price">
                <?= e(format_vnd($food['price'] ?? 0)) ?>
            </strong>

            <div class="food-card-actions">
                <?php if ($foodStock > 0): ?>
                    <form
                        action="<?= e(url('cart_action.php')) ?>"
                        method="post"
                        class="food-card-quick-add"
                    >
                        <input
                            type="hidden"
                            name="_csrf"
                            value="<?= e(csrf_token()) ?>"
                        >
                        <input type="hidden" name="action" value="add">
                        <input
                            type="hidden"
                            name="food_id"
                            value="<?= $foodId ?>"
                        >
                        <input type="hidden" name="quantity" value="1">

                        <button
                            type="submit"
                            class="food-card-add-button"
                            aria-label="Thêm <?= e($foodName) ?> vào giỏ hàng"
                        >
                            <i class="bi bi-bag-plus"></i>
                        </button>
                    </form>
                <?php else: ?>
                    <span class="food-card-out-of-stock">Hết món</span>
                <?php endif; ?>

                <?php if (is_logged_in()): ?>
                    <form
                        action="<?= e(url('favorite_action.php')) ?>"
                        method="post"
                    >
                        <input
                            type="hidden"
                            name="_csrf"
                            value="<?= e(csrf_token()) ?>"
                        >
                        <input
                            type="hidden"
                            name="food_id"
                            value="<?= $foodId ?>"
                        >
                        <input
                            type="hidden"
                            name="return_slug"
                            value="<?= e(
                                $activePage === 'favorites' ? '' : $foodSlug
                            ) ?>"
                        >

                        <button
                            type="submit"
                            class="food-card-favorite-button"
                            aria-label="Thêm hoặc bỏ <?= e($foodName) ?> khỏi yêu thích"
                        >
                            <i class="bi bi-heart"></i>
                        </button>
                    </form>
                <?php else: ?>
                    <a
                        class="food-card-favorite-button"
                        href="<?= e(url('login.php')) ?>"
                        aria-label="Đăng nhập để lưu yêu thích"
                    >
                        <i class="bi bi-heart"></i>
                    </a>
                <?php endif; ?>

                <a
                    class="food-card-link"
                    href="<?= e($foodCardUrl) ?>"
                    aria-label="Xem chi tiết <?= e($foodName) ?>"
                >
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>
        </div>
    </div>
</article>
