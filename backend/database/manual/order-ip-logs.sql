-- Import into the existing Masemart database before releasing the Order IP Logs code.
-- This creates two tables; it does not replace or update existing orders.
CREATE TABLE IF NOT EXISTS `order_ip_logs` (
    `order_id` BIGINT UNSIGNED NOT NULL,
    `ip` VARCHAR(45) NOT NULL,
    `source` VARCHAR(20) NOT NULL,
    `created_at` TIMESTAMP NOT NULL,
    PRIMARY KEY (`order_id`),
    KEY `order_ip_logs_ip_index` (`ip`),
    CONSTRAINT `order_ip_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `blocked_order_ips` (
    `ip` VARCHAR(45) NOT NULL,
    `blocked_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL,
    PRIMARY KEY (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
