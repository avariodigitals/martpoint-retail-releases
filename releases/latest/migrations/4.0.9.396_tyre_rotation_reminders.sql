-- Oldest tyre first and tyre reminders (v4.0.9.396).
--
--   * db_vehicle_reminder_config: WhatsApp channel, and how long after a tyre
--     sale the customer is due a check and new tyres. Nothing is sent until a
--     store turns reminders on; months of 0 switch that reminder off.
--   * db_vehicle_service_records: which of the two a due date is for, and the
--     replacement date that follows once the check has been messaged.

SET @db := DATABASE();

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_vehicle_reminder_config' AND column_name='whatsapp_enabled')=0, 'ALTER TABLE `db_vehicle_reminder_config` ADD COLUMN `whatsapp_enabled` TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_vehicle_reminder_config' AND column_name='tyre_check_months')=0, 'ALTER TABLE `db_vehicle_reminder_config` ADD COLUMN `tyre_check_months` SMALLINT NOT NULL DEFAULT 6', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_vehicle_reminder_config' AND column_name='tyre_replace_months')=0, 'ALTER TABLE `db_vehicle_reminder_config` ADD COLUMN `tyre_replace_months` SMALLINT NOT NULL DEFAULT 36', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_vehicle_service_records' AND column_name='due_reason')=0, 'ALTER TABLE `db_vehicle_service_records` ADD COLUMN `due_reason` VARCHAR(10) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_vehicle_service_records' AND column_name='followup_due_date')=0, 'ALTER TABLE `db_vehicle_service_records` ADD COLUMN `followup_due_date` DATE NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=@db AND table_name='db_vehicle_service_records' AND index_name='idx_vsr_sale')=0, 'ALTER TABLE `db_vehicle_service_records` ADD INDEX `idx_vsr_sale` (`sales_id`)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
