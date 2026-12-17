# FoodieAI – Website đặt món ăn trực tuyến tích hợp AI

FoodieAI là đồ án Cơ sở 2 xây dựng bằng **PHP 8+, MySQL, HTML5, CSS3, JavaScript và Bootstrap 5**. Source được phát triển theo từng giai đoạn để dễ cài đặt, kiểm thử, học tập và bảo vệ.

## 1. Chức năng hiện có

### Giai đoạn 2 – Database và nền tảng PHP
- Database schema gồm 11 bảng, bổ sung bảng `discount_codes` để quản lý mã giảm giá.
- Dữ liệu mẫu gồm 6 danh mục, 24 món ăn, tài khoản demo, đơn hàng và đánh giá.
- Kết nối PDO, PHP Session, helper escape HTML, URL, CSRF token và flash message.
- Trang kiểm tra kết nối `test_connection.php` và script kiểm tra schema.

### Giai đoạn 3 – Giao diện khám phá món ăn
- Trang chủ FoodieAI với hero section, danh mục, món ăn, giới thiệu AI, lợi ích và footer.
- Trang thực đơn lấy dữ liệu từ MySQL; tìm kiếm, lọc, sắp xếp và phân trang.
- Trang chi tiết món ăn, điểm đánh giá trung bình, nhận xét và món liên quan.
- Food card có thao tác thêm vào giỏ và yêu thích.
- Giao diện responsive cho desktop, tablet và mobile.

### Giai đoạn 4 – Tài khoản và đặt món
- Đăng ký, đăng nhập, đăng xuất; mật khẩu lưu bằng `password_hash()` và kiểm tra bằng `password_verify()`.
- Giỏ hàng khách vãng lai lưu bằng PHP Session; khi đăng nhập, giỏ tạm được kiểm tra và hợp nhất vào `cart_items`.
- Giỏ hàng thành viên lưu trong MySQL; hỗ trợ cập nhật số lượng và xóa món.
- Checkout yêu cầu đăng nhập, kiểm tra thông tin người nhận và phương thức COD hoặc QR minh họa.
- Mã giảm giá: admin tạo/sửa/bật/tắt/xóa mã; khách áp dụng ở checkout; hệ thống kiểm tra thời hạn, trạng thái, lượt dùng, giá trị đơn tối thiểu và giới hạn mức giảm.
- Đơn hàng lưu tạm tính, mã đã dùng, số tiền giảm và tổng thanh toán cuối cùng; lượt sử dụng mã được cập nhật cùng transaction đặt hàng.
- Tạo đơn hàng và chi tiết đơn trong transaction; giá và tồn kho được xác minh ở server; tồn kho được trừ khi đặt hàng.
- Lịch sử đơn, trang chi tiết, tiến trình trạng thái và thông tin giao nhận.
- Khách chỉ được hủy đơn khi trạng thái còn `pending`; tồn kho được hoàn lại khi hủy.
- Quản lý họ tên, số điện thoại, đổi mật khẩu và danh sách món yêu thích.
- Gửi đánh giá 1–5 sao và nhận xét cho từng món trong đơn hàng đã hoàn thành; mỗi dòng món chỉ đánh giá một lần.

> **Thanh toán QR:** lựa chọn `qr_demo` chỉ minh họa giao diện. Website chưa kết nối ngân hàng hoặc cổng thanh toán, không xác nhận tiền đã nhận và không được sử dụng để thanh toán thật. Phí vận chuyển cũng chưa được tính trong phiên bản này.

Admin Dashboard được bổ sung ở Giai đoạn 5. Giai đoạn 6 đã tích hợp giao diện chatbot, lưu lịch sử hội thoại, lọc món từ MySQL và kết nối OpenAI Responses API khi có API key.

## 2. Công nghệ

- PHP 8.0 trở lên
- MySQL hoặc MariaDB đi kèm XAMPP
- PDO MySQL
- HTML5, CSS3, JavaScript thuần
- Bootstrap 5.3.3 qua CDN
- Bootstrap Icons 1.11.3 qua CDN
- Google Fonts – Be Vietnam Pro

Bootstrap, Bootstrap Icons, Google Fonts và ảnh Pexels cần Internet để tải. Một số ảnh có SVG local làm ảnh dự phòng.

## 3. Cài đặt trên XAMPP

