# FoodieAI – Giai đoạn 5: Admin Dashboard

## Mục tiêu

Xây dựng khu vực quản trị dành riêng cho tài khoản có `role = admin` và `status = active`. Admin có thể theo dõi số liệu, quản lý món ăn, danh mục, đơn hàng, tài khoản khách hàng và đánh giá.

## Các màn hình

- `admin/index.php`: Dashboard tổng quan, doanh thu thực thu, đơn hàng, khách hàng, món đang bán, đơn gần đây, món bán chạy và cảnh báo tồn kho.
- `admin/foods.php`: Thêm, sửa, ẩn/hiện và xóa món; hỗ trợ upload ảnh JPG/PNG/WEBP/GIF tối đa 4 MB hoặc dùng URL HTTPS từ `images.pexels.com`.
- `admin/categories.php`: Thêm, sửa, ẩn/hiện và xóa danh mục.
- `admin/orders.php`: Lọc đơn, xem chi tiết và cập nhật trạng thái.
- `admin/users.php`: Tìm kiếm tài khoản và khóa/mở khóa khách hàng. Tài khoản admin được bảo vệ khỏi thao tác khóa ở màn hình này.
- `admin/reviews.php`: Lọc đánh giá theo từ khóa, số sao và trạng thái; ẩn/hiện đánh giá.
- `admin/statistics.php`: Báo cáo theo khoảng ngày, doanh thu thực thu, trạng thái đơn và món được đặt nhiều.

## Quy tắc xử lý

### Phân quyền

- Mỗi trang admin gọi `admin/_guard.php`.
- Server kiểm tra session, vai trò admin và trạng thái tài khoản trên database ở mỗi request.
- Các trang/chức năng được bảo vệ bằng `require_login()` cũng làm mới trạng thái tài khoản, nên khách bị khóa sẽ mất quyền thực hiện thao tác cần đăng nhập ở request kế tiếp.
- Không chỉ ẩn menu để bảo vệ quyền truy cập.
- Đăng nhập bằng tài khoản admin sẽ chuyển tới `admin/index.php` khi không có URL đích khác.

### Trạng thái đơn hàng

Các chuyển đổi được cho phép:

```text
pending -> confirmed -> preparing -> shipping -> completed
    |           |           |
    +-----------+-----------+----> cancelled
```

- Không cho phép nhảy bước hoặc thay đổi đơn đã kết thúc.
- Khi hủy đơn chưa thanh toán, số lượng trong `order_items` được hoàn lại `foods.stock` trong cùng transaction.
- Khi đơn COD được đánh dấu hoàn thành, `payment_status` được chuyển thành `paid`.
- Đơn `qr_demo` không tự động được đánh dấu đã thanh toán vì chưa có cổng thanh toán thực tế.

### Quản lý món ăn và danh mục

- Slug tạo từ tên và được đảm bảo duy nhất.
- Giá tiền lưu trong MySQL kiểu DECIMAL và được xác thực phía server.
- Upload ảnh kiểm tra MIME thực tế, định dạng ảnh và dung lượng.
- Nếu món đã được tham chiếu trong lịch sử đơn/đánh giá và không thể xóa do khóa ngoại, hệ thống ẩn món thay vì xóa dữ liệu lịch sử.
- Nếu danh mục còn món, hệ thống ẩn danh mục thay vì xóa.

### Thống kê

- Doanh thu thực thu chỉ tính đơn `completed` có `payment_status = paid`.
- Món bán chạy tính từ `order_items` trong các đơn chưa bị hủy.
- Các biểu đồ dùng Chart.js CDN; cần Internet để tải thư viện.

## Cài đặt và chạy

Giai đoạn 5 không thêm hoặc thay đổi bảng database. Nếu đã chạy Giai đoạn 2 và 4, không cần import lại SQL.

1. Giải nén source Giai đoạn 5 vào `C:\xampp\htdocs\foodieai`.
2. Giữ file `.env` hiện tại.
3. Bật Apache và MySQL trong XAMPP.
4. Đăng nhập tại `http://localhost/foodieai/login.php` bằng tài khoản admin demo.
5. Truy cập `http://localhost/foodieai/admin/` hoặc `http://localhost/foodieai/admin/index.php`.

Tài khoản admin demo (chỉ dùng local):

- Email: `admin@foodieai.local`
- Mật khẩu: `Admin@123`

## Kiểm thử database

Chạy từ thư mục gốc dự án:

```bash
php scripts/check_stage5.php
```

Script kiểm tra kết nối, sáu bảng cần thiết và sự tồn tại của admin đang hoạt động. Cần bật `pdo_mysql`.

## Giới hạn hiện tại

- Chưa có cổng thanh toán thật; `qr_demo` chỉ là phương thức minh họa.
- Tài khoản admin không thể bị quản trị viên khác khóa trên trang quản lý người dùng; cần thao tác bảo trì database riêng nếu có tình huống đặc biệt.
- Không có phân quyền nhiều cấp (super admin / nhân viên).
- Dashboard cần dữ liệu đơn hàng thực tế để số liệu có ý nghĩa; seed demo chỉ dùng cho trình diễn.
- Biểu đồ Chart.js, Bootstrap và Google Fonts tải qua CDN nên cần Internet.
