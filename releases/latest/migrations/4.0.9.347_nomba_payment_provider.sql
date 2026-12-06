-- Nomba uses centrally managed OAuth credentials and one Nomba sub-account per store.
CREATE TABLE IF NOT EXISTS db_nomba_store_accounts (
  id INT NOT NULL AUTO_INCREMENT,
  store_id INT NOT NULL,
  account_id VARCHAR(128) NOT NULL,
  business_name VARCHAR(255) DEFAULT NULL,
  contact_email VARCHAR(255) DEFAULT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'PENDING',
  provider_verified TINYINT(1) NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  last_error TEXT DEFAULT NULL,
  provider_payload MEDIUMTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nomba_store (store_id),
  KEY idx_nomba_account (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS db_nomba_payments (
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
  checkout_url VARCHAR(500) DEFAULT NULL,
  meta_data MEDIUMTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nomba_payment_reference (payment_reference),
  KEY idx_nomba_payment_store_sales (store_id,sales_id,payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Keep all three providers in the provider-neutral online order contract.
SET @t = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='db_online_orders' AND COLUMN_NAME='payment_method' AND COLUMN_TYPE LIKE '%enum%');
SET @s = IF(@t=1, 'ALTER TABLE db_online_orders MODIFY COLUMN payment_method ENUM(''paystack'',''monnify'',''nomba'',''whatsapp'',''pay_on_delivery'',''appointment'',''paypal'') DEFAULT ''pay_on_delivery''', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT INTO db_permissions (store_id, role_id, permissions)
SELECT DISTINCT d.store_id, d.role_id, 'nomba_settings'
FROM db_permissions d
LEFT JOIN db_permissions p
  ON p.store_id=d.store_id AND p.role_id=d.role_id AND p.permissions='nomba_settings'
WHERE d.permissions IN ('paystack_settings','monnify_settings') AND p.id IS NULL;
