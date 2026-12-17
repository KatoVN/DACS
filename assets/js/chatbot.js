(() => {
    'use strict';

    const widget = document.querySelector('[data-chat-widget]');
    if (!widget) return;

    const panel = widget.querySelector('[data-chat-panel]');
    const openButton = widget.querySelector('[data-chat-open]');
    const closeButton = widget.querySelector('[data-chat-close]');
    const resetButton = widget.querySelector('[data-chat-reset]');
    const messagesEl = widget.querySelector('[data-chat-messages]');
    const form = widget.querySelector('[data-chat-form]');
    const input = widget.querySelector('[data-chat-input]');
    const sendButton = widget.querySelector('[data-chat-send]');
    const statusEl = widget.querySelector('[data-chat-status]');
    const modeNote = widget.querySelector('[data-chat-mode-note] span');
    const promptsEl = widget.querySelector('[data-chat-prompts]');

    const apiUrl = widget.dataset.apiUrl || '';
    const csrfToken = widget.dataset.csrf || '';
    let isOpen = false;
    let isBusy = false;
    let initialized = false;
    let welcomeMarkup = messagesEl.innerHTML;

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function setMode(mode) {
        if (mode === 'ai') {
            statusEl.textContent = 'AI đang sẵn sàng';
            modeNote.textContent = 'AI tư vấn dựa trên thực đơn và dữ liệu món ăn trong FoodieAI.';
        } else if (mode === 'fallback') {
            statusEl.textContent = 'Gợi ý cơ bản';
            modeNote.textContent = 'AI đang tạm gián đoạn; hệ thống vẫn lọc món trực tiếp từ MySQL.';
        } else {
            statusEl.textContent = 'Chế độ gợi ý cơ bản';
            modeNote.textContent = 'Chưa cấu hình AI API key hoặc PHP cURL. Bộ lọc thực đơn cơ bản vẫn hoạt động.';
        }
    }

    function appendMessage(sender, text, options = {}) {
        const row = document.createElement('div');
        row.className = `chat-message chat-message--${sender === 'user' ? 'user' : 'assistant'}`;

        if (sender !== 'user') {
            const avatar = document.createElement('span');
            avatar.className = 'chat-message-avatar';
            const icon = document.createElement('i');
            icon.className = 'bi bi-stars';
            avatar.append(icon);
            row.append(avatar);
        }

        const bubbleWrap = document.createElement('div');
        bubbleWrap.className = 'chat-message-wrap';
        const bubble = document.createElement('div');
        bubble.className = 'chat-message-bubble';
        bubble.textContent = String(text || '');
        bubbleWrap.append(bubble);

        if (options.time !== false) {
            const time = document.createElement('small');
            time.className = 'chat-message-time';
            time.textContent = options.createdAt || new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
            bubbleWrap.append(time);
        }

        row.append(bubbleWrap);
        messagesEl.append(row);
        scrollToBottom();
        return row;
    }

    function showTyping() {
        const row = document.createElement('div');
        row.className = 'chat-message chat-message--assistant';
        row.dataset.chatTyping = 'true';
        const avatar = document.createElement('span');
        avatar.className = 'chat-message-avatar';
        avatar.innerHTML = '<i class="bi bi-stars"></i>';
        const typing = document.createElement('div');
        typing.className = 'chat-typing';
        for (let i = 0; i < 3; i += 1) typing.append(document.createElement('span'));
        row.append(avatar, typing);
        messagesEl.append(row);
        scrollToBottom();
        return row;
    }

    function appendRecommendations(items) {
        if (!Array.isArray(items) || items.length === 0) return;

        const section = document.createElement('section');
        section.className = 'chat-recommendations';
        const heading = document.createElement('h4');
        heading.className = 'chat-recommendations-title';
        heading.textContent = 'Món gợi ý từ thực đơn';
        section.append(heading);

        const grid = document.createElement('div');
        grid.className = 'chat-recommendations-grid';

        items.forEach((food) => {
            const card = document.createElement('article');
            card.className = 'chat-food-card';

            const image = document.createElement('img');
            image.src = String(food.image || '');
            image.alt = String(food.name || 'Món ăn');
            image.loading = 'lazy';
            image.onerror = () => {
                image.onerror = null;
                image.src = `${widget.dataset.cartUrl.replace(/cart\.php(?:\?.*)?$/, '')}assets/images/food-placeholder.svg`;
            };
            card.append(image);

            const content = document.createElement('div');
            content.className = 'chat-food-card-content';
            const category = document.createElement('span');
            category.className = 'chat-food-card-category';
            category.textContent = String(food.category_name || 'Món ngon');
            const name = document.createElement('strong');
            name.className = 'chat-food-card-name';
            name.textContent = String(food.name || 'Món ăn');
            const price = document.createElement('b');
            price.className = 'chat-food-card-price';
            price.textContent = String(food.price_label || '');
            const meta = document.createElement('small');
            meta.className = 'chat-food-card-meta';
            meta.textContent = Number(food.review_count) > 0
                ? `★ ${Number(food.average_rating || 0).toFixed(1)} · ${Number(food.review_count)} đánh giá`
                : `Còn ${Number(food.stock || 0)} phần`;
            content.append(category, name, price, meta);

            const actions = document.createElement('div');
            actions.className = 'chat-food-card-actions';
            const detail = document.createElement('a');
            detail.href = String(food.detail_url || '#');
            detail.textContent = 'Chi tiết';
            const add = document.createElement('button');
            add.type = 'button';
            add.dataset.chatAddFood = String(Number(food.id) || 0);
            add.textContent = 'Thêm giỏ';
            actions.append(detail, add);
            content.append(actions);
            card.append(content);
            grid.append(card);
        });

        section.append(grid);
        messagesEl.append(section);
        scrollToBottom();
    }

    async function apiRequest(payload) {
        const response = await fetch(apiUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        let data;
        try {
            data = await response.json();
        } catch (_) {
            throw new Error('Máy chủ trả về dữ liệu không hợp lệ.');
        }

        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'Không thể kết nối trợ lý lúc này.');
        }
        return data;
    }

    async function initializeChat() {
        if (initialized) return;
        initialized = true;
        try {
            const data = await apiRequest({ action: 'init' });
            setMode(data.mode === 'ai' ? 'ai' : 'basic');
            if (Array.isArray(data.messages) && data.messages.length > 0) {
                messagesEl.replaceChildren();
                data.messages.forEach((message) => appendMessage(message.sender, message.message, { createdAt: formatDateTime(message.created_at) }));
            } else {
                messagesEl.innerHTML = welcomeMarkup;
            }
        } catch (error) {
            initialized = false;
            setMode('basic');
            appendMessage('assistant', error.message || 'Không tải được cuộc trò chuyện. Vui lòng thử lại.');
        }
    }

    function formatDateTime(value) {
        if (!value) return undefined;
        const parsed = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(parsed.getTime()) ? undefined : parsed.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    }

    function setBusy(value) {
        isBusy = value;
        sendButton.disabled = value;
        input.disabled = value;
        sendButton.innerHTML = value ? '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' : '<i class="bi bi-arrow-up"></i>';
    }

    async function sendMessage(rawText) {
        const text = String(rawText || '').trim();
        if (!text || isBusy) return;

        if (text.length > 700) {
            appendMessage('assistant', 'Tin nhắn tối đa 700 ký tự. Bạn hãy rút gọn yêu cầu nhé.');
            return;
        }

        appendMessage('user', text);
        input.value = '';
        input.style.height = 'auto';
        promptsEl.hidden = true;
        setBusy(true);
        const typing = showTyping();

        try {
            const data = await apiRequest({ action: 'send', message: text });
            typing.remove();
            setMode(data.mode);
            appendMessage('assistant', data.reply || 'Mình chưa có câu trả lời phù hợp.');
            appendRecommendations(data.suggestions || []);
        } catch (error) {
            typing.remove();
            appendMessage('assistant', error.message || 'Có lỗi xảy ra. Vui lòng thử lại sau.');
        } finally {
            setBusy(false);
            input.focus();
        }
    }

    function updateHeaderCartCount(count) {
        const cartLink = document.querySelector('.header-icon-link[href*="cart.php"]');
        if (!cartLink || !Number.isFinite(Number(count))) return;
        let badge = cartLink.querySelector('.header-count-badge');
        const value = Math.max(0, Number(count));
        if (value === 0) {
            if (badge) badge.remove();
            return;
        }
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'header-count-badge';
            cartLink.append(badge);
        }
        badge.textContent = value > 99 ? '99+' : String(value);
    }

    async function addFoodToCart(foodId, button) {
        if (!foodId || button.disabled) return;
        button.disabled = true;
        const oldText = button.textContent;
        button.textContent = 'Đang thêm…';
        try {
            const data = await apiRequest({ action: 'add_to_cart', food_id: foodId });
            button.textContent = 'Đã thêm ✓';
            updateHeaderCartCount(data.cart_count);
            appendMessage('assistant', `${data.message} Bạn có thể mở giỏ hàng để kiểm tra các món đã chọn.`);
            const linkRow = document.createElement('div');
            linkRow.className = 'chat-message chat-message--assistant';
            const link = document.createElement('a');
            link.className = 'chat-inline-link';
            link.href = data.cart_url || widget.dataset.cartUrl;
            link.textContent = 'Mở giỏ hàng';
            linkRow.append(link);
            messagesEl.append(linkRow);
            scrollToBottom();
        } catch (error) {
            button.disabled = false;
            button.textContent = oldText;
            appendMessage('assistant', error.message || 'Không thể thêm món vào giỏ.');
        }
    }

    function openChat() {
        isOpen = true;
        panel.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        openButton.setAttribute('aria-expanded', 'true');
        initializeChat().finally(() => {
            if (isOpen) input.focus();
        });
    }

    function closeChat() {
        isOpen = false;
        panel.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        openButton.setAttribute('aria-expanded', 'false');
        openButton.focus();
    }

    openButton.addEventListener('click', () => isOpen ? closeChat() : openChat());
    closeButton.addEventListener('click', closeChat);
    document.querySelectorAll('[data-open-chat]').forEach((element) => {
        element.addEventListener('click', (event) => {
            event.preventDefault();
            openChat();
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage(input.value);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 95)}px`;
    });

    promptsEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-chat-prompt]');
        if (button) sendMessage(button.dataset.chatPrompt || '');
    });

    messagesEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-chat-add-food]');
        if (button) addFoodToCart(Number(button.dataset.chatAddFood), button);
    });

    resetButton.addEventListener('click', async () => {
        if (isBusy) return;
        resetButton.disabled = true;
        try {
            const data = await apiRequest({ action: 'reset' });
            messagesEl.innerHTML = welcomeMarkup;
            promptsEl.hidden = false;
            setMode(data.mode === 'ai' ? 'ai' : 'basic');
            input.focus();
        } catch (error) {
            appendMessage('assistant', error.message || 'Không thể bắt đầu cuộc trò chuyện mới.');
        } finally {
            resetButton.disabled = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) closeChat();
    });
})();
