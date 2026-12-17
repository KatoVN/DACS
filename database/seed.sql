-- =============================================================
-- FOODIEAI - DEMO DATA
-- Import after database/foodieai.sql
-- Demo accounts:
--   Admin:    admin@foodieai.local / Admin@123
--   Customer: customer@foodieai.local / Foodie@123
-- This seed is intended for a fresh demo database.
-- =============================================================

USE `foodieai_db`;
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `users`
  (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `status`, `created_at`)
VALUES
  (1, 'Quản trị viên FoodieAI', 'admin@foodieai.local', '0900000001', '$2y$12$3mtAwMu85zbMvQweQkuWXuPQAqBkru5qdEdNFHq8nybatNialAFnC', 'admin', 'active', '2026-11-20 08:00:00'),
  (2, 'Nguyễn Minh Anh', 'customer@foodieai.local', '0900000002', '$2y$12$U6OOE8W6whPHYv3jFZEIZump9.x4K/.7xnNNH4yqCxNikZIbdMOdy', 'customer', 'active', '2026-11-21 09:30:00')
ON DUPLICATE KEY UPDATE
  `full_name` = VALUES(`full_name`),
  `phone` = VALUES(`phone`),
  `password_hash` = VALUES(`password_hash`),
  `role` = VALUES(`role`),
  `status` = VALUES(`status`);

INSERT INTO `categories` (`id`, `name`, `slug`, `image`, `status`, `created_at`) VALUES
  (1, 'Món chính', 'mon-chinh', 'assets/images/category-placeholder.svg', 'active', '2026-11-20 08:00:00'),
  (2, 'Đồ ăn nhanh', 'do-an-nhanh', 'assets/images/category-placeholder.svg', 'active', '2026-11-20 08:00:00'),
  (3, 'Món nước', 'mon-nuoc', 'assets/images/category-placeholder.svg', 'active', '2026-11-20 08:00:00'),
  (4, 'Đồ uống', 'do-uong', 'assets/images/category-placeholder.svg', 'active', '2026-11-20 08:00:00'),
  (5, 'Tráng miệng', 'trang-mieng', 'assets/images/category-placeholder.svg', 'active', '2026-11-20 08:00:00'),
  (6, 'Món ăn nhẹ', 'mon-an-nhe', 'assets/images/category-placeholder.svg', 'active', '2026-11-20 08:00:00')
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `image` = VALUES(`image`),
  `status` = VALUES(`status`);

INSERT INTO `foods`
  (`id`, `category_id`, `name`, `slug`, `description`, `price`, `image`, `stock`, `status`, `created_at`)
