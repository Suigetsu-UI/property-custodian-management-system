-- Smart AssetTrack PCMS
-- St. Agnes Academy of Caloocan — Comprehensive Prototype & Defense Demo Dataset (v3)

BEGIN;

-- Clear login throttle attempts
DELETE FROM public.login_attempts;

-- Ensure Category Useful Life policies exist for all institutional categories
DELETE FROM public.asset_category_useful_life;
INSERT INTO public.asset_category_useful_life (category, useful_life_months, remarks, updated_by)
VALUES
    ('Computer', 60, 'Standard 5-year institutional useful life for computer units', 'admin'),
    ('ICT Equipment', 60, 'Standard 5-year institutional useful life for ICT equipment', 'admin'),
    ('Furniture', 120, 'Standard 10-year institutional useful life for school furniture', 'admin'),
    ('Office Equipment', 60, 'Standard 5-year institutional useful life for office equipment', 'admin'),
    ('Laboratory Equipment', 60, 'Standard 5-year institutional useful life for laboratory equipment', 'admin'),
    ('Electronics', 60, 'Standard 5-year institutional useful life for electronics', 'admin');

-- Reset operational tables cleanly in dependency order
DELETE FROM public.property_events;
DELETE FROM public.asset_dispositions;
DELETE FROM public.audits;
DELETE FROM public.maintenance;
DELETE FROM public.assets;
DELETE FROM public.inventory;
DELETE FROM public.procurement;

-- 1. Inventory Records (6 items across categories)
INSERT INTO public.inventory (
    id, inventory_id, asset_name, category, brand, model, specifications, unit, quantity, condition, created_at, updated_at
) VALUES
(
    1, 'INV-000001', 'Lenovo Ideapad', 'Computer', 'Lenovo', 'IdeaPad Slim 3 15IAH8',
    'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD (1920x1080) IPS Display, Wi-Fi 6, Windows 11 Pro Education',
    'Unit', 2, 'Good', '2026-09-18 09:00:00+08', '2026-11-01 10:00:00+08'
),
(
    2, 'INV-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
    '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity, 12,000-Hour Eco Lamp Life',
    'Unit', 3, 'Good', '2026-10-14 10:30:00+08', '2026-11-01 10:00:00+08'
),
(
    3, 'INV-000003', 'Steelcase Ergonomic Faculty Desk', 'Furniture', 'Steelcase', 'Series-5 Institutional Teacher Desk',
    '140cm x 70cm x 75cm High-Pressure Laminate Top, Powder-Coated Steel Frame, 3-Drawer Central Lockable Pedestal',
    'Set', 6, 'Good', '2026-08-12 08:30:00+08', '2026-11-01 10:00:00+08'
),
(
    4, 'INV-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Olympus', 'CX23 LED Educational',
    'Binocular Siedentopf Head, 4x/10x/40x/100x Plan Achromat Objectives, Built-in LED Illumination, Anti-Fungus Optics',
    'Unit', 3, 'Good', '2026-07-20 11:15:00+08', '2026-11-01 10:00:00+08'
),
(
    5, 'INV-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', 'Brother', 'DCP-L2550DW',
    '36 ppm Laser Print/Copy/Scan, Automatic Duplex Printing, 50-Sheet ADF, Gigabit Ethernet & Dual-Band Wi-Fi',
    'Unit', 2, 'Good', '2026-08-25 14:00:00+08', '2026-11-01 10:00:00+08'
),
(
    6, 'INV-000006', 'Dell OptiPlex Desktop Workstation', 'Computer', 'Dell', 'OptiPlex 7090 Tower',
    'Intel Core i7-11700, 16GB DDR4 RAM, 512GB NVMe SSD + 1TB HDD, Dell 24" P2422H IPS Monitor, USB Keyboard & Mouse',
    'Set', 4, 'Good', '2026-06-10 09:00:00+08', '2026-11-01 10:00:00+08'
);

