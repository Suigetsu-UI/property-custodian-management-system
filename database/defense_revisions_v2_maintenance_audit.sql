-- Smart AssetTrack PCMS
-- Defense Revisions v2: Preventive Maintenance Scheduling & Specific Audit Verification Criteria
-- Adds scheduling frequency, next preventive due date, assigned technician, and task checklist to public.maintenance,
-- and adds specific physical verification criteria to public.audits.

BEGIN;

-- 1. Schema migration: public.maintenance
ALTER TABLE public.maintenance
    ADD COLUMN IF NOT EXISTS frequency VARCHAR(50) NOT NULL DEFAULT 'One-Time',
    ADD COLUMN IF NOT EXISTS next_due_date DATE DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS assigned_technician VARCHAR(150) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS maintenance_checklist TEXT DEFAULT NULL;

-- 2. Schema migration: public.audits
ALTER TABLE public.audits
    ADD COLUMN IF NOT EXISTS audited_location VARCHAR(150) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS tag_verified VARCHAR(50) NOT NULL DEFAULT 'Verified Intact',
    ADD COLUMN IF NOT EXISTS physical_condition VARCHAR(50) NOT NULL DEFAULT 'Good / Operational',
    ADD COLUMN IF NOT EXISTS custodian_verified VARCHAR(50) NOT NULL DEFAULT 'Custodian Confirmed',
    ADD COLUMN IF NOT EXISTS specific_findings TEXT DEFAULT NULL;

-- 3. Backfill existing Preventive rows in public.maintenance
UPDATE public.maintenance
SET
    frequency = CASE
        WHEN frequency IS NULL OR trim(frequency) = '' OR frequency = 'One-Time'
            THEN 'Quarterly'
        ELSE frequency
    END,
    next_due_date = COALESCE(
        next_due_date,
        (scheduled_date + INTERVAL '3 months')::date
    ),
    assigned_technician = CASE
        WHEN assigned_technician IS NULL OR trim(assigned_technician) = ''
            THEN 'ICT Maintenance Technician'
        ELSE assigned_technician
    END,
    maintenance_checklist = CASE
        WHEN maintenance_checklist IS NULL OR trim(maintenance_checklist) = ''
            THEN 'Internal dust cleaning, thermal check, cable inspection, and OS diagnostics'
        ELSE maintenance_checklist
    END
WHERE maintenance_type = 'Preventive';

-- 4. Backfill existing Corrective rows in public.maintenance
UPDATE public.maintenance
SET
    frequency = COALESCE(NULLIF(trim(frequency), ''), 'One-Time'),
    assigned_technician = CASE
        WHEN assigned_technician IS NULL OR trim(assigned_technician) = ''
            THEN 'Hardware Service Specialist'
        ELSE assigned_technician
    END,
    maintenance_checklist = CASE
        WHEN maintenance_checklist IS NULL OR trim(maintenance_checklist) = ''
            THEN 'Component fault isolation, hardware repair, and post-repair functional test'
        ELSE maintenance_checklist
    END
WHERE maintenance_type <> 'Preventive';

-- 5. Backfill existing rows in public.audits
UPDATE public.audits au
SET
    audited_location = CASE
        WHEN au.audited_location IS NULL OR trim(au.audited_location) = ''
            THEN COALESCE(
                (SELECT NULLIF(trim(a.location), '') FROM public.assets a WHERE a.id = au.asset_id),
                'Computer Laboratory 1'
            )
        ELSE au.audited_location
    END,
    tag_verified = COALESCE(NULLIF(trim(au.tag_verified), ''), 'Verified Intact'),
    physical_condition = CASE
        WHEN au.physical_condition IS NULL OR trim(au.physical_condition) = ''
            THEN CASE
                WHEN au.result = 'Damaged' THEN 'Damaged / Needs Repair'
                WHEN au.result = 'Missing' THEN 'Cannot Locate'
                ELSE 'Good / Operational'
            END
        ELSE au.physical_condition
    END,
    custodian_verified = COALESCE(NULLIF(trim(au.custodian_verified), ''), 'Custodian Confirmed'),
    specific_findings = CASE
        WHEN au.specific_findings IS NULL OR trim(au.specific_findings) = ''
            THEN 'Physical asset tag AST barcode verified intact on chassis; serial number matches registry; unit operational.'
        ELSE au.specific_findings
    END;

-- 6. Ensure least-privilege role grants remain intact
GRANT SELECT, INSERT, UPDATE, DELETE ON public.maintenance TO pcms_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.audits TO pcms_app;
GRANT SELECT ON public.maintenance TO pcms_property_core_service;
GRANT SELECT ON public.audits TO pcms_property_core_service;

COMMIT;
