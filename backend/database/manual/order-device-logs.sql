-- Import into the existing Masemart database before updating the checkout code.
-- Does not change existing orders, their IP logs, or the IP block list.
CREATE TABLE IF NOT EXISTS `order_device_logs` (
    `order_id` BIGINT UNSIGNED NOT NULL,
    `device_id` VARCHAR(32) NOT NULL,
    PRIMARY KEY (`order_id`),
    KEY `order_device_logs_device_id_index` (`device_id`),
    CONSTRAINT `order_device_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `blocked_order_devices` (
    `device_id` VARCHAR(32) NOT NULL,
    `blocked_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL,
    PRIMARY KEY (`device_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
