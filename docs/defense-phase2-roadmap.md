# Smart AssetTrack PCMS — Phase-2 Roadmap & Defense Talking Points

**Prepared for:** January 4 Defense (St. Agnes Academy of Caloocan)  
**Branch:** `hostforge-deployment`  
**Scope Alignment:** Manuscript Section 1.3 (*Project Vision and Scope*) — Scope and Delimitations (`docs/Manuscript/PCMS-MANUSCRIPT-REVISED-7.9.docx`)

---

## Purpose

This document records the capabilities **intentionally deferred to Phase 2** so the team can give direct, honest, technically grounded answers during the January 4 defense without over-claiming unfinished integrations or violating the approved three-runtime architecture and Section 1.3 delimitations.

> **Manuscript Alignment Note:** Section 1.3 explicitly excludes IoT/RFID sensor telemetry, real-time autonomous maintenance, LLM chatbots, general-ledger accounting, bidder/payment processing, native mobile apps, and QR-assisted audit hardware from the core defense scope. Every item below stays cleanly outside the core capstone commitment, and recent pre-defense additions (`print_accountability.php` PAR slip, `transfer_asset.php` atomic direct transfer, and `?format=csv` Finance export) remain zero-dependency enhancements built directly on the existing Property Core and Reports contracts.

---

## 1. Bulk CSV Import & Client-Side QR / Barcode Tagging

### Current Defense Status (Phase 1)
- **Inventory & Asset Registration** use validated single-record forms with smart quick-fill presets, server-side duplicate checks, and searchable Property Core pagination (`modules/inventory/`, `modules/asset_registry/`).
- **Audit & Lookup** use practical Asset Registry search, filters, `AST-XXXXXX` business IDs, and the four-point physical audit checklist (explicitly replacing QR-assisted audit hardware per Section 1.3).
- **Export** is already supported for Finance-friendly historical reports via `modules/reports/download_report.php?format=csv` (UTF-8 BOM + formula-injection neutralization).

### Why Deferred to Phase 2
1. **Bulk CSV Import** requires an explicit preview-and-validation staging step (header mapping, duplicate detection, partial-row error reporting, and transactional rollback semantics) across both `public.inventory` and `public.assets` via the Property Core API so bad spreadsheets never corrupt stock counts or asset lineage. Deferring it avoids introducing bulk-mutation edge cases right before defense while single-entry workflows already cover the institutional dataset cleanly.
2. **Client-Side QR / Barcode Tagging** is scoped as a lightweight printable-label enhancement—not a change to the core database or hardware architecture.

### Planned Phase-2 Design (Zero Backend Changes Required for Tagging)
- **QR / Barcode Stickers:** Render SVG/Canvas labels **client-side in JavaScript** directly from the existing unique `AST-XXXXXX` business IDs, encoding the authenticated detail URL (`modules/asset_registry/view_asset.php?asset_id=AST-XXXXXX`) and/or printable PAR slip (`modules/asset_registry/print_accountability.php?asset_id=AST-XXXXXX`).
- **Clear Delimitation from IoT:** Printed QR/barcode labels are passive optical identifiers scanned by an ordinary phone camera to open a web record—they are **completely distinct from excluded IoT/RFID sensor hardware**, real-time telemetry, or automated location tracking.
- **Bulk CSV Import:** Add a two-step preview → commit flow that validates rows offline against `PropertyCoreLifecycleRules` and routes confirmed creates through the existing Property Core service endpoints (`services/property_core/`) under a dedicated CSRF-protected administrator action.

---

## 2. Receipt & Evidence Photo Attachments (`DR`, `OR`, Disposal Memos, Damage Photos)

### Current Defense Status (Phase 1)
- Structured metadata is already captured in PostgreSQL for Delivery Receipts / Purchase Orders / Invoices (`po_number`, `invoice_or_number`, `budget_code` in `database/hr_finance_integration_prep_v1.sql`), external disposal approval references (`asset_dispositions`), and audit/maintenance findings (`specific_findings`, `maintenance_checklist`).
- Binary file uploads (`PDF`, `JPG`, `PNG`) are **intentionally not stored on local HostForge container disk**.

### Why Local Container Disk Storage Is Avoided
1. **Stateless Deployments:** HostForge containers are ephemeral—redeploying, scaling, or restarting the web app wipes local filesystem uploads, causing broken evidence links during future audits.
2. **Hosting Quota Preservation:** Storing high-resolution photos and scanned receipts inside the application container consumes limited deployment storage and slows image builds/backups.
3. **Security & Role Isolation:** Local `/uploads` directories risk direct unauthenticated URL access and inconsistent RBAC enforcement across web and microservice runtimes.

### Planned Phase-2 Architecture: Supabase Storage
- **Private Storage Bucket:** Create a single private Supabase Storage bucket (e.g., `pcms-evidence`) with public access disabled.
- **Short-Lived Signed URLs:** Uploads and downloads pass through authenticated PCMS endpoints that verify RBAC (`Administrator` / `Property Custodian`), validate MIME type and file size, and issue **short-lived server-generated signed URLs** so raw bucket credentials never reach the browser.
- **PostgreSQL Metadata Link Table:** Store normalized metadata (`entity_type`, `entity_id`, `attachment_category`, `storage_path`, `mime_type`, `file_size_bytes`, `sha256_checksum`, `uploaded_by`, `created_at`, `archived_at`) in PostgreSQL so attachment history aligns with soft-delete retention and `property_events` audit logging.
- **Supported Document Types:** Delivery Receipts (`DR`), Official Receipts (`OR`), external disposal/bidding approval memos, and audit or corrective-maintenance damage photos.

