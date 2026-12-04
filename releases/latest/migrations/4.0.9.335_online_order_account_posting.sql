-- Store-scoped destination account for verified online order payments.
-- Only confirmed payments are posted to this account; pending/failed attempts
-- remain visible in the payment statement without changing the account ledger.
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'db_storefront_settings'
    AND COLUMN_NAME = 'online_payment_account_id'
);
SET @ddl := IF(@col_exists = 0,
  'ALTER TABLE `db_storefront_settings` ADD COLUMN `online_payment_account_id` INT NULL DEFAULT NULL',
  'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

