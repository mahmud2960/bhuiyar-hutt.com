-- Import into the existing Masemart database. No credentials or orders are inserted.
CREATE TABLE IF NOT EXISTS `meta_capi_settings` (
  `id` TINYINT UNSIGNED NOT NULL,
  `dataset_id` VARCHAR(25) NOT NULL,
  `graph_version` VARCHAR(16) NOT NULL,
  `access_token` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
