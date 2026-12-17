# Checklist kiểm thử tích hợp FoodieAI trên XAMPP

Dùng checklist này để kiểm tra các luồng thực tế trước khi chuyển sang Giai đoạn 8. Đánh dấu vào cột kết quả sau khi tự thao tác trên máy.

## A. Chuẩn bị môi trường

| # | Thao tác | Kết quả mong đợi | Đã kiểm tra |
|---|---|---|---|
| A1 | Bật Apache và MySQL trong XAMPP | Cả hai dịch vụ chuyển sang trạng thái Running | ☐ |
| A2 | Kiểm tra `pdo_mysql` và `curl` trong `php.ini` | `pdo_mysql` hoạt động; `curl` hoạt động khi bật AI | ☐ |
| A3 | Kiểm tra file `.env` | DB host/port/name/user/password khớp cấu hình máy | ☐ |
| A4 | Mở `test_connection.php` từ localhost | Kết nối được và thấy đủ 11 bảng | ☐ |
| A5 | Chạy `database/add_discount_codes.sql` | Bảng `discount_codes` và các cột mã giảm giá trên `orders` đã có | ☐ |
| A5 | Chạy `php scripts/check_stage6.php` | 7/7 kiểm thử logic đạt | ☐ |
| A6 | Chạy `php scripts/check_stage7.php` | Tất cả kiểm thử QA đạt | ☐ |

## B. Khách hàng và tài khoản

| # | Thao tác | Kết quả mong đợi | Đã kiểm tra |
|---|---|---|---|
| B1 | Mở trang chủ và thực đơn | Có dữ liệu 6 danh mục và 24 món mẫu | ☐ |
| B2 | Tìm món theo tên | Danh sách lọc đúng từ khóa | ☐ |
| B3 | Lọc danh mục và giá | Kết quả đúng điều kiện | ☐ |
| B4 | Đăng ký với dữ liệu hợp lệ | Tài khoản mới được lưu và đăng nhập | ☐ |
| B5 | Đăng ký lại email đã dùng | Hiển thị thông báo email đã tồn tại | ☐ |
| B6 | Gửi mật khẩu ngắn/không khớp | Bị từ chối với thông báo rõ ràng | ☐ |
| B7 | Đăng nhập sai mật khẩu | Không đăng nhập và không tiết lộ email có tồn tại hay không | ☐ |
| B8 | Đăng xuất bằng nút trên giao diện | Session bị xóa và trở về trang chủ | ☐ |
| B9 | Truy cập `/admin/` khi chưa đăng nhập | Chuyển hướng về trang đăng nhập | ☐ |

## C. Giỏ hàng và đặt hàng

| # | Thao tác | Kết quả mong đợi | Đã kiểm tra |
|---|---|---|---|
| C1 | Thêm món vào giỏ khi chưa đăng nhập | Món nằm trong giỏ session | ☐ |
| C2 | Đăng nhập sau khi có giỏ tạm | Các món còn bán/đủ tồn kho được hợp nhất vào giỏ tài khoản | ☐ |
| C3 | Tăng/giảm số lượng | Tổng tiền cập nhật theo dữ liệu server | ☐ |
| C4 | Đặt số lượng vượt tồn kho | Hệ thống không cho đặt | ☐ |
| C5 | Đặt đơn COD hợp lệ | Tạo `orders` và `order_items`; tồn kho giảm; giỏ được xóa | ☐ |
| C6 | Hủy đơn đang `pending` | Trạng thái thành `cancelled`; tồn kho được hoàn lại một lần | ☐ |
| C7 | Gửi yêu cầu hủy đơn đã xác nhận/đang chuẩn bị | Khách hàng bị từ chối hủy | ☐ |
| C8 | Xem đơn của tài khoản khác bằng cách sửa ID URL | Không xem được đơn của người khác | ☐ |
| C9 | Chọn QR demo | Trang ghi rõ không có thanh toán thật; không tự đánh dấu `paid` | ☐ |
| C10 | Gửi đánh giá đơn đã hoàn thành | Đánh giá lưu và hiện trên trang món | ☐ |
| C11 | Gửi lại đánh giá cùng dòng món | Hệ thống chặn đánh giá trùng | ☐ |

## D. Admin Dashboard

