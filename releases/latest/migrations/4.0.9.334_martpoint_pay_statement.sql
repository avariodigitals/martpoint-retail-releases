-- Store-scoped ownership map used by the Central Paystack transaction relay.
-- The Paystack secret remains on Central; fleet requests are constrained to
-- the subaccount registered for their own installation and store.
CREATE TABLE IF NOT EXISTS `db_fleet_paystack_routes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fleet_install_id` BIGINT UNSIGNED NOT NULL,
  `store_id` INT UNSIGNED NOT NULL,
  `subaccount_code` VARCHAR(128) NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_fleet_store_paystack_route` (`fleet_install_id`,`store_id`),
  KEY `idx_fleet_paystack_route_code` (`subaccount_code`,`enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Allocate a continuous online order number per store, independent of date.
CREATE TABLE IF NOT EXISTS `db_online_order_counters` (
  `store_id` INT UNSIGNED NOT NULL,
  `last_number` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Continue after the store's existing orders, including the older date-based
-- WEB codes, while respecting any continuous code already assigned.
INSERT INTO `db_online_order_counters` (`store_id`,`last_number`)
SELECT `store_id`, GREATEST(COUNT(*), COALESCE(MAX(CASE
  WHEN `order_code` REGEXP '^WEB-[0-9]{6,}$' THEN CAST(SUBSTRING(`order_code`,5) AS UNSIGNED)
  ELSE 0 END),0))
FROM `db_online_orders`
GROUP BY `store_id`
ON DUPLICATE KEY UPDATE `last_number`=GREATEST(`last_number`,VALUES(`last_number`));
