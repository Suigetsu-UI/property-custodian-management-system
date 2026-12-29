-- ============================================================================
-- Smart AssetTrack PCMS — Defense Cleanup & Demo Seed V4 (SAAC)
-- Prepared for the January 4, 2027 Capstone Defense
--
-- PREREQUISITE MIGRATIONS (must already be applied in Supabase SQL Editor):
--   1. database/schema.sql
--   2. database/defense_revisions_v1_inventory_procurement.sql
--   3. database/defense_revisions_v2_maintenance_audit.sql
--   4. database/asset_lifecycle_v1.sql
--   5. database/asset_disposition_v1.sql
--   6. database/archive_soft_delete_v1.sql
--   7. database/hr_finance_integration_prep_v1.sql
--   8. database/sms_integration_v1.sql
--
-- SAFETY GUARANTEES:
--   * Idempotent: safe to re-run without duplicating rows or violating unique indexes.
--   * NEVER modifies or deletes users, security_events, login_attempts, or MFA secrets.
--   * NEVER runs destructive DELETEs automatically — all cleanup DELETEs are wrapped
--     inside commented-out /* ... */ opt-in blocks so you can preview first.
--   * Respects assets_sold_terminal_guard (never UPDATEs/DELETEs Sold assets).
-- ============================================================================

-- ============================================================================
-- SECTION 0 — VERIFY (BEFORE): Read-Only Preview & Throwaway Test-Row Scan
-- Run these SELECTs FIRST in Supabase SQL Editor before uncommenting Section 1.
-- ============================================================================

-- 0A. Row counts before cleanup/seed (active vs archived)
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

-- 0B. Preview obvious throwaway test rows across operational tables
SELECT 'procurement' AS table_name, procurement_id AS business_id, item_name AS label, status, archived_at
FROM public.procurement
WHERE item_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
   OR COALESCE(remarks, '') ~* '(dummy|phase\s*5|smoke\s*test|throwaway)'
UNION ALL
SELECT 'inventory', inventory_id, asset_name, condition, archived_at
FROM public.inventory
WHERE asset_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
UNION ALL
SELECT 'assets', asset_id, asset_name, status, archived_at
FROM public.assets
WHERE asset_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
   OR COALESCE(remarks, '') ~* '(dummy|phase\s*5|smoke\s*test|throwaway)'
UNION ALL
SELECT 'maintenance', maintenance_id, COALESCE(asset_name_snap, ''), status, archived_at
FROM public.maintenance
WHERE COALESCE(asset_name_snap, '') ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
UNION ALL
SELECT 'audits', audit_id, COALESCE(asset_name_snap, ''), status, archived_at
FROM public.audits
WHERE COALESCE(asset_name_snap, '') ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
ORDER BY table_name, business_id;

BEGIN;

-- ============================================================================
-- SECTION 1 — OPT-IN CLEANUP OF THROWAWAY TEST ROWS (COMMENTED OUT BY DEFAULT)
-- Review Section 0B output carefully. Only uncomment the specific block(s)
-- you want after confirming ZERO real school records match the pattern.
-- Dependency order: audits -> maintenance -> assets -> inventory -> procurement.
-- ============================================================================

/*
-- OPT-IN 1A: Prefer soft-archiving flagged throwaway rows (reversible)
UPDATE public.procurement
SET archived_at = now(),
    archived_by = 'defense_cleanup',
    archive_reason = 'Archived throwaway test record prior to Jan 4 defense.',
    updated_at = now()
WHERE archived_at IS NULL
  AND status IN ('Pending', 'Rejected')
  AND delivered_quantity = 0
  AND (
      item_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
      OR COALESCE(remarks, '') ~* '(dummy|phase\s*5|smoke\s*test|throwaway)'
  );
*/

/*
-- OPT-IN 1B: Hard-DELETE confirmed throwaway test rows (IRREVERSIBLE — review 0B first!)
DELETE FROM public.audits
WHERE COALESCE(asset_name_snap, '') ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)';

DELETE FROM public.maintenance
WHERE COALESCE(asset_name_snap, '') ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)';

DELETE FROM public.assets a
WHERE a.status <> 'Sold'
  AND NOT EXISTS (SELECT 1 FROM public.asset_dispositions d WHERE d.asset_id = a.id)
  AND NOT EXISTS (SELECT 1 FROM public.maintenance m WHERE m.asset_id = a.id)
  AND NOT EXISTS (SELECT 1 FROM public.audits au WHERE au.asset_id = a.id)
  AND (
      a.asset_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
      OR COALESCE(a.remarks, '') ~* '(dummy|phase\s*5|smoke\s*test|throwaway)'
  );

DELETE FROM public.inventory i
WHERE NOT EXISTS (SELECT 1 FROM public.assets a WHERE a.inventory_id = i.id)
  AND i.asset_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)';

DELETE FROM public.procurement
WHERE delivered_quantity = 0
  AND status IN ('Pending', 'Rejected')
  AND (
      item_name ~* '(dummy|phase\s*5|smoke\s*test|test\s*(item|asset|proc|record|entry)|^test\b|\btest$|asdf|xxx)'
      OR COALESCE(remarks, '') ~* '(dummy|phase\s*5|smoke\s*test|throwaway)'
  );
*/

-- ============================================================================
-- SECTION 2 — IDEMPOTENT DEFENSE DEMO SEED (St. Agnes Academy of Caloocan)
-- No hardcoded serial PKs; safe to re-run alongside existing records.
-- ============================================================================

