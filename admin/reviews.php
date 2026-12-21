<?php
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/_functions.php';
$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
    admin_require_post();
    $reviewId=filter_var($_POST['review_id']??null,FILTER_VALIDATE_INT);
    $action=(string)($_POST['action']??'');
    try{
        if(!$reviewId||$reviewId<1||$action!=='toggle')throw new RuntimeException('Yêu cầu cập nhật đánh giá không hợp lệ.');
        $stmt=$pdo->prepare("UPDATE reviews SET status=CASE WHEN status='visible' THEN 'hidden' ELSE 'visible' END WHERE id=:id");
        $stmt->execute(['id'=>(int)$reviewId]);
        if($stmt->rowCount()===0)throw new RuntimeException('Không tìm thấy đánh giá.');
        set_flash('success','Đã cập nhật trạng thái đánh giá.');
    }catch (Throwable $exception) {
    error_log('[FoodieAI admin reviews] ' . $exception->getMessage());
    set_flash(
        'danger',
        (APP_DEBUG || $exception instanceof RuntimeException)
            ? $exception->getMessage()
            : 'Không thể cập nhật đánh giá. Vui lòng thử lại sau.'
    );
}
    redirect('admin/reviews.php');
}
$search=trim((string)($_GET['q']??''));$statusFilter=(string)($_GET['status']??'');$ratingFilter=filter_var($_GET['rating']??null,FILTER_VALIDATE_INT);
$where=[];$params=[];
if($search!==''){$where[]='(f.name LIKE :q1 OR u.full_name LIKE :q2 OR r.comment LIKE :q3)';$needle='%'.$search.'%';$params['q1']=$needle;$params['q2']=$needle;$params['q3']=$needle;}
if(in_array($statusFilter,['visible','hidden'],true)){$where[]='r.status=:status';$params['status']=$statusFilter;}
if($ratingFilter&&$ratingFilter>=1&&$ratingFilter<=5){$where[]='r.rating=:rating';$params['rating']=$ratingFilter;}
$whereSql=$where?'WHERE '.implode(' AND ',$where):'';
$count=$pdo->prepare("SELECT COUNT(*) FROM reviews r INNER JOIN users u ON u.id=r.user_id INNER JOIN foods f ON f.id=r.food_id {$whereSql}");$count->execute($params);$total=(int)$count->fetchColumn();
$page=max(1,(int)($_GET['page']??1));$perPage=10;$totalPages=max(1,(int)ceil($total/$perPage));$page=min($page,$totalPages);$offset=($page-1)*$perPage;
$list=$pdo->prepare("SELECT r.*,u.full_name,u.email,f.name AS food_name,o.order_code FROM reviews r INNER JOIN users u ON u.id=r.user_id INNER JOIN foods f ON f.id=r.food_id INNER JOIN order_items oi ON oi.id=r.order_item_id INNER JOIN orders o ON o.id=oi.order_id {$whereSql} ORDER BY r.created_at DESC LIMIT {$perPage} OFFSET {$offset}");$list->execute($params);$reviews=$list->fetchAll();
$pageTitle='Quản lý đánh giá';$activeMenu='reviews';require __DIR__.'/_header.php';
?>
<div class="admin-page-heading"><div><div class="admin-eyebrow">CUSTOMER FEEDBACK</div><h1>Quản lý đánh giá</h1><p>Theo dõi phản hồi của khách hàng và ẩn những nhận xét không phù hợp.</p></div><div class="admin-actions"><span class="admin-badge badge-success"><i class="bi bi-star-fill"></i> <?= number_format((int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE status='visible'")->fetchColumn()) ?> đánh giá hiển thị</span></div></div>
<div class="admin-callout mb-3"><i class="bi bi-patch-check"></i><span>Đánh giá được liên kết với dòng món trong đơn hàng đã hoàn thành. Thao tác ẩn/hiện không xóa lịch sử phản hồi.</span></div>
<section class="admin-panel"><form class="admin-filterbar" method="get"><div class="admin-search"><i class="bi bi-search"></i><input class="admin-input" name="q" value="<?= e($search) ?>" placeholder="Tìm món ăn, khách hàng, nội dung..."></div><select class="admin-select" name="rating"><option value="">Tất cả số sao</option><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>" <?= $ratingFilter===$i?'selected':'' ?>><?= $i ?> sao</option><?php endfor; ?></select><select class="admin-select" name="status"><option value="">Tất cả trạng thái</option><option value="visible" <?= $statusFilter==='visible'?'selected':'' ?>>Đang hiển thị</option><option value="hidden" <?= $statusFilter==='hidden'?'selected':'' ?>>Đang ẩn</option></select><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button><a class="admin-btn admin-btn-light" href="<?= e(url('admin/reviews.php')) ?>">Đặt lại</a></form><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Khách hàng</th><th>Món ăn</th><th>Đánh giá</th><th>Nội dung</th><th>Đơn hàng</th><th>Ngày gửi</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php if($reviews===[]): ?><tr><td colspan="8"><div class="admin-empty"><i class="bi bi-chat-square-heart"></i><strong>Chưa có đánh giá phù hợp</strong><p>Đánh giá của khách hàng sẽ xuất hiện tại đây.</p></div></td></tr><?php endif; ?>
<?php foreach($reviews as $review): ?><tr><td><strong><?= e($review['full_name']) ?></strong><div class="table-muted"><?= e($review['email']) ?></div></td><td><strong><?= e($review['food_name']) ?></strong></td><td><span class="review-stars"><?= str_repeat('★',(int)$review['rating']) ?><?= str_repeat('☆',5-(int)$review['rating']) ?></span><div class="table-muted"><?= (int)$review['rating'] ?>/5</div></td><td style="max-width:250px;white-space:normal;line-height:1.6"><?= e($review['comment']?:'Không có nhận xét.') ?></td><td><?= e($review['order_code']) ?></td><td><?= e(date('d/m/Y',strtotime((string)$review['created_at']))) ?></td><td><span class="admin-badge badge-<?= e(admin_status_class((string)$review['status'])) ?>"><?= e(admin_status_label((string)$review['status'])) ?></span></td><td><form method="post" data-confirm="<?= $review['status']==='visible'?'Ẩn đánh giá này khỏi trang món ăn?':'Hiển thị lại đánh giá này?' ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>"><button class="icon-action" type="submit" title="Ẩn/hiện"><i class="bi bi-eye<?= $review['status']==='hidden'?'':'-slash' ?>"></i></button></form></td></tr><?php endforeach; ?>
</tbody></table></div><div class="admin-table-foot"><span>Hiển thị <?= $total?($offset+1):0 ?>–<?= min($offset+$perPage,$total) ?> trong <?= number_format($total) ?> đánh giá</span><?php admin_pagination($page,$totalPages,url('admin/reviews.php?'.http_build_query(array_filter(['q'=>$search,'rating'=>$ratingFilter,'status'=>$statusFilter])))); ?></div></section>
<?php require __DIR__.'/_footer.php'; ?>
