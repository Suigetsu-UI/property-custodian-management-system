<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$auditSummary = [
    'total' => 0,
    'verified' => 0,
    'damaged' => 0,
    'flagged' => 0,
];

try {
    $summaryRow = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE result = 'Verified') AS verified,
            COUNT(*) FILTER (WHERE result = 'Damaged') AS damaged,
            COUNT(*) FILTER (
                WHERE result IN ('Missing', 'For Investigation')
            ) AS flagged
         FROM audits"
    )->fetch();

    if (is_array($summaryRow)) {
        $auditSummary['total'] = (int) ($summaryRow['total'] ?? 0);
        $auditSummary['verified'] = (int) ($summaryRow['verified'] ?? 0);
        $auditSummary['damaged'] = (int) ($summaryRow['damaged'] ?? 0);
        $auditSummary['flagged'] = (int) ($summaryRow['flagged'] ?? 0);
    }
} catch (Throwable $e) {
    // Keep defaults if query fails
}

include "../../includes/header.php";

?>

<div class="layout">

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-clipboard-check"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-magnifying-glass-location"></i> Stage 5B • Physical Property Verification
            </span>
            <h2>Audit Management</h2>
            <p>Conduct structured room-by-room physical inspections, verify property tags, physical condition, and custodian accountability, and record official audit findings.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <button
            type="button"
            id="openAuditModal"
            class="btn btn-primary"
        >
            <i class="fas fa-plus" aria-hidden="true"></i>
            <span>Add Audit</span>
        </button>
    </div>
</section>

<section class="pcms-module-kpis" aria-label="Audit summary metrics">
    <article class="pcms-module-kpi" data-tone="plum">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Total Audits</span>
            <strong class="pcms-module-kpi-value"><?= $auditSummary['total'] ?></strong>
            <span class="pcms-module-kpi-sub">Recorded physical inspections</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-list-check"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="emerald">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Verified Intact</span>
            <strong class="pcms-module-kpi-value"><?= $auditSummary['verified'] ?></strong>
            <span class="pcms-module-kpi-sub">Tag, location &amp; custody confirmed</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="amber">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Damaged Findings</span>
            <strong class="pcms-module-kpi-value"><?= $auditSummary['damaged'] ?></strong>
            <span class="pcms-module-kpi-sub">Flagged for corrective repair</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-triangle-exclamation"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="rose">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">For Investigation / Missing</span>
            <strong class="pcms-module-kpi-value"><?= $auditSummary['flagged'] ?></strong>
            <span class="pcms-module-kpi-sub">Requires administrative follow-up</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-file-shield"></i></span>
    </article>
</section>

<?php if (($_GET['error'] ?? '') === 'invalid_id'): ?>
<div class="error-message" role="alert">
The Audit ID is invalid or was not issued for this session. Please reopen Add Audit and try again.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset'): ?>
<div class="error-message" role="alert">
Please select a valid registered Asset.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_sold'): ?>
<div class="error-message" role="alert">
Sold Assets are terminal historical records and cannot be changed through Audit.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'delete_forbidden'): ?>
<div class="error-message" role="alert">
Delete Validation Failed: Ongoing or Completed audit records cannot be deleted because they serve as official physical verification evidence.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'save_failed'): ?>
<div class="error-message" role="alert">
The Audit record could not be saved. Please check the entered values and try again.
</div>
<br>
<?php endif; ?>

<form
    method="GET"
    action="search_audit.php"
    class="pcms-filter-card"
>
    <div class="pcms-filter-field pcms-filter-field--search">
        <label for="searchInput">Search Keyword</label>
        <input
            type="search"
            id="searchInput"
            name="search"
            placeholder="Audit ID, Asset, Location, Auditor..."
            value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
        >
    </div>

    <div class="pcms-filter-field">
        <label for="statusFilter">Audit Status</label>
        <select
            id="statusFilter"
            name="status"
        >
            <option value="">All Status</option>
            <option value="Scheduled" <?= (($_GET['status'] ?? '') === 'Scheduled') ? 'selected' : '' ?>>Scheduled</option>
            <option value="Ongoing" <?= (($_GET['status'] ?? '') === 'Ongoing') ? 'selected' : '' ?>>Ongoing</option>
            <option value="Completed" <?= (($_GET['status'] ?? '') === 'Completed') ? 'selected' : '' ?>>Completed</option>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="resultFilter">Verification Result</label>
        <select
            id="resultFilter"
            name="result"
        >
            <option value="">All Results</option>
            <option value="Verified" <?= (($_GET['result'] ?? '') === 'Verified') ? 'selected' : '' ?>>Verified</option>
            <option value="Missing" <?= (($_GET['result'] ?? '') === 'Missing') ? 'selected' : '' ?>>Missing</option>
            <option value="Damaged" <?= (($_GET['result'] ?? '') === 'Damaged') ? 'selected' : '' ?>>Damaged</option>
            <option value="For Investigation" <?= (($_GET['result'] ?? '') === 'For Investigation') ? 'selected' : '' ?>>For Investigation</option>
        </select>
    </div>

    <div class="pcms-filter-actions">
        <button
            type="submit"
            class="btn btn-primary"
        >
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <span>Search</span>
        </button>
        <a href="index.php" class="btn btn-outline">Clear Filters</a>
    </div>
</form>

<?php include "audit_table.php"; ?>

<?php include "audit_modals.php"; ?>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/audit.js?v=<?= filemtime(__DIR__ . '/../../assets/js/audit.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