-- 2A. HR Directory Cache (matches EMP-1001..EMP-1005 custodian presets exactly)
INSERT INTO public.employees_cache (
    hr_employee_id, full_name, department, employment_status, last_synced_at
) VALUES
    ('EMP-1001', 'Ms. Yuna Reyes', 'ICT Office', 'Active', now()),
    ('EMP-1002', 'Mr. Marco Santos', 'Science Laboratory', 'Active', now()),
    ('EMP-1003', 'Ms. Clara Mendoza', 'Registrar', 'Active', now()),
    ('EMP-1004', 'Mr. David Villanueva', 'Library', 'Active', now()),
    ('EMP-1005', 'Ms. Elena Cruz', 'Accounting', 'Active', now())
ON CONFLICT (hr_employee_id) DO NOTHING;

-- 2B. Category Useful Life Policy & GL Account Codes
INSERT INTO public.asset_category_useful_life (
    category, useful_life_months, remarks, updated_by, gl_account_code
)
SELECT v.category, v.useful_life_months, v.remarks, v.updated_by, v.gl_account_code
FROM (VALUES
    ('Computer', 60, 'Standard 5-year institutional useful life for computer units', 'admin', 'GL-1640-ICT'),
    ('ICT Equipment', 60, 'Standard 5-year institutional useful life for ICT equipment', 'admin', 'GL-1641-ICT'),
    ('Furniture', 120, 'Standard 10-year institutional useful life for school furniture', 'admin', 'GL-1620-FRN'),
    ('Office Equipment', 60, 'Standard 5-year institutional useful life for office equipment', 'admin', 'GL-1630-OFC'),
    ('Laboratory Equipment', 60, 'Standard 5-year institutional useful life for laboratory equipment', 'admin', 'GL-1650-LAB'),
    ('Electronics', 60, 'Standard 5-year institutional useful life for electronics', 'admin', 'GL-1645-ELC')
) AS v(category, useful_life_months, remarks, updated_by, gl_account_code)
WHERE NOT EXISTS (
    SELECT 1
    FROM public.asset_category_useful_life existing
    WHERE lower(existing.category) = lower(v.category)
);

-- Safely populate gl_account_code only where currently NULL
UPDATE public.asset_category_useful_life c
SET gl_account_code = v.gl_account_code,
    updated_at = now()
FROM (VALUES
    ('Computer', 'GL-1640-ICT'),
    ('ICT Equipment', 'GL-1641-ICT'),
    ('Furniture', 'GL-1620-FRN'),
    ('Office Equipment', 'GL-1630-OFC'),
    ('Laboratory Equipment', 'GL-1650-LAB'),
    ('Electronics', 'GL-1645-ELC')
) AS v(category, gl_account_code)
WHERE lower(c.category) = lower(v.category)
  AND (c.gl_account_code IS NULL OR trim(c.gl_account_code) = '');

-- 2C. Procurement Requests (Pending, Approved, Delivered with Finance prep fields)
INSERT INTO public.procurement (
    procurement_id, item_name, category, brand, model, specifications, unit, purpose,
    quantity, supplier, requested_by, requested_by_employee_id, request_date, status,
    approved_by, approval_date, delivery_date, remarks, delivered_quantity,
    estimated_unit_cost, total_estimated_cost, actual_unit_cost,
    po_number, invoice_or_number, budget_code, payment_status
) VALUES
(
    'PRC-000001', 'Lenovo Ideapad', 'Computer', 'Lenovo', 'IdeaPad Slim 3 15IAH8',
    'Intel Core i5-12450H, 16GB LPDDR5 RAM, 512GB NVMe SSD, 15.6" FHD IPS, Wi-Fi 6, Windows 11 Pro Education',
    'Unit', 'ICT Office and faculty instructional workstation upgrade at St. Agnes Academy of Caloocan.',
    3, 'VillMan Computers', 'Ms. Yuna Reyes', 'EMP-1001', '2026-09-10', 'Delivered',
    'Institutional School Director', '2026-09-12', '2026-09-18',
    'Delivered complete with official warranty certificates and power adapters.', 3,
    39000.00, 117000.00, 38500.00,
    'PO-SAAC-2026-091', 'SI-VM-2026-4410', 'CAPEX-ICT-2026', 'Paid'
),
(
    'PRC-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
    '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
    'Unit', 'Multimedia projection units for Junior and Senior High School classrooms.',
    5, 'Octagon Computer Superstore', 'Ms. Yuna Reyes', 'EMP-1001', '2026-10-05', 'Delivered',
    'Institutional School Director', '2026-10-08', '2026-10-14',
    'Inspected and received in Property Inventory.', 5,
    30000.00, 150000.00, 29500.00,
    'PO-SAAC-2026-104', 'OR-OCT-2026-7821', 'CAPEX-ICT-2026', 'Paid'
),
(
    'PRC-000003', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Olympus', 'CX23 LED Educational',
    'Binocular Siedentopf Head, 4x/10x/40x/100x Plan Achromat Objectives, Built-in LED Illumination',
    'Unit', 'Additional compound microscopes for Senior High STEM Biology laboratory classes.',
    4, 'Belomed Medical & Lab Supply', 'Mr. Marco Santos', 'EMP-1002', '2026-11-18', 'Approved',
    'Institutional School Director', '2026-11-21', NULL,
    'Purchase order issued to supplier; awaiting scheduled delivery in January.', 0,
    46000.00, 184000.00, NULL,
    'PO-SAAC-2026-118', NULL, 'CAPEX-LAB-2026', 'PO Issued'
),
(
    'PRC-000004', 'APC Smart-UPS 1500VA LCD Uninterruptible Power Supply', 'ICT Equipment', 'APC by Schneider Electric', 'SMT1500IC',
    '1500VA / 1000W Pure Sine Wave Tower UPS, SmartConnect Port, LCD Status Display, 8 IEC Outlets',
    'Unit', 'Battery backup and surge protection for Computer Laboratory 1 servers and network switches.',
    4, 'Silicon Valley Computer Group', 'Ms. Yuna Reyes', 'EMP-1001', '2026-12-12', 'Pending',
    NULL, NULL, NULL,
    'Submitted for Property Custodian verification and School Director approval.', 0,
    24500.00, 98000.00, NULL,
    NULL, NULL, 'CAPEX-ICT-2026', 'Pending Approval'
),
(
    'PRC-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', 'Brother', 'DCP-L2550DW',
    '36 ppm Laser Print/Copy/Scan, Auto Duplex, 50-sheet ADF, Gigabit Ethernet & Dual-Band Wi-Fi',
    'Unit', 'Replacement multifunction printer for Registrar student records processing.',
    2, 'Office Warehouse Inc.', 'Ms. Clara Mendoza', 'EMP-1003', '2026-12-20', 'Pending',
    NULL, NULL, NULL,
    'Awaiting Finance budget confirmation for Q1 2027 release.', 0,
    17200.00, 34400.00, NULL,
    NULL, NULL, 'OPEX-REG-2027', 'Pending Approval'
)
ON CONFLICT (procurement_id) DO NOTHING;

