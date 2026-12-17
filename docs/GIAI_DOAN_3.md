# Giai đoạn 3 – Xây dựng giao diện website khách hàng

## Mục tiêu

Xây dựng giao diện web FoodieAI tương thích với PHP thuần, Bootstrap 5, HTML, CSS và JavaScript; dữ liệu danh mục, món ăn và đánh giá được truy xuất từ MySQL.

## Trang đã tạo

1. `index.php`: trang chủ với Hero, danh mục, món ăn đề xuất, khu vực giới thiệu AI, lợi ích và footer.
2. `menu.php`: tìm kiếm, lọc danh mục, lọc khoảng giá, sắp xếp, phân trang và hiển thị món ăn.
3. `food-detail.php`: thông tin chi tiết món ăn, tình trạng tồn, đánh giá, nhận xét và món liên quan.

## Thành phần dùng chung

- `includes/catalog.php`: các truy vấn đọc danh mục, món ăn, đánh giá, thống kê và món liên quan.
- `includes/partials/site-header.php`: header, điều hướng, form tìm kiếm.
- `includes/partials/site-footer.php`: footer.
- `includes/partials/food-card.php`: thẻ món ăn dùng chung.
- `assets/css/site.css`: design system, trang chủ, thực đơn, chi tiết và responsive.
- `assets/js/site.js`: xử lý menu mobile.

## Quy ước giao diện

- Primary: cam `#F36B24`.
- Background: trắng kem, bề mặt trắng.
- Font chính: Be Vietnam Pro.
- Bo góc mềm, bóng đổ nhẹ, khoảng trắng rộng.
- Layout desktop 4 món/trang chủ và 3 món/hàng trên trang thực đơn; chuyển về 2 cột trên mobile.
- Hình ảnh lỗi sẽ tự chuyển sang `assets/images/food-placeholder.svg`.

## Các truy vấn dữ liệu

- Chỉ hiển thị món có `foods.status = 'available'` và danh mục có `categories.status = 'active'`.
- Thực đơn tìm trong tên và mô tả.
- Bộ lọc giá dùng điều kiện `>= min_price` và `<= max_price`.
- Điểm đánh giá chỉ tính review có `status = 'visible'`.
- Trang chi tiết tìm món bằng slug.
- Món liên quan lấy từ cùng danh mục, không gồm món đang xem.

## Ngoài phạm vi giai đoạn này

Đăng nhập, đăng ký, cart, checkout, yêu thích, đánh giá mới, Admin Dashboard và endpoint chatbot chưa được triển khai tại giai đoạn 3. Trang chi tiết chỉ đọc và hiển thị đánh giá có sẵn trong database.

## Kiểm thử

- PHP lint: các file PHP đã tạo không có lỗi cú pháp.
- Database integration: cần chạy trên XAMPP vì môi trường xây dựng không có MySQL/pdo_mysql.
- Responsive: CSS đã có breakpoint cho desktop/tablet/mobile; cần xác nhận bằng trình duyệt trên máy người dùng.
