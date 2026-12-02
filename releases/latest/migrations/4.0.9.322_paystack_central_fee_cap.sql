-- Let Central set the maximum MartPoint platform charge and snapshot that cap
-- in each fleet's acceptance of the current fee terms.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='platform_fee_cap');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `platform_fee_cap` DECIMAL(18,2) NOT NULL DEFAULT 3000 AFTER `platform_fee_fixed`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_paystack_settings');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_paystack_settings' AND COLUMN_NAME='platform_fee_cap');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_paystack_settings` ADD COLUMN `platform_fee_cap` DECIMAL(18,2) NOT NULL DEFAULT 3000 AFTER `platform_fee_fixed`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_subaccount_acceptances');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_subaccount_acceptances' AND COLUMN_NAME='platform_fee_cap');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_subaccount_acceptances` ADD COLUMN `platform_fee_cap` DECIMAL(18,2) NOT NULL DEFAULT 3000 AFTER `platform_fee_fixed`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
