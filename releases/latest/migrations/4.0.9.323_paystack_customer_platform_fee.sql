-- Preserve each checkout's base order price, Central platform fee, and amount
-- actually requested from Paystack so verification can reconcile fee-inclusive payments.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_paystack_payments');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_paystack_payments' AND COLUMN_NAME='checkout_amount');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_paystack_payments` ADD COLUMN `checkout_amount` DECIMAL(18,2) DEFAULT NULL AFTER `amount`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='paystack_checkout_amount');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_orders` ADD COLUMN `paystack_checkout_amount` DECIMAL(18,2) DEFAULT NULL AFTER `paystack_amount`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='paystack_platform_fee');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_orders` ADD COLUMN `paystack_platform_fee` DECIMAL(18,2) DEFAULT NULL AFTER `paystack_checkout_amount`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
