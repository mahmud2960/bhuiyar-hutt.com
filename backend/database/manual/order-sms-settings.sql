-- Import into the existing Masemart database. This creates one new table only.
-- Existing orders and Checkout OTP settings are unchanged. No SMS is enabled by this import.
CREATE TABLE IF NOT EXISTS `order_sms_settings` (
    `id` TINYINT UNSIGNED NOT NULL,
    `enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `message_template` VARCHAR(320) NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
