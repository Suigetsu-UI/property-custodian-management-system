<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$viewMode = trim($_GET['view'] ?? '') === 'archived' ? 'archived' : 'active';
$isArchiveView = $viewMode === 'archived';

$auditSummary = [
    'total' => 0,
    'verified' => 0,
    'damaged' => 0,
    'flagged' => 0,
    'archived' => 0,
];

try {
    $summaryRow = $pdo->query(
        "SELECT
            COUNT(*) FILTER (WHERE archived_at IS NULL) AS total,
            COUNT(*) FILTER (WHERE archived_at IS NULL AND result = 'Verified') AS verified,
            COUNT(*) FILTER (WHERE archived_at IS NULL AND result = 'Damaged') AS damaged,
            COUNT(*) FILTER (
                WHERE archived_at IS NULL AND result IN ('Missing', 'For Investigation')
            ) AS flagged,
            COUNT(*) FILTER (WHERE archived_at IS NOT NULL) AS archived
         FROM audits"
    )->fetch();

    if (is_array($summaryRow)) {
        $auditSummary['total'] = (int) ($summaryRow['total'] ?? 0);
        $auditSummary['verified'] = (int) ($summaryRow['verified'] ?? 0);
        $auditSummary['damaged'] = (int) ($summaryRow['damaged'] ?? 0);
        $auditSummary['flagged'] = (int) ($summaryRow['flagged'] ?? 0);
        $auditSummary['archived'] = (int) ($summaryRow['archived'] ?? 0);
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
                <i class="fas fa-magnifying-glass-location"></i> Physical Verification
            </span>
            <h2>Property Audits</h2>
            <p>Verify asset locations, barcode tags, and physical conditions.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <?php if (!$isArchiveView): ?>
        <button
            type="button"
            id="openAuditModal"
            class="btn btn-primary"
        >
            <i class="fas fa-plus" aria-hidden="true"></i>
            <span>Add Audit</span>
        </button>
        <?php endif; ?>
    </div>
</section>

<nav class="pcms-view-tabs" aria-label="Audit views">
    <a href="index.php" class="pcms-view-tab <?= !$isArchiveView ? 'is-active' : '' ?>">
        <i class="fas fa-list" aria-hidden="true"></i>
        <span>Active Audits</span>
    </a>
    <a href="index.php?view=archived" class="pcms-view-tab <?= $isArchiveView ? 'is-active' : '' ?>">
        <i class="fas fa-box-archive" aria-hidden="true"></i>
        <span>Archive</span>
        <span class="pcms-view-tab-count"><?= (int) $auditSummary['archived'] ?></span>
    </a>
</nav>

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
            <span class="pcms-module-kpi-label">Verified</span>
            <strong class="pcms-module-kpi-value"><?= $auditSummary['verified'] ?></strong>
            <span class="pcms-module-kpi-sub">Tag, location &amp; custody confirmed</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="amber">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Damaged</span>
            <strong class="pcms-module-kpi-value"><?= $auditSummary['damaged'] ?></strong>
            <span class="pcms-module-kpi-sub">Flagged for corrective repair</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-triangle-exclamation"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="rose">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Flagged</span>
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

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset'): ?>
<div class="error-message" role="alert">
Please select a valid registered Asset.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_sold'): ?>
<div class="error-message" role="alert">
Sold Assets are terminal historical records and cannot be changed through Audit.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'delete_forbidden'): ?>
<div class="error-message" role="alert">
Validation Blocked: Ongoing or Completed audit records cannot be archived or permanently deleted because they serve as official physical verification evidence.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_archived'): ?>
<div class="error-message" role="alert">
Action Blocked: The parent Asset is currently archived. Restore the Asset before scheduling, updating, or restoring its Audit records.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'archived'): ?>
<div class="error-message" role="alert">
Action Blocked: Archived audit records cannot be edited. Restore the record first.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'already_archived'): ?>
<div class="error-message" role="alert">
This audit record is already in the Archive.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'not_archived'): ?>
<div class="error-message" role="alert">
Only archived audit records can be restored or permanently deleted.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'not_found'): ?>
<div class="error-message" role="alert">
The requested Audit record was not found.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'save_failed'): ?>
<div class="error-message" role="alert">
The Audit record could not be saved. Please check the entered values and try again.
</div>

<?php endif; ?>

<?php if (($_GET['status_msg'] ?? '') === 'archived'): ?>
<div class="success-message" role="status">
Audit record moved to the Archive.
</div>
<?php elseif (($_GET['status_msg'] ?? '') === 'restored'): ?>
<div class="success-message" role="status">
Audit record restored to active records.
</div>
<?php elseif (($_GET['status_msg'] ?? '') === 'deleted'): ?>
<div class="success-message" role="status">
Archived audit record permanently deleted.
</div>
<?php endif; ?>

<form
    method="GET"
    action="search_audit.php"
    class="pcms-filter-card"
>
    <?php if ($isArchiveView): ?>
    <input type="hidden" name="view" value="archived">
    <?php endif; ?>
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
        <a href="<?= $isArchiveView ? 'index.php?view=archived' : 'index.php' ?>" class="pcms-filter-reset">Reset</a>
    </div>
</form>

<?php include "audit_table.php"; ?>

<?php include "audit_modals.php"; ?>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/audit.js?v=<?= filemtime(__DIR__ . '/../../assets/js/audit.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
