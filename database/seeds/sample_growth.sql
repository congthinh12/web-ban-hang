-- Aura Store Growth Features Sample Data (004)
USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Sample Electronic Warranties
INSERT IGNORE INTO `warranties` (`serial_code`, `order_id`, `product_id`, `user_id`, `customer_name`, `customer_phone`, `warranty_months`, `activated_at`, `expires_at`, `status`, `claim_note`)
VALUES
    ('AURA-2026-ANC01', 1, 1, 2, 'Nguyễn Minh Anh', '0901234567', 24, CURDATE() - INTERVAL 45 DAY, CURDATE() + INTERVAL 685 DAY, 'active', NULL),
    ('AURA-2026-LAP02', 2, 3, 2, 'Nguyễn Minh Anh', '0901234567', 24, CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 715 DAY, 'active', NULL),
    ('AURA-2026-WTC03', NULL, 5, NULL, 'Trần Quốc Bảo', '0938111222', 12, CURDATE() - INTERVAL 120 DAY, CURDATE() + INTERVAL 245 DAY, 'claim_pending', 'Khách báo cảm biến nhịp tim cập nhật chậm, đã tiếp nhận kiểm tra.');

-- 2. Sample Product Q&A
INSERT INTO `product_questions` (`product_id`, `user_id`, `author_name`, `question`, `answer`, `answered_by`, `answered_at`, `is_visible`)
SELECT 1, 2, 'Nguyễn Minh Anh', 'Tai nghe Aura ANC Pro có kết nối cùng lúc 2 thiết bị (Laptop + Điện thoại) không shop?', 'Dạ có ạ! Aura ANC Pro hỗ trợ Bluetooth 5.4 Multipoint, chuyển đổi mượt mà giữa laptop và điện thoại mà không cần ngắt kết nối.', 'Aura Store CSKH', NOW() - INTERVAL 2 DAY, 1
WHERE NOT EXISTS (SELECT 1 FROM `product_questions` WHERE `product_id` = 1 AND `author_name` = 'Nguyễn Minh Anh');

INSERT INTO `product_questions` (`product_id`, `user_id`, `author_name`, `question`, `answer`, `answered_by`, `answered_at`, `is_visible`)
SELECT 1, NULL, 'Lê Hoàng Nam', 'Sản phẩm có được bảo hành điện tử chính hãng 24 tháng không?', 'Dạ 100% sản phẩm tại Aura Store đều đi kèm bảo hành điện tử 24 tháng, tra cứu trực tiếp bằng số Serial ngay trên website ạ.', 'Aura Store CSKH', NOW() - INTERVAL 1 DAY, 1
WHERE NOT EXISTS (SELECT 1 FROM `product_questions` WHERE `product_id` = 1 AND `author_name` = 'Lê Hoàng Nam');

INSERT INTO `product_questions` (`product_id`, `user_id`, `author_name`, `question`, `answer`, `answered_by`, `answered_at`, `is_visible`)
SELECT 3, NULL, 'Phạm Thùy Linh', 'Laptop AuraBook Air có hỗ trợ sạc qua cổng USB-C 65W không?', NULL, NULL, NULL, 1
WHERE NOT EXISTS (SELECT 1 FROM `product_questions` WHERE `product_id` = 3 AND `author_name` = 'Phạm Thùy Linh');

-- 3. Dynamic Homepage Hero Banners
INSERT INTO `banners` (`eyebrow`, `title`, `subtitle`, `cta_label`, `cta_url`, `secondary_label`, `secondary_url`, `image_url`, `badge_text`, `highlight_title`, `highlight_price`, `highlight_url`, `is_active`, `sort_order`)
SELECT 'Flagship Collection 2026 • Chính hãng 100%',
       'Thiết kế tối giản. Trải nghiệm công nghệ đỉnh cao.',
       'Tuyển chọn tai nghe chống ồn, laptop OLED siêu nhẹ, đồng hồ Titanium và phụ kiện cao cấp — giao nhanh toàn quốc, hỗ trợ mã ưu đãi và thanh toán VietQR tức thì.',
       'Khám phá cửa hàng',
       '/products',
       'Săn ưu đãi hôm nay',
       '/products?on_sale=1&sort=discount',
       '/assets/images/products/headphones-anc.jpg',
       'BEST SELLER • ANC 45dB',
       'Tai nghe Aura ANC Pro',
       '4.290.000 ₫',
       '/products/tai-nghe-aura-anc-pro',
       1,
       1
