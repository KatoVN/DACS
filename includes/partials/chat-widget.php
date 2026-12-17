<?php
$chatReady = AI_API_KEY !== '' && function_exists('curl_init');
?>
<div
    class="foodie-chat-widget"
    data-chat-widget
    data-api-url="<?= e(url('api/chat.php')) ?>"
    data-csrf="<?= e(csrf_token()) ?>"
    data-cart-url="<?= e(url('cart.php')) ?>"
    data-mode="<?= $chatReady ? 'ai' : 'basic' ?>"
>
    <button class="foodie-chat-launcher" type="button" data-chat-open aria-label="Mở trợ lý FoodieAI">
        <span class="chat-launcher-icon"><i class="bi bi-stars"></i></span>
        <span class="chat-launcher-label">Tư vấn món ăn</span>
        <span class="chat-launcher-pulse" aria-hidden="true"></span>
    </button>

    <section class="foodie-chat-panel" data-chat-panel aria-label="Trợ lý FoodieAI" aria-hidden="true" hidden>
        <header class="foodie-chat-header">
            <div class="chat-header-identity">
                <span class="chat-avatar"><i class="bi bi-robot"></i><span></span></span>
                <div>
                    <strong>FoodieAI Assistant</strong>
                    <small data-chat-status><?= $chatReady ? 'AI đang sẵn sàng' : 'Chế độ gợi ý cơ bản' ?></small>
                </div>
            </div>
            <div class="chat-header-actions">
                <button type="button" data-chat-reset aria-label="Bắt đầu cuộc trò chuyện mới" title="Cuộc trò chuyện mới"><i class="bi bi-arrow-counterclockwise"></i></button>
                <button type="button" data-chat-close aria-label="Đóng trợ lý" title="Đóng"><i class="bi bi-x-lg"></i></button>
            </div>
        </header>

        <div class="foodie-chat-mode-note" data-chat-mode-note>
            <i class="bi bi-info-circle"></i>
            <span><?= $chatReady ? 'Gợi ý dựa trên thực đơn FoodieAI.' : 'Đang dùng bộ lọc thực đơn cơ bản. Cấu hình API key để bật AI hội thoại.' ?></span>
        </div>

        <div class="foodie-chat-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions text">
            <div class="chat-welcome-card" data-chat-welcome>
                <span class="chat-welcome-sparkle"><i class="bi bi-stars"></i></span>
                <strong>Xin chào! Hôm nay bạn muốn ăn gì?</strong>
                <p>Hãy cho mình biết khẩu vị, món yêu thích hoặc ngân sách. Mình sẽ tìm lựa chọn phù hợp từ thực đơn FoodieAI.</p>
            </div>
        </div>

        <div class="foodie-chat-quick-prompts" data-chat-prompts>
            <span>Gợi ý nhanh</span>
            <div>
                <button type="button" data-chat-prompt="Gợi ý món ăn dưới 50k">Dưới 50k</button>
                <button type="button" data-chat-prompt="Gợi ý bữa trưa dưới 100.000đ">Bữa trưa 100k</button>
                <button type="button" data-chat-prompt="Gợi ý đồ uống thanh mát">Đồ uống</button>
                <button type="button" data-chat-prompt="Mình thích món có thịt gà, gợi ý giúp mình">Món từ gà</button>
            </div>
        </div>

        <form class="foodie-chat-composer" data-chat-form autocomplete="off">
            <label class="visually-hidden" for="foodie-chat-input">Tin nhắn của bạn</label>
            <textarea id="foodie-chat-input" data-chat-input rows="1" maxlength="700" placeholder="Nhập khẩu vị hoặc ngân sách của bạn..." required></textarea>
            <button type="submit" data-chat-send aria-label="Gửi tin nhắn"><i class="bi bi-arrow-up"></i></button>
        </form>
        <div class="foodie-chat-footnote"><i class="bi bi-shield-check"></i> Gợi ý lấy từ thực đơn thật · Hội thoại được lưu trong phiên FoodieAI</div>
    </section>
</div>
