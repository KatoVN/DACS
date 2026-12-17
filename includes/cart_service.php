<?php
declare(strict_types=1);

/**
 * Cart service: khach chua dang nhap luu gio hang trong session;
 * khi dang nhap, gio hang duoc dong bo vao bang cart_items.
 */

function cart_guest_items(): array
{
    $cart = $_SESSION['guest_cart'] ?? [];
    if (!is_array($cart)) {
        return [];
    }

    $normalized = [];
    foreach ($cart as $foodId => $quantity) {
        $foodId = (int) $foodId;
        $quantity = (int) $quantity;
        if ($foodId > 0 && $quantity > 0) {
            $normalized[$foodId] = min(99, $quantity);
        }
    }

    $_SESSION['guest_cart'] = $normalized;
    return $normalized;
}

/** Lay cac dong gio hang va thong tin moi nhat tu database. */
function cart_get_items(PDO $pdo): array
{
    $user = current_user();

    if ($user !== null) {
        $stmt = $pdo->prepare(<<<'SQL'
            SELECT
                ci.id AS cart_item_id,
                ci.food_id,
                ci.quantity,
                f.name,
                f.slug,
                f.description,
                f.price,
                f.image,
                f.stock,
                f.status AS food_status,
                c.name AS category_name,
                c.status AS category_status,
                (f.status = 'available' AND c.status = 'active' AND f.stock >= ci.quantity AND f.stock > 0) AS can_checkout,
                (f.status = 'available' AND c.status = 'active' AND f.stock > 0) AS can_adjust,
                (f.price * ci.quantity) AS line_total
            FROM cart_items ci
            INNER JOIN foods f ON f.id = ci.food_id
            INNER JOIN categories c ON c.id = f.category_id
            WHERE ci.user_id = :user_id
            ORDER BY ci.updated_at DESC, ci.id DESC
        SQL);
        $stmt->execute(['user_id' => (int) $user['id']]);
        return $stmt->fetchAll();
    }

    $guestCart = cart_guest_items();
    if ($guestCart === []) {
        return [];
    }

    $ids = array_keys($guestCart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(<<<SQL
        SELECT
            f.id AS food_id,
            f.name,
            f.slug,
            f.description,
            f.price,
            f.image,
            f.stock,
            f.status AS food_status,
            c.name AS category_name,
            c.status AS category_status
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        WHERE f.id IN ({$placeholders})
    SQL);
    $stmt->execute($ids);
    $foods = [];
    foreach ($stmt->fetchAll() as $food) {
        $foods[(int) $food['food_id']] = $food;
    }

    $items = [];
    foreach ($guestCart as $foodId => $quantity) {
        if (!isset($foods[$foodId])) {
            continue;
        }
        $food = $foods[$foodId];
        $food['cart_item_id'] = null;
        $food['quantity'] = $quantity;
        $food['can_checkout'] = (int) (
            $food['food_status'] === 'available'
            && $food['category_status'] === 'active'
            && (int) $food['stock'] >= $quantity
            && (int) $food['stock'] > 0
        );
        $food['can_adjust'] = (int) (
            $food['food_status'] === 'available'
            && $food['category_status'] === 'active'
            && (int) $food['stock'] > 0
        );
        $food['line_total'] = (float) $food['price'] * $quantity;
        $items[] = $food;
    }

    return $items;
}

function cart_count(PDO $pdo): int
{
    $user = current_user();
    if ($user === null) {
        return array_sum(cart_guest_items());
    }

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = :user_id');
    $stmt->execute(['user_id' => (int) $user['id']]);
    return (int) $stmt->fetchColumn();
}

/** Them mon vao gio. $quantity duoc gioi han theo ton kho va toi da 99. */
function cart_add(PDO $pdo, int $foodId, int $quantity = 1): array
{
    $quantity = max(1, min(99, $quantity));
    $user = current_user();

    if ($user === null) {
        $stmt = $pdo->prepare(<<<'SQL'
            SELECT f.id, f.stock, f.status, c.status AS category_status
            FROM foods f
            INNER JOIN categories c ON c.id = f.category_id
            WHERE f.id = :food_id
            LIMIT 1
        SQL);
        $stmt->execute(['food_id' => $foodId]);
        $food = $stmt->fetch();
        if (!$food || $food['status'] !== 'available' || $food['category_status'] !== 'active') {
            return ['ok' => false, 'message' => 'Món ăn hiện không khả dụng.'];
        }

        $stock = (int) $food['stock'];
        if ($stock < 1) {
            return ['ok' => false, 'message' => 'Món ăn đã hết hàng.'];
        }

        $cart = cart_guest_items();
        $oldQuantity = (int) ($cart[$foodId] ?? 0);
        $newQuantity = min(99, $stock, $oldQuantity + $quantity);
        $cart[$foodId] = $newQuantity;
        $_SESSION['guest_cart'] = $cart;
        $message = $newQuantity === $oldQuantity
            ? 'Số lượng trong giỏ đã đạt mức tồn kho tối đa.'
            : 'Đã thêm món vào giỏ hàng.';
        return ['ok' => true, 'message' => $message];
    }

    $pdo->beginTransaction();
    try {
        $foodStmt = $pdo->prepare(<<<'SQL'
            SELECT f.id, f.stock, f.status, c.status AS category_status
            FROM foods f
            INNER JOIN categories c ON c.id = f.category_id
            WHERE f.id = :food_id
            LIMIT 1
            FOR UPDATE
        SQL);
        $foodStmt->execute(['food_id' => $foodId]);
        $food = $foodStmt->fetch();

        if (!$food || $food['status'] !== 'available' || $food['category_status'] !== 'active') {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Món ăn hiện không khả dụng.'];
        }

        $stock = (int) $food['stock'];
        if ($stock < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Món ăn đã hết hàng.'];
        }

        $userId = (int) $user['id'];
        $existingStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = :user_id AND food_id = :food_id FOR UPDATE');
        $existingStmt->execute(['user_id' => $userId, 'food_id' => $foodId]);
        $existing = $existingStmt->fetch();

        $oldQuantity = (int) ($existing['quantity'] ?? 0);
        if ($existing) {
            $newQuantity = min(99, $stock, $oldQuantity + $quantity);
            $updateStmt = $pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE id = :id AND user_id = :user_id');
            $updateStmt->execute(['quantity' => $newQuantity, 'id' => (int) $existing['id'], 'user_id' => $userId]);
        } else {
            $newQuantity = min(99, $stock, $quantity);
            $insertStmt = $pdo->prepare('INSERT INTO cart_items (user_id, food_id, quantity) VALUES (:user_id, :food_id, :quantity)');
            $insertStmt->execute(['user_id' => $userId, 'food_id' => $foodId, 'quantity' => $newQuantity]);
        }

        $pdo->commit();
        $message = $newQuantity === $oldQuantity
            ? 'Số lượng trong giỏ đã đạt mức tồn kho tối đa.'
            : 'Đã thêm món vào giỏ hàng.';
        return ['ok' => true, 'message' => $message];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function cart_update_quantity(PDO $pdo, int $foodId, int $quantity): array
{
    if ($quantity < 1 || $quantity > 99) {
        return ['ok' => false, 'message' => 'Số lượng phải từ 1 đến 99.'];
    }

    $stmt = $pdo->prepare(<<<'SQL'
        SELECT f.stock, f.status, c.status AS category_status
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        WHERE f.id = :food_id
        LIMIT 1
    SQL);
    $stmt->execute(['food_id' => $foodId]);
    $food = $stmt->fetch();

    if (!$food) {
        return ['ok' => false, 'message' => 'Không tìm thấy món ăn.'];
    }
    if ($food['status'] !== 'available' || $food['category_status'] !== 'active') {
        return ['ok' => false, 'message' => 'Món ăn hiện không khả dụng.'];
    }
    if ((int) $food['stock'] < $quantity) {
        return ['ok' => false, 'message' => 'Số lượng vượt quá tồn kho hiện tại (' . (int) $food['stock'] . ').'];
    }

    $user = current_user();
    if ($user === null) {
        $cart = cart_guest_items();
        if (!array_key_exists($foodId, $cart)) {
            return ['ok' => false, 'message' => 'Món ăn không còn trong giỏ hàng.'];
        }
        $cart[$foodId] = $quantity;
        $_SESSION['guest_cart'] = $cart;
        return ['ok' => true, 'message' => 'Đã cập nhật giỏ hàng.'];
    }

    $updateStmt = $pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE user_id = :user_id AND food_id = :food_id');
    $updateStmt->execute([
        'quantity' => $quantity,
        'user_id' => (int) $user['id'],
        'food_id' => $foodId,
    ]);

    $existsStmt = $pdo->prepare('SELECT id FROM cart_items WHERE user_id = :user_id AND food_id = :food_id LIMIT 1');
    $existsStmt->execute(['user_id' => (int) $user['id'], 'food_id' => $foodId]);
    return $existsStmt->fetchColumn()
        ? ['ok' => true, 'message' => 'Đã cập nhật giỏ hàng.']
        : ['ok' => false, 'message' => 'Không tìm thấy món ăn trong giỏ hàng.'];
}

function cart_remove(PDO $pdo, int $foodId): bool
{
    $user = current_user();
    if ($user === null) {
        $cart = cart_guest_items();
        unset($cart[$foodId]);
        $_SESSION['guest_cart'] = $cart;
        return true;
    }

    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id AND food_id = :food_id');
    $stmt->execute(['user_id' => (int) $user['id'], 'food_id' => $foodId]);
    return $stmt->rowCount() > 0;
}

/**
 * Hop nhat gio hang tam cua khach vao gio hang database sau khi dang nhap.
 * Moi mon duoc kiem tra lai trang thai va ton kho tren server.
 */
function cart_merge_guest_cart(PDO $pdo, int $userId): void
{
    $guestCart = cart_guest_items();
    if ($guestCart === []) {
        return;
    }

    $pdo->beginTransaction();
    try {
        foreach ($guestCart as $foodId => $guestQuantity) {
            $foodStmt = $pdo->prepare(<<<'SQL'
                SELECT f.stock, f.status, c.status AS category_status
                FROM foods f
                INNER JOIN categories c ON c.id = f.category_id
                WHERE f.id = :food_id
                LIMIT 1
                FOR UPDATE
            SQL);
            $foodStmt->execute(['food_id' => $foodId]);
            $food = $foodStmt->fetch();

            if (!$food || $food['status'] !== 'available' || $food['category_status'] !== 'active' || (int) $food['stock'] < 1) {
                continue;
            }

            $existingStmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = :user_id AND food_id = :food_id FOR UPDATE');
            $existingStmt->execute(['user_id' => $userId, 'food_id' => $foodId]);
            $existing = $existingStmt->fetch();
            $quantity = min(99, (int) $food['stock'], $guestQuantity + (int) ($existing['quantity'] ?? 0));

            if ($existing) {
                $updateStmt = $pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE id = :id');
                $updateStmt->execute(['quantity' => $quantity, 'id' => (int) $existing['id']]);
            } else {
                $insertStmt = $pdo->prepare('INSERT INTO cart_items (user_id, food_id, quantity) VALUES (:user_id, :food_id, :quantity)');
                $insertStmt->execute(['user_id' => $userId, 'food_id' => $foodId, 'quantity' => $quantity]);
            }
        }

        $pdo->commit();
        unset($_SESSION['guest_cart']);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
