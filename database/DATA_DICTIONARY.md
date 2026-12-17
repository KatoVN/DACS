# FoodieAI – Từ điển dữ liệu Giai đoạn 2

Schema triển khai theo ERD ở Giai đoạn 1, hiện có 11 bảng (bổ sung `discount_codes` cho chức năng mã giảm giá).

## 1. `users` – Tài khoản

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã tài khoản |
| `full_name` | VARCHAR(120) | Họ tên |
| `email` | VARCHAR(190) UNIQUE | Email đăng nhập |
| `phone` | VARCHAR(20) NULL | Số điện thoại |
| `password_hash` | VARCHAR(255) | Mật khẩu đã hash |
| `role` | ENUM(customer, admin) | Vai trò |
| `status` | ENUM(active, locked) | Trạng thái tài khoản |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

## 2. `categories` – Danh mục món ăn

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã danh mục |
| `name` | VARCHAR(120) | Tên danh mục |
| `slug` | VARCHAR(150) UNIQUE | Đường dẫn định danh |
| `image` | VARCHAR(255) NULL | Đường dẫn ảnh |
| `status` | ENUM(active, hidden) | Trạng thái hiển thị |
| `created_at` | DATETIME | Thời điểm tạo |

## 3. `foods` – Món ăn

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã món |
| `category_id` | BIGINT UNSIGNED FK | Danh mục chứa món |
| `name` | VARCHAR(180) | Tên món |
| `slug` | VARCHAR(200) UNIQUE | Đường dẫn định danh |
| `description` | TEXT NULL | Mô tả |
| `price` | DECIMAL(12,2) | Giá bán VND |
| `image` | VARCHAR(255) NULL | Đường dẫn ảnh |
| `stock` | INT UNSIGNED | Số lượng tồn |
| `status` | ENUM(available, hidden) | Trạng thái kinh doanh |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

## 4. `cart_items` – Dòng hàng trong giỏ

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã dòng giỏ hàng |
| `user_id` | BIGINT UNSIGNED FK | Chủ sở hữu giỏ |
| `food_id` | BIGINT UNSIGNED FK | Món được chọn |
| `quantity` | INT UNSIGNED | Số lượng |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

Ràng buộc `UNIQUE(user_id, food_id)` bảo đảm một món chỉ có một dòng trong giỏ của mỗi tài khoản. Giỏ khách vãng lai sẽ được giữ tạm trong PHP Session ở giai đoạn nghiệp vụ.

## 5. `orders` – Đơn hàng

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã đơn nội bộ |
| `order_code` | VARCHAR(30) UNIQUE | Mã đơn hiển thị |
| `user_id` | BIGINT UNSIGNED FK | Tài khoản đặt đơn |
| `customer_name` | VARCHAR(120) | Tên người nhận tại thời điểm đặt |
| `customer_phone` | VARCHAR(20) | Số điện thoại nhận hàng |
| `delivery_address` | VARCHAR(500) | Địa chỉ giao hàng |
| `notes` | TEXT NULL | Ghi chú |
| `subtotal_amount` | DECIMAL(12,2) | Tạm tính trước giảm giá |
| `discount_amount` | DECIMAL(12,2) | Số tiền được giảm |
| `coupon_code` | VARCHAR(40) NULL | Mã giảm giá được áp dụng tại thời điểm đặt |
| `total_amount` | DECIMAL(12,2) | Tổng tiền đơn |
| `payment_method` | ENUM(cod, qr_demo) | Phương thức thanh toán |
| `payment_status` | ENUM(pending, paid, failed, refunded) | Trạng thái thanh toán |
| `order_status` | ENUM(pending, confirmed, preparing, shipping, completed, cancelled) | Trạng thái đơn |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

## 6. `discount_codes` – Mã giảm giá

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã nội bộ |
| `code` | VARCHAR(40) UNIQUE | Mã khách nhập khi thanh toán |
| `description` | VARCHAR(255) NULL | Mô tả chương trình |
| `discount_type` | ENUM(percent, fixed) | Giảm theo phần trăm hoặc số tiền |
| `discount_value` | DECIMAL(12,2) | Giá trị giảm |
| `min_order_amount` | DECIMAL(12,2) | Giá trị đơn tối thiểu |
| `max_discount_amount` | DECIMAL(12,2) NULL | Mức giảm tối đa cho loại phần trăm |
| `usage_limit` | INT UNSIGNED NULL | Giới hạn tổng lượt dùng; NULL là không giới hạn |
| `used_count` | INT UNSIGNED | Số lượt đã dùng |
| `starts_at`, `expires_at` | DATETIME NULL | Thời gian bắt đầu/kết thúc |
| `status` | ENUM(active, inactive) | Trạng thái mã |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

