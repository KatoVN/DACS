<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';

$pdo = db();
$error = '';
$removeImageChecked = false;
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$foodForm = [
    'id' => 0, 'category_id' => '', 'name' => '', 'description' => '',
    'price' => '', 'image' => '', 'stock' => '0', 'status' => 'available',
];
if ($editId && $editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM foods WHERE id = :id LIMIT 1');
    $editStmt->execute(['id' => $editId]);
    $found = $editStmt->fetch();
    if ($found) {
        $foodForm = $found;
    } else {
        set_flash('warning', 'Không tìm thấy món ăn cần chỉnh sửa.');
        redirect('admin/foods.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    try {
        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            $priceRaw = trim((string) ($_POST['price'] ?? ''));
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $status = (string) ($_POST['status'] ?? 'available');
            $imageReference = (string) ($_POST['image'] ?? '');
            $removeImage = isset($_POST['remove_image']) && (string) $_POST['remove_image'] === '1';

            if ($name === '' || text_length($name) > 180) {
                throw new RuntimeException('Tên món ăn là bắt buộc và không vượt quá 180 ký tự.');
            }
            if (!$categoryId || $categoryId < 1) {
                throw new RuntimeException('Vui lòng chọn danh mục hợp lệ.');
            }

            $oldCategoryId = 0;
            $oldImage = '';
            if ($id > 0) {
                $oldStmt = $pdo->prepare('SELECT category_id, image FROM foods WHERE id = :id LIMIT 1');
                $oldStmt->execute(['id' => $id]);
                $old = $oldStmt->fetch();
                if (!$old) {
                    throw new RuntimeException('Món ăn không còn tồn tại.');
                }
                $oldCategoryId = (int) $old['category_id'];
                $oldImage = (string) ($old['image'] ?? '');
            }

            $categoryStmt = $pdo->prepare('SELECT id, status FROM categories WHERE id = :id LIMIT 1');
            $categoryStmt->execute(['id' => $categoryId]);
            $categoryRow = $categoryStmt->fetch();
            if (!$categoryRow) {
                throw new RuntimeException('Danh mục không tồn tại.');
            }
            $keepingCurrentCategory = ($id > 0 && (int) $categoryId === $oldCategoryId);
            if ($categoryRow['status'] !== 'active' && !$keepingCurrentCategory) {
                throw new RuntimeException('Danh mục đang bị ẩn, không thể gán cho món ăn.');
            }

            if (!is_numeric($priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 9999999999) {
                throw new RuntimeException('Giá món ăn phải lớn hơn 0 và hợp lệ.');
            }
            if ($stock === false || $stock < 0 || $stock > 1000000) {
                throw new RuntimeException('Số lượng tồn kho phải là số nguyên từ 0 đến 1.000.000.');
            }
            if (!in_array($status, ['available', 'hidden'], true)) {
                throw new RuntimeException('Trạng thái món ăn không hợp lệ.');
            }
            if (text_length($description) > 5000) {
                throw new RuntimeException('Mô tả không được vượt quá 5.000 ký tự.');
            }

            $image = $oldImage !== '' ? $oldImage : null;
            $newUpload = admin_store_food_image($_FILES['food_image'] ?? []);
            if ($newUpload !== null) {
                $image = $newUpload;
            } elseif ($removeImage) {
                $image = null;
            } elseif (trim($imageReference) !== '') {
                $image = admin_validate_image_reference($imageReference);
            } elseif ($id === 0) {
                $image = null;
            }
            $slug = admin_unique_slug($pdo, 'foods', $name, $id > 0 ? $id : null);

            if ($id > 0) {
                $update = $pdo->prepare('UPDATE foods SET category_id=:category_id, name=:name, slug=:slug, description=:description, price=:price, image=:image, stock=:stock, status=:status WHERE id=:id');
                $update->execute([
                    'category_id' => $categoryId, 'name' => $name, 'slug' => $slug,
                    'description' => $description !== '' ? $description : null,
                    'price' => number_format((float) $priceRaw, 2, '.', ''), 'image' => $image,
                    'stock' => $stock, 'status' => $status, 'id' => $id,
                ]);
                $message = 'Đã cập nhật món ăn.';
            } else {
                $insert = $pdo->prepare('INSERT INTO foods (category_id, name, slug, description, price, image, stock, status) VALUES (:category_id,:name,:slug,:description,:price,:image,:stock,:status)');
                $insert->execute([
                    'category_id' => $categoryId, 'name' => $name, 'slug' => $slug,
                    'description' => $description !== '' ? $description : null,
                    'price' => number_format((float) $priceRaw, 2, '.', ''), 'image' => $image,
                    'stock' => $stock, 'status' => $status,
                ]);
                $message = 'Đã thêm món ăn mới.';
            }
            if ($oldImage !== '' && $image !== $oldImage && str_starts_with($oldImage, 'uploads/foods/')) {
                $oldFile = dirname(__DIR__) . '/' . $oldImage;
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            set_flash('success', $message);
            redirect('admin/foods.php');
        }

        if ($action === 'toggle' && $id > 0) {
            $stmt = $pdo->prepare("UPDATE foods SET status = CASE WHEN status='available' THEN 'hidden' ELSE 'available' END WHERE id=:id");
            $stmt->execute(['id' => $id]);
            set_flash('success', 'Đã cập nhật trạng thái món ăn.');
            redirect('admin/foods.php');
        }

        if ($action === 'delete' && $id > 0) {
            $stmt = $pdo->prepare('SELECT image FROM foods WHERE id=:id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) throw new RuntimeException('Món ăn không tồn tại.');
            try {
                $delete = $pdo->prepare('DELETE FROM foods WHERE id=:id');
                $delete->execute(['id' => $id]);
                $image = (string) ($row['image'] ?? '');
                if (str_starts_with($image, 'uploads/foods/')) {
                    $filePath = dirname(__DIR__) . '/' . $image;
                    if (is_file($filePath)) @unlink($filePath);
                }
                set_flash('success', 'Đã xóa món ăn.');
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $hide = $pdo->prepare("UPDATE foods SET status='hidden' WHERE id=:id");
                    $hide->execute(['id' => $id]);
                    set_flash('warning', 'Món đã có trong lịch sử đơn hàng nên được ẩn thay vì xóa để bảo toàn dữ liệu.');
                } else {
                    throw $exception;
                }
            }
            redirect('admin/foods.php');
        }
        throw new RuntimeException('Thao tác không hợp lệ.');
    } catch (Throwable $exception) {
        error_log('[FoodieAI admin foods] ' . $exception->getMessage());
        $error = (APP_DEBUG || $exception instanceof RuntimeException)
            ? $exception->getMessage()
            : 'Không thể xử lý món ăn. Vui lòng thử lại sau.';
        if ($action === 'save') {
            $removeImageChecked = isset($_POST['remove_image']) && (string) $_POST['remove_image'] === '1';
            $foodForm = array_merge($foodForm, [
                'id' => $id, 'category_id' => $_POST['category_id'] ?? '',
                'name' => $_POST['name'] ?? '', 'description' => $_POST['description'] ?? '',
                'price' => $_POST['price'] ?? '', 'stock' => $_POST['stock'] ?? '0',
                'status' => $_POST['status'] ?? 'available', 'image' => $_POST['image'] ?? ($foodForm['image'] ?? ''),
            ]);
        }
    }
}

$categoriesStmt = $pdo->prepare("SELECT id, name, status FROM categories WHERE status='active' OR id=:selected_id ORDER BY name");
$categoriesStmt->execute(['selected_id' => (int) ($foodForm['category_id'] ?? 0)]);
$categories = $categoriesStmt->fetchAll();
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$categoryFilter = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT);
$lowStockOnly = (string) ($_GET['stock'] ?? '') === 'low';
$where = [];
$params = [];
if ($search !== '') { $where[] = '(f.name LIKE :q1 OR f.slug LIKE :q2 OR c.name LIKE :q3)'; $needle = '%' . $search . '%'; $params['q1'] = $needle; $params['q2'] = $needle; $params['q3'] = $needle; }
if (in_array($statusFilter, ['available', 'hidden'], true)) { $where[] = 'f.status=:status'; $params['status'] = $statusFilter; }
if ($categoryFilter && $categoryFilter > 0) { $where[] = 'f.category_id=:category_id'; $params['category_id'] = $categoryFilter; }
if ($lowStockOnly) { $where[] = 'f.stock <= 5'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM foods f INNER JOIN categories c ON c.id=f.category_id {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$listStmt = $pdo->prepare("SELECT f.*, c.name AS category_name FROM foods f INNER JOIN categories c ON c.id=f.category_id {$whereSql} ORDER BY f.created_at DESC, f.id DESC LIMIT {$perPage} OFFSET {$offset}");
$listStmt->execute($params);
$foods = $listStmt->fetchAll();

$placeholderImageUrl = url('assets/images/food-placeholder.svg');
$currentPreviewUrl = !empty($foodForm['image']) ? food_image_src((string) $foodForm['image']) : $placeholderImageUrl;

$pageTitle = 'Quản lý món ăn';
$activeMenu = 'foods';
require __DIR__ . '/_header.php';
?>
<div class="admin-page-heading"><div><div class="admin-eyebrow">MENU MANAGEMENT</div><h1>Quản lý món ăn</h1><p>Thêm mới, chỉnh sửa thông tin, cập nhật giá bán và kiểm soát tồn kho.</p></div><div class="admin-actions"><a class="admin-btn admin-btn-light" href="<?= e(url('admin/foods.php?stock=low')) ?>"><i class="bi bi-exclamation-triangle"></i> Tồn kho thấp</a><a class="admin-btn admin-btn-primary" href="<?= e(url('admin/foods.php?action=create')) ?>"><i class="bi bi-plus-lg"></i> Thêm món ăn</a></div></div>
<?php if ($error !== ''): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($error) ?></span></div><?php endif; ?>
<?php $showForm = (string) ($_GET['action'] ?? '') === 'create' || $editId > 0 || $error !== ''; ?>
<?php if ($showForm): ?>
<section class="admin-panel mb-3"><div class="admin-panel-head"><div><h2><?= (int) ($foodForm['id'] ?? 0) > 0 ? 'Chỉnh sửa món ăn' : 'Thêm món ăn mới' ?></h2><p>Nhập thông tin cần thiết để hiển thị món trên thực đơn.</p></div><a class="admin-btn admin-btn-light admin-btn-sm" href="<?= e(url('admin/foods.php')) ?>"><i class="bi bi-x-lg"></i> Đóng</a></div><div class="admin-panel-body">
<form method="post" enctype="multipart/form-data" action="<?= e(url('admin/foods.php')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($foodForm['id'] ?? 0) ?>">
<div class="admin-form-grid">
<div class="admin-field"><label for="foodName">Tên món ăn *</label><input class="admin-input" id="foodName" name="name" maxlength="180" required value="<?= e($foodForm['name'] ?? '') ?>" placeholder="Ví dụ: Phở bò truyền thống"></div>
<div class="admin-field"><label for="foodCategory">Danh mục *</label><select class="admin-select" id="foodCategory" name="category_id" required><option value="">Chọn danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (string) ($foodForm['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?><?= $category['status'] !== 'active' ? ' (Đang ẩn)' : '' ?></option><?php endforeach; ?></select></div>
<div class="admin-field"><label for="foodPrice">Giá bán (VND) *</label><input class="admin-input" id="foodPrice" type="number" name="price" min="1000" max="9999999999" step="1" required value="<?= e($foodForm['price'] ?? '') ?>" placeholder="65000"></div>
<div class="admin-field"><label for="foodStock">Số lượng tồn kho *</label><input class="admin-input" id="foodStock" type="number" name="stock" min="0" max="1000000" step="1" required value="<?= e($foodForm['stock'] ?? '0') ?>"></div>
<div class="admin-field full"><label for="foodDescription">Mô tả món ăn</label><textarea class="admin-textarea" id="foodDescription" name="description" maxlength="5000" placeholder="Mô tả ngắn về thành phần, hương vị..."><?= e($foodForm['description'] ?? '') ?></textarea></div>
<div class="admin-field">
    <label for="foodImageFile">Tải ảnh món ăn</label>
    <input class="admin-input" id="foodImageFile" type="file" name="food_image" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input="#foodImagePreview">
    <span class="hint">JPG, PNG, WEBP hoặc GIF · tối đa 4 MB.</span>
    <div>
        <img id="foodImagePreview" class="image-preview" src="<?= e($removeImageChecked ? $placeholderImageUrl : $currentPreviewUrl) ?>" data-original-src="<?= e($currentPreviewUrl) ?>" data-placeholder-src="<?= e($placeholderImageUrl) ?>" alt="Ảnh xem trước">
    </div>
    <?php if ((int) ($foodForm['id'] ?? 0) > 0 && !empty($foodForm['image'])): ?>
        <label class="d-inline-flex align-items-center gap-2 mt-2" style="font-size:12px;font-weight:600;color:#b91c1c;cursor:pointer;">
            <input type="checkbox" name="remove_image" value="1" id="foodRemoveImage" <?= $removeImageChecked ? 'checked' : '' ?>>
            <span>Xóa ảnh hiện tại (dùng ảnh mặc định)</span>
        </label>
    <?php endif; ?>
</div>
<div class="admin-field"><label for="foodImageUrl">Hoặc đường dẫn ảnh</label><input class="admin-input" id="foodImageUrl" name="image" value="<?= e($foodForm['image'] ?? '') ?>" placeholder="URL images.pexels.com hoặc uploads/... "><span class="hint">Nếu tải ảnh mới lên, ảnh tải lên sẽ được ưu tiên.</span></div>
<div class="admin-field"><label for="foodStatus">Trạng thái</label><select class="admin-select" id="foodStatus" name="status"><option value="available" <?= ($foodForm['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>Đang bán</option><option value="hidden" <?= ($foodForm['status'] ?? 'available') === 'hidden' ? 'selected' : '' ?>>Ẩn khỏi thực đơn</option></select></div>
</div><div class="admin-actions mt-4"><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu món ăn</button><a class="admin-btn admin-btn-light" href="<?= e(url('admin/foods.php')) ?>">Hủy</a></div>
</form></div></section>
<?php endif; ?>
<section class="admin-panel"><form class="admin-filterbar" method="get"><div class="admin-search"><i class="bi bi-search"></i><input class="admin-input" type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm theo tên món hoặc danh mục..."></div><select class="admin-select" name="category"><option value="">Tất cả danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?><?= $category['status'] !== 'active' ? ' (Đang ẩn)' : '' ?></option><?php endforeach; ?></select><select class="admin-select" name="status"><option value="">Tất cả trạng thái</option><option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Đang bán</option><option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Đang ẩn</option></select><?php if ($lowStockOnly): ?><input type="hidden" name="stock" value="low"><?php endif; ?><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button><a class="admin-btn admin-btn-light" href="<?= e(url('admin/foods.php')) ?>">Đặt lại</a></form>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Món ăn</th><th>Danh mục</th><th>Giá bán</th><th>Tồn kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php if ($foods === []): ?><tr><td colspan="6"><div class="admin-empty"><i class="bi bi-egg-fried"></i><strong>Không tìm thấy món ăn</strong><p>Thử thay đổi từ khóa hoặc thêm món mới.</p></div></td></tr><?php endif; ?>
<?php foreach ($foods as $food): ?><tr><td><div class="table-food"><img src="<?= e(food_image_src((string) $food['image'])) ?>" alt="<?= e($food['name']) ?>"><div><strong><?= e($food['name']) ?></strong><small>#<?= (int) $food['id'] ?> · <?= e($food['slug']) ?></small></div></div></td><td><?= e($food['category_name']) ?></td><td><strong><?= e(format_vnd($food['price'])) ?></strong></td><td><span class="<?= (int) $food['stock'] <= 5 ? 'inventory-low' : '' ?>"><?= number_format((int) $food['stock']) ?></span></td><td><span class="admin-badge badge-<?= e(admin_status_class((string) $food['status'])) ?>"><?= e(admin_status_label((string) $food['status'])) ?></span></td><td><div class="table-actions"><a class="icon-action" href="<?= e(url('admin/foods.php?edit=' . (int) $food['id'])) ?>" title="Chỉnh sửa"><i class="bi bi-pencil"></i></a><form method="post" action="<?= e(url('admin/foods.php')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $food['id'] ?>"><button class="icon-action" type="submit" title="Ẩn/hiện"><i class="bi bi-eye<?= $food['status'] === 'hidden' ? '' : '-slash' ?>"></i></button></form><form method="post" action="<?= e(url('admin/foods.php')) ?>" data-confirm="Bạn muốn xóa món này? Nếu món đã có trong đơn hàng, hệ thống sẽ tự động ẩn thay vì xóa."><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $food['id'] ?>"><button class="icon-action danger" type="submit" title="Xóa"><i class="bi bi-trash3"></i></button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><div class="admin-table-foot"><span>Hiển thị <?= $total ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $total) ?> trong <?= number_format($total) ?> món ăn</span><?php admin_pagination($page, $totalPages, url('admin/foods.php?' . http_build_query(array_filter(['q'=>$search,'category'=>$categoryFilter,'status'=>$statusFilter,'stock'=>$lowStockOnly?'low':null])))); ?></div></section>
<?php if ($showForm): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const removeCheckbox = document.getElementById('foodRemoveImage');
    const fileInput = document.getElementById('foodImageFile');
    const urlInput = document.getElementById('foodImageUrl');
    const preview = document.getElementById('foodImagePreview');
    if (!removeCheckbox || !preview) return;

    const syncRemoveState = () => {
        if (removeCheckbox.checked) {
            preview.src = preview.dataset.placeholderSrc || preview.src;
            if (urlInput) {
                urlInput.readOnly = true;
                urlInput.style.opacity = '0.55';
            }
        } else {
            if (!fileInput?.files?.length) {
                preview.src = preview.dataset.originalSrc || preview.src;
            }
            if (urlInput) {
                urlInput.readOnly = false;
                urlInput.style.opacity = '';
            }
        }
    };

    removeCheckbox.addEventListener('change', syncRemoveState);
    fileInput?.addEventListener('change', () => {
        if (fileInput.files?.length) {
            removeCheckbox.checked = false;
            if (urlInput) {
                urlInput.readOnly = false;
                urlInput.style.opacity = '';
            }
        }
    });
    syncRemoveState();
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>