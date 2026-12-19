-- Sample data for Coupons, Reviews, Wishlists, and Recent Orders for Analytics

USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Sample Coupons
INSERT INTO `coupons` (`code`, `description`, `type`, `value`, `min_order_amount`, `max_discount_amount`, `usage_limit`, `expires_at`, `is_active`) VALUES
('AURA10', 'Giảm 10% tối đa 500.000đ cho đơn hàng từ 1.000.000đ', 'percent', 10.00, 1000000.00, 500000.00, 500, DATE_ADD(NOW(), INTERVAL 180 DAY), 1),
('GIAM200K', 'Giảm trực tiếp 200.000đ cho đơn từ 2.000.000đ', 'fixed', 200000.00, 2000000.00, NULL, 200, DATE_ADD(NOW(), INTERVAL 180 DAY), 1),
('WELCOME50', 'Ưu đãi khách hàng mới: Giảm ngay 50.000đ mọi đơn hàng', 'fixed', 50000.00, 0.00, NULL, 1000, DATE_ADD(NOW(), INTERVAL 365 DAY), 1)
ON DUPLICATE KEY UPDATE
    `description` = VALUES(`description`),
    `is_active` = VALUES(`is_active`);

-- 2. Sample Product Reviews
INSERT INTO `reviews` (`id`, `product_id`, `user_id`, `author_name`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 2, 'Nguyễn Minh Anh', 5, 'Chống ồn cực kỳ ấn tượng, đeo làm việc cả ngày không hề đau tai. Giao hàng đóng gói rất cẩn thận.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, NULL, 'Trần Quốc Bảo', 5, 'Âm bass chắc, pin dùng hơn 1 tuần mới phải sạc lại. Xứng đáng từng đồng.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 1, NULL, 'Lê Thu Hà', 4, 'Thiết kế tối giản sang trọng, kết nối đa điểm giữa laptop và điện thoại rất mượt.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 4, 2, 'Nguyễn Minh Anh', 5, 'Màn hình OLED 2.8K quá sắc nét, máy nhẹ chỉ hơn 1kg mang đi họp rất tiện.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(5, 7, NULL, 'Phạm Đức Mạnh', 5, 'Viền Titanium cầm rất đầm tay, pin thực tế dùng được 12 ngày bật GPS chạy bộ.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(6, 9, NULL, 'Hoàng Gia Huy', 5, 'Gõ cực êm nhờ gasket mount, kết nối 2.4GHz không độ trễ. Màu sắc tối giản đẹp.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7, 11, 2, 'Nguyễn Minh Anh', 5, 'Củ sạc 100W nhỏ gọn, sạc cùng lúc MacBook Pro và điện thoại không bị nóng.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8, 2, NULL, 'Vũ Thảo Linh', 4, 'Loa nhỏ nhưng âm lượng lớn, để trên bàn làm việc nhìn rất tinh tế.', DATE_SUB(NOW(), INTERVAL 4 DAY))
ON DUPLICATE KEY UPDATE `comment` = VALUES(`comment`);

-- 3. Sample Wishlist for Demo Customer
INSERT IGNORE INTO `wishlists` (`user_id`, `product_id`) VALUES
(2, 1),
(2, 4),
(2, 7);

-- 4. Additional Recent Orders across last 7 days & past months for Admin Revenue Analytics
INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_phone`, `shipping_address`, `subtotal_amount`, `shipping_region`, `shipping_fee`, `coupon_code`, `discount_amount`, `total_amount`, `payment_method`, `status`, `created_at`) VALUES
(3, 2, 'Trần Hoàng Nam', '0938111222', '88 Pasteur, Quận 1, TP. Hồ Chí Minh', 5790000.00, 'inner_city', 0.00, 'AURA10', 500000.00, 5290000.00, 'bank_transfer', 'completed', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, NULL, 'Lê Mai Phương', '0977333444', '12 Cầu Giấy, Hà Nội', 2490000.00, 'inner_city', 0.00, 'GIAM200K', 200000.00, 2290000.00, 'cod', 'completed', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(5, 2, 'Phạm Tuấn Kiệt', '0909555666', '210 Võ Văn Ngân, Thủ Đức, TP.HCM', 8690000.00, 'suburban', 0.00, NULL, 0.00, 8690000.00, 'bank_transfer', 'shipping', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6, NULL, 'Ngô Thanh Vân', '0918777888', '55 Bạch Đằng, Hải Châu, Đà Nẵng', 3240000.00, 'province', 50000.00, 'WELCOME50', 50000.00, 3240000.00, 'e_wallet', 'confirmed', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7, 2, 'Nguyễn Minh Anh', '0912345678', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 4290000.00, 'inner_city', 0.00, 'AURA10', 429000.00, 3861000.00, 'bank_transfer', 'pending', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8, NULL, 'Đặng Minh Quân', '0988999000', '19 Nguyễn Văn Linh, Cần Thơ', 22490000.00, 'province', 0.00, 'AURA10', 500000.00, 21990000.00, 'bank_transfer', 'completed', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(9, NULL, 'Bùi Ngọc Ánh', '0944222333', '74 Trần Hưng Đạo, Nha Trang', 6240000.00, 'province', 0.00, NULL, 0.00, 6240000.00, 'cod', 'completed', DATE_SUB(NOW(), INTERVAL 65 DAY))
ON DUPLICATE KEY UPDATE `total_amount` = VALUES(`total_amount`);

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `unit_price`) VALUES
(4, 3, 7, 1, 5790000.00),
(5, 4, 2, 1, 1990000.00),
(6, 4, 6, 1, 500000.00),
(7, 5, 5, 1, 8690000.00),
(8, 6, 9, 1, 1950000.00),
(9, 6, 12, 1, 1290000.00),
(10, 7, 1, 1, 4290000.00),
(11, 8, 4, 1, 22490000.00),
(12, 9, 1, 1, 4290000.00),
(13, 9, 9, 1, 1950000.00)
ON DUPLICATE KEY UPDATE `quantity` = VALUES(`quantity`);
