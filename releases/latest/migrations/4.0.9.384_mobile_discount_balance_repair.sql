-- Mobile checkout now preserves the invoice discount across its item loop.
-- Existing invoices are not repriced by this migration. The explicit repair
-- tool previews saved document arithmetic, preserves payments and audits each
-- operator-selected correction; no discount date is used to change old sales.
CREATE TABLE IF NOT EXISTS db_invoice_discount_repairs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    store_id INT NOT NULL,
    sales_id INT NOT NULL,
    before_json LONGTEXT NOT NULL,
    after_json LONGTEXT NOT NULL,
    repaired_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY invoice_discount_repair (store_id, sales_id)
) ENGINE=InnoDB;