-- 2. Registered Assets (7 assets across statuses, ages, depreciation rates, and AI attention levels)
INSERT INTO public.assets (
    id, asset_id, asset_name, category, brand, model, specifications, serial_number,
    acquisition_date, purchase_cost, supplier, location, remarks, inventory_id,
    status, custodian, employee_id, department, date_assigned, created_at, updated_at
) VALUES
(
    1, 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', 'Dell', 'OptiPlex 7090 Tower',
    'Intel Core i7-11700, 16GB DDR4 RAM, 512GB NVMe SSD + 1TB HDD, Dell 24" P2422H IPS Monitor',
    'SN-DELL-7090-001', '2021-05-15', 52000.00, 'Silicon Valley Computer Group', 'Computer Laboratory 1',
    'Primary instructor workstation in Computer Lab 1; reached 5-year useful life.', 6,
    'Under Maintenance', 'Mr. Roberto Santos', 'EMP-1004', 'Senior High ICT Department', '2021-06-01',
    '2026-06-10 09:30:00+08', '2026-10-28 11:00:00+08'
),
(
    2, 'AST-000002', 'Lenovo Ideapad', 'Computer', 'Lenovo', 'IdeaPad Slim 3 15IAH8',
    'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD (1920x1080) IPS Display',
    'SN-LNV-82XB-002', '2025-11-01', 38500.00, 'VillMan Computers', 'ICT Office',
    'Assigned for ICT Office administrative and property management operations.', 1,
    'Assigned', 'Ms. Yuna Reyes', 'EMP-1001', 'ICT Office', '2025-11-05',
    '2026-09-18 10:00:00+08', '2026-10-15 15:00:00+08'
),
(
    3, 'AST-000003', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
    '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
    'SN-EPS-X51-003', '2022-08-10', 29500.00, 'Octagon Computer Superstore', 'Audio-Visual Room (AVR)',
    'Ceiling-mounted/portable AVR projector; exceeds 80% useful life threshold.', 2,
    'Assigned', 'Mr. Marco Villanueva', 'EMP-1002', 'Audio-Visual Services', '2022-08-15',
    '2026-07-12 09:00:00+08', '2026-10-30 16:00:00+08'
),
(
    4, 'AST-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Olympus', 'CX23 LED Educational',
    'Binocular Siedentopf Head, 4x/10x/40x/100x Plan Achromat Objectives, Built-in LED Illumination',
    'SN-OLY-CX23-004', '2023-06-20', 45000.00, 'Belomed Medical & Lab Supply', 'Science Laboratory 2',
    'Reported missing during November physical inventory count; under accountability review.', 4,
    'Lost', 'Ms. Elena Cruz', 'EMP-1003', 'Science Department', '2023-07-01',
    '2026-07-20 13:00:00+08', '2026-11-01 14:30:00+08'
),
(
    5, 'AST-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', 'Brother', 'DCP-L2550DW',
    '36 ppm Laser Print/Copy/Scan, Automatic Duplex Printing, 50-Sheet ADF, Gigabit Ethernet & Dual-Band Wi-Fi',
    'SN-BRO-2550-005', '2024-01-15', 16800.00, 'Office Warehouse Inc.', 'Registrar''s Office',
    'Scheduled for monthly preventive drum & roller servicing.', 5,
    'Under Maintenance', 'Ms. Patricia Gomez', 'EMP-1005', 'Registrar''s Office', '2024-01-20',
    '2026-08-25 15:00:00+08', '2026-11-01 09:00:00+08'
),
(
    6, 'AST-000006', 'Steelcase Ergonomic Faculty Desk', 'Furniture', 'Steelcase', 'Series-5 Institutional Teacher Desk',
    '140cm x 70cm x 75cm High-Pressure Laminate Top, Powder-Coated Steel Frame, 3-Drawer Pedestal',
    'SN-STC-DSK-006', '2024-06-01', 18500.00, 'Contract Furniture Phils.', 'Faculty Room A',
    'Unassigned reserve faculty desk in Faculty Room A.', 3,
    'Available', NULL, NULL, NULL, NULL,
    '2026-08-12 10:00:00+08', '2026-08-12 10:00:00+08'
),
(
    7, 'AST-000007', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
    '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
    'SN-EPS-X51-007', '2025-05-10', 29500.00, 'Octagon Computer Superstore', 'Grade 10 — St. Cecilia Classroom',
    'Available classroom projector ready for custodian assignment.', 2,
    'Available', NULL, NULL, NULL, NULL,
    '2026-10-14 11:00:00+08', '2026-10-14 11:00:00+08'
);