-- Backfill Finance prep columns on existing demo PRC-* rows only where NULL
UPDATE public.procurement p
SET
    estimated_unit_cost = COALESCE(p.estimated_unit_cost, v.estimated_unit_cost),
    total_estimated_cost = COALESCE(p.total_estimated_cost, v.total_estimated_cost),
    actual_unit_cost = COALESCE(p.actual_unit_cost, v.actual_unit_cost),
    po_number = COALESCE(p.po_number, v.po_number),
    invoice_or_number = COALESCE(p.invoice_or_number, v.invoice_or_number),
    budget_code = COALESCE(p.budget_code, v.budget_code),
    payment_status = COALESCE(p.payment_status, v.payment_status),
    requested_by_employee_id = COALESCE(p.requested_by_employee_id, v.requested_by_employee_id)
FROM (VALUES
    ('PRC-000001', 39000.00::numeric(12,2), 117000.00::numeric(12,2), 38500.00::numeric(12,2), 'PO-SAAC-2026-091', 'SI-VM-2026-4410', 'CAPEX-ICT-2026', 'Paid', 'EMP-1001'),
    ('PRC-000002', 30000.00::numeric(12,2), 150000.00::numeric(12,2), 29500.00::numeric(12,2), 'PO-SAAC-2026-104', 'OR-OCT-2026-7821', 'CAPEX-ICT-2026', 'Paid', 'EMP-1001'),
    ('PRC-000003', 46000.00::numeric(12,2), 184000.00::numeric(12,2), NULL::numeric(12,2), 'PO-SAAC-2026-118', NULL, 'CAPEX-LAB-2026', 'PO Issued', 'EMP-1002'),
    ('PRC-000004', 24500.00::numeric(12,2), 98000.00::numeric(12,2), NULL::numeric(12,2), NULL, NULL, 'CAPEX-ICT-2026', 'Pending Approval', 'EMP-1001'),
    ('PRC-000005', 17200.00::numeric(12,2), 34400.00::numeric(12,2), NULL::numeric(12,2), NULL, NULL, 'OPEX-REG-2027', 'Pending Approval', 'EMP-1003')
) AS v(procurement_id, estimated_unit_cost, total_estimated_cost, actual_unit_cost, po_number, invoice_or_number, budget_code, payment_status, requested_by_employee_id)
WHERE p.procurement_id = v.procurement_id
  AND (
      p.estimated_unit_cost IS NULL
      OR p.budget_code IS NULL
      OR p.payment_status IS NULL
      OR p.requested_by_employee_id IS NULL
  );

-- 2D. Inventory Stock (healthy stock + 2 low-stock items at qty 1-2 for Dashboard alerts)
INSERT INTO public.inventory (
    inventory_id, asset_name, category, brand, model, specifications, unit, quantity, condition, procurement_id
)
SELECT
    v.inventory_id, v.asset_name, v.category, v.brand, v.model, v.specifications, v.unit, v.quantity, v.condition,
    (SELECT pr.id FROM public.procurement pr WHERE pr.procurement_id = v.proc_biz_id LIMIT 1)
