-- Let each Fleet choose the storefront customer sign-in verification channel.
-- Existing stores retain their previous SMS-code behavior by default.
SET @mp_db := DATABASE();
SET @mp_sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @mp_db AND TABLE_NAME = 'db_storefront_settings'
     AND COLUMN_NAME = 'customer_verification_mode') = 0,
  'ALTER TABLE db_storefront_settings ADD customer_verification_mode VARCHAR(12) NOT NULL DEFAULT ''sms'' AFTER allow_pay_on_delivery',
  'SELECT 1'
);
PREPARE mp_stmt FROM @mp_sql;
EXECUTE mp_stmt;
DEALLOCATE PREPARE mp_stmt;

UPDATE db_storefront_settings
SET customer_verification_mode = 'sms'
WHERE customer_verification_mode IS NULL
   OR customer_verification_mode NOT IN ('sms','email','off');