-- 3. Procurement Requests (4 requests across Delivered, Approved, Pending)
INSERT INTO public.procurement (
    id, procurement_id, item_name, category, brand, model, specifications, unit, purpose,
    quantity, supplier, requested_by, request_date, status, approved_by, approval_date,
    delivery_date, remarks, delivered_quantity, created_at, updated_at
) VALUES
(
    1, 'PRC-000001', 'Lenovo Ideapad', 'Computer', 'Lenovo', 'IdeaPad Slim 3 15IAH8',
    'Intel Core i5-12450H Processor, 16GB LPDDR5 RAM, 512GB NVMe M.2 SSD, 15.6" FHD IPS Display, Windows 11 Pro Education',
    'Unit', 'For ICT Office and faculty instructional workstation upgrade at St. Agnes Academy of Caloocan.',
    3, 'VillMan Computers', 'Marebel C. Aganan', '2026-09-10', 'Delivered',
    'Institutional School Director', '2026-09-12', '2026-09-18',
    'Delivered complete with official warranty certificates and power adapters.', 3,
    '2026-09-10 09:00:00+08', '2026-09-18 14:00:00+08'
),
(
    2, 'PRC-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Epson', 'EB-X51 3LCD XGA',
    '3,800 Lumens Color/White Brightness, XGA (1024x768) 3LCD Projection, HDMI/VGA Connectivity',
    'Unit', 'Multimedia projection units for Junior and Senior High School classrooms.',
    5, 'Octagon Computer Superstore', 'Marebel C. Aganan', '2026-10-05', 'Delivered',
    'Institutional School Director', '2026-10-08', '2026-10-14',
    'Inspected and received into Property Custodian stockroom.', 5,
    '2026-10-05 10:00:00+08', '2026-10-14 15:30:00+08'
),
(
    3, 'PRC-000003', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Olympus', 'CX23 LED Educational',
    'Binocular Siedentopf Head, 4x/10x/40x/100x Plan Achromat Objectives, Built-in LED Illumination',
    'Unit', 'Additional compound microscopes for Senior High STEM Biology laboratory classes.',
    4, 'Belomed Medical & Lab Supply', 'Ms. Elena Cruz', '2026-10-25', 'Approved',
    'Institutional School Director', '2026-10-28', NULL,
    'Purchase order issued to supplier; awaiting scheduled school delivery.', 0,
    '2026-10-25 11:00:00+08', '2026-10-28 16:00:00+08'
),
(
    4, 'PRC-000004', 'APC Smart-UPS 1500VA LCD Uninterruptible Power Supply', 'ICT Equipment', 'APC by Schneider Electric', 'SMT1500IC',
    '1500VA / 1000W Pure Sine Wave Tower UPS, SmartConnect Port, LCD Status Display, 8 IEC 320 C13 Outlets',
    'Unit', 'Battery backup and surge protection for Computer Laboratory 1 server and network switches.',
    4, 'Silicon Valley Computer Group', 'Mr. Roberto Santos', '2026-11-01', 'Pending',
    NULL, NULL, NULL,
    'Submitted for Property Custodian verification and School Director approval.', 0,
    '2026-11-01 09:30:00+08', '2026-11-01 09:30:00+08'
);