FROM (VALUES
    ('INV-000001', 'Lenovo Ideapad', 'Computer', 'Lenovo', 'IdeaPad Slim 3 15IAH8',
     'Intel Core i5-12450H, 16GB LPDDR5 RAM, 512GB NVMe SSD, 15.6" FHD IPS Display, Windows 11 Pro Education',
     'Unit', 2, 'Good', 'PRC-000001'),
    ('INV-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
     '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
     'Unit', 6, 'Good', 'PRC-000002'),
    ('INV-000003', 'Steelcase Ergonomic Faculty Desk', 'Furniture', 'Steelcase', 'Series-5 Institutional Teacher Desk',
     '140cm x 70cm x 75cm High-Pressure Laminate Top, Powder-Coated Steel Frame, 3-Drawer Lockable Pedestal',
     'Set', 8, 'Good', NULL),
    ('INV-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Olympus', 'CX23 LED Educational',
     'Binocular Siedentopf Head, 4x/10x/40x/100x Plan Achromat Objectives, Built-in LED Illumination',
     'Unit', 3, 'Good', NULL),
    ('INV-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', 'Brother', 'DCP-L2550DW',
     '36 ppm Laser Print/Copy/Scan, Auto Duplex, 50-sheet ADF, Gigabit Ethernet & Dual-Band Wi-Fi',
     'Unit', 1, 'Good', NULL),
    ('INV-000006', 'Dell OptiPlex Desktop Workstation', 'Computer', 'Dell', 'OptiPlex 7090 Tower',
     'Intel Core i7-11700, 16GB DDR4 RAM, 512GB NVMe SSD + 1TB HDD, Dell 24" P2422H IPS Monitor',
     'Set', 7, 'Good', NULL)
) AS v(inventory_id, asset_name, category, brand, model, specifications, unit, quantity, condition, proc_biz_id)
WHERE NOT EXISTS (
    SELECT 1 FROM public.inventory existing WHERE existing.inventory_id = v.inventory_id
)
AND NOT EXISTS (
    SELECT 1 FROM public.inventory existing
    WHERE existing.archived_at IS NULL
      AND lower(existing.asset_name) = lower(v.asset_name)
      AND lower(existing.category) = lower(v.category)
);

-- 2E. Registered Assets (Available, Assigned, Under Maintenance, Lost, and 1 Sold)
--     Includes salvage_value, in_service_date, and unique serial_number.
INSERT INTO public.assets (
    asset_id, asset_name, category, brand, model, specifications, serial_number,
    acquisition_date, in_service_date, purchase_cost, salvage_value, supplier, location, remarks,
    inventory_id, procurement_id, status, custodian, employee_id, department, date_assigned
)
SELECT
    v.asset_id, v.asset_name, v.category, v.brand, v.model, v.specifications, v.serial_number,
    v.acquisition_date, v.in_service_date, v.purchase_cost, v.salvage_value, v.supplier, v.location, v.remarks,
    COALESCE(
        (SELECT i.id FROM public.inventory i WHERE i.inventory_id = v.inv_biz_id LIMIT 1),
        (SELECT i.id FROM public.inventory i WHERE i.archived_at IS NULL ORDER BY i.id ASC LIMIT 1)
    ),
    (SELECT pr.id FROM public.procurement pr WHERE pr.procurement_id = v.proc_biz_id LIMIT 1),
    v.status, v.custodian, v.employee_id, v.department, v.date_assigned
FROM (VALUES
    ('AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', 'Dell', 'OptiPlex 7090 Tower',
     'Intel Core i7-11700, 16GB DDR4 RAM, 512GB NVMe SSD + 1TB HDD, Dell 24" P2422H IPS Monitor',
     'SN-DELL-7090-001', DATE '2021-05-15', DATE '2021-06-01', 52000.00::numeric(12,2), 5200.00::numeric(12,2),
     'Silicon Valley Computer Group', 'Computer Laboratory 1',
     'Primary instructor workstation in Computer Lab 1; reached 5-year useful life.',
     'INV-000006', NULL, 'Under Maintenance', 'Mr. David Villanueva', 'EMP-1004', 'Library', DATE '2021-06-01'),
    ('AST-000002', 'Lenovo Ideapad', 'Computer', 'Lenovo', 'IdeaPad Slim 3 15IAH8',
     'Intel Core i5-12450H, 16GB LPDDR5 RAM, 512GB NVMe SSD, 15.6" FHD IPS Display, Windows 11 Pro Education',
     'SN-LNV-82XB-002', DATE '2025-11-01', DATE '2025-11-05', 38500.00::numeric(12,2), 3850.00::numeric(12,2),
     'VillMan Computers', 'ICT Office',
     'Assigned for ICT Office administrative and property management operations.',
     'INV-000001', 'PRC-000001', 'Assigned', 'Ms. Yuna Reyes', 'EMP-1001', 'ICT Office', DATE '2025-11-05'),
    ('AST-000003', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
     '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
     'SN-EPS-X51-003', DATE '2022-08-10', DATE '2022-08-15', 29500.00::numeric(12,2), 2950.00::numeric(12,2),
     'Octagon Computer Superstore', 'Audio-Visual Room (AVR)',
     'Ceiling-mounted AVR projector; exceeds 80% useful life threshold.',
     'INV-000002', 'PRC-000002', 'Assigned', 'Mr. Marco Santos', 'EMP-1002', 'Science Laboratory', DATE '2022-08-15'),
    ('AST-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Olympus', 'CX23 LED Educational',
     'Binocular Siedentopf Head, 4x/10x/40x/100x Plan Achromat Objectives, Built-in LED Illumination',
     'SN-OLY-CX23-004', DATE '2023-06-20', DATE '2023-07-01', 45000.00::numeric(12,2), 4500.00::numeric(12,2),
     'Belomed Medical & Lab Supply', 'Science Laboratory 2',
     'Reported missing during physical inventory count; under accountability review.',
     'INV-000004', NULL, 'Lost', 'Ms. Clara Mendoza', 'EMP-1003', 'Registrar', DATE '2023-07-01'),
    ('AST-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', 'Brother', 'DCP-L2550DW',
     '36 ppm Laser Print/Copy/Scan, Auto Duplex, 50-sheet ADF, Gigabit Ethernet & Dual-Band Wi-Fi',
     'SN-BRO-2550-005', DATE '2024-01-15', DATE '2024-01-20', 16800.00::numeric(12,2), 1680.00::numeric(12,2),
     'Office Warehouse Inc.', 'Accounting Office',
     'Scheduled for monthly preventive drum and roller servicing.',
     'INV-000005', NULL, 'Under Maintenance', 'Ms. Elena Cruz', 'EMP-1005', 'Accounting', DATE '2024-01-20'),
    ('AST-000006', 'Steelcase Ergonomic Faculty Desk', 'Furniture', 'Steelcase', 'Series-5 Institutional Teacher Desk',
     '140cm x 70cm x 75cm High-Pressure Laminate Top, Powder-Coated Steel Frame, 3-Drawer Pedestal',
     'SN-STC-DSK-006', DATE '2024-06-01', DATE '2024-06-10', 18500.00::numeric(12,2), 1850.00::numeric(12,2),
     'Contract Furniture Phils.', 'Faculty Room A',
     'Unassigned reserve faculty desk ready for custody assignment.',
     'INV-000003', NULL, 'Available', NULL, NULL, NULL, NULL),
    ('AST-000007', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
     '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
     'SN-EPS-X51-007', DATE '2025-05-10', DATE '2025-05-15', 29500.00::numeric(12,2), 2950.00::numeric(12,2),
     'Octagon Computer Superstore', 'Grade 10 — St. Cecilia Classroom',
     'Available classroom projector ready for custodian assignment.',
     'INV-000002', 'PRC-000002', 'Available', NULL, NULL, NULL, NULL),
    ('AST-000008', 'Dell OptiPlex Desktop Workstation (Retired Unit)', 'Computer', 'Dell', 'OptiPlex 7060 SFF',
     'Intel Core i5-8500, 8GB DDR4 RAM, 256GB SSD (Retired after 6 years of service)',
     'SN-DELL-7060-RET-008', DATE '2019-06-01', DATE '2019-06-15', 44000.00::numeric(12,2), 4400.00::numeric(12,2),
     'Silicon Valley Computer Group', 'Disposed / Public Bidding',
     'Terminally disposed via Board-approved public bidding (OR-SAAC-2026-8812).',
     'INV-000006', NULL, 'Sold', NULL, NULL, NULL, NULL)
) AS v(
    asset_id, asset_name, category, brand, model, specifications, serial_number,
    acquisition_date, in_service_date, purchase_cost, salvage_value, supplier, location, remarks,
    inv_biz_id, proc_biz_id, status, custodian, employee_id, department, date_assigned
)
WHERE NOT EXISTS (
    SELECT 1 FROM public.assets existing WHERE existing.asset_id = v.asset_id
)
AND NOT EXISTS (
    SELECT 1 FROM public.assets existing
    WHERE existing.archived_at IS NULL
      AND existing.serial_number IS NOT NULL
      AND lower(trim(existing.serial_number)) = lower(trim(v.serial_number))
);

