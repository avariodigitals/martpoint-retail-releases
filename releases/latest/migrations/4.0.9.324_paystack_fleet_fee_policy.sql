-- Let each fleet choose who pays MartPoint's share while Central keeps the
-- percentage and cap. Snapshot the selection on acceptance and each checkout.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_subaccounts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_subaccounts' AND COLUMN_NAME='checkout_fee_policy');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_subaccounts` ADD COLUMN `checkout_fee_policy` VARCHAR(24) NOT NULL DEFAULT ''buyer_pays_all'' AFTER `enabled`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_subaccount_acceptances');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_subaccount_acceptances' AND COLUMN_NAME='checkout_fee_policy');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_subaccount_acceptances` ADD COLUMN `checkout_fee_policy` VARCHAR(24) NOT NULL DEFAULT ''buyer_pays_all'' AFTER `fee_bearer`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_paystack_payments');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_paystack_payments' AND COLUMN_NAME='checkout_fee_policy');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_paystack_payments` ADD COLUMN `checkout_fee_policy` VARCHAR(24) NOT NULL DEFAULT ''buyer_pays_all'' AFTER `checkout_amount`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='paystack_fee_policy');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_orders` ADD COLUMN `paystack_fee_policy` VARCHAR(24) NOT NULL DEFAULT ''buyer_pays_all'' AFTER `paystack_platform_fee`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