-- 4. Maintenance Records (4 records covering Preventive Quarterly/Monthly and Corrective)
INSERT INTO public.maintenance (
    id, maintenance_id, asset_id, asset_name_snap, category_snap, custodian_snap,
    maintenance_type, frequency, scheduled_date, next_due_date, assigned_technician,
    maintenance_checklist, status, created_at, updated_at
) VALUES
(
    1, 'MNT-000001', 2, 'Lenovo Ideapad', 'Computer', 'Ms. Yuna Reyes',
    'Preventive', 'Quarterly', '2026-08-15', '2026-11-15', 'ICT Maintenance Technician',
    E'1. Internal dust cleaning & thermal fan inspection\n2. Power supply & cable safety verification\n3. OS / firmware update & antivirus check\n4. Display, keyboard, and port functional diagnostics',
    'Completed', '2026-08-10 09:00:00+08', '2026-08-15 16:00:00+08'
),
(
    2, 'MNT-000002', 1, 'Dell OptiPlex Desktop Workstation', 'Computer', 'Mr. Roberto Santos',
    'Corrective', 'One-Time', '2026-09-20', NULL, 'Hardware Service Specialist',
    E'1. Fault isolation & hardware diagnostic test\n2. Defective CMOS battery & thermal paste replacement\n3. Post-repair burn-in & safety verification',
    'Completed', '2026-09-19 10:00:00+08', '2026-09-21 15:00:00+08'
),
(
    3, 'MNT-000003', 1, 'Dell OptiPlex Desktop Workstation', 'Computer', 'Mr. Roberto Santos',
    'Corrective', 'One-Time', '2026-10-28', NULL, 'Hardware Service Specialist',
    E'1. Power supply unit (PSU) voltage drop isolation\n2. Replacement of 500W ATX power module\n3. System stability & disk integrity verification',
    'In Progress', '2026-10-28 11:00:00+08', '2026-10-28 11:30:00+08'
),
(
    4, 'MNT-000004', 5, 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', 'Ms. Patricia Gomez',
    'Preventive', 'Monthly', '2026-11-01', '2026-12-01', 'Office Equipment Service Engineer',
    E'1. Drum unit & corona wire preventive cleaning\n2. Paper feed roller inspection & calibration\n3. Network print/scan test & firmware check',
    'Scheduled', '2026-11-01 09:00:00+08', '2026-11-01 09:00:00+08'
);

-- 5. Specific Audit Records (4 records covering Verified, Damaged, For Investigation, Missing)
INSERT INTO public.audits (
    id, audit_id, asset_id, asset_name_snap, category_snap, custodian_snap,
    audited_location, tag_verified, physical_condition, custodian_verified, specific_findings,
    auditor, audit_date, result, remarks, status, created_at, updated_at
) VALUES
(
    1, 'AUD-000001', 2, 'Lenovo Ideapad', 'Computer', 'Ms. Yuna Reyes',
    'ICT Office', 'Verified Intact', 'Good / Operational', 'Custodian Confirmed',
    'Physical asset tag AST-000002 barcode verified intact on bottom chassis; serial SN-LNV-82XB-002 matches registry; unit operational with charger.',
    'Marebel C. Aganan', '2026-10-15', 'Verified',
    'Routine October ICT property verification passed without discrepancies.', 'Completed',
    '2026-10-15 14:00:00+08', '2026-10-15 15:00:00+08'
),
(
    2, 'AUD-000002', 1, 'Dell OptiPlex Desktop Workstation', 'Computer', 'Mr. Roberto Santos',
    'Computer Laboratory 1', 'Readable / Minor Wear', 'Damaged / Needs Repair', 'Custodian Confirmed',
    'Unit fails to POST intermittently due to aging power supply; physical barcode tag readable; transferred to ICT repair bench.',
    'Marebel C. Aganan', '2026-10-27', 'Damaged',
    'Recommended for corrective PSU repair and lifecycle retirement evaluation.', 'Completed',
    '2026-10-27 10:00:00+08', '2026-10-27 11:30:00+08'
),
(
    3, 'AUD-000003', 3, 'Epson PowerLite Classroom Projector', 'ICT Equipment', 'Mr. Marco Villanueva',
    'Room 304 (Relocated from AVR)', 'Faded / Needs Re-tagging', 'Fair / Minor Wear', 'Custodian Mismatch / Unauthorized Transfer',
    'Projector registered to Audio-Visual Room (AVR) was located in Room 304 without an approved transfer slip; thermal filter also requires cleaning.',
    'Marebel C. Aganan', '2026-10-30', 'For Investigation',
    'Custodian notified to submit official location transfer memo and re-tag barcode.', 'Completed',
    '2026-10-30 13:00:00+08', '2026-10-30 14:30:00+08'
),
(
    4, 'AUD-000004', 4, 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', 'Ms. Elena Cruz',
    'Science Laboratory 2', 'Missing Tag', 'Cannot Locate', 'Pending Verification',
    'Unit could not be located in Cabinet B of Science Laboratory 2 during monthly physical count; incident report issued to Science Department.',
    'Marebel C. Aganan', '2026-11-01', 'Missing',
    'Escalated to Property Custodian and School Director for formal loss investigation.', 'Completed',
    '2026-11-01 13:30:00+08', '2026-11-01 14:30:00+08'
);

