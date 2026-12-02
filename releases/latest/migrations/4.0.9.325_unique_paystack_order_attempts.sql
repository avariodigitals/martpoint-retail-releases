-- Give each Paystack payment attempt its own reference while retaining a
-- durable reference-to-order map for callbacks, verification and webhooks.
CREATE TABLE IF NOT EXISTS `db_online_order_paystack_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` INT NOT NULL,
  `online_order_id` INT NOT NULL,
  `reference` VARCHAR(120) NOT NULL,
  `checkout_amount` DECIMAL(18,2) NOT NULL,
  `platform_fee` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `fee_policy` VARCHAR(24) NOT NULL DEFAULT 'buyer_pays_all',
  `status` VARCHAR(20) NOT NULL DEFAULT 'initializing',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paystack_order_attempt_reference` (`reference`),
  KEY `idx_paystack_order_attempt_order` (`store_id`,`online_order_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