-- Backfill salvage_value / in_service_date / procurement_id on existing non-Sold assets only
-- (never updates Sold assets so assets_sold_terminal_guard is never triggered)
UPDATE public.assets a
SET
    salvage_value = CASE WHEN a.salvage_value = 0.00 THEN v.salvage_value ELSE a.salvage_value END,
    in_service_date = COALESCE(a.in_service_date, v.in_service_date),
    procurement_id = COALESCE(a.procurement_id, (SELECT pr.id FROM public.procurement pr WHERE pr.procurement_id = v.proc_biz_id LIMIT 1))
FROM (VALUES
    ('AST-000001', 5200.00::numeric(12,2), DATE '2021-06-01', NULL),
    ('AST-000002', 3850.00::numeric(12,2), DATE '2025-11-05', 'PRC-000001'),
    ('AST-000003', 2950.00::numeric(12,2), DATE '2022-08-15', 'PRC-000002'),
    ('AST-000004', 4500.00::numeric(12,2), DATE '2023-07-01', NULL),
    ('AST-000005', 1680.00::numeric(12,2), DATE '2024-01-20', NULL),
    ('AST-000006', 1850.00::numeric(12,2), DATE '2024-06-10', NULL),
    ('AST-000007', 2950.00::numeric(12,2), DATE '2025-05-15', 'PRC-000002')
) AS v(asset_id, salvage_value, in_service_date, proc_biz_id)
WHERE a.asset_id = v.asset_id
  AND a.status <> 'Sold'
  AND (a.salvage_value = 0.00 OR a.in_service_date IS NULL OR a.procurement_id IS NULL);

