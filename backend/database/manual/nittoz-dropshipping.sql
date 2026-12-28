-- Import into the existing Masemart database; no existing records are changed.
CREATE TABLE IF NOT EXISTS `nittoz_settings` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `host` VARCHAR(255) NOT NULL,
    `credentials` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `nittoz_products` (
    `product_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    `host` VARCHAR(191) NOT NULL,
    `external_id` BIGINT UNSIGNED NOT NULL,
    `variants` TEXT NOT NULL,
    UNIQUE KEY `nittoz_products_host_external_id_unique` (`host`, `external_id`),
    CONSTRAINT `nittoz_products_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `nittoz_transfers` (
    `order_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    `invoice` VARCHAR(191) NOT NULL UNIQUE,
    `state` VARCHAR(16) NOT NULL,
    `deducted` DECIMAL(12,2) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
