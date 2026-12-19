-- Aura Store E-Commerce Upgrades Migration
-- Adds: coupons, wishlists, reviews, and shipping/discount columns on orders

USE `aura_store`;
SET NAMES utf8mb4;

-- 1. Coupons / Vouchers Table
CREATE TABLE IF NOT EXISTS `coupons` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `type` ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    `value` DECIMAL(12, 2) NOT NULL,
    `min_order_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `max_discount_amount` DECIMAL(12, 2) DEFAULT NULL,
    `usage_limit` INT UNSIGNED DEFAULT NULL,
    `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `expires_at` DATETIME DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_coupons_code` (`code`),
    KEY `idx_coupons_active_expires` (`is_active`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Wishlists Table
CREATE TABLE IF NOT EXISTS `wishlists` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_wishlists_user_product` (`user_id`, `product_id`),
    KEY `idx_wishlists_user` (`user_id`),
    KEY `idx_wishlists_product` (`product_id`),
    CONSTRAINT `fk_wishlists_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_wishlists_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Product Reviews Table
CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `author_name` VARCHAR(120) NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_product_created` (`product_id`, `created_at`),
    KEY `idx_reviews_user` (`user_id`),
    CONSTRAINT `fk_reviews_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_reviews_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Upgrade Orders Table with shipping & coupon breakdown (idempotent via stored procedure)
DROP PROCEDURE IF EXISTS `aura_upgrade_orders_columns`;
DELIMITER //
CREATE PROCEDURE `aura_upgrade_orders_columns`()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'subtotal_amount'
    ) THEN
        ALTER TABLE `orders`
            ADD COLUMN `subtotal_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER `shipping_address`,
            ADD COLUMN `shipping_region` VARCHAR(40) NOT NULL DEFAULT 'inner_city' AFTER `subtotal_amount`,
            ADD COLUMN `shipping_fee` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER `shipping_region`,
            ADD COLUMN `coupon_code` VARCHAR(50) DEFAULT NULL AFTER `shipping_fee`,
            ADD COLUMN `discount_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER `coupon_code`;

        UPDATE `orders` SET `subtotal_amount` = `total_amount` WHERE `subtotal_amount` = 0;
    END IF;
END //
DELIMITER ;

CALL `aura_upgrade_orders_columns`();
DROP PROCEDURE IF EXISTS `aura_upgrade_orders_columns`;
