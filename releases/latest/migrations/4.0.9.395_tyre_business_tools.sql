-- Tyre business tools (v4.0.9.395).
--
--   * db_items gains the specifications a tyre is sold on beyond its size.
--     All nullable: other business types never see or fill them.
--   * db_quotation.vehicle_id names the vehicle a quote was prepared for.

SET @db := DATABASE();

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_items' AND column_name='tyre_pattern')=0, 'ALTER TABLE `db_items` ADD COLUMN `tyre_pattern` VARCHAR(80) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_items' AND column_name='tyre_load_index')=0, 'ALTER TABLE `db_items` ADD COLUMN `tyre_load_index` VARCHAR(12) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_items' AND column_name='tyre_speed_rating')=0, 'ALTER TABLE `db_items` ADD COLUMN `tyre_speed_rating` VARCHAR(4) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_items' AND column_name='tyre_ply')=0, 'ALTER TABLE `db_items` ADD COLUMN `tyre_ply` VARCHAR(12) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_items' AND column_name='tyre_tier')=0, 'ALTER TABLE `db_items` ADD COLUMN `tyre_tier` VARCHAR(12) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_quotation' AND column_name='vehicle_id')=0, 'ALTER TABLE `db_quotation` ADD COLUMN `vehicle_id` INT NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
