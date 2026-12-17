<?php
declare(strict_types=1);

/** Danh muc dang hoat dong, kem so mon an. */
function catalog_categories(PDO $pdo): array
{
    $sql = <<<'SQL'
        SELECT c.id, c.name, c.slug, c.image, COUNT(f.id) AS food_count
        FROM categories c
        LEFT JOIN foods f
            ON f.category_id = c.id
            AND f.status = 'available'
        WHERE c.status = 'active'
        GROUP BY c.id, c.name, c.slug, c.image
        ORDER BY c.id ASC
    SQL;

    return $pdo->query($sql)->fetchAll();
}

/** Lay so lieu tong quan phuc vu trang chu. */
function catalog_summary(PDO $pdo): array
{
    $foodCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM foods f INNER JOIN categories c ON c.id = f.category_id WHERE f.status = 'available' AND c.status = 'active'"
    )->fetchColumn();

    $categoryCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM categories WHERE status = 'active'"
    )->fetchColumn();

    return [
        'food_count' => $foodCount,
        'category_count' => $categoryCount,
    ];
}

/**
 * Tim kiem va phan trang mon an.
 * Cac truong sort duoc doi chieu voi whitelist, khong noi chuoi tu dau vao.
 */
function catalog_foods(PDO $pdo, array $filters = []): array
{
    $query = trim((string) ($filters['q'] ?? ''));
    $categorySlug = trim((string) ($filters['category'] ?? ''));
    $minPrice = $filters['min_price'] ?? null;
    $maxPrice = $filters['max_price'] ?? null;
    $sort = (string) ($filters['sort'] ?? 'recommended');
    $page = max(1, (int) ($filters['page'] ?? 1));
    $perPage = min(24, max(1, (int) ($filters['per_page'] ?? 9)));

    $where = ["f.status = 'available'", "c.status = 'active'"];
    $params = [];

    if ($query !== '') {
        $where[] = '(f.name LIKE :keyword_name OR f.description LIKE :keyword_description)';
        $searchValue = '%' . $query . '%';
        $params['keyword_name'] = $searchValue;
        $params['keyword_description'] = $searchValue;
    }

    if ($categorySlug !== '') {
        $where[] = 'c.slug = :category_slug';
        $params['category_slug'] = $categorySlug;
    }

    if (is_numeric($minPrice) && (float) $minPrice >= 0) {
        $where[] = 'f.price >= :min_price';
        $params['min_price'] = (string) $minPrice;
    }

    if (is_numeric($maxPrice) && (float) $maxPrice >= 0) {
        $where[] = 'f.price <= :max_price';
        $params['max_price'] = (string) $maxPrice;
    }

    $whereSql = implode(' AND ', $where);

    $countSql = "
        SELECT COUNT(*)
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        WHERE {$whereSql}
    ";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sortOptions = [
        'recommended' => 'average_rating DESC, review_count DESC, f.id ASC',
        'price_asc' => 'f.price ASC, f.id ASC',
        'price_desc' => 'f.price DESC, f.id DESC',
        'name_asc' => 'f.name ASC',
        'newest' => 'f.created_at DESC, f.id DESC',
    ];
    $orderBy = $sortOptions[$sort] ?? $sortOptions['recommended'];

    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $sql = <<<SQL
        SELECT
            f.id, f.category_id, f.name, f.slug, f.description,
            f.price, f.image, f.stock, f.status, f.created_at,
            c.name AS category_name,
            c.slug AS category_slug,
            COALESCE(AVG(r.rating), 0) AS average_rating,
            COUNT(r.id) AS review_count
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        LEFT JOIN reviews r
            ON r.food_id = f.id
            AND r.status = 'visible'
        WHERE {$whereSql}
        GROUP BY f.id, c.name, c.slug
        ORDER BY {$orderBy}
        LIMIT :limit OFFSET :offset
    SQL;

    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $value) {
        $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'items' => $stmt->fetchAll(),
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $pages,
    ];
}

/** Lay chi tiet mot mon an bang slug. */
function catalog_food_by_slug(PDO $pdo, string $slug): ?array
{
    $sql = <<<'SQL'
        SELECT
            f.id, f.category_id, f.name, f.slug, f.description,
            f.price, f.image, f.stock, f.status, f.created_at,
            c.name AS category_name,
            c.slug AS category_slug,
            COALESCE(AVG(r.rating), 0) AS average_rating,
            COUNT(r.id) AS review_count
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        LEFT JOIN reviews r
            ON r.food_id = f.id
            AND r.status = 'visible'
        WHERE f.slug = :slug
            AND f.status = 'available'
            AND c.status = 'active'
        GROUP BY f.id, c.name, c.slug
        LIMIT 1
    SQL;

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['slug' => $slug]);
    $food = $stmt->fetch();

    return $food ?: null;
}

/** Lay cac danh gia cong khai cua mot mon an. */
function catalog_reviews(PDO $pdo, int $foodId, int $limit = 5): array
{
    $stmt = $pdo->prepare(<<<'SQL'
        SELECT r.rating, r.comment, r.created_at, u.full_name
        FROM reviews r
        INNER JOIN users u ON u.id = r.user_id
        WHERE r.food_id = :food_id AND r.status = 'visible'
        ORDER BY r.created_at DESC
        LIMIT :limit
    SQL);
    $stmt->bindValue(':food_id', $foodId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', max(1, min(10, $limit)), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/** Mon an cung danh muc, loai tru mon hien tai. */
function catalog_related_foods(PDO $pdo, int $categoryId, int $excludeFoodId, int $limit = 4): array
{
    $stmt = $pdo->prepare(<<<'SQL'
        SELECT
            f.id, f.category_id, f.name, f.slug, f.description,
            f.price, f.image, f.stock,
            c.name AS category_name,
            c.slug AS category_slug,
            COALESCE(AVG(r.rating), 0) AS average_rating,
            COUNT(r.id) AS review_count
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        LEFT JOIN reviews r
            ON r.food_id = f.id AND r.status = 'visible'
        WHERE f.category_id = :category_id
            AND f.id <> :exclude_id
            AND f.status = 'available'
            AND c.status = 'active'
        GROUP BY f.id, c.name, c.slug
        ORDER BY f.id ASC
        LIMIT :limit
    SQL);
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':exclude_id', $excludeFoodId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', max(1, min(8, $limit)), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/** Icon minh hoa cho danh muc, khong phu thuoc thu vien icon ben ngoai. */
function category_emoji(string $slug): string
{
    return match ($slug) {
        'mon-chinh' => '🍱',
        'do-an-nhanh' => '🍔',
        'mon-nuoc' => '🍜',
        'do-uong' => '🧋',
        'trang-mieng' => '🍰',
        'mon-an-nhe' => '🥢',
        default => '🍽️',
    };
}