Mã được xác minh lại trong transaction khi đặt hàng; `used_count` chỉ tăng nếu đơn hàng được tạo thành công.

## 7. `order_items` – Chi tiết đơn hàng

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã dòng chi tiết |
| `order_id` | BIGINT UNSIGNED FK | Đơn hàng sở hữu dòng |
| `food_id` | BIGINT UNSIGNED FK | Món được đặt |
| `food_name` | VARCHAR(180) | Snapshot tên món lúc mua |
| `unit_price` | DECIMAL(12,2) | Snapshot đơn giá lúc mua |
| `quantity` | INT UNSIGNED | Số lượng đặt |
| `subtotal` | DECIMAL(12,2) | Thành tiền của dòng |

## 8. `favorites` – Món yêu thích

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã bản ghi yêu thích |
| `user_id` | BIGINT UNSIGNED FK | Tài khoản lưu món |
| `food_id` | BIGINT UNSIGNED FK | Món được lưu |
| `created_at` | DATETIME | Thời điểm lưu |

Ràng buộc `UNIQUE(user_id, food_id)` tránh lưu trùng cùng một món.

## 9. `reviews` – Đánh giá món ăn

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã đánh giá |
| `user_id` | BIGINT UNSIGNED FK | Người đánh giá |
| `food_id` | BIGINT UNSIGNED FK | Món được đánh giá |
| `order_item_id` | BIGINT UNSIGNED FK UNIQUE | Dòng đơn hàng làm căn cứ đánh giá |
| `rating` | TINYINT UNSIGNED | Điểm từ 1 đến 5 |
| `comment` | TEXT NULL | Nhận xét |
| `status` | ENUM(visible, hidden) | Trạng thái kiểm duyệt |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

Ứng dụng phải kiểm tra `order_item_id` thuộc đơn đã hoàn thành của chính người đánh giá và `food_id` phải trùng với món của dòng đơn đó. Ràng buộc quan hệ chéo này cần được kiểm tra trong PHP transaction.

## 10. `chat_sessions` – Phiên tư vấn

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã phiên chat |
| `user_id` | BIGINT UNSIGNED FK NULL | Chủ phiên; NULL nếu khách vãng lai |
| `title` | VARCHAR(180) | Tiêu đề cuộc trò chuyện |
| `created_at`, `updated_at` | DATETIME | Thời điểm tạo/cập nhật |

## 11. `chat_messages` – Tin nhắn chatbot

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Mã tin nhắn |
| `session_id` | BIGINT UNSIGNED FK | Phiên hội thoại |
| `sender` | ENUM(user, assistant) | Người gửi |
| `message` | TEXT | Nội dung tin nhắn |
| `created_at` | DATETIME | Thời điểm gửi |

## Quan hệ chính

- `categories` 1 – N `foods`
- `users` 1 – N `cart_items`; `foods` 1 – N `cart_items`
- `users` 1 – N `orders`
- `discount_codes.code` được lưu snapshot vào `orders.coupon_code` khi áp dụng; không dùng khóa ngoại để giữ lịch sử đơn nếu mã được chỉnh sửa/ngừng hoạt động.
- `orders` 1 – N `order_items`; `foods` 1 – N `order_items`
- `users` N – N `foods` thông qua `favorites`
- `users` 1 – N `reviews`; `foods` 1 – N `reviews`
- `order_items` 1 – 0..1 `reviews`
- `users` 1 – N `chat_sessions` (user_id có thể NULL)
- `chat_sessions` 1 – N `chat_messages`

## Quy tắc dữ liệu cần xử lý ở tầng PHP

Các quy tắc sau không thể chỉ dựa vào khóa ngoại đơn giản, vì vậy phải xác thực ở backend:

1. `rating` phải từ 1 đến 5.
2. `quantity` phải lớn hơn 0 và không vượt tồn kho.
3. `price`, `unit_price`, `subtotal`, `total_amount` không được âm.
4. `subtotal = unit_price * quantity` và tổng đơn bằng tổng các dòng chi tiết.
5. Review phải thuộc khách hàng sở hữu đơn hàng đã hoàn thành và đúng món trong order item.
6. Tổng tiền và giá món phải được tính từ MySQL ở server, không dùng số tiền do trình duyệt gửi làm căn cứ.
7. Việc tạo đơn, tạo chi tiết, trừ tồn kho và xóa giỏ cần nằm trong cùng transaction.
