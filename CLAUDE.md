# Smart AssetTrack PCMS — Agent Instructions

You operate within an incrementally extracted hybrid microservices architecture for Smart AssetTrack, an AI-enhanced Property Custodian Management System (PCMS) for St. Agnes Academy of Caloocan built with PHP 8.4+, vanilla JavaScript, HTML/CSS, and Supabase PostgreSQL.

## Core Architectural Boundaries (Always Active)

1. **Three-Runtime Hybrid Architecture**
   - **PCMS Web Core (`localhost:8000`)**: Owns authentication, TOTP MFA, session revocation, RBAC (`Administrator` and `Property Custodian`), Maintenance (`modules/maintenance/`), Audit (`modules/audit/`), Reports (`modules/reports/`), Dashboard (`dashboard.php`), and AI Insights (`modules/ai_insights/`).
   - **Procurement Microservice (`127.0.0.1:8101`, `services/procurement/`)**: Exclusive data path for `public.procurement` using the `pcms_procurement_service` DB role. The main web app must NEVER run direct SQL (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) on `public.procurement`; always route through `includes/procurement_service_client.php`.
   - **Property Core Microservice (`127.0.0.1:8102`, `services/property_core/`)**: Exclusive data path for `public.inventory`, `public.assets`, `asset_lifecycle_settings`, `asset_category_useful_life`, and `asset_dispositions` using the `pcms_property_core_service` DB role. The web UI (`modules/inventory/` and `modules/asset_registry/`) must never call `getDbConnection()` directly; always route through `includes/property_core_service_client.php`.

2. **Non-Chatbot, Read-Only Explainable AI**
   - All AI capabilities (`includes/ai_insight_functions.php`, `includes/ai_v2_recommendations.php`, `includes/ai_v2_scenario.php`, and `modules/ai_insights/`) must remain deterministic, rule-based, explainable decision-support calculations (such as Asset Attention scoring and Straight-Line Depreciation analysis).
   - Never add chatbots, LLM API calls, or autonomous database mutations (`INSERT`, `UPDATE`, `DELETE`) inside AI modules. Always exclude `Sold` assets from active AI portfolios.

3. **Self-Annealing Verification Loop**
   - Whenever you create or modify code, run `php -l <file>` on every modified PHP file and `node --check <file>` on every modified JS file.
   - Run the deterministic PHP contract and regression tests in `tests/` (e.g., `php tests/ai_insight_scoring_test.php`, `php tests/procurement_service_contract_test.php`, `php tests/property_core_gate5_ui_cutover_test.php`, `php tests/report_history_rules_test.php`).
   - If any test or syntax check fails, read the stack trace, fix the code, and re-run the test until it passes before reporting completion to the user.
