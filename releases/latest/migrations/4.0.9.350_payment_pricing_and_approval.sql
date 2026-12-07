-- Central-owned provider cost schedules, MartPoint fee schedules, and immutable pricing snapshots.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='commercial_terms_approved');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `commercial_terms_approved` TINYINT(1) NOT NULL DEFAULT 0 AFTER `fleet_available`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='settlement_model_approved');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `settlement_model_approved` TINYINT(1) NOT NULL DEFAULT 0 AFTER `commercial_terms_approved`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='legacy_live_allowed');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `legacy_live_allowed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `settlement_model_approved`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='approval_note');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `approval_note` VARCHAR(500) NULL AFTER `settlement_model_approved`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='enabled');
SET @enabled_col = IF(@c=1, '`enabled`=1', '1=0');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='test_mode');
SET @test_col = IF(@c=1, '`test_mode`=0', '1=0');
SET @s = IF(@t=1, CONCAT('UPDATE `db_payment_gateway_accounts` SET `legacy_live_allowed`=1 WHERE ', @enabled_col, ' AND ', @test_col), 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='pricing_model');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `pricing_model` VARCHAR(16) NOT NULL DEFAULT ''separate'' AFTER `approval_note`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='gateway_fee_handling');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `gateway_fee_handling` VARCHAR(32) NOT NULL DEFAULT ''merchant_absorbed'' AFTER `pricing_model`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payment_gateway_accounts' AND COLUMN_NAME='native_passthrough_disabled');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_payment_gateway_accounts` ADD COLUMN `native_passthrough_disabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `gateway_fee_handling`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @s = IF(@t=1, 'UPDATE `db_payment_gateway_accounts` SET `gateway_fee_handling`=IF(`provider`=''paystack'',''native'',''merchant_absorbed'') WHERE `gateway_fee_handling`=''merchant_absorbed''', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `db_payment_pricing_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `provider` VARCHAR(24) NOT NULL,
  `payment_method` VARCHAR(24) NOT NULL DEFAULT 'all',
  `currency` CHAR(3) NOT NULL DEFAULT 'NGN',
  `provider_fee_percent` DECIMAL(9,5) NOT NULL DEFAULT 0,
  `provider_fee_fixed` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `provider_fee_min` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `provider_fee_cap` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `provider_tax_percent` DECIMAL(7,4) NOT NULL DEFAULT 0,
  `settlement_fee_percent` DECIMAL(9,5) NOT NULL DEFAULT 0,
  `settlement_fee_fixed` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `martpoint_fee_percent` DECIMAL(9,5) NOT NULL DEFAULT 0,
  `martpoint_fee_fixed` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `martpoint_fee_min` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `martpoint_fee_cap` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `customer_fee_allowed` TINYINT(1) NOT NULL DEFAULT 1,
  `merchant_fee_allowed` TINYINT(1) NOT NULL DEFAULT 1,
  `negative_margin_authorized` TINYINT(1) NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_by` INT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_pricing_provider_method_currency` (`provider`,`payment_method`,`currency`),
  KEY `idx_payment_pricing_active` (`provider`,`currency`,`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `db_payment_pricing_ledger` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `provider` VARCHAR(24) NOT NULL,
  `provider_reference` VARCHAR(128) NOT NULL,
  `store_id` INT NOT NULL,
  `online_order_id` BIGINT NULL,
  `payment_type` VARCHAR(32) NOT NULL DEFAULT 'checkout',
  `payment_method` VARCHAR(24) NOT NULL DEFAULT 'all',
  `currency` CHAR(3) NOT NULL DEFAULT 'NGN',
  `base_amount` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `checkout_amount` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `quoted_total_fee` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `expected_provider_cost` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `actual_provider_cost` DECIMAL(20,4) NULL,
  `expected_merchant_settlement` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `actual_merchant_settlement` DECIMAL(20,4) NULL,
  `martpoint_gross_margin` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `refunded_amount` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `chargeback_amount` DECIMAL(20,4) NOT NULL DEFAULT 0,
  `chargeback_status` VARCHAR(24) NOT NULL DEFAULT 'none',
  `profitability_status` VARCHAR(32) NOT NULL DEFAULT 'quoted',
  `net_martpoint_revenue` DECIMAL(20,4) NULL,
  `net_gross_margin` DECIMAL(20,4) NULL,
  `fee_payer` VARCHAR(16) NOT NULL DEFAULT 'customer',
  `negative_margin_authorized` TINYINT(1) NOT NULL DEFAULT 0,
  `rule_id` BIGINT UNSIGNED NULL,
  `pricing_snapshot` MEDIUMTEXT NULL,
  `settlement_status` VARCHAR(24) NOT NULL DEFAULT 'quoted',
  `reconciliation_note` VARCHAR(500) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_pricing_provider_reference` (`provider`,`provider_reference`),
  KEY `idx_payment_pricing_store_created` (`store_id`,`created_at`),
  KEY `idx_payment_pricing_settlement` (`settlement_status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_store_payment_preferences');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_store_payment_preferences' AND COLUMN_NAME='fee_payer');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_store_payment_preferences` ADD COLUMN `fee_payer` VARCHAR(16) NOT NULL DEFAULT ''customer'' AFTER `enabled_providers`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_order_payment_attempts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_order_payment_attempts' AND COLUMN_NAME='pricing_ledger_id');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE `db_online_order_payment_attempts` ADD COLUMN `pricing_ledger_id` BIGINT UNSIGNED NULL AFTER `fee_policy`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
