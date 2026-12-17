-- =============================================================
-- FOODIEAI - MIGRATION: DISCOUNT CODES
-- Chay file nay tren database foodieai_db sau khi da import foodieai.sql.
-- Co the chay lai an toan: bang va cac cot da ton tai se duoc bo qua.
-- =============================================================
USE `foodieai_db`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `discount_codes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `discount_type` ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(12,2) NOT NULL,
  `min_order_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `max_discount_amount` DECIMAL(12,2) DEFAULT NULL,
  `usage_limit` INT UNSIGNED DEFAULT NULL,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `starts_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_discount_codes_code` (`code`),
  KEY `idx_discount_codes_status_dates` (`status`, `starts_at`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_subtotal_amount = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'subtotal_amount'
);
SET @ddl = IF(@has_subtotal_amount = 0,
  'ALTER TABLE `orders` ADD COLUMN `subtotal_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `notes`',
  'SELECT 1');
PREPARE foodieai_stmt FROM @ddl; EXECUTE foodieai_stmt; DEALLOCATE PREPARE foodieai_stmt;

SET @has_discount_amount = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'discount_amount'
);
SET @ddl = IF(@has_discount_amount = 0,
  'ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `subtotal_amount`',
  'SELECT 1');
PREPARE foodieai_stmt FROM @ddl; EXECUTE foodieai_stmt; DEALLOCATE PREPARE foodieai_stmt;

SET @has_coupon_code = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'coupon_code'
);
SET @ddl = IF(@has_coupon_code = 0,
  'ALTER TABLE `orders` ADD COLUMN `coupon_code` VARCHAR(40) DEFAULT NULL AFTER `discount_amount`',
  'SELECT 1');
PREPARE foodieai_stmt FROM @ddl; EXECUTE foodieai_stmt; DEALLOCATE PREPARE foodieai_stmt;

INSERT IGNORE INTO `discount_codes`
  (`code`, `description`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount_amount`, `usage_limit`, `used_count`, `starts_at`, `expires_at`, `status`)
VALUES
  ('WELCOME10', 'Giam 10% cho don hang tu 50.000d, toi da 30.000d.', 'percent', 10.00, 50000.00, 30000.00, 100, 0, '2026-12-01 00:00:00', '2027-12-31 23:59:59', 'active');

-- Migration completed.
