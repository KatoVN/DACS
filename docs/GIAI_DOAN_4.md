# FoodieAI – Giai đoạn 4: Tài khoản và đặt món

## Mục tiêu
Hoàn thiện các luồng khách hàng từ đăng ký/đăng nhập, chọn món, quản lý giỏ hàng đến tạo đơn và theo dõi trạng thái.

## Chức năng đã xây dựng

1. **Tài khoản**: đăng ký, đăng nhập, đăng xuất, cập nhật họ tên/số điện thoại và đổi mật khẩu.
2. **Giỏ hàng khách vãng lai**: lưu tạm bằng PHP Session; dữ liệu món, giá và tồn kho luôn được đọc từ MySQL.
3. **Đồng bộ giỏ**: khi đăng nhập, các món trong session được kiểm tra tồn kho rồi hợp nhất vào bảng `cart_items`.
4. **Giỏ hàng thành viên**: đọc/ghi bảng `cart_items`, cập nhật số lượng và xóa món.
5. **Đặt hàng**: checkout yêu cầu đăng nhập; kiểm tra thông tin nhận hàng, phương thức thanh toán và tồn kho ở server.
6. **Ghi đơn**: tạo `orders`, `order_items`, trừ tồn kho và xóa giỏ trong một transaction.
7. **Theo dõi đơn**: xem danh sách, chi tiết, trạng thái xử lý và thông tin giao hàng.
8. **Hủy đơn**: chỉ cho phép hủy khi trạng thái `pending`; hoàn tồn kho trong transaction.
9. **Yêu thích**: thêm/bỏ món qua bảng `favorites`.
10. **Đánh giá**: khách chỉ đánh giá được món thuộc đơn hàng đã hoàn thành; mỗi dòng món trong một đơn chỉ được đánh giá một lần.

## Các trang mới

- `login.php`
- `register.php`
- `logout.php`
- `profile.php`
- `cart.php`
- `cart_action.php`
- `checkout.php`
- `orders.php`
- `order-detail.php`
- `order_action.php`
- `favorites.php`
- `favorite_action.php`
- `review_action.php`

## Database

Giai đoạn 4 sử dụng các bảng hiện có từ schema Giai đoạn 2: `users`, `foods`, `categories`, `cart_items`, `orders`, `order_items`, `favorites` và `reviews`. Không cần import lại schema và không có migration bắt buộc.

## Quy tắc nghiệp vụ

- Khách chưa đăng nhập vẫn có thể thêm món vào giỏ tạm.
- Checkout bắt buộc đăng nhập; giỏ session sẽ được hợp nhất sau khi đăng nhập.
- Tên món và đơn giá tại thời điểm đặt được chụp vào `order_items`.
- Giá tính từ MySQL, không tin tổng tiền do trình duyệt gửi lên.
- Đơn mới ở trạng thái `pending`, payment status `pending`.
- QR chỉ là mô phỏng giao diện, chưa tích hợp thanh toán thực tế.
- Hủy đơn chỉ áp dụng khi `order_status = pending`, sau đó hoàn lại tồn kho.
- Đánh giá chỉ khả dụng sau khi đơn hoàn thành và được ràng buộc duy nhất theo `order_item_id`.

## Bảo mật

- `password_hash()` / `password_verify()`.
- PDO prepared statements.
- CSRF token cho form thay đổi dữ liệu.
- Escape HTML với helper `e()`.
- Kiểm tra quyền sở hữu đơn qua `user_id` ở server.
- Sử dụng transaction cho checkout và hủy đơn.

## Giới hạn đã biết

- Chưa có cổng thanh toán thực/QR ngân hàng.
- Phí vận chuyển chưa được tính.
- Địa chỉ giao hàng gần nhất được gợi ý từ đơn trước, chưa có sổ địa chỉ riêng.
- Giai đoạn 5 sẽ phát triển Admin Dashboard và luồng xử lý trạng thái đơn của quản trị viên.

## Kiểm thử cần chạy trên XAMPP

Thực hiện theo mục 7 trong `README.md`, đặc biệt kiểm tra tồn kho sau khi đặt và hủy đơn.
