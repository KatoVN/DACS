# Giai đoạn 6 – Tích hợp trí tuệ nhân tạo FoodieAI

## 1. Mục tiêu

Xây dựng trợ lý hội thoại giúp khách hàng lựa chọn món theo khẩu vị, sở thích, danh mục và ngân sách; tận dụng dữ liệu thực đơn và lịch sử đặt hàng. Công nghệ vẫn theo đề cương: PHP backend, MySQL, HTML/CSS/JavaScript và AI API qua PHP.

## 2. Kiến trúc

```text
Trình duyệt
   │
   ├── includes/partials/chat-widget.php
   ├── assets/css/chatbot.css
   └── assets/js/chatbot.js
             │ JSON + CSRF
             ▼
        api/chat.php
             │
             ├── Kiểm tra phiên / quyền sở hữu chat session
             ├── Kiểm tra CSRF, độ dài và giới hạn tần suất
             ├── Đọc chat_messages gần nhất
             ├── Đọc foods + categories + reviews + lượt bán
             ├── Đọc tín hiệu sở thích từ đơn đã hoàn thành (nếu đã đăng nhập)
             ├── Lọc ngân sách/danh mục ở PHP
             │
             ├── Có API key + cURL ──► OpenAI Responses API
             │                           │
             │                           ▼
             │                      Câu trả lời tiếng Việt
             │
             └── Chưa cấu hình/lỗi API ─► Gợi ý cơ bản từ MySQL
                         │
                         ▼
              Lưu chat_messages và trả JSON
                         │
                         ▼
              Render text + thẻ món thật
                         │
                         └── Thêm giỏ qua cart_add() phía server
```

## 3. Các file được bổ sung

| File | Trách nhiệm |
|---|---|
| `includes/ai_service.php` | Tạo session chat, truy vấn menu, lọc ngân sách/danh mục, ngữ cảnh sở thích, gọi OpenAI, fallback |
| `api/chat.php` | JSON endpoint cho init, send, reset và add_to_cart; kiểm tra CSRF và rate limit |
| `includes/partials/chat-widget.php` | Launcher, cửa sổ hội thoại, gợi ý nhanh, form nhập |
| `assets/css/chatbot.css` | Giao diện chat responsive |
| `assets/js/chatbot.js` | Mở/đóng, tải lịch sử, gửi tin, thẻ món và thêm giỏ |
| `scripts/check_stage6.php` | Kiểm tra logic ngân sách, danh mục và gợi ý không cần MySQL |

## 4. Dữ liệu sử dụng

### Thực đơn

Chatbot chỉ truy vấn các món có `foods.status = 'available'`, danh mục `categories.status = 'active'` và `foods.stock > 0`. Mỗi bản ghi đưa vào ngữ cảnh có ID, tên, danh mục, mô tả, giá, tồn kho, điểm đánh giá và số lượt bán.

### Sở thích

Nếu khách đã đăng nhập, backend tổng hợp món và danh mục được đặt nhiều trong đơn `completed`. Chỉ gửi tín hiệu sở thích tổng quát, không gửi email, số điện thoại, địa chỉ giao hàng hoặc chi tiết thanh toán cho mô hình.

### Thẻ món

Danh sách thẻ được lọc bởi PHP và serialized từ database. Frontend dùng những thẻ này để hiển thị giá, ảnh, link chi tiết và nút thêm giỏ. Việc thêm món vẫn được xác nhận lại bằng `cart_add()` và logic tồn kho hiện có.

## 5. API contract nội bộ

Endpoint: `POST /foodieai/api/chat.php`

Headers:

```http
Content-Type: application/json
X-CSRF-Token: <token lấy từ widget>
Accept: application/json
```

Các action:

- `init`: tạo hoặc khôi phục chat session thuộc guest/user hiện tại và trả lịch sử.
- `send`: nhận `message`, lưu câu hỏi, truy vấn menu, gọi AI hoặc fallback, lưu câu trả lời, trả `suggestions`.
- `reset`: tạo chat session mới cho browser session hiện tại.
- `add_to_cart`: nhận `food_id`, gọi service giỏ hàng và trả số lượng badge mới.

Không nhận `session_id` từ client. ID phiên được lưu ở PHP session; backend kiểm tra chủ sở hữu theo `users.id` hoặc guest `user_id IS NULL`.

## 6. Gọi OpenAI

Backend gọi `POST {AI_BASE_URL}/responses` bằng PHP cURL và header `Authorization: Bearer ...`. Payload dùng `model`, `instructions`, `input`, `max_output_tokens` và `store: false`. Nội dung `instructions` mô tả vai trò FoodieAI, dữ liệu menu hiện tại, danh sách món được backend đề xuất và tín hiệu sở thích.

Tài liệu tham khảo chính thức:

- [Responses API – Create a response](https://developers.openai.com/api/reference/resources/responses/methods/create)
- [API Quickstart](https://developers.openai.com/api/docs/quickstart)

Model được đặt qua `AI_MODEL`; cấu hình mặc định trong ví dụ là `gpt-6-luna`. Tài khoản API cần có quyền với model đã chọn. Tham số `store: false` yêu cầu không lưu response để truy xuất lại qua API; không nên diễn giải điều này thành cam kết rằng không có bất kỳ dữ liệu vận hành nào được xử lý theo chính sách API.

## 7. Cấu hình môi trường

Thêm các biến sau vào file `.env` ở thư mục gốc:

```ini
AI_API_KEY=YOUR_API_KEY
AI_BASE_URL=https://api.openai.com/v1
AI_MODEL=gpt-6-luna
AI_TIMEOUT_SECONDS=45
```

- Không commit `.env`.
- Không đưa API key vào HTML/JavaScript.
- Bật PHP cURL và khởi động lại Apache.
- Nếu không có API key, chatbot dùng chế độ gợi ý cơ bản; không cần API để chạy UI hoặc kiểm tra filter.
- Sử dụng API có thể phát sinh chi phí riêng; gói ChatGPT không đồng nghĩa với số dư API.

## 8. Bảo vệ và giới hạn

- Mọi action đều yêu cầu POST và CSRF token.
- Tối đa 700 ký tự mỗi tin nhắn.
- Tối đa 12 yêu cầu trong 5 phút trên một phiên trình duyệt.
- Chỉ gửi lịch sử tối đa 12 tin gần nhất cho mô hình.
- Không gửi dữ liệu liên hệ/giao hàng/thanh toán trong ngữ cảnh.
- Lịch sử chat lưu ở MySQL để tải lại trong browser session.
- Câu trả lời được render bằng `textContent`, tránh đưa nội dung mô hình vào HTML thô.
- Thẻ món lấy từ database; model không được quyền gọi SQL hoặc tự thêm món.
- Chatbot chưa có streaming, quản lý nhiều thread UI hoặc công cụ tự đặt hàng.

## 9. Kiểm thử

Chạy kiểm thử không cần MySQL:

```bash
php scripts/check_stage6.php
```

Kết quả hiện tại trong môi trường tạo source: 7/7 case đạt.

Kiểm thử tích hợp cần XAMPP, MySQL, 11 bảng đã import; để kiểm tra gọi mô hình thật cần API key hợp lệ, model được cấp quyền và PHP cURL. Nếu chưa có đủ các điều kiện này, chỉ được ghi nhận fallback/local tests là đã kiểm tra, không tuyên bố OpenAI API đã gọi thành công.