-- 2F. Completed Sold Disposition Read-Back Record (DSP-000001 for AST-000008)
INSERT INTO public.asset_dispositions (
    disposition_id, asset_id, requested_by, requested_at, reason, proposed_method, request_remarks,
    asset_age_months_snapshot, useful_life_months_snapshot, lifecycle_snapshot,
    latest_audit_id_snapshot, latest_audit_result_snapshot, latest_audit_date_snapshot,
    status, institutional_approval_reference, institutional_approver_name,
    institutional_approver_position, institutional_approval_date, approval_remarks,
    approval_recorded_by, approval_recorded_at, completed_by, completed_at,
    completion_reference, completion_remarks, status_note, status_changed_by, status_changed_at,
    appraised_value, sale_proceeds, buyer_name, official_receipt_no, gain_loss_on_disposal
)
SELECT
    'DSP-000001',
    a.id,
    'custodian',
    TIMESTAMPTZ '2026-11-10 10:00:00+08',
    'Beyond economic repair after 6+ years of continuous laboratory use; replaced under FY2026 ICT refresh.',
    'Bidding',
    'Verified fully depreciated prior to Board of Trustees endorsement.',
    89,
    60,
    'Retirement Review',
    'AUD-000001',
    'Verified',
    DATE '2026-10-15',
    'Sold',
    'BOT-RES-2026-412',
    'Sr. Maria Teresa Gomez, OP',
    'Chairperson, St. Agnes Academy Board of Trustees',
    DATE '2026-11-18',
    'Approved for public bidding per institutional property disposition guidelines.',
    'custodian',
    TIMESTAMPTZ '2026-11-18 14:30:00+08',
    'custodian',
    TIMESTAMPTZ '2026-12-05 15:00:00+08',
    'OR-SAAC-2026-8812',
    'Awarded to highest qualifying bidder; proceeds remitted to Accounting Office.',
    'Sale completed and Asset permanently locked as Sold.',
    'custodian',
    TIMESTAMPTZ '2026-12-05 15:00:00+08',
    4400.00,
    5200.00,
    'Metro Tech Surplus Trading Inc.',
    'OR-SAAC-2026-8812',
    800.00
FROM public.assets a
WHERE a.asset_id = 'AST-000008'
  AND NOT EXISTS (
      SELECT 1 FROM public.asset_dispositions d WHERE d.disposition_id = 'DSP-000001'
  );

-- 2G. Maintenance Records (Preventive Quarterly/Monthly & Corrective with cost fields)
INSERT INTO public.maintenance (
    maintenance_id, asset_id, asset_name_snap, category_snap, custodian_snap,
    maintenance_type, frequency, scheduled_date, next_due_date, assigned_technician,
    maintenance_checklist, repair_cost, parts_cost, vendor_invoice_no, status
)
SELECT
    v.maintenance_id, a.id, a.asset_name, a.category, a.custodian,
    v.maintenance_type, v.frequency, v.scheduled_date, v.next_due_date, v.assigned_technician,
    v.maintenance_checklist, v.repair_cost, v.parts_cost, v.vendor_invoice_no, v.status
FROM (VALUES
    ('MNT-000001', 'AST-000002', 'Preventive', 'Quarterly', DATE '2026-10-15', DATE '2027-01-15',
     'ICT Maintenance Technician',
     E'1. Internal dust cleaning & thermal fan inspection\n2. Power supply & cable safety check\n3. OS / firmware update & antivirus scan\n4. Display, keyboard, and port diagnostics',
     0.00::numeric(12,2), 0.00::numeric(12,2), NULL, 'Completed'),
    ('MNT-000002', 'AST-000001', 'Corrective', 'One-Time', DATE '2026-11-20', NULL,
     'Hardware Service Specialist',
     E'1. Fault isolation & hardware diagnostics\n2. Defective CMOS battery & thermal paste replacement\n3. Post-repair burn-in verification',
     1200.00::numeric(12,2), 650.00::numeric(12,2), 'INV-SVC-2026-309', 'Completed'),
    ('MNT-000003', 'AST-000001', 'Corrective', 'One-Time', DATE '2026-12-22', NULL,
     'Hardware Service Specialist',
     E'1. Power supply unit (PSU) voltage drop isolation\n2. Replacement of 500W ATX power module\n3. System stability & disk integrity test',
     1500.00::numeric(12,2), 2450.00::numeric(12,2), 'INV-SVC-2026-412', 'In Progress'),
    ('MNT-000004', 'AST-000005', 'Preventive', 'Monthly', DATE '2026-12-28', DATE '2027-01-28',
     'Office Equipment Service Engineer',
     E'1. Drum unit & corona wire preventive cleaning\n2. Paper feed roller inspection & calibration\n3. Network print/scan test & firmware check',
     800.00::numeric(12,2), 0.00::numeric(12,2), NULL, 'Scheduled')
) AS v(
    maintenance_id, asset_biz_id, maintenance_type, frequency, scheduled_date, next_due_date,
    assigned_technician, maintenance_checklist, repair_cost, parts_cost, vendor_invoice_no, status
)
JOIN public.assets a ON a.asset_id = v.asset_biz_id
WHERE NOT EXISTS (
    SELECT 1 FROM public.maintenance m WHERE m.maintenance_id = v.maintenance_id
);

-- 2H. Specific Audit Records (Verified, Damaged, For Investigation, Missing)
INSERT INTO public.audits (
    audit_id, asset_id, asset_name_snap, category_snap, custodian_snap,
    audited_location, tag_verified, physical_condition, custodian_verified, specific_findings,
    auditor, audit_date, result, remarks, status
)
SELECT
    v.audit_id, a.id, a.asset_name, a.category, a.custodian,
    v.audited_location, v.tag_verified, v.physical_condition, v.custodian_verified, v.specific_findings,
    v.auditor, v.audit_date, v.result, v.remarks, v.status
