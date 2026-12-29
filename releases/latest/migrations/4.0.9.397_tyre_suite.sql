-- Tyre suite: fitting bay, tyre warranty claims, credit provider payments (v4.0.9.397).
--
--   * db_fitting_jobs: one row per car in the bay, from arrival to handover.
--   * db_warranty_claims: what a tyre claim needs besides the invoice line
--     (DOT, tread, mileage), plus db_warranty_claim_photos.
--   * db_payment_modes.settled_later: the money comes from a credit company
--     after the sale. db_provider_settlements records when it arrived.
--   * No existing row is changed.

SET @db := DATABASE();

CREATE TABLE IF NOT EXISTS `db_fitting_jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` INT NOT NULL,
  `warehouse_id` INT NOT NULL DEFAULT 0,
  `sales_id` INT NULL DEFAULT NULL,
  `vehicle_id` INT NULL DEFAULT NULL,
  `customer_id` INT NULL DEFAULT NULL,
  `customer_name` VARCHAR(150) NULL DEFAULT NULL,
  `phone` VARCHAR(30) NULL DEFAULT NULL,
  `plate` VARCHAR(50) NULL DEFAULT NULL,
  `work` VARCHAR(500) NOT NULL DEFAULT '',
  `status` VARCHAR(15) NOT NULL DEFAULT 'waiting',
  `technician_id` INT NULL DEFAULT NULL,
  `technician_name` VARCHAR(150) NULL DEFAULT NULL,
  `bay` VARCHAR(20) NULL DEFAULT NULL,
  `mileage` INT NULL DEFAULT NULL,
  `note` VARCHAR(500) NULL DEFAULT NULL,
  `source` VARCHAR(10) NOT NULL DEFAULT 'manual',
  `created_by` INT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `started_at` DATETIME NULL DEFAULT NULL,
  `ready_at` DATETIME NULL DEFAULT NULL,
  `closed_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fj_sale` (`sales_id`),
  KEY `idx_fj_board` (`store_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `db_warranty_claim_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` INT NOT NULL,
  `claim_id` INT NOT NULL,
  `path` VARCHAR(255) NOT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wcp_claim` (`store_id`,`claim_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `db_provider_settlements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` INT NOT NULL,
  `salespayment_id` INT NOT NULL,
  `received_amount` DECIMAL(20,2) NOT NULL,
  `received_date` DATE NOT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ps_payment` (`salespayment_id`),
  KEY `idx_ps_store` (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='claim_kind')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `claim_kind` VARCHAR(10) NOT NULL DEFAULT ''device''', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='batch_lot')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `batch_lot` VARCHAR(100) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='claim_qty')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `claim_qty` DECIMAL(10,2) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='fault_code')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `fault_code` VARCHAR(20) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='tread_mm')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `tread_mm` DECIMAL(4,1) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='tread_new_mm')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `tread_new_mm` DECIMAL(4,1) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='mileage')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `mileage` INT NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='credit_amount')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `credit_amount` DECIMAL(20,2) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_warranty_claims')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_warranty_claims' AND column_name='supplier_ref')=0, 'ALTER TABLE `db_warranty_claims` ADD COLUMN `supplier_ref` VARCHAR(100) NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=@db AND table_name='db_payment_modes')=1 AND (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='db_payment_modes' AND column_name='settled_later')=0, 'ALTER TABLE `db_payment_modes` ADD COLUMN `settled_later` TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
