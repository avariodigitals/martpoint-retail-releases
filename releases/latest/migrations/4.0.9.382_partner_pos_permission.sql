-- Give existing implementation Partners the same checkout access as new roles.
-- Exact role-name match: custom roles and other staff permissions stay intact.
INSERT INTO db_permissions (store_id, role_id, permissions)
SELECT r.store_id, r.id, 'pos'
FROM db_roles r
WHERE UPPER(TRIM(r.role_name)) = 'PARTNER'
  AND NOT EXISTS (
    SELECT 1 FROM db_permissions p
    WHERE p.role_id = r.id AND p.permissions = 'pos'
  );