VALUES
  (1, 1, 'Phở bò truyền thống', 'pho-bo-truyen-thong', 'Nước dùng đậm đà ninh từ xương, kết hợp thịt bò và bánh phở mềm.', 65000.00, 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg', 23, 'available', '2026-11-20 08:30:00'),
  (2, 1, 'Cơm tấm sườn bì chả', 'com-tam-suon-bi-cha', 'Cơm tấm dẻo thơm ăn kèm sườn nướng, bì và chả trứng.', 55000.00, 'https://images.pexels.com/photos/33999512/pexels-photo-33999512.png?cs=srgb&dl=pexels-anh-nguyen-517648218-33999512.jpg&fm=jpg', 29, 'available', '2026-11-20 08:30:00'),
  (3, 1, 'Bún chả Hà Nội', 'bun-cha-ha-noi', 'Bún tươi dùng cùng chả nướng, rau sống và nước chấm chua ngọt.', 60000.00, 'https://images.pexels.com/photos/34888273/pexels-photo-34888273.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34888273.jpg&fm=jpg', 24, 'available', '2026-11-20 08:30:00'),
  (4, 1, 'Gà nướng mật ong', 'ga-nuong-mat-ong', 'Gà nướng vàng thơm, phủ lớp sốt mật ong đậm vị.', 89000.00, 'assets/images/food-placeholder.svg', 18, 'available', '2026-11-20 08:30:00'),
  (5, 2, 'Burger bò phô mai', 'burger-bo-pho-mai', 'Bánh burger mềm với bò áp chảo, phô mai và rau tươi.', 75000.00, 'assets/images/food-placeholder.svg', 19, 'available', '2026-11-20 08:30:00'),
  (6, 2, 'Pizza gà nấm', 'pizza-ga-nam', 'Pizza đế mỏng phủ gà, nấm và phô mai.', 129000.00, 'assets/images/food-placeholder.svg', 12, 'available', '2026-11-20 08:30:00'),
  (7, 2, 'Mì Ý sốt bò bằm', 'mi-y-sot-bo-bam', 'Mì Ý dùng cùng sốt cà chua và bò bằm.', 89000.00, 'assets/images/food-placeholder.svg', 16, 'available', '2026-11-20 08:30:00'),
  (8, 2, 'Khoai tây chiên', 'khoai-tay-chien', 'Khoai tây chiên vàng giòn, phù hợp ăn nhẹ hoặc dùng kèm burger.', 35000.00, 'assets/images/food-placeholder.svg', 39, 'available', '2026-11-20 08:30:00'),
  (9, 3, 'Mì Quảng gà', 'mi-quang-ga', 'Mì Quảng với thịt gà, rau sống, đậu phộng và bánh tráng.', 55000.00, 'https://images.pexels.com/photos/16547243/pexels-photo-16547243.jpeg?cs=srgb&dl=pexels-long-nguy-n-d-c-271237445-16547243.jpg&fm=jpg', 21, 'available', '2026-11-20 08:30:00'),
  (10, 3, 'Bún bò Huế', 'bun-bo-hue', 'Bún bò với nước dùng thơm sả, vị đậm đà đặc trưng.', 60000.00, 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg', 22, 'available', '2026-11-20 08:30:00'),
  (11, 3, 'Hủ tiếu Nam Vang', 'hu-tieu-nam-vang', 'Hủ tiếu nước với tôm, thịt và rau ăn kèm.', 58000.00, 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg', 20, 'available', '2026-11-20 08:30:00'),
  (12, 3, 'Bún riêu cua', 'bun-rieu-cua', 'Bún riêu với riêu cua, cà chua và rau sống.', 55000.00, 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg', 17, 'available', '2026-11-20 08:30:00'),
  (13, 4, 'Trà đào cam sả', 'tra-dao-cam-sa', 'Trà đào thanh mát kết hợp cam tươi và hương sả.', 39000.00, 'assets/images/food-placeholder.svg', 29, 'available', '2026-11-20 08:30:00'),
  (14, 4, 'Trà sữa trân châu', 'tra-sua-tran-chau', 'Trà sữa thơm béo với trân châu dai mềm.', 45000.00, 'assets/images/food-placeholder.svg', 35, 'available', '2026-11-20 08:30:00'),
  (15, 4, 'Cà phê sữa đá', 'ca-phe-sua-da', 'Cà phê pha phin đậm vị cùng sữa đặc và đá.', 29000.00, 'assets/images/food-placeholder.svg', 40, 'available', '2026-11-20 08:30:00'),
  (16, 4, 'Nước ép cam', 'nuoc-ep-cam', 'Nước cam ép tươi, vị chua ngọt tự nhiên.', 35000.00, 'assets/images/food-placeholder.svg', 26, 'available', '2026-11-20 08:30:00'),
  (17, 5, 'Bánh tiramisu', 'banh-tiramisu', 'Bánh kem mềm vị cà phê và cacao.', 49000.00, 'assets/images/food-placeholder.svg', 14, 'available', '2026-11-20 08:30:00'),
  (18, 5, 'Bánh flan caramel', 'banh-flan-caramel', 'Bánh flan mịn, béo nhẹ cùng lớp caramel.', 18000.00, 'assets/images/food-placeholder.svg', 30, 'available', '2026-11-20 08:30:00'),
  (19, 5, 'Chè khúc bạch', 'che-khuc-bach', 'Chè thanh mát với khúc bạch mềm và hạnh nhân.', 32000.00, 'assets/images/food-placeholder.svg', 18, 'available', '2026-11-20 08:30:00'),
  (20, 5, 'Sữa chua nếp cẩm', 'sua-chua-nep-cam', 'Sữa chua dịu nhẹ kết hợp nếp cẩm dẻo thơm.', 29000.00, 'assets/images/food-placeholder.svg', 25, 'available', '2026-11-20 08:30:00'),
  (21, 6, 'Gỏi cuốn tôm thịt', 'goi-cuon-tom-thit', 'Gỏi cuốn tươi với tôm, thịt, bún và rau xanh.', 39000.00, 'https://images.pexels.com/photos/2138542/pexels-photo-2138542.jpeg?cs=srgb&dl=pexels-quang-nguyen-vinh-222549-2138542.jpg&fm=jpg', 24, 'available', '2026-11-20 08:30:00'),
  (22, 6, 'Bánh tráng trộn', 'banh-trang-tron', 'Bánh tráng trộn cùng trứng cút, xoài và rau răm.', 25000.00, 'assets/images/food-placeholder.svg', 32, 'available', '2026-11-20 08:30:00'),
  (23, 6, 'Nem lụi', 'nem-lui', 'Nem nướng ăn kèm bánh tráng và rau sống.', 65000.00, 'https://images.pexels.com/photos/34888273/pexels-photo-34888273.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34888273.jpg&fm=jpg', 15, 'available', '2026-11-20 08:30:00'),
  (24, 6, 'Xôi gà xé', 'xoi-ga-xe', 'Xôi dẻo ăn cùng gà xé và hành phi.', 35000.00, 'assets/images/food-placeholder.svg', 20, 'available', '2026-11-20 08:30:00')
ON DUPLICATE KEY UPDATE
  `category_id` = VALUES(`category_id`),
  `name` = VALUES(`name`),
  `description` = VALUES(`description`),
  `price` = VALUES(`price`),
  `image` = VALUES(`image`),
  `stock` = VALUES(`stock`),
  `status` = VALUES(`status`);

INSERT INTO `orders`
  (`id`, `order_code`, `user_id`, `customer_name`, `customer_phone`, `delivery_address`, `notes`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `created_at`)
VALUES
  (1, 'FD202612010001', 2, 'Nguyễn Minh Anh', '0900000002', '12 Nguyễn Văn Linh, Đà Nẵng', 'Ít hành giúp mình.', 169000.00, 'cod', 'paid', 'completed', '2026-12-01 11:20:00'),
  (2, 'FD202612030001', 2, 'Nguyễn Minh Anh', '0900000002', '12 Nguyễn Văn Linh, Đà Nẵng', 'Giao trong giờ hành chính.', 115000.00, 'cod', 'pending', 'shipping', '2026-12-03 10:15:00'),
  (3, 'FD202612040001', 2, 'Nguyễn Minh Anh', '0900000002', '12 Nguyễn Văn Linh, Đà Nẵng', NULL, 110000.00, 'cod', 'pending', 'pending', '2026-12-04 09:40:00')
ON DUPLICATE KEY UPDATE
  `customer_name` = VALUES(`customer_name`),
  `customer_phone` = VALUES(`customer_phone`),
  `delivery_address` = VALUES(`delivery_address`),
  `notes` = VALUES(`notes`),
  `total_amount` = VALUES(`total_amount`),
  `payment_method` = VALUES(`payment_method`),
  `payment_status` = VALUES(`payment_status`),
  `order_status` = VALUES(`order_status`);

INSERT INTO `order_items`
  (`id`, `order_id`, `food_id`, `food_name`, `unit_price`, `quantity`, `subtotal`)
VALUES
  (1, 1, 1, 'Phở bò truyền thống', 65000.00, 2, 130000.00),
  (2, 1, 13, 'Trà đào cam sả', 39000.00, 1, 39000.00),
  (3, 2, 2, 'Cơm tấm sườn bì chả', 55000.00, 1, 55000.00),
  (4, 2, 3, 'Bún chả Hà Nội', 60000.00, 1, 60000.00),
  (5, 3, 5, 'Burger bò phô mai', 75000.00, 1, 75000.00),
  (6, 3, 8, 'Khoai tây chiên', 35000.00, 1, 35000.00)
ON DUPLICATE KEY UPDATE
  `food_name` = VALUES(`food_name`),
  `unit_price` = VALUES(`unit_price`),
  `quantity` = VALUES(`quantity`),
  `subtotal` = VALUES(`subtotal`);

INSERT INTO `cart_items` (`id`, `user_id`, `food_id`, `quantity`) VALUES
  (1, 2, 14, 1)
ON DUPLICATE KEY UPDATE `quantity` = VALUES(`quantity`);

INSERT INTO `favorites` (`id`, `user_id`, `food_id`, `created_at`) VALUES
  (1, 2, 13, '2026-12-02 10:00:00'),
  (2, 2, 17, '2026-12-02 10:05:00')
ON DUPLICATE KEY UPDATE `created_at` = VALUES(`created_at`);

INSERT INTO `reviews`
  (`id`, `user_id`, `food_id`, `order_item_id`, `rating`, `comment`, `status`, `created_at`)
VALUES
  (1, 2, 1, 1, 5, 'Nước dùng ngon, món ăn được chuẩn bị chu đáo.', 'visible', '2026-12-02 15:20:00')
ON DUPLICATE KEY UPDATE
  `rating` = VALUES(`rating`),
  `comment` = VALUES(`comment`),
  `status` = VALUES(`status`);

INSERT INTO `chat_sessions` (`id`, `user_id`, `title`, `created_at`, `updated_at`) VALUES
  (1, 2, 'Gợi ý bữa trưa dưới 100 nghìn', '2026-12-03 09:00:00', '2026-12-03 09:01:00')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `chat_messages` (`id`, `session_id`, `sender`, `message`, `created_at`) VALUES
  (1, 1, 'user', 'Mình muốn tìm một món ăn trưa dưới 100.000đ.', '2026-12-03 09:00:00'),
  (2, 1, 'assistant', 'Bạn có thể tham khảo Phở bò truyền thống, Cơm tấm sườn bì chả hoặc Mì Quảng gà. Đây là các món có trong thực đơn mẫu; bạn hãy xem chi tiết để chọn món phù hợp.', '2026-12-03 09:01:00')
ON DUPLICATE KEY UPDATE `message` = VALUES(`message`);

INSERT INTO `discount_codes`
  (`code`, `description`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount_amount`, `usage_limit`, `used_count`, `starts_at`, `expires_at`, `status`)
VALUES
  ('WELCOME10', 'Giảm 10% cho đơn hàng từ 50.000đ, tối đa 30.000đ.', 'percent', 10.00, 50000.00, 30000.00, 100, 0, '2026-12-01 00:00:00', '2027-12-31 23:59:59', 'active')
ON DUPLICATE KEY UPDATE
  `description` = VALUES(`description`);

COMMIT;

-- Seed demo data completed.
