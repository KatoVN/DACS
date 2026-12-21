<footer class="site-footer">
    <div class="container site-container">
        <div class="footer-main">
            <div class="footer-brand-col">
                <a class="foodie-brand footer-brand" href="<?= e(url()) ?>">
                    <span class="brand-symbol"><i class="bi bi-egg-fried"></i></span>
                    <span class="brand-copy"><strong>foodie<span>ai</span></strong><small>Ăn ngon, chọn thông minh</small></span>
                </a>
                
            </div>
            <div class="footer-links">
                <strong>Khám phá</strong>
                <a href="<?= e(url()) ?>">Trang chủ</a>
                <a href="<?= e(url('menu.php')) ?>">Thực đơn</a>
                <a href="<?= e(url('index.php#ai-intro')) ?>">Trợ lý AI</a>
            </div>
            <div class="footer-links">
                <strong>FoodieAI</strong>
                <a href="<?= e(url('index.php#why-foodie')) ?>">Về chúng tôi</a>
            </div>
            <div class="footer-note-card">
                <span class="footer-note-icon"><i class="bi bi-heart-fill"></i></span>
                <strong>Ăn ngon theo cách của bạn</strong>
                <p>ở đây ăn gì cũng ngon</p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> FoodieAI. All rights reserved.</span>
            <span>Made with <i class="bi bi-heart-fill"></i> for food lovers</span>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/chat-widget.php'; ?>
<script src="<?= e(url('assets/js/chatbot.js')) ?>" defer></script>
