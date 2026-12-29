-- WhatsApp order discounts are application-only (they use db_online_orders.coupon_discount).
-- Approval log statuses: the code marks a used till/WhatsApp discount approval 'consumed', a replaced
-- treatment-plan approval 'superseded' and a patient-billing approval 'applied'. None of these were
-- allowed by the column, so MySQL stored a blank status. Allow them, keeping every existing value.
SET @mp_approval_sql := IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='db_approval_logs')>0
  AND (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='db_approval_logs'
    AND column_name='status' AND column_type LIKE '%''consumed''%')=0,
  "ALTER TABLE `db_approval_logs` MODIFY COLUMN `status` ENUM('pending','approved','rejected','cancelled','withdrawn','expired','consumed','superseded','applied') NOT NULL DEFAULT 'pending'",
  'SELECT 1');
PREPARE mp_approval_stmt FROM @mp_approval_sql; EXECUTE mp_approval_stmt; DEALLOCATE PREPARE mp_approval_stmt;

-- Restore the blanks where the history says which one it was. Anything else stays blank (shown as "Closed").
SET @mp_approval_sql := IF((SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='db_approval_logs' AND column_name='applied_at')>0,
  "UPDATE `db_approval_logs` SET `status`='applied' WHERE `status`='' AND `applied_at` IS NOT NULL",
  'SELECT 1');
PREPARE mp_approval_stmt FROM @mp_approval_sql; EXECUTE mp_approval_stmt; DEALLOCATE PREPARE mp_approval_stmt;
SET @mp_approval_sql := IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='db_approval_logs')>0,
  "UPDATE `db_approval_logs` SET `status`='consumed' WHERE `status`='' AND `approval_type`='discount' AND `approved_at` IS NOT NULL",
  'SELECT 1');
PREPARE mp_approval_stmt FROM @mp_approval_sql; EXECUTE mp_approval_stmt; DEALLOCATE PREPARE mp_approval_stmt;