1. Giải nén thư mục `foodieai` vào `C:\xampp\htdocs\foodieai`.
2. Mở XAMPP Control Panel, bật **Apache** và **MySQL**.
3. Truy cập `http://localhost/phpmyadmin/`.
4. Nếu cài mới, import lần lượt:
   - `database/foodieai.sql`
   - `database/seed.sql`
   - `database/update_food_images_stage3.sql` (cập nhật ảnh minh họa; có thể bỏ qua nếu không cần ảnh từ Internet).
5. Sao chép `.env.example` thành `.env` trong thư mục gốc `foodieai`.
6. Kiểm tra cấu hình trong `.env`:

```ini
APP_ENV=local
APP_DEBUG=false
APP_TIMEZONE=Asia/Ho_Chi_Minh
APP_BASE_URL=/foodieai

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=foodieai_db
DB_USER=root
DB_PASSWORD=

# Tùy chọn: để trống AI_API_KEY thì chatbot chạy chế độ gợi ý cơ bản từ MySQL.
AI_API_KEY=
AI_BASE_URL=https://api.openai.com/v1
AI_MODEL=gpt-6-luna
AI_TIMEOUT_SECONDS=45
```

Với XAMPP mặc định, MySQL thường dùng `root`, mật khẩu trống và cổng `3306`. Nếu cấu hình máy bạn khác, hãy sửa `.env` cho khớp. `APP_DEBUG=false` là giá trị an toàn mặc định; chỉ bật tạm `true` khi cần dò lỗi trên máy local, sau đó đặt lại `false`.

7. Mở `http://localhost/foodieai/test_connection.php` để kiểm tra kết nối và 11 bảng database.
8. Mở `http://localhost/foodieai/` để vào website.

**Nếu bạn đã cài các giai đoạn trước:** Không import lại toàn bộ schema/seed. Giữ file `.env` hiện tại, cập nhật source bằng bản ZIP mới nhất, sau đó mở phpMyAdmin chọn `foodieai_db` và chạy file `database/add_discount_codes.sql` một lần để tạo bảng mã giảm giá và các cột lưu ưu đãi trên đơn hàng. File migration có thể chạy lại an toàn.

Nếu PHP báo thiếu driver, mở `C:\xampp\php\php.ini`, bật `extension=pdo_mysql` và `extension=curl` (cURL chỉ cần để gọi AI API), lưu file và khởi động lại Apache. Extension `mbstring` được khuyến nghị để xử lý tiếng Việt tốt hơn.

## 4. Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Admin | `admin@foodieai.local` | `Admin@123` |
| Khách hàng | `customer@foodieai.local` | `Foodie@123` |

Tài khoản admin demo có thể truy cập khu vực quản trị sau khi hoàn thành Giai đoạn 5. Nên đổi mật khẩu demo trước khi triển khai công khai.

## 5. Các đường dẫn chính

- Trang chủ: `http://localhost/foodieai/`
- Thực đơn: `http://localhost/foodieai/menu.php`
- Chi tiết món: `http://localhost/foodieai/food-detail.php?slug=pho-bo-truyen-thong`
- Đăng nhập: `http://localhost/foodieai/login.php`
- Đăng ký: `http://localhost/foodieai/register.php`
- Giỏ hàng: `http://localhost/foodieai/cart.php`
- Checkout: `http://localhost/foodieai/checkout.php` (yêu cầu đăng nhập)
- Lịch sử đơn: `http://localhost/foodieai/orders.php` (yêu cầu đăng nhập)
- Món yêu thích: `http://localhost/foodieai/favorites.php` (yêu cầu đăng nhập)
- Hồ sơ: `http://localhost/foodieai/profile.php` (yêu cầu đăng nhập)
- Kiểm tra kết nối: `http://localhost/foodieai/test_connection.php`

## 6. Cấu trúc source

