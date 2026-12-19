-- Aura Store Enterprise Features Migration (003)
-- Adds: product_variants, product_images, user_addresses
-- Upgrades: users (loyalty_points), orders (points), order_items (variant), reviews (moderation & admin_reply)

USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Product Variants Table
CREATE TABLE IF NOT EXISTS `product_variants` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(64) NOT NULL,
    `color_name` VARCHAR(60) NOT NULL,
    `color_hex` VARCHAR(20) NOT NULL DEFAULT '#334155',
    `option_label` VARCHAR(80) NOT NULL DEFAULT 'Tiêu chuẩn',
    `price_delta` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 0,
    `image_url` VARCHAR(500) DEFAULT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_product_variants_sku` (`sku`),
    KEY `idx_product_variants_product` (`product_id`),
    CONSTRAINT `fk_product_variants_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Product Gallery Images Table
CREATE TABLE IF NOT EXISTS `product_images` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `image_url` VARCHAR(500) NOT NULL,
    `alt_text` VARCHAR(200) DEFAULT NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_images_product` (`product_id`, `sort_order`),
    CONSTRAINT `fk_product_images_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. User Saved Addresses (Address Book)
CREATE TABLE IF NOT EXISTS `user_addresses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `label` VARCHAR(60) NOT NULL DEFAULT 'Nhà riêng',
    `recipient_name` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `region` VARCHAR(40) NOT NULL DEFAULT 'inner_city',
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_addresses_user` (`user_id`),
    CONSTRAINT `fk_user_addresses_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Idempotent Column Upgrades on users, orders, order_items, reviews
DROP PROCEDURE IF EXISTS `aura_upgrade_003_columns`;
DELIMITER //
CREATE PROCEDURE `aura_upgrade_003_columns`()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'loyalty_points'
    ) THEN
        ALTER TABLE `users`
            ADD COLUMN `loyalty_points` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `role`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'points_used'
    ) THEN
        ALTER TABLE `orders`
            ADD COLUMN `points_used` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `discount_amount`,
            ADD COLUMN `points_discount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER `points_used`,
            ADD COLUMN `points_earned` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `points_discount`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'variant_id'
    ) THEN
        ALTER TABLE `order_items`
            ADD COLUMN `variant_id` INT UNSIGNED DEFAULT NULL AFTER `product_id`,
            ADD COLUMN `variant_label` VARCHAR(120) DEFAULT NULL AFTER `variant_id`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'is_approved'
    ) THEN
        ALTER TABLE `reviews`
            ADD COLUMN `is_approved` TINYINT(1) NOT NULL DEFAULT 1 AFTER `comment`,
            ADD COLUMN `admin_reply` TEXT DEFAULT NULL AFTER `is_approved`,
            ADD COLUMN `replied_at` DATETIME DEFAULT NULL AFTER `admin_reply`;
    END IF;
END //
DELIMITER ;

CALL `aura_upgrade_003_columns`();
DROP PROCEDURE IF EXISTS `aura_upgrade_003_columns`;