| # | Thao tác | Kết quả mong đợi | Đã kiểm tra |
|---|---|---|---|
| D1 | Đăng nhập admin demo | Chuyển đến `/admin/` | ☐ |
| D2 | Tạo món ăn mới | Món được lưu và hiển thị ở trang thực đơn khi trạng thái/nhóm hợp lệ | ☐ |
| D3 | Sửa giá/tồn kho/mô tả | Dữ liệu sau cập nhật hiển thị đúng | ☐ |
| D4 | Upload JPG/PNG/WEBP hợp lệ | Ảnh được lưu trong `uploads/foods/` và hiển thị | ☐ |
| D5 | Upload tệp không phải ảnh hoặc quá 4 MB | Bị từ chối, không được lưu như ảnh | ☐ |
| D6 | Ẩn món/danh mục | Khách không nhìn thấy nội dung đã ẩn | ☐ |
| D7 | Xóa món đã có trong đơn | Món được ẩn thay vì xóa để giữ lịch sử đơn | ☐ |
| D8 | Xác nhận đơn | Chuyển `pending` → `confirmed` | ☐ |
| D9 | Cập nhật tiếp trạng thái | Chỉ đi theo thứ tự `confirmed` → `preparing` → `shipping` → `completed` | ☐ |
| D10 | Hủy đơn chưa thanh toán trong trạng thái được phép | Hoàn kho một lần; không hủy được đơn đã thanh toán | ☐ |
| D11 | Khóa khách hàng | Tài khoản đó không thể tiếp tục dùng các trang yêu cầu đăng nhập | ☐ |
| D12 | Mở lại tài khoản | Khách có thể đăng nhập lại | ☐ |
| D13 | Ẩn/hiện review | Trạng thái kiểm duyệt phản ánh ở trang món | ☐ |
| D14 | Xem thống kê | Doanh thu chỉ tính đơn hoàn thành và đã thanh toán | ☐ |

## E. Chatbot AI

| # | Thao tác | Kết quả mong đợi | Đã kiểm tra |
|---|---|---|---|
| E1 | Để trống `AI_API_KEY` và mở chatbot | Giao diện hiển thị chế độ gợi ý cơ bản | ☐ |
| E2 | Gửi “Gợi ý món dưới 50k” | Thẻ đề xuất chỉ gồm món còn hàng, giá không vượt 50.000đ | ☐ |
| E3 | Gửi “Gợi ý đồ uống” | Đề xuất đúng danh mục đồ uống | ☐ |
| E4 | Thêm món từ thẻ chatbot | Giỏ hàng và badge cập nhật đúng | ☐ |
| E5 | Mở lại chatbot | Lịch sử hội thoại của phiên được tải lại | ☐ |
| E6 | Nhập trên 700 ký tự | Giao diện/server từ chối nội dung quá dài | ☐ |
| E7 | Gửi request không có CSRF hoặc dùng GET | Endpoint từ chối request | ☐ |
| E8 | Cấu hình API key hợp lệ và bật cURL | AI phản hồi thành công, trạng thái hiển thị phù hợp | ☐ |
| E9 | Cố ý dùng model không có quyền hoặc ngắt mạng | Có thông báo/fallback; API key không lộ trên trình duyệt | ☐ |
| E10 | Kiểm tra bảng `chat_sessions`, `chat_messages` | Tin nhắn người dùng và trợ lý được lưu đúng phiên | ☐ |

## F. Giao diện và responsive

| # | Kích thước kiểm tra | Kết quả mong đợi | Đã kiểm tra |
|---|---|---|---|
| F1 | 375 × 812 | Không có cuộn ngang; nút và thẻ món không tràn | ☐ |
| F2 | 430 × 932 | Navbar và chatbot không che nội dung | ☐ |
| F3 | 768 × 1024 | Bố cục tablet cân đối | ☐ |
| F4 | 1366 × 768 | Trang chủ, menu và admin không vỡ layout | ☐ |
| F5 | 1920 × 1080 | Nội dung không kéo quá rộng, khoảng trắng hợp lý | ☐ |

## Kết luận kiểm thử

- Ngày kiểm thử: ____________________
- Người kiểm thử: ____________________
- Các mục chưa đạt: ____________________
- Lỗi cần sửa trước khi bảo vệ: ____________________
- Kết luận: ☐ Đạt ☐ Cần sửa và kiểm thử lại

> Không đánh dấu đạt nếu chưa trực tiếp thực hiện thao tác trên XAMPP. Các test logic và HTTP smoke-test từ môi trường tạo source không thay thế được kiểm thử MySQL/OpenAI tích hợp.