```text
foodieai/
├── index.php
├── menu.php
├── food-detail.php
├── login.php / register.php / logout.php
├── cart.php / cart_action.php
├── checkout.php
├── orders.php / order-detail.php / order_action.php
├── profile.php / favorites.php / favorite_action.php / review_action.php
├── includes/
│   ├── auth.php / database.php / helpers.php / discount_service.php
│   ├── catalog.php / cart_service.php / ai_service.php
│   └── partials/
│       ├── site-header.php / site-footer.php / food-card.php
│       ├── auth-page-top.php / auth-page-bottom.php
│       └── chat-widget.php
├── admin/
│   ├── index.php / foods.php / categories.php / coupons.php
│   ├── orders.php / users.php / reviews.php / statistics.php
│   ├── _guard.php / _functions.php / _header.php / _footer.php
│   └── assets/admin.css / admin.js
├── api/chat.php
├── assets/
│   ├── css/base.css / site.css / stage4.css / chatbot.css
│   ├── js/site.js / stage4.js / chatbot.js
│   └── images/
├── database/
│   ├── foodieai.sql
│   ├── seed.sql
│   ├── add_discount_codes.sql
│   └── update_food_images_stage3.sql
├── docs/GIAI_DOAN_3.md / GIAI_DOAN_4.md / GIAI_DOAN_5.md / GIAI_DOAN_6.md
└── scripts/check_schema.php / check_stage4.php / check_stage5.php / check_stage6.php
```

## 7. Kiểm thử Giai đoạn 4 trên XAMPP

1. Đăng nhập bằng tài khoản demo khách hàng.
2. Đăng xuất, thêm một món vào giỏ khi chưa đăng nhập, sau đó đăng nhập; xác nhận giỏ tạm được hợp nhất.
3. Trong giỏ hàng, thử cập nhật số lượng và xóa sản phẩm.
4. Đặt một đơn COD với địa chỉ nhận hàng hợp lệ.
5. Trong phpMyAdmin, kiểm tra bản ghi ở `orders` và `order_items`; kiểm tra `foods.stock` giảm đúng số lượng và `cart_items` của người dùng đã được xóa.
6. Hủy đơn còn trạng thái `pending`; xác nhận `order_status` chuyển thành `cancelled` và tồn kho được hoàn lại.
7. Thêm/bỏ món yêu thích và kiểm tra bảng `favorites`.
8. Mở đơn hàng đã hoàn thành, gửi đánh giá một món; kiểm tra bảng `reviews` và trang chi tiết món ăn. Thử gửi lại để xác nhận hệ thống chặn đánh giá trùng.
9. Cập nhật hồ sơ và thử đổi mật khẩu.
10. Chọn QR minh họa và xác nhận trang chi tiết đơn hàng ghi rõ chưa có thanh toán thực tế.
11. Chạy kiểm tra schema Giai đoạn 4 từ terminal tại thư mục dự án:

```bash
php scripts/check_stage4.php
```

Ngoài ra, hãy kiểm tra mã `WELCOME10` (10%, đơn tối thiểu 50.000đ, giảm tối đa 30.000đ), thử mã không tồn tại và xác nhận hủy đơn sẽ hoàn lại lượt dùng. Có thể chạy `php scripts/check_stage7.php` để kiểm tra tĩnh; kiểm thử CRUD và transaction thật cần XAMPP/MySQL. Chạy `php -l` với các file PHP để rà cú pháp. Kiểm tra responsive bằng cách thu nhỏ cửa sổ trình duyệt hoặc dùng chế độ thiết bị trong DevTools.

## 8. Quy tắc nghiệp vụ và giới hạn hiện tại

- Khách chưa đăng nhập có thể xem món và thêm vào giỏ tạm; checkout bắt buộc đăng nhập.
- Khi đăng nhập, giỏ session được hợp nhất vào giỏ database sau khi kiểm tra tồn kho.
- Giá đơn hàng được tính từ database ở phía server, không tin tổng tiền gửi từ trình duyệt.
- Tên món và đơn giá tại thời điểm mua được lưu trong `order_items`.
- Mỗi đơn mới có trạng thái `pending`; trạng thái thanh toán ban đầu là `pending`.
- Khách chỉ có thể tự hủy đơn ở trạng thái `pending`; sau khi cửa hàng xác nhận, khách cần liên hệ cửa hàng.
- Khách chỉ có thể gửi một đánh giá cho mỗi dòng món thuộc đơn hàng đã hoàn thành.
- Địa chỉ giao hàng gần nhất được gợi ý từ đơn cũ; chưa có sổ lưu nhiều địa chỉ riêng.
- Phí giao hàng chưa được tính.
- QR demo chưa kết nối ngân hàng/cổng thanh toán.

## 9. Bảo mật và môi trường

