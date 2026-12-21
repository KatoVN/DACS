<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';

$pdo = db();
$error = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$form = ['id'=>0,'name'=>'','image'=>'','status'=>'active'];
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id=:id LIMIT 1');
    $stmt->execute(['id'=>$editId]);
    $found = $stmt->fetch();
    if ($found) $form = $found;
    else { set_flash('warning','Không tìm thấy danh mục.'); redirect('admin/categories.php'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_post();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    try {
        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $imageRaw = trim((string) ($_POST['image'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'active');
            if ($name === '' || text_length($name) > 120) throw new RuntimeException('Tên danh mục là bắt buộc và không quá 120 ký tự.');
            if (!in_array($status, ['active','hidden'], true)) throw new RuntimeException('Trạng thái danh mục không hợp lệ.');
            $image = $imageRaw !== '' ? admin_validate_image_reference($imageRaw) : null;
            $slug = admin_unique_slug($pdo, 'categories', $name, $id > 0 ? $id : null);
            if ($id > 0) {
                $update = $pdo->prepare('UPDATE categories SET name=:name, slug=:slug, image=:image, status=:status WHERE id=:id');
                $update->execute(['name'=>$name,'slug'=>$slug,'image'=>$image,'status'=>$status,'id'=>$id]);
                set_flash('success','Đã cập nhật danh mục.');
            } else {
                $insert = $pdo->prepare('INSERT INTO categories (name,slug,image,status) VALUES (:name,:slug,:image,:status)');
                $insert->execute(['name'=>$name,'slug'=>$slug,'image'=>$image,'status'=>$status]);
                set_flash('success','Đã thêm danh mục mới.');
            }
            redirect('admin/categories.php');
        }
        if ($action === 'toggle' && $id > 0) {
            $stmt = $pdo->prepare("UPDATE categories SET status=CASE WHEN status='active' THEN 'hidden' ELSE 'active' END WHERE id=:id");
            $stmt->execute(['id'=>$id]);
            set_flash('success','Đã cập nhật trạng thái danh mục.');
            redirect('admin/categories.php');
        }
        if ($action === 'delete' && $id > 0) {
            try {
                $delete = $pdo->prepare('DELETE FROM categories WHERE id=:id');
                $delete->execute(['id'=>$id]);
                set_flash('success','Đã xóa danh mục.');
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $hide = $pdo->prepare("UPDATE categories SET status='hidden' WHERE id=:id");
                    $hide->execute(['id'=>$id]);
                    set_flash('warning','Danh mục đang có món ăn nên được ẩn thay vì xóa.');
                } else throw $exception;
            }
            redirect('admin/categories.php');
        }
        throw new RuntimeException('Thao tác không hợp lệ.');
    } catch (Throwable $exception) {
        error_log('[FoodieAI admin categories] '.$exception->getMessage());
        $error = (APP_DEBUG || $exception instanceof RuntimeException)
    ? $exception->getMessage()
    : 'Không thể xử lý yêu cầu danh mục. Vui lòng thử lại sau.';
        if ($action === 'save') $form = ['id'=>$id,'name'=>$_POST['name']??'','image'=>$_POST['image']??'','status'=>$_POST['status']??'active'];
    }
}
$search = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($search !== '') { $where='WHERE c.name LIKE :q1 OR c.slug LIKE :q2'; $needle='%'.$search.'%'; $params['q1']=$needle; $params['q2']=$needle; }
$stmt = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM foods f WHERE f.category_id=c.id) AS food_count FROM categories c {$where} ORDER BY c.created_at DESC, c.id DESC");
$stmt->execute($params);
$categories = $stmt->fetchAll();
$pageTitle='Quản lý danh mục'; $activeMenu='categories';
require __DIR__.'/_header.php';
?>
<div class="admin-page-heading"><div><div class="admin-eyebrow">CATEGORY MANAGEMENT</div><h1>Quản lý danh mục</h1><p>Nhóm các món ăn theo loại để khách hàng dễ dàng khám phá thực đơn.</p></div><div class="admin-actions"><a class="admin-btn admin-btn-primary" href="<?= e(url('admin/categories.php?action=create')) ?>"><i class="bi bi-plus-lg"></i> Thêm danh mục</a></div></div>
<?php if ($error!==''): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($error) ?></span></div><?php endif; ?>
<?php $showForm=(string)($_GET['action']??'')==='create' || $editId>0 || $error!==''; if ($showForm): ?>
<section class="admin-panel mb-3"><div class="admin-panel-head"><div><h2><?= (int)$form['id']>0?'Chỉnh sửa danh mục':'Thêm danh mục mới' ?></h2><p>Slug sẽ được tạo tự động từ tên danh mục.</p></div><a class="admin-btn admin-btn-light admin-btn-sm" href="<?= e(url('admin/categories.php')) ?>"><i class="bi bi-x-lg"></i> Đóng</a></div><div class="admin-panel-body"><form method="post" action="<?= e(url('admin/categories.php')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>"><div class="admin-form-grid"><div class="admin-field"><label for="categoryName">Tên danh mục *</label><input class="admin-input" id="categoryName" name="name" required maxlength="120" value="<?= e($form['name']) ?>" placeholder="Ví dụ: Món chay"></div><div class="admin-field"><label for="categoryStatus">Trạng thái</label><select class="admin-select" id="categoryStatus" name="status"><option value="active" <?= $form['status']==='active'?'selected':'' ?>>Đang hoạt động</option><option value="hidden" <?= $form['status']==='hidden'?'selected':'' ?>>Đang ẩn</option></select></div><div class="admin-field full"><label for="categoryImage">Ảnh đại diện (không bắt buộc)</label><input class="admin-input" id="categoryImage" name="image" value="<?= e($form['image']??'') ?>" placeholder="URL images.pexels.com hoặc assets/images/..."><span class="hint">Có thể để trống để sử dụng ảnh mặc định.</span></div></div><div class="admin-actions mt-4"><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-check2"></i> Lưu danh mục</button><a class="admin-btn admin-btn-light" href="<?= e(url('admin/categories.php')) ?>">Hủy</a></div></form></div></section>
<?php endif; ?>
<section class="admin-panel"><form class="admin-filterbar" method="get"><div class="admin-search"><i class="bi bi-search"></i><input class="admin-input" name="q" value="<?= e($search) ?>" placeholder="Tìm danh mục..."></div><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-search"></i> Tìm kiếm</button><a class="admin-btn admin-btn-light" href="<?= e(url('admin/categories.php')) ?>">Đặt lại</a></form><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Danh mục</th><th>Slug</th><th>Số món ăn</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>
<?php if ($categories===[]): ?><tr><td colspan="6"><div class="admin-empty"><i class="bi bi-collection"></i><strong>Chưa có danh mục phù hợp</strong><p>Thêm danh mục đầu tiên để sắp xếp thực đơn.</p></div></td></tr><?php endif; ?>
<?php foreach ($categories as $category): ?><tr><td><span class="table-primary-text"><?= e($category['name']) ?></span></td><td><span class="table-muted"><?= e($category['slug']) ?></span></td><td><strong><?= number_format((int)$category['food_count']) ?></strong></td><td><span class="admin-badge badge-<?= e(admin_status_class((string)$category['status'])) ?>"><?= e(admin_status_label((string)$category['status'])) ?></span></td><td><?= e(date('d/m/Y',strtotime((string)$category['created_at']))) ?></td><td><div class="table-actions"><a class="icon-action" href="<?= e(url('admin/categories.php?edit='.(int)$category['id'])) ?>" title="Chỉnh sửa"><i class="bi bi-pencil"></i></a><form method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><button class="icon-action" type="submit" title="Ẩn/hiện"><i class="bi bi-eye<?= $category['status']==='hidden'?'':'-slash' ?>"></i></button></form><form method="post" data-confirm="Xóa danh mục này? Nếu danh mục đang có món ăn, hệ thống sẽ ẩn danh mục thay vì xóa."><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><button class="icon-action danger" type="submit" title="Xóa"><i class="bi bi-trash3"></i></button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><div class="admin-table-foot"><span><?= count($categories) ?> danh mục</span><span>Ẩn danh mục sẽ không ảnh hưởng đến dữ liệu đơn hàng cũ.</span></div></section>
<?php require __DIR__.'/_footer.php'; ?>
