-- Central-only saved snapshots for provider-filtered payment reports.
CREATE TABLE IF NOT EXISTS `db_payment_provider_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `provider` VARCHAR(24) NOT NULL,
  `date_from` DATE NULL,
  `date_to` DATE NULL,
  `snapshot_json` MEDIUMTEXT NOT NULL,
  `created_by` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payment_provider_reports_provider_created` (`provider`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