- Chỉ để `APP_DEBUG=true` trong môi trường local; khi triển khai cần đặt `APP_DEBUG=false`.
- Không chia sẻ file `.env` hoặc API key; `.env` đã được thêm vào `.gitignore`.
- Form thay đổi dữ liệu dùng POST và CSRF token.
- Truy vấn database dùng PDO prepared statements.
- Dữ liệu đầu ra được escape bằng helper `e()`.
- Mật khẩu được lưu bằng hash; không lưu plaintext.
- Các trang đơn hàng kiểm tra `user_id` phía server để bảo đảm người dùng chỉ xem đơn của mình.
- `test_connection.php` chỉ cho phép truy cập từ localhost khi `APP_ENV=local`. Các script trong `scripts/` chỉ chạy bằng PHP CLI, không chạy trực tiếp qua trình duyệt.

## 10. Trạng thái kiểm thử và giới hạn xác minh

- Toàn bộ 47 file PHP trong source hiện tại đã được kiểm tra cú pháp bằng PHP CLI.
- JavaScript quản trị đã được kiểm tra bằng `node --check`.
- Trang đăng nhập trả HTTP 200; truy cập `/admin/index.php` khi chưa đăng nhập được chuyển hướng về trang đăng nhập trong PHP built-in server.
- Môi trường tạo source không có MySQL server và extension `pdo_mysql`, vì vậy chưa thể xác nhận các thao tác CRUD, transaction, truy vấn thống kê và cập nhật đơn trên MySQL thật tại đây. Hãy kiểm thử tích hợp bằng XAMPP theo mục 7 và chạy thêm `scripts/check_stage5.php`.

## 11. Giai đoạn 5 – Admin Dashboard

Giai đoạn 5 bổ sung khu vực quản trị riêng tại `/admin/` với các màn hình:

- Dashboard tổng quan: doanh thu thực thu, đơn hàng, khách hàng, món đang bán, đơn gần đây và cảnh báo tồn kho.
- Quản lý món ăn: thêm, sửa, ẩn/hiện, xóa, cập nhật giá/tồn kho và upload ảnh.
- Quản lý danh mục: thêm, sửa, ẩn/hiện và xóa.
- Quản lý đơn hàng: lọc, xem chi tiết và chuyển trạng thái theo đúng quy trình.
- Quản lý người dùng: tìm kiếm và khóa/mở khóa khách hàng.
- Quản lý đánh giá: lọc và ẩn/hiện nhận xét.
- Thống kê: báo cáo doanh thu, trạng thái đơn và món bán chạy theo khoảng ngày.

### Truy cập Admin

Đăng nhập bằng tài khoản admin:

- Email: `admin@foodieai.local`
- Mật khẩu: `Admin@123`

Sau khi đăng nhập, hệ thống tự chuyển tới `http://localhost/foodieai/admin/index.php`. Có thể mở trực tiếp `http://localhost/foodieai/admin/`.

Giai đoạn 5 không thay đổi schema MySQL, vì vậy không cần import lại `foodieai.sql` hoặc `seed.sql` nếu database Giai đoạn 2 đã được tạo.

### Kiểm tra Giai đoạn 5

Chạy tại thư mục gốc `foodieai`:

```bash
php scripts/check_stage5.php
```

Lệnh yêu cầu PHP CLI có `pdo_mysql` và MySQL của XAMPP đang chạy. Nếu chạy qua trình duyệt, trang kiểm tra kết nối chính vẫn là `test_connection.php`.

**Quy tắc thống kê:** doanh thu thực thu chỉ tính đơn có trạng thái `completed` và thanh toán `paid`. Với COD, khi admin đánh dấu đơn hoàn thành, hệ thống đồng thời ghi nhận `payment_status = paid`. QR demo không tự xác nhận thanh toán.

**Quy tắc hủy đơn:** admin chỉ hủy đơn ở các trạng thái `pending`, `confirmed` hoặc `preparing`; tồn kho được hoàn lại trong transaction. Đơn đã giao hoặc hoàn thành không thể hủy trực tiếp.

Xem chi tiết tại `docs/GIAI_DOAN_5.md`.


## 12. Giai đoạn 6 – Trợ lý tư vấn món ăn bằng AI

### Chức năng chatbot

