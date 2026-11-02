---
name: pcms-capstone-builder
description: Build, fix, debug, and enhance features for the Smart AssetTrack Property Custodian Management System (PCMS) capstone web app. Make sure to use this skill whenever the user asks to add features, implement professor defense revisions, calculate asset depreciation, add AI integration, fix 503 Service Unavailable or HostForge deployment issues, update Inventory, Asset Registry, Procurement, Maintenance, Audit, Disposition, or Reports modules, or run local microservices, even if they do not explicitly mention a skill.
---

# Smart AssetTrack PCMS Capstone Builder Skill

This skill provides the architectural rules, database invariants, and step-by-step workflows required to safely build and upgrade the Smart AssetTrack PCMS web application without breaking its existing 600+ automated test assertions.

## Why These Boundaries Matter

Smart AssetTrack enforces strict service isolation and least-privilege PostgreSQL roles (`pcms_app`, `pcms_procurement_service`, `pcms_property_core_service`) backed by Row-Level Security (RLS). Furthermore, automated contract tests in `tests/` actively scan the codebase and will fail if the web application bypasses the microservices, uses `SELECT *`, or mutates records inside read-only modules. Following the patterns below ensures every feature works seamlessly in the browser and passes all regression suites.

---

## 1. Local & HostForge Server Startup Protocol

When the user asks to open, run, or fix the "Service Unavailable" error on the web app:

1. **Check Environment Files**: Verify `.env`, `services/procurement/.env`, and `services/property_core/.env` exist and have matching bearer tokens (`PROCUREMENT_SERVICE_TOKEN` and `PROPERTY_CORE_SERVICE_TOKEN` >= 32 characters) and `PROPERTY_CORE_ALLOW_WRITES=true`.
2. **Start All Three Runtimes**:
   - Procurement Service: `php -S 127.0.0.1:8101 services/procurement/router.php`
   - Property Core Service: `php -S 127.0.0.1:8102 services/property_core/router.php`
   - Main Web App: `php -S localhost:8000`
3. **Verify Health**: Check `http://127.0.0.1:8101/health` and `http://127.0.0.1:8102/health` to confirm HTTP 200 JSON envelopes before testing the UI at `http://localhost:8000/auth/login.php`.

---

## 2. Module-Specific Implementation Rules

### A. AI Integration & Automated Depreciation Analysis (`modules/ai_insights/` & `services/property_core/`)
- **Why**: The capstone requires non-chatbot, explainable AI decision support that never autonomously alters official school records.
- **How to Implement Depreciation**:
  - Calculate Straight-Line Depreciation using `purchase_cost`, `acquisition_date`, and category `useful_life_months` (from `asset_category_useful_life`).
  - Compute:
    - `age_months` (via `AssetLifecycleCalculator::ageInMonths`)
    - `monthly_depreciation = purchase_cost / useful_life_months`
    - `accumulated_depreciation = min(purchase_cost, monthly_depreciation * age_months)`
    - `current_book_value = max(0.0, purchase_cost - accumulated_depreciation)`
    - `depreciation_rate_percent = min(100, round((accumulated_depreciation / purchase_cost) * 100))`
  - Handle missing `purchase_cost`, missing `acquisition_date`, or unconfigured `useful_life_months` gracefully with clear data-quality notices rather than dividing by zero or assuming defaults.
  - Preserve the exact scoring weights in `scoreAssetAttention()` (`includes/ai_insight_functions.php`) so `tests/ai_insight_scoring_test.php` and `tests/ai_v2_presentation_test.php` continue to pass.
  - Never include `INSERT`, `UPDATE`, or `DELETE` SQL keywords inside `modules/ai_insights/analyze_scenario.php`.

