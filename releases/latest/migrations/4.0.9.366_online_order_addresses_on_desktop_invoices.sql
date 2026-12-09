-- Show order-specific online/WhatsApp delivery addresses on desktop invoices
-- and seed an empty customer address from the earliest known order address.
-- Existing customer-entered addresses are never overwritten.
UPDATE db_customers c
JOIN db_online_orders o
  ON o.store_id = c.store_id
 AND o.id = (
   SELECT MIN(o2.id)
   FROM db_online_orders o2
   LEFT JOIN db_sales s2
     ON s2.store_id = o2.store_id
    AND s2.online_order_id = o2.id
   WHERE o2.store_id = c.store_id
     AND (
       o2.customer_id = c.id
       OR ((o2.customer_id IS NULL OR o2.customer_id = 0) AND s2.customer_id = c.id)
     )
     AND NULLIF(TRIM(o2.customer_address), '') IS NOT NULL
 )
SET c.address = TRIM(o.customer_address)
WHERE c.store_id > 0
  AND NULLIF(TRIM(c.address), '') IS NULL;

