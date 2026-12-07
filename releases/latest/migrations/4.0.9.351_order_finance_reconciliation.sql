-- Index the store-scoped repair paths for order-to-Sales and payment-to-Finance
-- reconciliation. No existing order or payment records are changed.
SET @mp_db := DATABASE();

SET @mp_table_exists := (
  SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = @mp_db AND TABLE_NAME = 'db_online_order_payments'
);
SET @mp_index_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @mp_db AND TABLE_NAME = 'db_online_order_payments'
    AND INDEX_NAME = 'idx_online_payment_posting'
);
SET @mp_sql := IF(@mp_table_exists = 1 AND @mp_index_exists = 0,
  'ALTER TABLE `db_online_order_payments` ADD INDEX `idx_online_payment_posting` (`store_id`,`status`,`salespayment_id`,`online_order_id`)',
  'SELECT 1');
PREPARE mp_stmt FROM @mp_sql; EXECUTE mp_stmt; DEALLOCATE PREPARE mp_stmt;

SET @mp_table_exists := (
  SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = @mp_db AND TABLE_NAME = 'ac_transactions'
);
SET @mp_index_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @mp_db AND TABLE_NAME = 'ac_transactions'
    AND INDEX_NAME = 'idx_ac_transaction_sales_payment'
);
SET @mp_sql := IF(@mp_table_exists = 1 AND @mp_index_exists = 0,
  'ALTER TABLE `ac_transactions` ADD INDEX `idx_ac_transaction_sales_payment` (`ref_salespayments_id`,`transaction_type`)',
  'SELECT 1');
PREPARE mp_stmt FROM @mp_sql; EXECUTE mp_stmt; DEALLOCATE PREPARE mp_stmt;
