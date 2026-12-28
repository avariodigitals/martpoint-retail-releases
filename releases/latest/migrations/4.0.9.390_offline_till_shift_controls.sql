-- Offline till, cashier shift controls, phone close-shift and Paystack webhook signature fix are application-only.
-- Status feed: installs saved the retired https://www.martpoint.com.ng/status/feed address, which returns 404 and
-- logged an error on every check. Point only that exact retired value at the live /api/status endpoint;
-- any custom feed address is left alone.
SET @mp_feed_col := (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'db_sitesettings' AND column_name = 'status_feed_url');
SET @mp_feed_sql := IF(@mp_feed_col = 1,
  'UPDATE `db_sitesettings` SET `status_feed_url` = ''https://www.martpoint.com.ng/api/status'' WHERE `status_feed_url` IN (''https://www.martpoint.com.ng/status/feed'', ''https://martpoint.com.ng/status/feed'', ''https://www.martpoint.com.ng/status/feed/'')',
  'SELECT 1');
PREPARE mp_feed_stmt FROM @mp_feed_sql; EXECUTE mp_feed_stmt; DEALLOCATE PREPARE mp_feed_stmt;
SET @mp_feed_sql := IF(@mp_feed_col = 1,
  'ALTER TABLE `db_sitesettings` ALTER COLUMN `status_feed_url` SET DEFAULT ''https://www.martpoint.com.ng/api/status''',
  'SELECT 1');
PREPARE mp_feed_stmt FROM @mp_feed_sql; EXECUTE mp_feed_stmt; DEALLOCATE PREPARE mp_feed_stmt;
