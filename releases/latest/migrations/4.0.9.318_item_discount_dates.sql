-- Allow a product discount to run only within an optional inclusive date window.
SET @db_name = DATABASE();
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='db_items' AND COLUMN_NAME='discount_start_date');
SET @sql = IF(@col_exists=0, 'ALTER TABLE `db_items` ADD COLUMN `discount_start_date` DATE NULL DEFAULT NULL AFTER `discount`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='db_items' AND COLUMN_NAME='discount_end_date');
SET @sql = IF(@col_exists=0, 'ALTER TABLE `db_items` ADD COLUMN `discount_end_date` DATE NULL DEFAULT NULL AFTER `discount_start_date`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