FROM (VALUES
    ('AUD-000001', 'AST-000002', 'ICT Office', 'Verified Intact', 'Good / Operational', 'Custodian Confirmed',
     'Physical asset tag AST-000002 barcode verified intact; serial SN-LNV-82XB-002 matches registry; unit operational.',
     'Marebel C. Aganan', DATE '2026-12-08', 'Verified',
     'Routine December ICT property verification passed without discrepancies.', 'Completed'),
    ('AUD-000002', 'AST-000001', 'Computer Laboratory 1', 'Readable / Minor Wear', 'Damaged / Needs Repair', 'Custodian Confirmed',
     'Intermittent POST failure traced to aging PSU; barcode tag readable; routed to ICT repair bench.',
     'Marebel C. Aganan', DATE '2026-12-18', 'Damaged',
     'Recommended for corrective PSU repair and lifecycle retirement evaluation.', 'Completed'),
    ('AUD-000003', 'AST-000003', 'Room 304 (Relocated from AVR)', 'Faded / Needs Re-tagging', 'Fair / Minor Wear', 'Custodian Mismatch / Unauthorized Transfer',
     'Projector registered to AVR located in Room 304; thermal filter cleaning and re-tagging recommended.',
     'Marebel C. Aganan', DATE '2026-12-21', 'For Investigation',
     'Custodian notified to submit official location transfer slip.', 'Completed'),
    ('AUD-000004', 'AST-000004', 'Science Laboratory 2', 'Missing Tag', 'Cannot Locate', 'Pending Verification',
     'Unit could not be located in Cabinet B during physical count; incident report issued.',
     'Marebel C. Aganan', DATE '2026-12-26', 'Missing',
     'Escalated to Property Custodian and School Director for formal loss investigation.', 'Completed')
) AS v(
    audit_id, asset_biz_id, audited_location, tag_verified, physical_condition, custodian_verified,
    specific_findings, auditor, audit_date, result, remarks, status
)
JOIN public.assets a ON a.asset_id = v.asset_biz_id
WHERE NOT EXISTS (
    SELECT 1 FROM public.audits au WHERE au.audit_id = v.audit_id
);

-- 2I. Dated Property Events (strictly <= 2026-12-29 across all 5 modules)
INSERT INTO public.property_events (
    module, event_type, business_id, related_business_id, record_name_snap, category_snap,
    event_date, quantity_delta, from_status, to_status, outcome, performed_by, description
)
SELECT
    v.module, v.event_type, v.business_id, v.related_business_id, v.record_name_snap, v.category_snap,
    v.event_date, v.quantity_delta, v.from_status, v.to_status, v.outcome, v.performed_by, v.description
