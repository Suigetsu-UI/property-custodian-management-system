-- Smart AssetTrack PCMS — SMS 1 Integration Foundation (V1)
-- Idempotent migration for inbound/outbound SMS integration logging,
-- external request intake (Academic HR, Finance, School Events, Clinic, OSAS),
-- and 24-hour idempotency replay protection.
--
-- IMPORTANT: Run manually in the Supabase SQL Editor AND configure SMS_* env
-- variables in HostForge BEFORE redeploying the web application.
-- Do NOT store tokens or secrets in this file.

BEGIN;

-- =========================================================================
-- 1. public.sms_integration_logs — Audit log for inbound & outbound calls
-- =========================================================================
CREATE TABLE IF NOT EXISTS public.sms_integration_logs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    request_id VARCHAR(100) NOT NULL,
    direction VARCHAR(20) NOT NULL,
    subsystem VARCHAR(50) NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    status_code SMALLINT NOT NULL,
    error_summary TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT sms_integration_logs_direction_check
        CHECK (direction IN ('inbound', 'outbound')),
    CONSTRAINT sms_integration_logs_status_code_check
        CHECK (status_code BETWEEN 0 AND 599),
    CONSTRAINT sms_integration_logs_request_id_check
        CHECK (length(trim(request_id)) BETWEEN 1 AND 100),
    CONSTRAINT sms_integration_logs_subsystem_check
        CHECK (length(trim(subsystem)) BETWEEN 1 AND 50)
);

CREATE INDEX IF NOT EXISTS sms_integration_logs_request_id_idx
    ON public.sms_integration_logs (request_id);

CREATE INDEX IF NOT EXISTS sms_integration_logs_subsystem_created_idx
    ON public.sms_integration_logs (subsystem, created_at DESC);

CREATE INDEX IF NOT EXISTS sms_integration_logs_rate_limit_idx
    ON public.sms_integration_logs (direction, subsystem, created_at DESC);

-- =========================================================================
-- 2. public.sms_external_requests — External subsystem intake queue
-- =========================================================================
CREATE TABLE IF NOT EXISTS public.sms_external_requests (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    request_id VARCHAR(100) NULL,
    source_system VARCHAR(60) NOT NULL,
    request_type VARCHAR(80) NOT NULL,
    payload_json JSONB NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending Review',
    reviewed_by VARCHAR(50) NULL,
    reviewed_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT sms_external_requests_source_check
        CHECK (
            source_system IN (
                'academic_hr',
                'finance',
                'school_events',
                'clinic',
                'osas'
            )
        ),
    CONSTRAINT sms_external_requests_type_check
        CHECK (length(trim(request_type)) BETWEEN 1 AND 80),
    CONSTRAINT sms_external_requests_status_check
        CHECK (
            status IN (
                'Pending Review',
                'Reviewed',
                'Approved',
                'Rejected',
                'Processed'
            )
        )
);

CREATE INDEX IF NOT EXISTS sms_external_requests_status_created_idx
    ON public.sms_external_requests (status, created_at DESC);

CREATE INDEX IF NOT EXISTS sms_external_requests_source_type_created_idx
    ON public.sms_external_requests (source_system, request_type, created_at DESC);

-- =========================================================================
-- 3. public.api_idempotency_keys — 24-hour replay protection store
-- =========================================================================
CREATE TABLE IF NOT EXISTS public.api_idempotency_keys (
    idempotency_key VARCHAR(128) NOT NULL,
    scope VARCHAR(120) NOT NULL,
    response_hash CHAR(64) NOT NULL,
    response_status SMALLINT NOT NULL DEFAULT 201,
    response_body JSONB NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at TIMESTAMPTZ NOT NULL DEFAULT (now() + INTERVAL '24 hours'),
    PRIMARY KEY (idempotency_key, scope),
    CONSTRAINT api_idempotency_keys_key_check
        CHECK (length(trim(idempotency_key)) BETWEEN 1 AND 128),
    CONSTRAINT api_idempotency_keys_scope_check
        CHECK (length(trim(scope)) BETWEEN 1 AND 120),
    CONSTRAINT api_idempotency_keys_status_check
        CHECK (response_status BETWEEN 100 AND 599)
);

