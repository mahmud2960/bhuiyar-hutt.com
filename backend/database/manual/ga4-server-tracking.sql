-- Import into the existing Masemart database. Existing products and orders are not changed.
CREATE TABLE IF NOT EXISTS `ga4_server_settings` (
  `id` TINYINT UNSIGNED NOT NULL,
  `measurement_id` VARCHAR(24) NOT NULL,
  `api_secret` TEXT NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_ga4_purchases` (
  `order_id` BIGINT UNSIGNED NOT NULL,
  `event_id` VARCHAR(64) NOT NULL,
  `source_path` VARCHAR(2048) NOT NULL,
  `client_id` TEXT NULL,
  `session_id` TEXT NULL,
  `state` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `attempted_at` BIGINT UNSIGNED NULL,
  `sent_at` BIGINT UNSIGNED NULL,
  `request_payload` LONGTEXT NULL,
  `api_response` TEXT NULL,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `order_ga4_purchases_event_id_unique` (`event_id`),
  CONSTRAINT `order_ga4_purchases_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