FROM (VALUES
    ('Procurement', 'Requested', 'PRC-000001', NULL, 'Lenovo Ideapad', 'Computer', DATE '2026-09-10', NULL::integer, NULL, 'Pending', NULL, 'custodian', 'Procurement request submitted for 3 Lenovo Ideapad units (₱117,000.00 est.).'),
    ('Procurement', 'Delivered', 'PRC-000001', 'INV-000001', 'Lenovo Ideapad', 'Computer', DATE '2026-09-18', 3, 'Approved', 'Delivered', 'Delivered', 'custodian', 'Delivered 3 units under PO-SAAC-2026-091.'),
    ('Inventory', 'Stock Increased', 'INV-000001', 'PRC-000001', 'Lenovo Ideapad', 'Computer', DATE '2026-09-18', 3, NULL, NULL, NULL, 'custodian', 'Procurement delivery recorded in inventory.'),
    ('Procurement', 'Delivered', 'PRC-000002', 'INV-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', DATE '2026-10-14', 5, 'Approved', 'Delivered', 'Delivered', 'custodian', 'Delivered 5 units under PO-SAAC-2026-104.'),
    ('Inventory', 'Stock Increased', 'INV-000002', 'PRC-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', DATE '2026-10-14', 5, NULL, NULL, NULL, 'custodian', 'Procurement delivery recorded in inventory.'),
    ('Asset Registry', 'Disposition Requested', 'DSP-000001', 'AST-000008', 'Dell OptiPlex Desktop Workstation (Retired Unit)', 'Computer', DATE '2026-11-10', NULL, NULL, 'Pending Institutional Approval', 'Bidding', 'custodian', 'End-of-life bidding review initiated.'),
    ('Asset Registry', 'Approved for Sale/Bidding', 'DSP-000001', 'AST-000008', 'Dell OptiPlex Desktop Workstation (Retired Unit)', 'Computer', DATE '2026-11-18', NULL, 'Pending Institutional Approval', 'Approved for Sale/Bidding', 'Bidding', 'custodian', 'External approval recorded (BOT-RES-2026-412).'),
    ('Procurement', 'Approved', 'PRC-000003', NULL, 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', DATE '2026-11-21', NULL, 'Pending', 'Approved', NULL, 'admin', 'Approved with PO-SAAC-2026-118.'),
    ('Asset Registry', 'Asset Sold', 'DSP-000001', 'AST-000008', 'Dell OptiPlex Desktop Workstation (Retired Unit)', 'Computer', DATE '2026-12-05', NULL, 'Approved for Sale/Bidding', 'Sold', 'Sold', 'custodian', 'Sale completed for ₱5,200.00 (OR-SAAC-2026-8812). Inventory unchanged.'),
    ('Audit', 'Completed', 'AUD-000001', 'AST-000002', 'Lenovo Ideapad', 'Computer', DATE '2026-12-08', NULL, 'Ongoing', 'Completed', 'Verified', 'custodian', 'Location: ICT Office | Tag: Verified Intact | Condition: Good / Operational'),
    ('Procurement', 'Requested', 'PRC-000004', NULL, 'APC Smart-UPS 1500VA LCD Uninterruptible Power Supply', 'ICT Equipment', DATE '2026-12-12', NULL, NULL, 'Pending', NULL, 'custodian', 'Requested 4 Smart-UPS units for Computer Lab 1 (₱98,000.00 est.).'),
    ('Asset Registry', 'Transferred', 'AST-000003', 'EMP-1002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', DATE '2026-12-15', NULL, 'Assigned', 'Assigned', NULL, 'custodian', 'Transferred to Mr. Marco Santos (Science Laboratory) at Audio-Visual Room (AVR).'),
    ('Audit', 'Completed', 'AUD-000002', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', DATE '2026-12-18', NULL, 'Ongoing', 'Completed', 'Damaged', 'custodian', 'Location: Computer Laboratory 1 | Tag: Readable / Minor Wear | Condition: Damaged / Needs Repair'),
    ('Procurement', 'Requested', 'PRC-000005', NULL, 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', DATE '2026-12-20', NULL, NULL, 'Pending', NULL, 'custodian', 'Requested 2 printers for Registrar Office (₱34,400.00 est.).'),
    ('Audit', 'Completed', 'AUD-000003', 'AST-000003', 'Epson PowerLite Classroom Projector', 'ICT Equipment', DATE '2026-12-21', NULL, 'Ongoing', 'Completed', 'For Investigation', 'custodian', 'Location: Room 304 (Relocated from AVR) | Tag: Faded / Needs Re-tagging'),
    ('Maintenance', 'Started', 'MNT-000003', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', DATE '2026-12-22', NULL, 'Scheduled', 'In Progress', 'Corrective', 'admin', 'PSU fault isolation and replacement in progress (₱3,950.00 est. parts/labor).'),
    ('Audit', 'Completed', 'AUD-000004', 'AST-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', DATE '2026-12-26', NULL, 'Ongoing', 'Completed', 'Missing', 'custodian', 'Location: Science Laboratory 2 | Tag: Missing Tag | Condition: Cannot Locate'),
    ('Maintenance', 'Scheduled', 'MNT-000004', 'AST-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', DATE '2026-12-28', NULL, NULL, 'Scheduled', 'Preventive', 'custodian', 'Preventive (Monthly) scheduled for 2026-12-28 | Next Preventive Due: 2027-01-28')
) AS v(
    module, event_type, business_id, related_business_id, record_name_snap, category_snap,
    event_date, quantity_delta, from_status, to_status, outcome, performed_by, description
)
WHERE NOT EXISTS (
    SELECT 1
    FROM public.property_events pe
    WHERE pe.module = v.module
      AND pe.event_type = v.event_type
      AND pe.business_id = v.business_id
      AND pe.event_date = v.event_date
);

-- ============================================================================
-- SECTION 3 — SAFE SEQUENCE SYNC & VERIFY (AFTER)
-- ============================================================================
DO $$
DECLARE
    v_seq text;
BEGIN
    -- Business-ID sequences (guarded with to_regclass so missing sequences never raise 42P01)
    IF to_regclass('public.inventory_id_seq') IS NOT NULL THEN
        PERFORM setval('public.inventory_id_seq', GREATEST(COALESCE((SELECT MAX(substring(inventory_id FROM '[0-9]+$')::bigint) FROM public.inventory), 0), 10), true);
    END IF;
    IF to_regclass('public.asset_id_seq') IS NOT NULL THEN
        PERFORM setval('public.asset_id_seq', GREATEST(COALESCE((SELECT MAX(substring(asset_id FROM '[0-9]+$')::bigint) FROM public.assets), 0), 10), true);
    END IF;
    IF to_regclass('public.procurement_id_seq') IS NOT NULL THEN
        PERFORM setval('public.procurement_id_seq', GREATEST(COALESCE((SELECT MAX(substring(procurement_id FROM '[0-9]+$')::bigint) FROM public.procurement), 0), 10), true);
    END IF;
    IF to_regclass('public.maintenance_id_seq') IS NOT NULL THEN
        PERFORM setval('public.maintenance_id_seq', GREATEST(COALESCE((SELECT MAX(substring(maintenance_id FROM '[0-9]+$')::bigint) FROM public.maintenance), 0), 10), true);
    END IF;
    IF to_regclass('public.audit_id_seq') IS NOT NULL THEN
        PERFORM setval('public.audit_id_seq', GREATEST(COALESCE((SELECT MAX(substring(audit_id FROM '[0-9]+$')::bigint) FROM public.audits), 0), 10), true);
    END IF;
    IF to_regclass('public.asset_disposition_business_id_seq') IS NOT NULL THEN
        PERFORM setval('public.asset_disposition_business_id_seq', GREATEST(COALESCE((SELECT MAX(substring(disposition_id FROM '[0-9]+$')::bigint) FROM public.asset_dispositions), 0), 1), true);
    END IF;

    -- Primary-key id sequences (resolved dynamically via pg_get_serial_sequence)
    v_seq := pg_get_serial_sequence('public.inventory', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.inventory), 0), 10), true);
    END IF;
    v_seq := pg_get_serial_sequence('public.assets', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.assets), 0), 10), true);
    END IF;
    v_seq := pg_get_serial_sequence('public.procurement', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.procurement), 0), 10), true);
    END IF;
    v_seq := pg_get_serial_sequence('public.maintenance', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.maintenance), 0), 10), true);
    END IF;
    v_seq := pg_get_serial_sequence('public.audits', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.audits), 0), 10), true);
    END IF;
    v_seq := pg_get_serial_sequence('public.asset_dispositions', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.asset_dispositions), 0), 1), true);
    END IF;
    v_seq := pg_get_serial_sequence('public.property_events', 'id');
    IF v_seq IS NOT NULL THEN
        PERFORM setval(v_seq, GREATEST(COALESCE((SELECT MAX(id) FROM public.property_events), 0), 1), true);
    END IF;
END $$;

-- VERIFY (AFTER): Active vs Archived counts across operational tables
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

COMMIT;