- Nút chatbot nổi ở góc dưới bên phải trên các trang khách hàng.
- Mở/đóng cửa sổ chat, bắt đầu cuộc trò chuyện mới và tải lại lịch sử của phiên hiện tại.
- Các câu gợi ý nhanh: món dưới 50k, bữa trưa dưới 100.000đ, đồ uống và món từ gà.
- Chatbot đọc danh mục món đang bán, tồn kho, giá, điểm đánh giá và lượt bán từ MySQL.
- Lọc ngân sách, danh mục và một số từ khóa món ăn ở phía PHP trước khi gửi ngữ cảnh cho AI.
- Nếu khách đã đăng nhập, hệ thống lấy các món/danh mục được đặt nhiều trong đơn đã hoàn thành làm tín hiệu sở thích tổng quát.
- Các thẻ món được trả về riêng từ PHP, chỉ dùng `food_id`, giá, ảnh, slug và thông tin lấy từ database. Nút “Thêm giỏ” gọi `cart_add()` trên server và cập nhật badge giỏ hàng.
- Lưu tin nhắn vào `chat_sessions` và `chat_messages`; guest session và tài khoản đăng nhập được tách theo chủ sở hữu phiên.
- Giới hạn độ dài tin nhắn 700 ký tự và 12 yêu cầu trong 5 phút trên một phiên trình duyệt.

### Bật OpenAI API

1. Tạo hoặc lấy một API key trong tài khoản OpenAI Platform có quyền sử dụng API. Việc dùng ChatGPT Free/Plus không tự động cấp số dư API; API có thể phát sinh chi phí riêng theo mức sử dụng và thiết lập thanh toán của tài khoản API.
2. Mở file `.env` trong thư mục gốc `foodieai` (không gửi file này hoặc API key cho người khác).
3. Điền các biến:

```ini
AI_API_KEY=YOUR_API_KEY
AI_BASE_URL=https://api.openai.com/v1
AI_MODEL=gpt-6-luna
AI_TIMEOUT_SECONDS=45
```

4. Đảm bảo `extension=curl` được bật trong `php.ini`, sau đó khởi động lại Apache.
5. Tải lại website, mở nút “Tư vấn món ăn” và gửi thử câu: `Mình có 100k và thích món từ gà, gợi ý giúp mình.`

`AI_MODEL` là cấu hình có thể thay đổi. Nếu dự án API của bạn không có quyền dùng model mặc định, thay bằng model mà tài khoản API của bạn được cấp quyền. `AI_BASE_URL` phải là base URL tương thích với OpenAI Responses API và không nhập thêm `/responses` ở cuối.

**Quan trọng:** không dán API key vào JavaScript, HTML, ảnh chụp màn hình hoặc GitHub. File `.env` đã nằm trong `.gitignore` và bị chặn truy cập HTTP bởi `.htaccess`. Không gửi API key vào cuộc trò chuyện này.

### Chế độ gợi ý cơ bản khi chưa có API key

Nếu `AI_API_KEY` để trống hoặc PHP chưa bật cURL, chatbot không giả vờ là AI đang hoạt động. Nó chuyển sang chế độ gợi ý cơ bản: PHP vẫn lọc món còn hàng từ MySQL theo ngân sách/danh mục và tạo câu trả lời mẫu có tên, giá thực tế. Khi API lỗi hoặc hết thời gian chờ, website cũng quay lại chế độ này và ghi chi tiết kỹ thuật vào PHP error log.

### Kiểm thử

Chạy kiểm tra logic độc lập, không cần MySQL:

```bash
php scripts/check_stage6.php
```

Script kiểm tra cách nhận diện ngân sách `50k`, `100.000đ`, `80 nghìn`, gợi ý theo danh mục và lọc món theo mức giá. Kết quả hiện tại: 7/7 kiểm thử logic đạt trong môi trường xây dựng source.

Sau đó kiểm thử tích hợp trên XAMPP:

1. Đảm bảo MySQL đang chạy và đã import schema/seed có 11 bảng (hoặc đã chạy migration mã giảm giá).
2. Mở `http://localhost/foodieai/` và bấm nút chatbot.
3. Khi chưa có API key, kiểm tra trạng thái “Chế độ gợi ý cơ bản”; gửi `Gợi ý món dưới 50k` và đối chiếu các thẻ món với trang thực đơn.
4. Thêm một món qua nút “Thêm giỏ”; kiểm tra badge giỏ hàng và `cart.php`.
5. Đăng nhập tài khoản demo, trò chuyện và gửi thêm vài tin; đóng/mở lại widget để kiểm tra lịch sử.
6. Cấu hình API key hợp lệ, bật cURL và gửi một tin nhắn mới; trạng thái cần chuyển sang “AI đang sẵn sàng” sau khi API trả lời thành công.
7. Kiểm tra bảng `chat_sessions` và `chat_messages` trong phpMyAdmin.
8. Thử gửi chuỗi dài hơn 700 ký tự và gửi liên tục để xác nhận giới hạn đầu vào/tần suất.