CREATE INDEX IF NOT EXISTS api_idempotency_keys_expires_at_idx
    ON public.api_idempotency_keys (expires_at);

-- =========================================================================
-- 4. Row Level Security & Least-Privilege Grants
-- =========================================================================
ALTER TABLE public.sms_integration_logs ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.sms_external_requests ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.api_idempotency_keys ENABLE ROW LEVEL SECURITY;

REVOKE ALL ON TABLE
    public.sms_integration_logs,
    public.sms_external_requests,
    public.api_idempotency_keys
    FROM PUBLIC, anon, authenticated, pcms_procurement_service, pcms_property_core_service;

REVOKE ALL ON SEQUENCE
    public.sms_integration_logs_id_seq,
    public.sms_external_requests_id_seq
    FROM PUBLIC, anon, authenticated, pcms_procurement_service, pcms_property_core_service;

GRANT SELECT, INSERT ON TABLE public.sms_integration_logs TO pcms_app;
GRANT SELECT, INSERT, UPDATE ON TABLE public.sms_external_requests TO pcms_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.api_idempotency_keys TO pcms_app;
GRANT USAGE, SELECT ON SEQUENCE
    public.sms_integration_logs_id_seq,
    public.sms_external_requests_id_seq
    TO pcms_app;

DROP POLICY IF EXISTS pcms_app_sms_logs_select ON public.sms_integration_logs;
CREATE POLICY pcms_app_sms_logs_select
    ON public.sms_integration_logs
    FOR SELECT TO pcms_app
    USING (true);

DROP POLICY IF EXISTS pcms_app_sms_logs_insert ON public.sms_integration_logs;
CREATE POLICY pcms_app_sms_logs_insert
    ON public.sms_integration_logs
    FOR INSERT TO pcms_app
    WITH CHECK (true);

DROP POLICY IF EXISTS pcms_app_sms_requests_select ON public.sms_external_requests;
CREATE POLICY pcms_app_sms_requests_select
    ON public.sms_external_requests
    FOR SELECT TO pcms_app
    USING (true);

DROP POLICY IF EXISTS pcms_app_sms_requests_insert ON public.sms_external_requests;
CREATE POLICY pcms_app_sms_requests_insert
    ON public.sms_external_requests
    FOR INSERT TO pcms_app
    WITH CHECK (true);

DROP POLICY IF EXISTS pcms_app_sms_requests_update ON public.sms_external_requests;
CREATE POLICY pcms_app_sms_requests_update
    ON public.sms_external_requests
    FOR UPDATE TO pcms_app
    USING (true)
    WITH CHECK (true);

DROP POLICY IF EXISTS pcms_app_idempotency_select ON public.api_idempotency_keys;
CREATE POLICY pcms_app_idempotency_select
    ON public.api_idempotency_keys
    FOR SELECT TO pcms_app
    USING (true);

DROP POLICY IF EXISTS pcms_app_idempotency_insert ON public.api_idempotency_keys;
CREATE POLICY pcms_app_idempotency_insert
    ON public.api_idempotency_keys
    FOR INSERT TO pcms_app
    WITH CHECK (true);

DROP POLICY IF EXISTS pcms_app_idempotency_update ON public.api_idempotency_keys;
CREATE POLICY pcms_app_idempotency_update
    ON public.api_idempotency_keys
    FOR UPDATE TO pcms_app
    USING (true)
    WITH CHECK (true);

DROP POLICY IF EXISTS pcms_app_idempotency_delete ON public.api_idempotency_keys;
CREATE POLICY pcms_app_idempotency_delete
    ON public.api_idempotency_keys
    FOR DELETE TO pcms_app
    USING (true);

COMMIT;
