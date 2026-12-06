-- Payaza split settlement account mapping for each fleet store.
CREATE TABLE IF NOT EXISTS db_payaza_store_accounts (
  id INT NOT NULL AUTO_INCREMENT,
  store_id INT NOT NULL,
  split_account_id INT NOT NULL,
  split_account_code VARCHAR(128) NOT NULL,
  split_account_mode VARCHAR(8) DEFAULT NULL,
  test_split_account_id INT DEFAULT NULL,
  test_split_account_code VARCHAR(128) DEFAULT NULL,
  live_split_account_id INT DEFAULT NULL,
  live_split_account_code VARCHAR(128) DEFAULT NULL,
  bank_code VARCHAR(32) NOT NULL,
  bank_name VARCHAR(128) DEFAULT NULL,
  account_number VARCHAR(32) NOT NULL,
  account_name VARCHAR(255) NOT NULL,
  contact_email VARCHAR(255) NOT NULL,
  platform_fee_type VARCHAR(16) NOT NULL DEFAULT 'percentage',
  platform_fee_value DECIMAL(18,2) NOT NULL DEFAULT 0,
  status VARCHAR(32) NOT NULL DEFAULT 'PENDING',
  provider_verified TINYINT(1) NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  last_error TEXT DEFAULT NULL,
  provider_payload MEDIUMTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payaza_store (store_id),
  KEY idx_payaza_split_id (split_account_id),
  KEY idx_payaza_split_code (split_account_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payaza_store_accounts');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payaza_store_accounts' AND COLUMN_NAME='split_account_mode');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE db_payaza_store_accounts ADD COLUMN split_account_mode VARCHAR(8) DEFAULT NULL AFTER split_account_code', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payaza_store_accounts' AND COLUMN_NAME='test_split_account_id');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE db_payaza_store_accounts ADD COLUMN test_split_account_id INT DEFAULT NULL AFTER split_account_mode', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payaza_store_accounts' AND COLUMN_NAME='test_split_account_code');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE db_payaza_store_accounts ADD COLUMN test_split_account_code VARCHAR(128) DEFAULT NULL AFTER test_split_account_id', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payaza_store_accounts' AND COLUMN_NAME='live_split_account_id');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE db_payaza_store_accounts ADD COLUMN live_split_account_id INT DEFAULT NULL AFTER test_split_account_code', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_payaza_store_accounts' AND COLUMN_NAME='live_split_account_code');
SET @s = IF(@t=1 AND @c=0, 'ALTER TABLE db_payaza_store_accounts ADD COLUMN live_split_account_code VARCHAR(128) DEFAULT NULL AFTER live_split_account_id', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS db_payaza_payments (
  id INT NOT NULL AUTO_INCREMENT,
  store_id INT NOT NULL,
  sales_id INT DEFAULT NULL,
  customer_id INT DEFAULT NULL,
  payment_reference VARCHAR(128) NOT NULL,
  amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  checkout_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  currency VARCHAR(8) NOT NULL DEFAULT 'NGN',
  payment_status VARCHAR(24) NOT NULL DEFAULT 'PENDING',
  transaction_reference VARCHAR(128) DEFAULT NULL,
  meta_data MEDIUMTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payaza_payment_reference (payment_reference),
  KEY idx_payaza_payment_store_sales (store_id,sales_id,payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders');
SET @c = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='payment_method' AND COLUMN_TYPE LIKE '%enum%');
SET @s = IF(@t=1 AND @c=1, 'ALTER TABLE db_online_orders MODIFY COLUMN payment_method ENUM(''paystack'',''monnify'',''nomba'',''payaza'',''whatsapp'',''pay_on_delivery'',''appointment'',''paypal'') DEFAULT ''pay_on_delivery''', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT INTO db_permissions (store_id, role_id, permissions)
SELECT DISTINCT d.store_id, d.role_id, 'payaza_settings'
FROM db_permissions d
LEFT JOIN db_permissions p ON p.store_id=d.store_id AND p.role_id=d.role_id AND p.permissions='payaza_settings'
WHERE d.permissions IN ('paystack_settings','monnify_settings','nomba_settings') AND p.id IS NULL;
