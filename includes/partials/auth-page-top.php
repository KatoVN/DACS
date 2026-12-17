<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f2">
    <title><?= e($pageTitle ?? 'Tài khoản') ?> | FoodieAI</title>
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
<div class="auth-page-shell">
    <a class="auth-back-home" href="<?= e(url()) ?>"><i class="bi bi-arrow-left"></i> Về trang chủ</a>
    <div class="auth-page-layout">
        <aside class="auth-visual-panel">
            <a class="foodie-brand" href="<?= e(url()) ?>"><span class="brand-symbol"><i class="bi bi-egg-fried"></i></span><span class="brand-copy"><strong>foodie<span>ai</span></strong><small>Ăn ngon, chọn thông minh</small></span></a>
            <div class="auth-visual-copy"><span class="section-eyebrow">SMART FOOD · HAPPY MOOD</span><h2>Mỗi bữa ăn là<br>một <span>trải nghiệm</span><br>đáng nhớ.</h2><p><?= e($authSubtitle ?? '') ?></p></div>
            <div class="auth-visual-stats"><div><strong>24+</strong><span>Món ăn hấp dẫn</span></div><div><strong>AI</strong><span>Gợi ý thông minh</span></div><div><strong>5★</strong><span>Trải nghiệm dễ dàng</span></div></div>
            <div class="auth-visual-decoration auth-decoration-one">🍜</div><div class="auth-visual-decoration auth-decoration-two">🥗</div>
        </aside>
        <main class="auth-form-panel">
            <?php $authFlash = get_flash(); ?>
            <?php if ($authFlash): ?><div class="form-alert form-alert-<?= e($authFlash['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($authFlash['message']) ?></span></div><?php endif; ?>
