-- Aura Store Growth Features Migration (004)
-- Adds: users.is_active, warranties, product_questions, banners, flash_sales, flash_sale_items, blog_posts, notifications

USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Idempotent column upgrade on users (is_active for customer management)
DROP PROCEDURE IF EXISTS `aura_upgrade_004_columns`;
DELIMITER //
CREATE PROCEDURE `aura_upgrade_004_columns`()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_active'
    ) THEN
        ALTER TABLE `users`
            ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `loyalty_points`;
    END IF;
END //
DELIMITER ;

CALL `aura_upgrade_004_columns`();
DROP PROCEDURE IF EXISTS `aura_upgrade_004_columns`;

-- 2. Electronic Warranties
CREATE TABLE IF NOT EXISTS `warranties` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `serial_code` VARCHAR(64) NOT NULL,
    `order_id` INT UNSIGNED DEFAULT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_phone` VARCHAR(20) NOT NULL,
    `warranty_months` INT UNSIGNED NOT NULL DEFAULT 24,
    `activated_at` DATE NOT NULL,
    `expires_at` DATE NOT NULL,
    `status` ENUM('active', 'claim_pending', 'repaired', 'expired') NOT NULL DEFAULT 'active',
    `claim_note` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_warranties_serial` (`serial_code`),
    KEY `idx_warranties_phone` (`customer_phone`),
    KEY `idx_warranties_product` (`product_id`),
    CONSTRAINT `fk_warranties_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_warranties_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_warranties_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Product Q&A
CREATE TABLE IF NOT EXISTS `product_questions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `author_name` VARCHAR(120) NOT NULL,
    `question` TEXT NOT NULL,
    `answer` TEXT DEFAULT NULL,
    `answered_by` VARCHAR(120) DEFAULT NULL,
    `answered_at` DATETIME DEFAULT NULL,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_product_questions_product` (`product_id`, `is_visible`),
    CONSTRAINT `fk_product_questions_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_product_questions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Dynamic Homepage Hero Banners
CREATE TABLE IF NOT EXISTS `banners` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `eyebrow` VARCHAR(140) NOT NULL DEFAULT 'Flagship Collection 2026',
    `title` VARCHAR(220) NOT NULL,
    `subtitle` TEXT NOT NULL,
    `cta_label` VARCHAR(80) NOT NULL DEFAULT 'Khám phá cửa hàng',
    `cta_url` VARCHAR(255) NOT NULL DEFAULT '/products',
    `secondary_label` VARCHAR(80) DEFAULT NULL,
    `secondary_url` VARCHAR(255) DEFAULT NULL,
    `image_url` VARCHAR(500) NOT NULL,
    `badge_text` VARCHAR(100) DEFAULT NULL,
    `highlight_title` VARCHAR(140) DEFAULT NULL,
    `highlight_price` VARCHAR(60) DEFAULT NULL,
    `highlight_url` VARCHAR(255) DEFAULT '/products',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_banners_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Flash Sale Campaigns & Items
CREATE TABLE IF NOT EXISTS `flash_sales` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(160) NOT NULL,
    `starts_at` DATETIME NOT NULL,
    `ends_at` DATETIME NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_flash_sales_active_time` (`is_active`, `starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `flash_sale_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `flash_sale_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `sale_price` DECIMAL(12, 2) NOT NULL,
    `stock_limit` INT UNSIGNED NOT NULL DEFAULT 20,
    `sold_count` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_flash_sale_product` (`flash_sale_id`, `product_id`),
    CONSTRAINT `fk_flash_sale_items_campaign`
        FOREIGN KEY (`flash_sale_id`) REFERENCES `flash_sales` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_flash_sale_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tech Blog / News CMS
CREATE TABLE IF NOT EXISTS `blog_posts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(220) NOT NULL,
    `slug` VARCHAR(220) NOT NULL,
    `category_label` VARCHAR(80) NOT NULL DEFAULT 'Đánh giá',
    `excerpt` TEXT NOT NULL,
    `content` MEDIUMTEXT NOT NULL,
    `cover_image` VARCHAR(500) NOT NULL,
    `author_name` VARCHAR(120) NOT NULL DEFAULT 'Ban biên tập Aura',
    `related_product_id` INT UNSIGNED DEFAULT NULL,
    `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `published_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_blog_posts_slug` (`slug`),
    KEY `idx_blog_posts_published` (`is_published`, `published_at`),
    CONSTRAINT `fk_blog_posts_product`
        FOREIGN KEY (`related_product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. User Notifications (Order updates, Warranty, Promos)
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `link_url` VARCHAR(255) DEFAULT NULL,
    `type` ENUM('order', 'warranty', 'promo', 'system') NOT NULL DEFAULT 'system',
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
