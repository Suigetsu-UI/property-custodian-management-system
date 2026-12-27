-- Smart AssetTrack PCMS — Academic HR & Finance Integration Preparation (V1)
-- Idempotent additive migration preparing database schema, financial lineage,
-- straight-line depreciation fields, partial serial uniqueness, and HR employee
-- cache table for future Academic HR and Finance integration.
--
-- IMPORTANT: Run manually in the Supabase SQL Editor BEFORE redeploying
-- Procurement Service, Property Core Service, and the main PCMS Web App.
-- Do NOT store passwords or secrets in this file.

BEGIN;

-- =========================================================================
-- 1. public.procurement — Finance & HR requester metadata columns
-- =========================================================================
ALTER TABLE public.procurement
    ADD COLUMN IF NOT EXISTS estimated_unit_cost NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS total_estimated_cost NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS actual_unit_cost NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS po_number VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS invoice_or_number VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS budget_code VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS payment_status VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS requested_by_employee_id VARCHAR(50) NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'procurement_estimated_unit_cost_check'
          AND conrelid = 'public.procurement'::regclass
    ) THEN
        ALTER TABLE public.procurement
            ADD CONSTRAINT procurement_estimated_unit_cost_check
            CHECK (estimated_unit_cost IS NULL OR estimated_unit_cost >= 0);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'procurement_total_estimated_cost_check'
          AND conrelid = 'public.procurement'::regclass
    ) THEN
        ALTER TABLE public.procurement
            ADD CONSTRAINT procurement_total_estimated_cost_check
            CHECK (total_estimated_cost IS NULL OR total_estimated_cost >= 0);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'procurement_actual_unit_cost_check'
          AND conrelid = 'public.procurement'::regclass
    ) THEN
        ALTER TABLE public.procurement
            ADD CONSTRAINT procurement_actual_unit_cost_check
            CHECK (actual_unit_cost IS NULL OR actual_unit_cost >= 0);
    END IF;
END
$$;

CREATE INDEX IF NOT EXISTS procurement_po_number_idx
    ON public.procurement (po_number)
    WHERE po_number IS NOT NULL;

CREATE INDEX IF NOT EXISTS procurement_requested_by_emp_id_idx
    ON public.procurement (requested_by_employee_id)
    WHERE requested_by_employee_id IS NOT NULL;

-- =========================================================================
-- 2. Procurement lineage column + nullable FK on inventory and assets
-- =========================================================================
ALTER TABLE public.inventory
    ADD COLUMN IF NOT EXISTS procurement_id INTEGER NULL;

ALTER TABLE public.assets
    ADD COLUMN IF NOT EXISTS procurement_id INTEGER NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'inventory_procurement_id_fkey'
          AND conrelid = 'public.inventory'::regclass
    ) THEN
        ALTER TABLE public.inventory
            ADD CONSTRAINT inventory_procurement_id_fkey
            FOREIGN KEY (procurement_id)
            REFERENCES public.procurement(id)
            ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'assets_procurement_id_fkey'
          AND conrelid = 'public.assets'::regclass
    ) THEN
        ALTER TABLE public.assets
            ADD CONSTRAINT assets_procurement_id_fkey
            FOREIGN KEY (procurement_id)
            REFERENCES public.procurement(id)
            ON DELETE SET NULL;
    END IF;
END
$$;

CREATE INDEX IF NOT EXISTS idx_inventory_procurement_id
    ON public.inventory (procurement_id)
    WHERE procurement_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_assets_procurement_id
    ON public.assets (procurement_id)
    WHERE procurement_id IS NOT NULL;

-- =========================================================================
-- 3. public.assets — Straight-line depreciation columns
-- =========================================================================
ALTER TABLE public.assets
    ADD COLUMN IF NOT EXISTS salvage_value NUMERIC(12,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS in_service_date DATE NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'assets_salvage_value_check'
          AND conrelid = 'public.assets'::regclass
    ) THEN
        ALTER TABLE public.assets
            ADD CONSTRAINT assets_salvage_value_check
            CHECK (salvage_value >= 0);
    END IF;
END
$$;

-- =========================================================================
-- 4. public.asset_category_useful_life — GL account mapping
-- =========================================================================
ALTER TABLE public.asset_category_useful_life
    ADD COLUMN IF NOT EXISTS gl_account_code VARCHAR(60) NULL;

-- =========================================================================
-- 5. public.asset_dispositions — Finance read-back settlement columns
--    NOTE: gain_loss_on_disposal may be positive (gain) or negative (loss).
-- =========================================================================
ALTER TABLE public.asset_dispositions
    ADD COLUMN IF NOT EXISTS appraised_value NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS sale_proceeds NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS buyer_name VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS official_receipt_no VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS gain_loss_on_disposal NUMERIC(12,2) NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'asset_dispositions_appraised_value_check'
          AND conrelid = 'public.asset_dispositions'::regclass
    ) THEN
        ALTER TABLE public.asset_dispositions
            ADD CONSTRAINT asset_dispositions_appraised_value_check
            CHECK (appraised_value IS NULL OR appraised_value >= 0);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'asset_dispositions_sale_proceeds_check'
          AND conrelid = 'public.asset_dispositions'::regclass
    ) THEN
        ALTER TABLE public.asset_dispositions
            ADD CONSTRAINT asset_dispositions_sale_proceeds_check
            CHECK (sale_proceeds IS NULL OR sale_proceeds >= 0);
    END IF;
