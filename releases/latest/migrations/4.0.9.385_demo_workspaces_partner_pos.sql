-- The only fleet-wide data change is the approved Partner POS permission.
-- Repeat the backfill for installations already at .383/.384 that missed .382.
-- Demo configuration, fixtures and business-data replacement NEVER run here.
INSERT INTO db_permissions (store_id, role_id, permissions)
SELECT r.store_id, r.id, 'pos'
FROM db_roles r
WHERE UPPER(TRIM(r.role_name)) = 'PARTNER'
  AND NOT EXISTS (
    SELECT 1 FROM db_permissions p
    WHERE p.role_id = r.id AND p.permissions = 'pos'
  );
