-- Import into the existing Masemart database. No products or orders are changed.
SET @masemart_market_home_ddl = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'general_settings' AND COLUMN_NAME = 'market_home_products'),
  'SELECT 1',
  'ALTER TABLE `general_settings` ADD COLUMN `market_home_products` JSON NULL'
);
PREPARE masemart_market_home_stmt FROM @masemart_market_home_ddl;
EXECUTE masemart_market_home_stmt;
DEALLOCATE PREPARE masemart_market_home_stmt;