---

## 3. Live SMS 1 Subsystem Sync (Academic HR & Finance)

### Current Defense Status (Foundation Complete, Waiting on Partner Credentials)
The integration contract, inbound API, outbound client, database schema, and automated tests are **already implemented** in this repository and ready to connect without redesigning PCMS:

| Component | Repository Path | Status |
| :--- | :--- | :--- |
| Inbound REST API | `api/sms/v1/index.php` & `includes/sms_integration_api.php` | Implemented |
| OpenAPI 3.0.3 Contract | `docs/sms-integration-openapi.yaml` | Implemented |
| Outbound HTTP Client & Config | `includes/sms_integration_client.php`, `includes/sms_integration_config.php` | Implemented (bounded timeouts + offline fallback) |
| Database Schema (Idempotent) | `database/sms_integration_v1.sql`, `database/hr_finance_integration_prep_v1.sql` | Written; awaiting manual run in Supabase SQL Editor |
| Contract Test Suite | `tests/sms_integration_contract_test.php` | Implemented & passing (offline) |

**Key implemented safeguards:**
- Constant-time `Authorization: Bearer <SMS_INTEGRATION_TOKEN>` verification and `X-Request-Id` correlation echo.
- 24-hour `Idempotency-Key` replay protection on `POST /api/sms/v1/requests` (for optional School Events, Clinic, or OSAS intake).
- PostgreSQL advisory-lock rate limiting on inbound calls and `sms_integration_logs` observability.
- Strict soft-delete exclusion (`archived_at IS NULL`) across `/assets/available`, `/assets/employee/{employee_id}`, and `/finance/valuation`.
- Graceful offline fallback: when HR or Finance is unreachable, `assign_custodian.php` falls back cleanly to cached `employees_cache` records or manual entry with zero hard outage.

### What Remains for Phase 2 Go-Live
1. **Run Pending SQL Migrations** in the Supabase SQL Editor (`database/hr_finance_integration_prep_v1.sql` and `database/sms_integration_v1.sql`) to provision `employees_cache`, lineage/cost columns, `sms_integration_logs`, `sms_external_requests`, and `api_idempotency_keys`.
2. **Partner HTTPS Endpoint & Token Exchange:** Obtain production HTTPS base URLs and shared Bearer tokens from the Academic HR and Finance subsystems and configure `SMS_*` environment variables on HostForge.
3. **End-to-End Integration Testing:** Run live contract checks against staging HR clearance, Finance valuation/disposal read-back, and optional Event/Clinic/OSAS intake requests before enabling scheduled synchronization.

---

## 4. Concise Panel Q&A Talking Points

- **"Why isn't QR or barcode scanning implemented yet?"**
  > In Section 1.3, QR-assisted audit hardware was explicitly moved out of scope in favor of practical Asset Registry search and `AST-XXXXXX` IDs. Because every asset already has a unique `AST-XXXXXX` URL, client-side QR/barcode stickers can be added in Phase 2 using pure JavaScript with zero backend changes—and they remain passive printed labels, distinct from excluded IoT/RFID sensors.

- **"Can custodians upload scanned receipts or damage photos?"**
  > Not in Phase 1; we currently store structured reference numbers (`PO`, `DR`/`OR`, approval references) and inspection findings in PostgreSQL. For Phase 2, we designed a private **Supabase Storage** bucket using short-lived signed URLs and a metadata link table rather than storing files on HostForge container disk, keeping deployments stateless and preserving our hosting quota.

- **"Is Smart AssetTrack already connected to live HR and Finance systems?"**
  > The integration **foundation** is built and tested offline—including `api/sms/v1`, our OpenAPI 3.0.3 spec, constant-time Bearer auth, 24-hour idempotency keys, advisory-lock rate limiting, and graceful offline fallback. Live synchronization simply waits on executing the SQL migration scripts in Supabase and exchanging production HTTPS URLs and tokens with the partner SMS 1 subsystems.

- **"How do you handle bulk spreadsheet onboarding?"**
  > We intentionally prioritized validated single-record workflows with 1-click quick-fill templates for Phase 1 so stock counts and duplicate checks stay airtight. Phase 2 bulk CSV import will add a preview-and-validation staging step that routes approved rows through the existing Property Core API transactionally, matching the safety guarantees we already enforce on CSV **export**.

- **"Does the AI module touch procurement, maintenance, or external LLMs?"**
  > No. Consistent with Section 1.3 and our governance rules, `AI Insights` (`AIAA-V1.0` / `AIDSV2.0` / `AIML-V3.0`) is strictly deterministic, pure-PHP, read-only decision support that excludes `Sold` assets. It never executes writes or calls external chatbot/LLM APIs.