### B. Inventory & Asset Registry (`services/property_core/`, `modules/inventory/`, `modules/asset_registry/`)
- **Why**: `tests/property_core_gate5_ui_cutover_test.php` enforces that `modules/inventory/*.php` and `modules/asset_registry/*.php` never reference `getDbConnection` or `includes/database.php`.
- **How to Implement Changes**:
  - Add new fields (such as `brand`, `model`, `specifications`, or date filters `start_date` / `end_date`) inside `PropertyCoreLifecycleRules`, `PropertyCoreRepository`, and `PropertyCoreApiKernel` first.
  - Never use `SELECT *` in `PropertyCoreRepository.php`—always list explicit columns in `INVENTORY_COLUMNS` and projections.
  - Keep table rows lightweight (`data-inventory-id="INV-xxxxxx"` and `data-asset-id="AST-xxxxxx"`). Never embed `data-record` or `json_encode` payloads in table HTML; fetch full details on demand via `view_inventory.php?format=json` or `view_asset.php?format=json`.
  - Preserve lock ordering on mutations: always lock `inventory` (`FOR UPDATE`) BEFORE locking `assets` to prevent deadlocks.

### C. Procurement Coordination (`services/procurement/`, `modules/procurement/`)
- **Why**: `tests/procurement_service_contract_test.php` scans the entire repository outside `services/procurement/` and fails if any file contains direct SQL referencing the `procurement` table.
- **How to Implement Changes**:
  - Present creation forms clearly as a **Procurement Request** workflow (`Pending` -> `Approved` -> `Delivered` or `Rejected`).
  - Route all reads and writes through `ProcurementServiceClient` -> `ProcurementApiKernel` -> `ProcurementRepository`.
  - Enforce that `Delivered` is a terminal status and requires a valid `delivery_date`.

### D. Preventive Maintenance & Property Audit (`modules/maintenance/`, `modules/audit/`)
- **How to Implement Changes**:
  - In Maintenance, support `Preventive` scheduling with recurring intervals/frequency (e.g., Monthly, Quarterly, Semi-Annual, Annual) and display the calculated next due date.
  - In Audit, capture specific physical verification criteria (e.g., Physical Location Verified, Asset Tag Intact, Physical Condition Notes) alongside the audit result (`Verified`, `For Investigation`, `Damaged`, `Missing`).
  - Whenever records are created or updated, append a dated event to `public.property_events` using `recordPropertyEvent()`.

### E. Delete Validation Across All Modules
- **Why**: Institutional accountability requires preserving historical audit trails and preventing stock corruption.
- **How to Implement Changes**:
  - Require HTTP `POST` and `requireValidAccessCsrfPost()` on all delete routes.
  - Block deletion of:
    - Inventory items linked to any registered Asset (`INVENTORY_LINKED_TO_ASSETS`).
    - Assets that are `Assigned`, `Under Maintenance`, `Lost`, `Sold`, or have existing Maintenance/Audit history (`ASSET_HISTORY_DELETE_FORBIDDEN`).
    - Delivered Procurements or completed Audits/Maintenance records that form part of institutional history.
  - Always show a clear confirmation modal before deletion and display a polite, human-readable error alert when deletion is blocked.

### F. Strict Historical Reports & Signatories (`modules/reports/`)
- **Why**: `tests/report_history_rules_test.php` forbids appending "Current System Snapshot" data or calling `generate*Summary()` inside `view_report.php` and `download_report.php`.
- **How to Implement Changes**:
  - Query exclusively from `public.property_events` within `buildReportDateBounds($startDate, $endDate)` and `getReportEventModules($reportType)`.
  - Include formal signatory blocks at the bottom of `modules/reports/view_report.php` and printable/downloadable layouts:
    - **Prepared By**: Current logged-in user's full name and role (`$_SESSION['user']`)
    - **Verified / Reviewed By**: Property Custodian signature line & date
    - **Approved By**: School Administrator / Director signature line & date

---

## 3. Mandatory Pre-Completion Checklist

Before finishing any task, execute these commands in the terminal:
1. `php tests/procurement_service_contract_test.php`
2. `php tests/property_core_service_contract_test.php`
3. `php tests/property_core_gate5_ui_cutover_test.php`
4. `php tests/ai_insight_scoring_test.php`
5. `php tests/ai_v2_interpretation_test.php`
6. `php tests/ai_v2_presentation_test.php`
7. `php tests/ai_v2_scenario_test.php`
8. `php tests/report_history_rules_test.php`
9. `php tests/asset_disposition_contract_test.php`

If all suites print `passed`, summarize the changes in plain, beginner-friendly language for the user.
