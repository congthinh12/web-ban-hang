-- Seed Enterprise Features: Product Variants, Addresses, Loyalty Points, Admin Review Reply

USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Loyalty Points for Demo Customer
UPDATE `users` SET `loyalty_points` = 250 WHERE `email` = 'customer@aurastore.vn' AND `loyalty_points` = 0;

-- 2. Saved Addresses for Demo Customer (id = 2)
INSERT INTO `user_addresses` (`id`, `user_id`, `label`, `recipient_name`, `phone`, `address`, `region`, `is_default`) VALUES
(1, 2, 'Nhà riêng', 'Nguyễn Minh Anh', '0912345678', '45 Lê Lợi, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', 'inner_city', 1),
(2, 2, 'Văn phòng', 'Nguyễn Minh Anh', '0912345678', 'Tầng 12, Bitexco Tower, 2 Hải Triều, Quận 1, TP. Hồ Chí Minh', 'inner_city', 0)
ON DUPLICATE KEY UPDATE `address` = VALUES(`address`);

-- 3. Real Product Variants for Flagship Products
INSERT INTO `product_variants` (`product_id`, `sku`, `color_name`, `color_hex`, `option_label`, `price_delta`, `stock_quantity`, `is_default`) VALUES
(1, 'ANC-PRO-GRY', 'Xám Không Gian', '#334155', 'Bản Tiêu chuẩn', 0.00, 12, 1),
(1, 'ANC-PRO-SLV', 'Bạc Titanium', '#cbd5e1', 'Bản Tiêu chuẩn', 100000.00, 8, 0),
(1, 'ANC-PRO-BLK', 'Đen Obsidian', '#0f172a', 'Bản Hộp Da Pro', 300000.00, 5, 0),

(4, 'BOOK14-16-512', 'Xám Không Gian', '#334155', '16GB / 512GB', 0.00, 7, 1),
(4, 'BOOK14-24-1TB', 'Xám Không Gian', '#334155', '24GB / 1TB', 4000000.00, 3, 0),
(4, 'BOOK14-SLV-512', 'Bạc Nguyên Khối', '#e2e8f0', '16GB / 512GB', 0.00, 2, 0),

(7, 'WATCH-S2-44', 'Titanium Tự Nhiên', '#94a3b8', '44mm GPS', 0.00, 10, 1),
(7, 'WATCH-S2-47', 'Titanium Đen', '#1e293b', '47mm LTE', 800000.00, 8, 0),

(9, 'KEY75-LIN', 'Đen / Vàng Amber', '#f59e0b', 'Linear Switch', 0.00, 18, 1),
(9, 'KEY75-TAC', 'Đen / Xám Khói', '#475569', 'Tactile Switch', 150000.00, 14, 0),

(11, 'GAN100-GRY', 'Xám Không Gian', '#334155', 'Kèm cáp 100W 1.5m', 0.00, 45, 1),
(11, 'GAN100-PRO', 'Đen Nhám', '#0f172a', 'Kèm cáp 240W 2m', 120000.00, 25, 0)
ON DUPLICATE KEY UPDATE
    `price_delta` = VALUES(`price_delta`),
    `stock_quantity` = VALUES(`stock_quantity`);

-- 4. Sample Admin Reply on Review #1
UPDATE `reviews`
SET `admin_reply` = 'Cảm ơn chị Minh Anh đã tin tưởng lựa chọn Aura ANC Pro! Nếu cần hỗ trợ cập nhật firmware hoặc vệ sinh đệm tai, chị hãy nhắn Aura Store bất cứ lúc nào nhé.',
    `replied_at` = NOW()
WHERE `id` = 1 AND `admin_reply` IS NULL;
