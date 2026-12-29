-- ============================================================================
-- Smart AssetTrack PCMS — Read-Only Defense Demo Verification Queries
-- Run in Supabase SQL Editor before the January 4, 2027 defense.
-- 100% READ-ONLY: contains only SELECT queries and never reads passwords/MFA secrets.
-- ============================================================================

-- 1. Operational tables: Active (archived_at IS NULL) vs Archived vs Total
SELECT 'procurement' AS table_name,
       COUNT(*) FILTER (WHERE archived_at IS NULL) AS active_rows,
       COUNT(*) FILTER (WHERE archived_at IS NOT NULL) AS archived_rows,
       COUNT(*) AS total_rows
FROM public.procurement
UNION ALL
SELECT 'inventory',
       COUNT(*) FILTER (WHERE archived_at IS NULL),
       COUNT(*) FILTER (WHERE archived_at IS NOT NULL),
       COUNT(*)
FROM public.inventory
UNION ALL
SELECT 'assets',
       COUNT(*) FILTER (WHERE archived_at IS NULL),
       COUNT(*) FILTER (WHERE archived_at IS NOT NULL),
       COUNT(*)
FROM public.assets
UNION ALL
SELECT 'maintenance',
       COUNT(*) FILTER (WHERE archived_at IS NULL),
       COUNT(*) FILTER (WHERE archived_at IS NOT NULL),
       COUNT(*)
FROM public.maintenance
UNION ALL
SELECT 'audits',
       COUNT(*) FILTER (WHERE archived_at IS NULL),
       COUNT(*) FILTER (WHERE archived_at IS NOT NULL),
       COUNT(*)
FROM public.audits
ORDER BY table_name;

-- 2. Supporting, HR/Finance prep, and SMS 1 integration tables
SELECT 'asset_dispositions' AS table_name, COUNT(*) AS row_count FROM public.asset_dispositions
UNION ALL
SELECT 'asset_category_useful_life', COUNT(*) FROM public.asset_category_useful_life
UNION ALL
SELECT 'employees_cache', COUNT(*) FROM public.employees_cache
UNION ALL
SELECT 'property_events (all)', COUNT(*) FROM public.property_events
UNION ALL
SELECT 'property_events (last 30d)', COUNT(*) FROM public.property_events WHERE event_date >= (CURRENT_DATE - INTERVAL '30 days')
UNION ALL
SELECT 'sms_integration_logs', COUNT(*) FROM public.sms_integration_logs
UNION ALL
SELECT 'sms_external_requests', COUNT(*) FROM public.sms_external_requests
UNION ALL
SELECT 'api_idempotency_keys (active)', COUNT(*) FROM public.api_idempotency_keys WHERE expires_at > now()
ORDER BY table_name;

-- 3. Active staff accounts by role (safe read-only count — no secrets/hashes)
SELECT role,
       COUNT(*) FILTER (WHERE is_active) AS active_accounts,
       COUNT(*) FILTER (WHERE NOT is_active) AS inactive_accounts
FROM public.users
GROUP BY role
ORDER BY role;

-- 4. Assets by status + lifecycle/depreciation field readiness (active rows)
SELECT status,
       COUNT(*) AS asset_count,
       COUNT(*) FILTER (WHERE purchase_cost IS NOT NULL AND purchase_cost > 0) AS with_cost,
       COUNT(*) FILTER (WHERE salvage_value > 0) AS with_salvage_value,
       COUNT(*) FILTER (WHERE in_service_date IS NOT NULL) AS with_in_service_date,
       COUNT(*) FILTER (WHERE serial_number IS NOT NULL AND trim(serial_number) <> '') AS with_serial
FROM public.assets
WHERE archived_at IS NULL
GROUP BY status
ORDER BY status;

-- 5. Procurement breakdown by status & Finance prep readiness (active rows)
SELECT status,
       COUNT(*) AS request_count,
       COUNT(*) FILTER (WHERE estimated_unit_cost IS NOT NULL) AS with_est_cost,
       COUNT(*) FILTER (WHERE po_number IS NOT NULL) AS with_po_number,
       COUNT(*) FILTER (WHERE budget_code IS NOT NULL) AS with_budget_code
FROM public.procurement
WHERE archived_at IS NULL
GROUP BY status
ORDER BY status;

-- 6. Low-stock Inventory alerts (active rows with qty between 1 and 5)
SELECT inventory_id, asset_name, category, quantity, unit, condition
FROM public.inventory
WHERE archived_at IS NULL
  AND quantity BETWEEN 1 AND 5
ORDER BY quantity ASC, inventory_id ASC;

-- 7. Throwaway test-row scan (expect 0 rows before defense)
SELECT 'procurement' AS table_name, procurement_id AS business_id, item_name AS label, status
FROM public.procurement
WHERE archived_at IS NULL
  AND (
      item_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
      OR COALESCE(remarks, '') ~* '(dummy|phase\s*5|smoke\s*test|throwaway)'
  )
UNION ALL
SELECT 'inventory', inventory_id, asset_name, condition
FROM public.inventory
WHERE archived_at IS NULL
  AND asset_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
UNION ALL
SELECT 'assets', asset_id, asset_name, status
FROM public.assets
WHERE archived_at IS NULL
  AND asset_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
UNION ALL
SELECT 'maintenance', maintenance_id, COALESCE(asset_name_snap, ''), status
FROM public.maintenance
WHERE archived_at IS NULL
  AND COALESCE(asset_name_snap, '') ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
UNION ALL
SELECT 'audits', audit_id, COALESCE(asset_name_snap, ''), status
FROM public.audits
WHERE archived_at IS NULL
  AND COALESCE(asset_name_snap, '') ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
ORDER BY table_name, business_id;

-- 8. Sequence health check (next generated value should exceed current max)
SELECT 'inventory_id_seq' AS sequence_name, last_value, (SELECT COALESCE(MAX(substring(inventory_id FROM '[0-9]+$')::bigint), 0) FROM public.inventory) AS max_in_table FROM public.inventory_id_seq
UNION ALL
SELECT 'asset_id_seq', last_value, (SELECT COALESCE(MAX(substring(asset_id FROM '[0-9]+$')::bigint), 0) FROM public.assets) FROM public.asset_id_seq
UNION ALL
SELECT 'procurement_id_seq', last_value, (SELECT COALESCE(MAX(substring(procurement_id FROM '[0-9]+$')::bigint), 0) FROM public.procurement) FROM public.procurement_id_seq
UNION ALL
SELECT 'maintenance_id_seq', last_value, (SELECT COALESCE(MAX(substring(maintenance_id FROM '[0-9]+$')::bigint), 0) FROM public.maintenance) FROM public.maintenance_id_seq
UNION ALL
SELECT 'audit_id_seq', last_value, (SELECT COALESCE(MAX(substring(audit_id FROM '[0-9]+$')::bigint), 0) FROM public.audits) FROM public.audit_id_seq
ORDER BY sequence_name;