-- 6. Historical Property Events (spanning June 2026 through November 2026 for 6-month chart & period reports)
INSERT INTO public.property_events (
    module, event_type, business_id, related_business_id, record_name_snap, category_snap,
    event_date, quantity_delta, from_status, to_status, outcome, performed_by, description
) VALUES
-- June 2026
('Inventory', 'Added', 'INV-000006', NULL, 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-06-10', 5, NULL, NULL, NULL, 'admin', 'Initial computer laboratory stock recorded.'),
('Asset Registry', 'Registered', 'AST-000001', 'INV-000006', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-06-10', NULL, NULL, 'Available', NULL, 'admin', 'Registered workstation unit from INV-000006.'),
('Inventory', 'Stock Decreased', 'INV-000006', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-06-10', -1, NULL, NULL, NULL, 'admin', 'Inventory unit registered as an individual Asset.'),
('Asset Registry', 'Assigned', 'AST-000001', 'EMP-1004', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-06-12', NULL, 'Available', 'Assigned', NULL, 'admin', 'Assigned to Mr. Roberto Santos (Senior High ICT Department).'),

-- July 2026
('Inventory', 'Added', 'INV-000004', NULL, 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-07-20', 4, NULL, NULL, NULL, 'admin', 'Science laboratory equipment stock recorded.'),
('Asset Registry', 'Registered', 'AST-000004', 'INV-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-07-20', NULL, NULL, 'Available', NULL, 'admin', 'Registered microscope unit from INV-000004.'),
('Inventory', 'Stock Decreased', 'INV-000004', 'AST-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-07-20', -1, NULL, NULL, NULL, 'admin', 'Inventory unit registered as an individual Asset.'),
('Asset Registry', 'Assigned', 'AST-000004', 'EMP-1003', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-07-22', NULL, 'Available', 'Assigned', NULL, 'admin', 'Assigned to Ms. Elena Cruz (Science Department).'),

-- August 2026
('Inventory', 'Added', 'INV-000003', NULL, 'Steelcase Ergonomic Faculty Desk', 'Furniture', '2026-08-12', 7, NULL, NULL, NULL, 'admin', 'Faculty room furniture batch recorded.'),
('Asset Registry', 'Registered', 'AST-000006', 'INV-000003', 'Steelcase Ergonomic Faculty Desk', 'Furniture', '2026-08-12', NULL, NULL, 'Available', NULL, 'admin', 'Registered faculty desk unit from INV-000003.'),
('Inventory', 'Stock Decreased', 'INV-000003', 'AST-000006', 'Steelcase Ergonomic Faculty Desk', 'Furniture', '2026-08-12', -1, NULL, NULL, NULL, 'admin', 'Inventory unit registered as an individual Asset.'),
('Maintenance', 'Completed', 'MNT-000001', 'AST-000002', 'Lenovo Ideapad', 'Computer', '2026-08-15', NULL, 'Scheduled', 'Completed', 'Preventive', 'admin', 'Preventive (Quarterly) scheduled for 2026-08-15 | Next Preventive Due: 2026-11-15'),
('Inventory', 'Added', 'INV-000005', NULL, 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', '2026-08-25', 3, NULL, NULL, NULL, 'admin', 'Office printer stock recorded.'),
('Asset Registry', 'Registered', 'AST-000005', 'INV-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', '2026-08-25', NULL, NULL, 'Available', NULL, 'admin', 'Registered printer unit from INV-000005.'),
('Inventory', 'Stock Decreased', 'INV-000005', 'AST-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', '2026-08-25', -1, NULL, NULL, NULL, 'admin', 'Inventory unit registered as an individual Asset.'),

-- September 2026
('Procurement', 'Requested', 'PRC-000001', NULL, 'Lenovo Ideapad', 'Computer', '2026-09-10', NULL, NULL, 'Pending', NULL, 'custodian', 'Procurement request submitted for 3 Lenovo Ideapad units.'),
('Procurement', 'Approved', 'PRC-000001', NULL, 'Lenovo Ideapad', 'Computer', '2026-09-12', NULL, 'Pending', 'Approved', NULL, 'admin', 'Approved by Institutional School Director.'),
('Procurement', 'Delivered', 'PRC-000001', 'INV-000001', 'Lenovo Ideapad', 'Computer', '2026-09-18', 3, 'Approved', 'Delivered', 'Delivered', 'custodian', 'Delivered 3 units to Inventory.'),
('Inventory', 'Stock Increased', 'INV-000001', 'PRC-000001', 'Lenovo Ideapad', 'Computer', '2026-09-18', 3, NULL, NULL, NULL, 'custodian', 'Procurement delivery received.'),
('Asset Registry', 'Registered', 'AST-000002', 'INV-000001', 'Lenovo Ideapad', 'Computer', '2026-09-18', NULL, NULL, 'Available', NULL, 'custodian', 'Registered laptop unit from INV-000001.'),
('Inventory', 'Stock Decreased', 'INV-000001', 'AST-000002', 'Lenovo Ideapad', 'Computer', '2026-09-18', -1, NULL, NULL, NULL, 'custodian', 'Inventory unit registered as an individual Asset.'),
('Maintenance', 'Started', 'MNT-000002', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-09-20', NULL, 'Scheduled', 'In Progress', 'Corrective', 'admin', 'Corrective hardware diagnostic started.'),
('Asset Registry', 'Status Changed', 'AST-000001', 'MNT-000002', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-09-20', NULL, 'Assigned', 'Under Maintenance', NULL, 'admin', 'Asset status synchronized from Maintenance.'),
('Maintenance', 'Completed', 'MNT-000002', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-09-21', NULL, 'In Progress', 'Completed', 'Corrective', 'admin', 'Corrective (One-Time) completed for AST-000001.'),

-- October 2026
('Procurement', 'Requested', 'PRC-000002', NULL, 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-05', NULL, NULL, 'Pending', NULL, 'custodian', 'Procurement request submitted for 5 classroom projectors.'),
('Procurement', 'Approved', 'PRC-000002', NULL, 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-08', NULL, 'Pending', 'Approved', NULL, 'admin', 'Approved by Institutional School Director.'),
('Procurement', 'Delivered', 'PRC-000002', 'INV-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-14', 5, 'Approved', 'Delivered', 'Delivered', 'custodian', 'Delivered 5 projector units to Inventory.'),
('Inventory', 'Stock Increased', 'INV-000002', 'PRC-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-14', 5, NULL, NULL, NULL, 'custodian', 'Procurement delivery received.'),
('Asset Registry', 'Registered', 'AST-000003', 'INV-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-14', NULL, NULL, 'Available', NULL, 'custodian', 'Registered AVR projector unit.'),
('Asset Registry', 'Registered', 'AST-000007', 'INV-000002', 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-14', NULL, NULL, 'Available', NULL, 'custodian', 'Registered classroom projector unit.'),
('Inventory', 'Stock Decreased', 'INV-000002', 'AST-000007', 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-14', -2, NULL, NULL, NULL, 'custodian', 'Two projector units registered to Asset Registry.'),
('Audit', 'Completed', 'AUD-000001', 'AST-000002', 'Lenovo Ideapad', 'Computer', '2026-10-15', NULL, 'Ongoing', 'Completed', 'Verified', 'custodian', 'Location: ICT Office | Tag: Verified Intact | Condition: Good / Operational'),
('Procurement', 'Requested', 'PRC-000003', NULL, 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-10-25', NULL, NULL, 'Pending', NULL, 'custodian', 'Requested 4 compound microscopes for STEM Biology Lab.'),
('Procurement', 'Approved', 'PRC-000003', NULL, 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-10-28', NULL, 'Pending', 'Approved', NULL, 'admin', 'Approved by Institutional School Director.'),
('Audit', 'Completed', 'AUD-000002', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-10-27', NULL, 'Ongoing', 'Completed', 'Damaged', 'custodian', 'Location: Computer Laboratory 1 | Tag: Readable / Minor Wear | Condition: Damaged / Needs Repair'),
('Asset Registry', 'Status Changed', 'AST-000001', 'AUD-000002', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-10-27', NULL, 'Assigned', 'Under Maintenance', NULL, 'custodian', 'Asset status synchronized from Audit result: Damaged.'),
('Maintenance', 'Started', 'MNT-000003', 'AST-000001', 'Dell OptiPlex Desktop Workstation', 'Computer', '2026-10-28', NULL, 'Scheduled', 'In Progress', 'Corrective', 'admin', 'Corrective (One-Time) scheduled for 2026-10-28 | Technician: Hardware Service Specialist'),
('Audit', 'Completed', 'AUD-000003', 'AST-000003', 'Epson PowerLite Classroom Projector', 'ICT Equipment', '2026-10-30', NULL, 'Ongoing', 'Completed', 'For Investigation', 'custodian', 'Location: Room 304 (Relocated from AVR) | Tag: Faded / Needs Re-tagging | Condition: Fair / Minor Wear'),

-- November 2026
('Procurement', 'Requested', 'PRC-000004', NULL, 'APC Smart-UPS 1500VA LCD Uninterruptible Power Supply', 'ICT Equipment', '2026-11-01', NULL, NULL, 'Pending', NULL, 'custodian', 'Requested 4 Smart-UPS units for Computer Laboratory 1.'),
('Maintenance', 'Scheduled', 'MNT-000004', 'AST-000005', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', '2026-11-01', NULL, NULL, 'Scheduled', 'Preventive', 'custodian', 'Preventive (Monthly) scheduled for 2026-11-01 | Next Preventive Due: 2026-12-01 | Technician: Office Equipment Service Engineer'),
('Asset Registry', 'Status Changed', 'AST-000005', 'MNT-000004', 'Brother Monochrome Laser Multifunction Printer', 'Office Equipment', '2026-11-01', NULL, 'Assigned', 'Under Maintenance', NULL, 'custodian', 'Asset status synchronized from Maintenance.'),
('Audit', 'Completed', 'AUD-000004', 'AST-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-11-01', NULL, 'Ongoing', 'Completed', 'Missing', 'custodian', 'Location: Science Laboratory 2 | Tag: Missing Tag | Condition: Cannot Locate'),
('Asset Registry', 'Status Changed', 'AST-000004', 'AUD-000004', 'Olympus Binocular Compound Microscope', 'Laboratory Equipment', '2026-11-01', NULL, 'Assigned', 'Lost', NULL, 'custodian', 'Asset status synchronized from Audit result: Missing.');

-- 7. Synchronize all PostgreSQL sequences so creating new records in the UI tomorrow never collides
SELECT setval('public.inventory_id_seq', 10, true);
SELECT setval('public.inventory_id_seq1', 10, true);
SELECT setval('public.asset_id_seq', 10, true);
SELECT setval('public.assets_id_seq', 10, true);
SELECT setval('public.procurement_id_seq', 10, true);
SELECT setval('public.procurement_id_seq1', 10, true);
SELECT setval('public.maintenance_id_seq', 10, true);
SELECT setval('public.maintenance_id_seq1', 10, true);
SELECT setval('public.audit_id_seq', 10, true);
SELECT setval('public.audits_id_seq', 10, true);
SELECT setval('public.property_events_id_seq', (SELECT COALESCE(MAX(id), 1) FROM public.property_events), true);

COMMIT;