END
$$;

-- =========================================================================
-- 6. public.maintenance — Repair & parts cost tracking columns
-- =========================================================================
ALTER TABLE public.maintenance
    ADD COLUMN IF NOT EXISTS repair_cost NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS parts_cost NUMERIC(12,2) NULL,
    ADD COLUMN IF NOT EXISTS vendor_invoice_no VARCHAR(100) NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'maintenance_repair_cost_check'
          AND conrelid = 'public.maintenance'::regclass
    ) THEN
        ALTER TABLE public.maintenance
            ADD CONSTRAINT maintenance_repair_cost_check
            CHECK (repair_cost IS NULL OR repair_cost >= 0);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'maintenance_parts_cost_check'
          AND conrelid = 'public.maintenance'::regclass
    ) THEN
        ALTER TABLE public.maintenance
            ADD CONSTRAINT maintenance_parts_cost_check
            CHECK (parts_cost IS NULL OR parts_cost >= 0);
    END IF;
END
$$;

-- =========================================================================
-- 7. Partial unique index on active non-blank Asset serial numbers
-- =========================================================================
CREATE UNIQUE INDEX IF NOT EXISTS assets_serial_number_active_uidx
    ON public.assets (lower(trim(serial_number)))
    WHERE serial_number IS NOT NULL
      AND trim(serial_number) <> ''
      AND archived_at IS NULL;

-- =========================================================================
-- 8. public.employees_cache — Academic HR directory cache + RLS/grants
-- =========================================================================
CREATE TABLE IF NOT EXISTS public.employees_cache (
    hr_employee_id VARCHAR(50) PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    department VARCHAR(150) NOT NULL,
    employment_status VARCHAR(40) NOT NULL DEFAULT 'Active',
    last_synced_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT employees_cache_hr_employee_id_check
        CHECK (length(trim(hr_employee_id)) BETWEEN 1 AND 50),
    CONSTRAINT employees_cache_full_name_check
        CHECK (length(trim(full_name)) BETWEEN 1 AND 150),
    CONSTRAINT employees_cache_department_check
        CHECK (length(trim(department)) BETWEEN 1 AND 150),
    CONSTRAINT employees_cache_employment_status_check
        CHECK (length(trim(employment_status)) BETWEEN 1 AND 40)
);

CREATE UNIQUE INDEX IF NOT EXISTS employees_cache_hr_employee_id_lower_uidx
    ON public.employees_cache (lower(hr_employee_id));

CREATE INDEX IF NOT EXISTS employees_cache_status_name_idx
    ON public.employees_cache (employment_status, lower(full_name));

CREATE INDEX IF NOT EXISTS employees_cache_department_idx
    ON public.employees_cache (lower(department));

CREATE INDEX IF NOT EXISTS employees_cache_last_synced_at_idx
    ON public.employees_cache (last_synced_at DESC);

ALTER TABLE public.employees_cache ENABLE ROW LEVEL SECURITY;

REVOKE ALL ON TABLE public.employees_cache FROM PUBLIC, anon, authenticated;
REVOKE ALL ON TABLE public.employees_cache FROM pcms_procurement_service;
REVOKE ALL ON TABLE public.employees_cache FROM pcms_property_core_service;

GRANT SELECT ON TABLE public.employees_cache TO pcms_property_core_service;
GRANT SELECT, INSERT, UPDATE ON TABLE public.employees_cache TO pcms_app;

DROP POLICY IF EXISTS property_core_employees_cache_select
    ON public.employees_cache;
CREATE POLICY property_core_employees_cache_select
    ON public.employees_cache
    FOR SELECT TO pcms_property_core_service
    USING (true);

DROP POLICY IF EXISTS pcms_app_employees_cache_select
    ON public.employees_cache;
CREATE POLICY pcms_app_employees_cache_select
    ON public.employees_cache
    FOR SELECT TO pcms_app
    USING (true);

DROP POLICY IF EXISTS pcms_app_employees_cache_insert
    ON public.employees_cache;
CREATE POLICY pcms_app_employees_cache_insert
    ON public.employees_cache
    FOR INSERT TO pcms_app
    WITH CHECK (true);

DROP POLICY IF EXISTS pcms_app_employees_cache_update
    ON public.employees_cache;
CREATE POLICY pcms_app_employees_cache_update
    ON public.employees_cache
    FOR UPDATE TO pcms_app
    USING (true)
    WITH CHECK (true);

COMMIT;
