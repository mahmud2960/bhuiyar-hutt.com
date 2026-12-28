-- Import into the existing Masemart database. This adds a table only.
CREATE TABLE IF NOT EXISTS `order_meta_purchases` (
  `order_id` BIGINT UNSIGNED NOT NULL,
  `event_id` VARCHAR(64) NOT NULL,
  `source_path` VARCHAR(2048) NOT NULL,
  `matching_consent` TINYINT(1) NOT NULL DEFAULT 0,
  `fbp` TEXT NULL,
  `fbc` TEXT NULL,
  `client_user_agent` TEXT NULL,
  `blocked_by` BIGINT UNSIGNED NULL,
  `state` VARCHAR(16) NOT NULL DEFAULT 'not_sent',
  `attempted_by` BIGINT UNSIGNED NULL,
  `attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `attempted_at` BIGINT UNSIGNED NULL,
  `uncertain_since` BIGINT UNSIGNED NULL,
  `sent_at` BIGINT UNSIGNED NULL,
  `request_payload` LONGTEXT NULL,
  `api_response` TEXT NULL,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `order_meta_purchases_event_id_unique` (`event_id`),
  CONSTRAINT `order_meta_purchases_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Also upgrade the earlier local review schema, if it was already imported.
SET @meta_browser_ddl = IF(EXISTS (
  SELECT 1 FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_meta_purchases' AND COLUMN_NAME = 'client_user_agent'
), 'SELECT 1', 'ALTER TABLE `order_meta_purchases` ADD COLUMN `client_user_agent` TEXT NULL');
PREPARE meta_browser_stmt FROM @meta_browser_ddl;
EXECUTE meta_browser_stmt;
DEALLOCATE PREPARE meta_browser_stmt;
