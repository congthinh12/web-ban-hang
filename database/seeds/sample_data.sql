-- Aura Store Sample Data
-- Charset: utf8mb4

USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Categories (5 categories)
INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Âm thanh & Tai nghe', 'am-thanh-tai-nghe', 'Tai nghe không dây, loa Bluetooth và thiết bị âm thanh hi-fi thiết kế tối giản.'),
(2, 'Laptop & Máy tính', 'laptop-may-tinh', 'Laptop mỏng nhẹ, màn hình chuẩn màu và phụ kiện làm việc hiệu suất cao.'),
(3, 'Đồng hồ thông minh', 'dong-ho-thong-minh', 'Smartwatch theo dõi sức khỏe, tập luyện thể thao và thông báo thông minh.'),
(4, 'Phụ kiện công nghệ', 'phu-kien-cong-nghe', 'Bàn phím cơ, chuột công thái học, sạc nhanh GaN và hub chuyển đổi.'),
(5, 'Thiết bị nhà thông minh', 'nha-thong-minh', 'Đèn bàn thông minh, máy lọc không khí và cảm biến tiện nghi cho không gian sống.')
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `description` = VALUES(`description`);

-- 2. Users (Run `php database/seeds/seed_users.php` to set real bcrypt hashes for Admin@123 & Customer@123)
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `address`, `role`) VALUES
(1, 'Quản trị viên Aura', 'admin@aurastore.vn', '$2y$10$REPLACE_BY_RUNNING_SEED_USERS_SCRIPT', '0901234567', '123 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'admin'),
(2, 'Nguyễn Minh Anh', 'customer@aurastore.vn', '$2y$10$REPLACE_BY_RUNNING_SEED_USERS_SCRIPT', '0912345678', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'customer')
ON DUPLICATE KEY UPDATE
    `full_name` = VALUES(`full_name`),
    `role` = VALUES(`role`);

-- 3. Products (12 products across 5 categories)
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `price`, `discount_price`, `stock_quantity`, `image_url`, `status`) VALUES
(1, 1, 'Tai nghe Aura ANC Pro', 'tai-nghe-aura-anc-pro',
 'Tai nghe chụp tai chống ồn chủ động Hybrid ANC 45dB, thời lượng pin 40 giờ, hỗ trợ Bluetooth 5.3 đa điểm và sạc nhanh USB-C.',
 4990000.00, 4290000.00, 25, '/assets/images/products/headphones-anc.jpg', 'active'),

(2, 1, 'Loa Bluetooth Aura Studio Mini', 'loa-bluetooth-aura-studio-mini',
 'Loa di động vỏ nhôm nguyên khối, âm thanh 360 độ sống động, chuẩn kháng nước IP67 và pin phát nhạc liên tục 18 giờ.',
 2490000.00, 1990000.00, 40, '/assets/images/products/speaker-mini.jpg', 'active'),

(3, 1, 'Tai nghe True Wireless Aura Pods 3', 'tai-nghe-aura-pods-3',
 'Thiết kế công thái học siêu nhẹ 4.2g, chống ồn môi trường ENC khi đàm thoại, hộp sạc không dây Qi tiện lợi.',
 1890000.00, NULL, 60, '/assets/images/products/earbuds-pro.jpg', 'active'),

(4, 2, 'Laptop AuraBook Air 14 M3', 'laptop-aurabook-air-14-m3',
 'Màn hình 14 inch 2.8K OLED 120Hz, RAM 16GB LPDDR5, SSD 512GB NVMe, thân máy hợp kim magie siêu mỏng chỉ 1.15kg.',
 24990000.00, 22490000.00, 12, '/assets/images/products/laptop-air.jpg', 'active'),

(5, 2, 'Màn hình AuraView 27 inch 4K USB-C', 'man-hinh-auraview-27-4k',
 'Tấm nền IPS 4K UHD chuẩn 99% DCI-P3, cổng USB-C cấp nguồn 90W một dây duy nhất, chân đế điều chỉnh công thái học.',
 9490000.00, 8690000.00, 15, '/assets/images/products/monitor-4k.jpg', 'active'),