WHERE NOT EXISTS (SELECT 1 FROM `banners` LIMIT 1);

-- 4. Active Flash Sale Campaign (ends 48 hours from seed time)
INSERT INTO `flash_sales` (`name`, `starts_at`, `ends_at`, `is_active`)
SELECT 'Siêu Hội Công Nghệ Cuối Tuần', NOW() - INTERVAL 1 HOUR, NOW() + INTERVAL 48 HOUR, 1
WHERE NOT EXISTS (SELECT 1 FROM `flash_sales` LIMIT 1);

INSERT IGNORE INTO `flash_sale_items` (`flash_sale_id`, `product_id`, `sale_price`, `stock_limit`, `sold_count`)
SELECT fs.id, p.id,
       ROUND(COALESCE(p.discount_price, p.price) * 0.90, -4),
       25,
       14
FROM `flash_sales` fs
JOIN `products` p ON p.id IN (1, 2, 5, 7)
WHERE fs.is_active = 1
ORDER BY fs.id DESC
LIMIT 4;

-- 5. Sample Tech Blog Posts
INSERT IGNORE INTO `blog_posts` (`title`, `slug`, `category_label`, `excerpt`, `content`, `cover_image`, `author_name`, `related_product_id`, `views_count`, `is_published`, `published_at`)
VALUES
    (
        'Đánh giá chi tiết Tai nghe Aura ANC Pro: Chống ồn 45dB có thực sự xứng tầm Flagship?',
        'danh-gia-tai-nghe-aura-anc-pro',
        'Đánh giá',
        'Trải nghiệm thực tế 14 ngày cùng Aura ANC Pro tại văn phòng, quán cà phê và trên chuyến bay dài: chất âm cân bằng, pin 42 giờ và đệm tai siêu êm.',
        'Aura ANC Pro là mẫu tai nghe chụp tai chủ lực của năm 2026 hướng đến người dùng làm việc sáng tạo và di chuyển thường xuyên.

Điểm ấn tượng đầu tiên nằm ở khung nhôm anodize kết hợp đệm da protein nhớ form, cho cảm giác đeo nhẹ đầu suốt 4-5 tiếng liên tục mà không bị nóng tai.

Khả năng chống ồn chủ động Hybrid ANC đạt mức 45dB xử lý rất gọn tiếng ồn tần số thấp như động cơ máy bay, điều hòa văn phòng và tiếng xe cộ. Chế độ Xuyên âm (Transparency) cũng tái tạo giọng nói tự nhiên, thuận tiện khi giao tiếp nhanh.

Về chất âm, driver 40mm phủ màng titanium mang lại dải bass chắc gọn, dải mid rõ nét cho vocal/podcast và dải treble thoáng đãng không gắt. Kết hợp Bluetooth 5.4 Multipoint và thời lượng pin lên đến 42 giờ (bật ANC), đây là lựa chọn khó có đối thủ trong phân khúc 4 triệu đồng.',
        '/assets/images/products/headphones-anc.jpg',
        'Minh Quân — Tech Editor',
        1,
        342,
        1,
        NOW() - INTERVAL 3 DAY
    ),
    (
        '5 nguyên tắc xây dựng góc làm việc tối giản (Minimalist Desk Setup) tăng 200% tập trung',
        'xay-dung-goc-lam-viec-toi-gian-2026',
        'Thủ thuật',
        'Cách bố trí màn hình 4K, bàn phím cơ 75%, đèn bàn bảo vệ mắt và củ sạc GaN để biến bàn làm việc thành không gian truyền cảm hứng mỗi ngày.',
        'Một góc làm việc gọn gàng giúp giảm đáng kể sự xao nhãng thị giác và nâng cao hiệu suất làm việc sâu (Deep Work).

1. Nguyên tắc một dây cáp (One-Cable Setup): Sử dụng màn hình 4K USB-C hoặc hub sạc GaN để cấp nguồn và xuất hình chỉ qua một sợi cáp duy nhất, loại bỏ hoàn toàn mớ dây rối dưới gầm bàn.

2. Ánh sáng công thái học: Kết hợp ánh sáng tự nhiên với đèn bàn LED CRI > 95 để giảm mỏi mắt vào buổi tối, giữ nhiệt độ màu 4000K-5000K khi tập trung và 3000K khi thư giãn.

3. Thiết bị nhập liệu nhỏ gọn: Bàn phím cơ layout 75% không dây và chuột công thái học giúp mở rộng không gian di chuột và giữ cổ tay ở tư thế tự nhiên.

4. Quy tắc 3 món trên mặt bàn: Chỉ giữ lại đúng những thiết bị bạn dùng hàng ngày (Laptop/Màn hình, Bàn phím/Chuột, Đèn bàn). Mọi phụ kiện khác nên cất gọn trong ngăn kéo.',
        '/assets/images/products/bento-workspace.jpg',
        'Lan Anh — Setup Specialist',
        7,
        218,
        1,
        NOW() - INTERVAL 1 DAY
    ),
    (
        'Hướng dẫn kích hoạt và tra cứu Bảo hành điện tử Aura Care 24 tháng trong 30 giây',
        'huong-dan-bao-hanh-dien-tu-aura-care',
        'Tin công nghệ',
        'Không còn lo mất phiếu bảo hành giấy. Tìm hiểu cách kích hoạt, kiểm tra thời hạn và gửi yêu cầu bảo hành 1 đổi 1 trực tuyến tại Aura Store.',
        'Từ năm 2026, toàn bộ sản phẩm chính hãng phân phối tại Aura Store đều áp dụng hệ thống Bảo hành điện tử Aura Care.

Lợi ích nổi bật:
- Không cần giữ hóa đơn hay phiếu giấy: Mọi thông tin được gắn liền với số Serial sản phẩm và số điện thoại khách hàng.
- Minh bạch thời hạn: Tra cứu nhanh ngày kích hoạt, ngày hết hạn và lịch sử tiếp nhận sửa chữa mọi lúc tại trang /warranty.
- Gửi yêu cầu bảo hành trực tuyến: Khi thiết bị gặp sự cố, bạn chỉ cần nhập số Serial và mô tả tình trạng để đội ngũ kỹ thuật viên liên hệ nhận máy tận nơi.

Mẹo nhỏ: Hãy kiểm tra số Serial in ở mặt dưới vỏ hộp hoặc thân máy và kích hoạt ngay trong vòng 7 ngày kể từ khi nhận hàng để hưởng trọn ưu đãi đổi mới 30 ngày đầu.',
        '/assets/images/products/smartwatch-s2.jpg',
        'Aura Care Team',
        5,
        164,
        1,
        NOW() - INTERVAL 6 HOUR
    );

-- 6. Sample Notifications for Customer Account (user_id = 2)
INSERT INTO `notifications` (`user_id`, `title`, `message`, `link_url`, `type`, `is_read`)
SELECT 2, 'Chào mừng đến với Aura Store 2026!', 'Bạn nhận được mã giảm giá AURA10 (giảm 10% tối đa 500.000₫) và ưu đãi bảo hành điện tử 24 tháng.', '/products?on_sale=1', 'promo', 0
WHERE NOT EXISTS (SELECT 1 FROM `notifications` WHERE `user_id` = 2 AND `type` = 'promo');

INSERT INTO `notifications` (`user_id`, `title`, `message`, `link_url`, `type`, `is_read`)
SELECT 2, 'Bảo hành điện tử đã kích hoạt', 'Sản phẩm Tai nghe Aura ANC Pro (Serial: AURA-2026-ANC01) đã được kích hoạt bảo hành 24 tháng.', '/warranty?q=AURA-2026-ANC01', 'warranty', 0
WHERE NOT EXISTS (SELECT 1 FROM `notifications` WHERE `user_id` = 2 AND `type` = 'warranty');
