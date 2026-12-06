-- Keep provider availability global while storing each fleet's preferred provider.
CREATE TABLE IF NOT EXISTS `db_store_payment_preferences` (
  `store_id` INT NOT NULL,
  `preferred_provider` VARCHAR(32) NOT NULL DEFAULT 'paystack',
  `updated_by` INT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reuse the existing provider-neutral PayPal attempt ledger for future gateways.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_order_payment_attempts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_order_payment_attempts' AND COLUMN_NAME='platform_fee');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_order_payment_attempts` ADD COLUMN `platform_fee` DECIMAL(20,4) NOT NULL DEFAULT 0 AFTER `transaction_amount`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_order_payment_attempts' AND COLUMN_NAME='fee_policy');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_order_payment_attempts` ADD COLUMN `fee_policy` VARCHAR(24) NOT NULL DEFAULT ''store_pays'' AFTER `platform_fee`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='payment_provider');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_orders` ADD COLUMN `payment_provider` VARCHAR(32) NULL AFTER `payment_method`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='payment_reference');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_orders` ADD COLUMN `payment_reference` VARCHAR(120) NULL AFTER `payment_provider`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='payment_method' AND COLUMN_TYPE LIKE '%enum%');
SET @s = IF(@c=1, 'ALTER TABLE `db_online_orders` MODIFY COLUMN `payment_method` ENUM(''paystack'',''monnify'',''whatsapp'',''pay_on_delivery'',''appointment'',''paypal'') DEFAULT ''pay_on_delivery''', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `db_online_orders` SET `payment_provider`=`payment_method`
 WHERE `payment_provider` IS NULL AND `payment_method` IN ('paystack','monnify','paypal');
UPDATE `db_online_orders` SET `payment_reference`=`paystack_reference`
 WHERE `payment_reference` IS NULL AND `paystack_reference` IS NOT NULL;