(6, 2, 'Giá đỡ Laptop Nhôm CNC ErgoStand', 'gia-do-laptop-nhom-ergostand',
 'Gia công nhôm CNC nguyên khối tản nhiệt tốt, 6 mức nâng góc nhìn chuẩn công thái học, gấp gọn mang theo dễ dàng.',
 690000.00, 540000.00, 85, '/assets/images/products/laptop-stand.jpg', 'active'),

(7, 3, 'Đồng hồ Aura Watch S2 Titanium', 'dong-ho-aura-watch-s2-titanium',
 'Khung viền Titanium cao cấp, kính Sapphire chống trầy, GPS băng tần kép, đo SpO2 và nhịp tim 24/7, pin 14 ngày.',
 6490000.00, 5790000.00, 18, '/assets/images/products/smartwatch-s2.jpg', 'active'),

(8, 3, 'Vòng đeo tay Aura Fit Band 5', 'vong-deo-tay-aura-fit-band-5',
 'Màn hình AMOLED 1.47 inch sắc nét, hỗ trợ hơn 100 chế độ tập luyện, kháng nước 5ATM và theo dõi giấc ngủ chuyên sâu.',
 1190000.00, 990000.00, 50, '/assets/images/products/fitness-band.jpg', 'active'),

(9, 4, 'Bàn phím cơ AuraKey 75 Wireless', 'ban-phim-co-aurakey-75-wireless',
 'Layout 75% nhỏ gọn, Gasket Mount êm ái, hỗ trợ Hot-swap 5-pin, kết nối 3 chế độ (USB-C / 2.4GHz / Bluetooth 5.1).',
 2290000.00, 1950000.00, 32, '/assets/images/products/keyboard-75.jpg', 'active'),

(10, 4, 'Chuột không dây AuraMouse Ergo', 'chuot-khong-day-auramouse-ergo',
 'Cảm biến quang học 8000 DPI hoạt động trên mọi bề mặt kể cả kính, nút bấm siêu êm Silent Click và cuộn từ tính MagSpeed.',
 1590000.00, NULL, 45, '/assets/images/products/mouse-ergo.jpg', 'active'),

(11, 4, 'Củ sạc nhanh AuraGaN 100W 4 cổng', 'cu-sac-nhanh-auragan-100w',
 'Công nghệ GaN thế hệ mới nhỏ gọn, 3 cổng USB-C PD 3.0 + 1 cổng USB-A QC 3.0, sạc cùng lúc MacBook, iPad và điện thoại.',
 1150000.00, 890000.00, 70, '/assets/images/products/charger-gan.jpg', 'active'),

(12, 5, 'Đèn bàn thông minh AuraLamp Pro', 'den-ban-thong-minh-auralamp-pro',
 'Chỉ số hoàn màu CRI > 97 bảo vệ mắt, điều chỉnh nhiệt độ màu 2700K–6500K cảm ứng mượt mà, tích hợp đế sạc không dây 15W.',
 1490000.00, 1290000.00, 28, '/assets/images/products/desk-lamp.jpg', 'active')
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `price` = VALUES(`price`),
    `discount_price` = VALUES(`discount_price`),
    `stock_quantity` = VALUES(`stock_quantity`),
    `image_url` = VALUES(`image_url`);

-- 4. Sample Orders
INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_phone`, `shipping_address`, `total_amount`, `payment_method`, `status`) VALUES
(1, 2, 'Nguyễn Minh Anh', '0912345678', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 6240000.00, 'bank_transfer', 'completed'),
(2, 2, 'Nguyễn Minh Anh', '0912345678', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 890000.00, 'cod', 'shipping')
ON DUPLICATE KEY UPDATE
    `status` = VALUES(`status`);

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `unit_price`) VALUES
(1, 1, 1, 1, 4290000.00),
(2, 1, 9, 1, 1950000.00),
(3, 2, 11, 1, 890000.00)
ON DUPLICATE KEY UPDATE
    `quantity` = VALUES(`quantity`);
