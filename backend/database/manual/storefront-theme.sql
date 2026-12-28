-- Import into the existing Masemart database. Already installed columns are skipped.
-- Existing storefronts keep their saved design. No orders or products are changed.
SET @masemart_theme_ddl = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'general_settings' AND COLUMN_NAME = 'storefront_theme'),
  'SELECT 1',
  'ALTER TABLE `general_settings` ADD COLUMN `storefront_theme` VARCHAR(16) NOT NULL DEFAULT ''classic'''
);
PREPARE masemart_theme_stmt FROM @masemart_theme_ddl;
EXECUTE masemart_theme_stmt;
DEALLOCATE PREPARE masemart_theme_stmt;

SET @masemart_market_ddl = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'general_settings' AND COLUMN_NAME = 'market_product_actions'),
  'SELECT 1',
  'ALTER TABLE `general_settings` ADD COLUMN `market_product_actions` VARCHAR(16) NOT NULL DEFAULT ''cart'''
);
PREPARE masemart_market_stmt FROM @masemart_market_ddl;
EXECUTE masemart_market_stmt;
DEALLOCATE PREPARE masemart_market_stmt;