### Giới hạn

- AI chỉ nhận dữ liệu menu hiện tại được backend cung cấp. Thẻ gợi ý được tạo và xác thực bởi PHP từ database; tuy vậy nội dung văn bản của mô hình vẫn cần được kiểm tra khi demo để bảo đảm không nhắc sai tên/giá món.
- Chatbot không tự đặt đơn, xác nhận thanh toán hoặc sửa trạng thái đơn hàng.
- Chưa tích hợp streaming token; câu trả lời hiển thị sau khi API hoàn tất.
- Chưa có quản lý nhiều cuộc trò chuyện trong một màn hình; widget dùng phiên chat hiện tại của người dùng/khách trong browser session.
- Các cuộc hội thoại được lưu trong MySQL để tải lại lịch sử. Khi trình diễn, không nhập thông tin cá nhân nhạy cảm.
- API key và việc gọi API là cấu hình riêng, không được bao gồm trong ZIP và không được xem là đã kiểm thử trực tiếp nếu chưa có key hợp lệ.

Chi tiết kỹ thuật xem `docs/GIAI_DOAN_6.md`.


## 13. Giai đoạn 7 – Kiểm thử, rà soát bảo mật và sửa lỗi

Giai đoạn 7 bổ sung kiểm tra độc lập không cần MySQL, rà soát các trang và endpoint, siết quyền truy cập trang chẩn đoán và thêm security headers cơ bản.

### Kiểm tra tự động không cần MySQL

Chạy tại thư mục gốc `foodieai`:

```bash
php scripts/check_stage6.php
php scripts/check_stage7.php
```

`check_stage7.php` kiểm tra các helper, nhận diện ngân sách/danh mục, lọc món từ bộ dữ liệu thử, ngày hợp lệ, slug, escape HTML, đường dẫn ảnh, cấu trúc 11 bảng và một số điểm kiểm soát bảo mật tĩnh.

### Rà soát thủ công trên XAMPP

1. Import schema và seed (chỉ khi cài mới), bật Apache và MySQL.
2. Đăng ký tài khoản mới; thử email trùng, mật khẩu ngắn và xác nhận mật khẩu không khớp.
3. Đăng nhập/đăng xuất; truy cập `/admin/` khi chưa đăng nhập phải chuyển về login.
4. Thử giỏ khách, đăng nhập để hợp nhất giỏ, cập nhật số lượng và xóa món.
5. Đặt đơn COD; kiểm tra `orders`, `order_items`, tồn kho và giỏ hàng.
6. Hủy đơn `pending`; xác nhận tồn kho hoàn lại đúng một lần. Thử hủy đơn đã xác nhận để đảm bảo bị từ chối ở tài khoản khách.
7. Với admin, thử CRUD món/danh mục, upload ảnh hợp lệ và tệp không phải ảnh; thử khóa/mở khóa một khách hàng; cập nhật đơn theo đúng trình tự.
8. Kiểm tra thống kê: doanh thu chỉ tính đơn `completed` và `paid`.
9. Mở chatbot ở chế độ fallback; kiểm tra đề xuất theo ngân sách/danh mục, thêm món vào giỏ và lưu lịch sử. Nếu bật API, gửi một câu hỏi đơn giản và xác nhận API trả lời thành công.
10. Dùng DevTools kiểm tra giao diện ở 375px, 768px, 1366px; không có cuộn ngang và các nút/modal vẫn thao tác được.

### Kết quả và giới hạn xác minh

Trong môi trường tạo source: 50/50 file PHP được lint bằng PHP CLI; 4/4 file JavaScript được kiểm tra bằng `node --check`; kiểm thử logic chatbot đạt 7/7; QA Stage 7 sau cập nhật đạt 38/38; HTTP smoke-test sau cập nhật đạt 8/8 route cơ bản. Không phát hiện PHP warning/error trong log smoke-test. Môi trường không có MySQL/PDO MySQL và PHP cURL, nên không tuyên bố đã kiểm thử giao dịch MySQL hoặc gọi OpenAI API thật. Các kiểm tra tích hợp đó phải được thực hiện trên XAMPP theo `docs/QA_CHECKLIST_XAMPP.md`.

Chi tiết xem `docs/GIAI_DOAN_7.md` và `docs/QA_CHECKLIST_XAMPP.md`.
