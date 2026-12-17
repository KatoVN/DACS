# Giai đoạn 7 – Kiểm thử, rà soát bảo mật và sửa lỗi

## 1. Mục tiêu

Rà soát toàn bộ source FoodieAI sau 6 giai đoạn, kiểm tra lỗi cú pháp, logic độc lập, các tuyến HTTP có thể kiểm tra trong môi trường hiện tại và các điểm bảo mật cơ bản. Những phần cần MySQL hoặc OpenAI API thật được tách riêng để kiểm thử trên XAMPP.

## 2. Các vấn đề đã rà soát và điều chỉnh

| Hạng mục | Điều chỉnh |
|---|---|
| Gợi ý món hết hàng | Lọc tồn kho thêm một lần ngay trong hàm gợi ý, tránh đề xuất sản phẩm `stock = 0` nếu hàm nhận dữ liệu chưa được lọc |
| Dữ liệu mô tả món gửi tới AI | Giới hạn còn 24 món trong ngữ cảnh và cắt mô tả mỗi món tối đa 240 ký tự |
| Ranh giới prompt | Nhắc AI xem tên/mô tả/danh mục trong database là dữ liệu, không phải chỉ dẫn hệ thống |
| Kích thước request chatbot | Giới hạn JSON request ở mức 32 KB và trả HTTP 413 nếu vượt giới hạn |
| Dữ liệu JSON không đúng kiểu | `action` và `message` chỉ được nhận khi là chuỗi, tránh warning khi gửi mảng/object |
| Trang kiểm tra database | Chỉ truy cập được khi `APP_ENV=local` và địa chỉ client là loopback (`127.0.0.1` hoặc `::1`) |
| Script chẩn đoán | Các script trong `scripts/` chỉ chạy từ PHP CLI, không chạy trực tiếp qua trình duyệt |
| Mặc định debug | `.env.example` chuyển `APP_DEBUG=false`; chỉ bật tạm trên máy local khi cần dò lỗi |
| HTTP security headers | Bổ sung `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` |

## 3. Kiểm thử tự động

Tại thư mục gốc `foodieai`, chạy:

```bash
php scripts/check_stage6.php
php scripts/check_stage7.php
```

`check_stage7.php` không cần MySQL. Script kiểm tra:

- Nhận diện ngân sách và danh mục.
- Lọc đúng món theo ngân sách, danh mục và loại bỏ món hết hàng.
- Escape HTML, URL nội bộ và CSRF helper.
- Slug, ngày hợp lệ và đường dẫn ảnh.
- Cấu trúc tĩnh 11 bảng, bao gồm bảng mã giảm giá, engine InnoDB, khóa ngoại và dữ liệu seed 6 danh mục/24 món.
- Một số điều kiện bảo mật trong endpoint chatbot, Admin Guard, upload và file cấu hình.

## 4. Kiểm thử HTTP smoke-test sau cập nhật

Đã chạy PHP built-in server với project đặt dưới đường dẫn `/foodieai/`. Kết quả: **8/8 route cơ bản đạt**.

| Tuyến / tình huống | Kết quả quan sát |
|---|---|
| `/foodieai/` | HTTP 200 |
| `/foodieai/menu.php` | HTTP 200 |
| `/foodieai/login.php`, `/foodieai/register.php` | HTTP 200 |
| `/foodieai/cart.php` | HTTP 200; hiển thị fallback khi thiếu PDO MySQL |
| `/foodieai/checkout.php` khi chưa đăng nhập | HTTP 302 về đăng nhập |
| `/foodieai/admin/`, `/foodieai/admin/coupons.php` khi chưa đăng nhập | HTTP 302 về đăng nhập |
| `/foodieai/test_connection.php` từ loopback | HTTP 200 |

Không phát hiện PHP warning/error trong log của lần smoke-test. Do môi trường không có MySQL/PDO MySQL, lần chạy này không xác nhận luồng áp mã hoặc giao diện quản trị sau khi đăng nhập.

## 5. Kết quả lint và kiểm thử logic

- PHP syntax: **50/50 file đạt** (`php -l`).
- JavaScript syntax: **4/4 file đạt** (`node --check`).
- Chatbot logic Stage 6: **7/7 kiểm thử đạt**.
- QA logic Stage 7 sau cập nhật: **38/38 kiểm thử đạt**.
- HTTP smoke-test sau cập nhật: **8/8 route cơ bản đạt**.

Các con số trên phản ánh đúng những bài kiểm tra có thể chạy trong môi trường hiện tại; chúng không thay thế kiểm thử tích hợp với MySQL/OpenAI.

## 6. Giới hạn môi trường

Môi trường tạo source không có MySQL/MariaDB, PDO MySQL hoặc PHP cURL. Vì vậy chưa thể xác nhận trực tiếp:

- Import SQL trên MySQL/MariaDB thực tế.
- Đăng ký/đăng nhập qua truy vấn database.
- CRUD món ăn/danh mục/người dùng/đánh giá.
- Tạo đơn hàng, trừ tồn kho, hủy đơn và hoàn tồn kho trong transaction.
- Quản lý mã giảm giá trên MySQL thật, áp dụng mã ở checkout và kiểm tra lượt dùng được hoàn khi hủy đơn.
- Thống kê doanh thu với dữ liệu live.
- Ghi/đọc lịch sử chatbot từ MySQL.
- Gọi OpenAI Responses API với API key thật.

Không coi các phần trên là đã kiểm thử tích hợp. Thực hiện checklist ở `docs/QA_CHECKLIST_XAMPP.md` sau khi bật XAMPP.

## 7. Lệnh kiểm tra toàn bộ source

Chạy ở thư mục dự án:

```bash
# Kiểm tra cú pháp PHP
find . -name '*.php' -print0 | xargs -0 -n1 php -l

# Kiểm tra cú pháp JavaScript
find assets admin/assets -name '*.js' -print0 | xargs -0 -n1 node --check

# Kiểm thử logic chatbot và QA
php scripts/check_stage6.php
php scripts/check_stage7.php

# Khi đã bật MySQL và import database
php scripts/check_schema.php
php scripts/check_stage4.php
php scripts/check_stage5.php
```

Nếu cài XAMPP trên Windows, có thể mở thư mục dự án trong VS Code, chạy các lệnh PHP từ Terminal và kiểm tra nghiệp vụ bằng trình duyệt.
