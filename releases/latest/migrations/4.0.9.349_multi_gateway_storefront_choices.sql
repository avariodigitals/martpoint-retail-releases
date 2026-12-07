-- Let each fleet expose more than one centrally available gateway at checkout.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_store_payment_preferences');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_store_payment_preferences' AND COLUMN_NAME='enabled_providers');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_store_payment_preferences` ADD COLUMN `enabled_providers` TEXT NULL AFTER `preferred_provider`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Central can hide a configured gateway from fleet selection without deleting its credentials.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='fleet_available');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `fleet_available` TINYINT(1) NOT NULL DEFAULT 1 AFTER `enabled`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Preserve each existing fleet's prior single-provider selection as its initial enabled option.
UPDATE `db_store_payment_preferences`
   SET `enabled_providers` = CONCAT('["', `preferred_provider`, '"]')
 WHERE (`enabled_providers` IS NULL OR `enabled_providers` = '')
   AND `preferred_provider` IS NOT NULL AND `preferred_provider` <> '';
