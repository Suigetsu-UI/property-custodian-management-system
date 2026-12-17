-- Archive (Soft Delete) -> Restore / Role-Gated Permanent Delete V1
-- Idempotent migration for public.assets, public.inventory, public.procurement,
-- public.maintenance, and public.audits.
-- Run manually in Supabase SQL Editor BEFORE deploying/restarting HostForge services.

BEGIN;

-- 1. Soft-delete metadata columns across the five operational property tables
ALTER TABLE public.assets
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archived_by VARCHAR(50) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archive_reason TEXT NULL DEFAULT NULL;

ALTER TABLE public.inventory
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archived_by VARCHAR(50) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archive_reason TEXT NULL DEFAULT NULL;

ALTER TABLE public.procurement
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archived_by VARCHAR(50) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archive_reason TEXT NULL DEFAULT NULL;

ALTER TABLE public.maintenance
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archived_by VARCHAR(50) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archive_reason TEXT NULL DEFAULT NULL;

ALTER TABLE public.audits
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archived_by VARCHAR(50) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS archive_reason TEXT NULL DEFAULT NULL;

-- 2. Replace full-table Inventory uniqueness index with an active-only partial unique index
--    so archived inventory rows never block creating new active items with the same name + category.
DROP INDEX IF EXISTS public.inventory_name_category_uidx;
CREATE UNIQUE INDEX IF NOT EXISTS inventory_name_category_uidx
    ON public.inventory USING btree (lower((asset_name)::text), lower((category)::text))
    WHERE archived_at IS NULL;

-- 3. Partial indexes for active queries (archived_at IS NULL) and archive views (archived_at IS NOT NULL)
CREATE INDEX IF NOT EXISTS assets_active_status_idx
    ON public.assets (status, id)
    WHERE archived_at IS NULL;

CREATE INDEX IF NOT EXISTS assets_archived_at_idx
    ON public.assets (archived_at DESC, id DESC)
    WHERE archived_at IS NOT NULL;

CREATE INDEX IF NOT EXISTS inventory_active_id_idx
    ON public.inventory (id)
    WHERE archived_at IS NULL;

CREATE INDEX IF NOT EXISTS inventory_archived_at_idx
    ON public.inventory (archived_at DESC, id DESC)
    WHERE archived_at IS NOT NULL;

CREATE INDEX IF NOT EXISTS procurement_active_status_idx
    ON public.procurement (status, id)
    WHERE archived_at IS NULL;

CREATE INDEX IF NOT EXISTS procurement_archived_at_idx
    ON public.procurement (archived_at DESC, id DESC)
    WHERE archived_at IS NOT NULL;

CREATE INDEX IF NOT EXISTS maintenance_active_asset_status_idx
    ON public.maintenance (asset_id, status)
    WHERE archived_at IS NULL;

CREATE INDEX IF NOT EXISTS maintenance_archived_at_idx
    ON public.maintenance (archived_at DESC, id DESC)
    WHERE archived_at IS NOT NULL;

CREATE INDEX IF NOT EXISTS audits_active_asset_status_idx
    ON public.audits (asset_id, status)
    WHERE archived_at IS NULL;

CREATE INDEX IF NOT EXISTS audits_archived_at_idx
    ON public.audits (archived_at DESC, id DESC)
    WHERE archived_at IS NOT NULL;

-- 4. Permission & Trigger Integrity Notes (no destructive changes to existing RLS/grants):
--    * pcms_procurement_service retains SELECT, INSERT, UPDATE, DELETE on public.procurement
--      and SELECT, INSERT, UPDATE on public.inventory (plus INSERT on public.property_events).
--    * pcms_property_core_service retains SELECT, INSERT, UPDATE, DELETE on public.inventory
--      and public.assets, plus SELECT on public.maintenance and public.audits.
--    * pcms_app retains UPDATE/DELETE on public.maintenance and public.audits.
--    * Existing trigger public.assets_sold_terminal_guard (prevent_sold_asset_changes) on
--      BEFORE UPDATE OR DELETE ON public.assets continues blocking both archiving (UPDATE)
--      and permanent deletion (DELETE) of any Sold asset.

COMMIT;
