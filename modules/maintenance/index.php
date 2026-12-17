<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$viewMode = trim($_GET['view'] ?? '') === 'archived' ? 'archived' : 'active';
$isArchiveView = $viewMode === 'archived';

$summaryCounts = [
    'preventive_scheduled' => 0,
    'upcoming_preventive_due' => 0,
    'in_progress' => 0,
    'completed' => 0,
    'archived' => 0,
];

try {
    $summaryRow = $pdo->query(
        "SELECT
            COUNT(*) FILTER (
                WHERE archived_at IS NULL
                  AND maintenance_type = 'Preventive'
                  AND status = 'Scheduled'
            ) AS preventive_scheduled,
            COUNT(*) FILTER (
                WHERE archived_at IS NULL
                  AND maintenance_type = 'Preventive'
                  AND next_due_date IS NOT NULL
                  AND next_due_date >= CURRENT_DATE
            ) AS upcoming_preventive_due,
            COUNT(*) FILTER (
                WHERE archived_at IS NULL
                  AND status = 'In Progress'
            ) AS in_progress,
            COUNT(*) FILTER (
                WHERE archived_at IS NULL
                  AND status = 'Completed'
            ) AS completed,
            COUNT(*) FILTER (
                WHERE archived_at IS NOT NULL
            ) AS archived
         FROM maintenance"
    )->fetch();

    if (is_array($summaryRow)) {
        $summaryCounts['preventive_scheduled'] = (int) ($summaryRow['preventive_scheduled'] ?? 0);
        $summaryCounts['upcoming_preventive_due'] = (int) ($summaryRow['upcoming_preventive_due'] ?? 0);
        $summaryCounts['in_progress'] = (int) ($summaryRow['in_progress'] ?? 0);
        $summaryCounts['completed'] = (int) ($summaryRow['completed'] ?? 0);
        $summaryCounts['archived'] = (int) ($summaryRow['archived'] ?? 0);
    }
} catch (Throwable $e) {
    // Keep defaults if query fails
}

$searchFilter = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['maintenance_type'] ?? '');
$frequencyFilter = trim($_GET['frequency'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

include "../../includes/header.php";

?>

<div class="layout">

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-screwdriver-wrench"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-calendar-check"></i> Upkeep &amp; Service
            </span>
            <h2>Maintenance</h2>
            <p>Schedule preventive upkeep and log corrective asset repairs.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <?php if (!$isArchiveView): ?>
        <button
            type="button"
            id="openMaintenanceModal"
            class="btn btn-primary"
        >
            <i class="fas fa-plus" aria-hidden="true"></i>
            <span>Add Maintenance</span>
        </button>
        <?php endif; ?>
    </div>
</section>

<nav class="pcms-view-tabs" aria-label="Maintenance views">
    <a href="index.php" class="pcms-view-tab <?= !$isArchiveView ? 'is-active' : '' ?>">
        <i class="fas fa-list" aria-hidden="true"></i>
        <span>Active Schedules</span>
    </a>
    <a href="index.php?view=archived" class="pcms-view-tab <?= $isArchiveView ? 'is-active' : '' ?>">
        <i class="fas fa-box-archive" aria-hidden="true"></i>
        <span>Archive</span>
        <span class="pcms-view-tab-count"><?= (int) $summaryCounts['archived'] ?></span>
    </a>
</nav>

<section class="pcms-module-kpis" aria-label="Maintenance summary metrics">
    <article class="pcms-module-kpi" data-tone="blue">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Preventive</span>
            <strong class="pcms-module-kpi-value"><?= $summaryCounts['preventive_scheduled'] ?></strong>
            <span class="pcms-module-kpi-sub">Scheduled preventive cycles</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-calendar-plus"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="plum">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Upcoming Due</span>
            <strong class="pcms-module-kpi-value"><?= $summaryCounts['upcoming_preventive_due'] ?></strong>
            <span class="pcms-module-kpi-sub">Next recurring due dates tracked</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-clock-rotate-left"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="amber">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">In Progress</span>
            <strong class="pcms-module-kpi-value"><?= $summaryCounts['in_progress'] ?></strong>
            <span class="pcms-module-kpi-sub">Currently undergoing maintenance</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-gears"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="emerald">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Completed</span>
            <strong class="pcms-module-kpi-value"><?= $summaryCounts['completed'] ?></strong>
            <span class="pcms-module-kpi-sub">Finished maintenance logs</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
    </article>
</section>

<?php if (($_GET['error'] ?? '') === 'invalid_id'): ?>
<div class="error-message" role="alert">
The Maintenance ID is invalid or was not issued for this session. Please reopen Add Maintenance and try again.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset'): ?>
<div class="error-message" role="alert">
Please select a valid registered Asset.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_unavailable'): ?>
<div class="error-message" role="alert">
The selected Asset is not currently available for a new Maintenance record.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_sold'): ?>
<div class="error-message" role="alert">
Sold Assets are terminal historical records and cannot be changed through Maintenance.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'delete_forbidden'): ?>
<div class="error-message" role="alert">
Validation Blocked: In-Progress or Completed maintenance records cannot be archived or permanently deleted because they are part of the Asset's official maintenance history.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_archived'): ?>
<div class="error-message" role="alert">
Action Blocked: The parent Asset is currently archived. Restore the Asset before scheduling, updating, or restoring its Maintenance records.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'archived'): ?>
<div class="error-message" role="alert">
Action Blocked: Archived maintenance records cannot be edited. Restore the record first.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'already_archived'): ?>
<div class="error-message" role="alert">
This maintenance record is already in the Archive.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'not_archived'): ?>
<div class="error-message" role="alert">
Only archived maintenance records can be restored or permanently deleted.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'not_found'): ?>
<div class="error-message" role="alert">
The requested Maintenance record was not found.
</div>

<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'save_failed'): ?>
<div class="error-message" role="alert">
The Maintenance record could not be saved. Please check the entered values and try again.
</div>

<?php endif; ?>

<?php if (($_GET['status_msg'] ?? '') === 'archived'): ?>
<div class="success-message" role="status">
Maintenance schedule moved to the Archive.
</div>
<?php elseif (($_GET['status_msg'] ?? '') === 'restored'): ?>
<div class="success-message" role="status">
Maintenance schedule restored to active records.
</div>
<?php elseif (($_GET['status_msg'] ?? '') === 'deleted'): ?>
<div class="success-message" role="status">
Archived maintenance record permanently deleted.
</div>
<?php endif; ?>

<form
    method="GET"
    action="search_maintenance.php"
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
            placeholder="Maintenance ID, Asset Name, Technician..."
            value="<?= htmlspecialchars($searchFilter) ?>"
        >
    </div>

    <div class="pcms-filter-field">
        <label for="typeFilter">Maintenance Type</label>
        <select id="typeFilter" name="maintenance_type" aria-label="Maintenance Type">
            <option value="">All Types</option>
            <option value="Preventive" <?= $typeFilter === 'Preventive' ? 'selected' : '' ?>>Preventive</option>
            <option value="Corrective" <?= $typeFilter === 'Corrective' ? 'selected' : '' ?>>Corrective</option>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="frequencyFilter">Schedule Frequency</label>
        <select id="frequencyFilter" name="frequency" aria-label="Schedule Frequency">
            <option value="">All Frequencies</option>
            <?php foreach (['One-Time', 'Monthly', 'Quarterly', 'Semi-Annual', 'Annual'] as $freqOption): ?>
            <option value="<?= htmlspecialchars($freqOption) ?>" <?= $frequencyFilter === $freqOption ? 'selected' : '' ?>>
                <?= htmlspecialchars($freqOption) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="pcms-filter-field">
        <label for="statusFilter">Workflow Status</label>
        <select id="statusFilter" name="status" aria-label="Maintenance Status">
            <option value="">All Status</option>
            <option value="Scheduled" <?= $statusFilter === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
            <option value="In Progress" <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
            <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
        </select>
    </div>

    <div class="pcms-filter-actions">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <span>Search</span>
        </button>
        <a href="<?= $isArchiveView ? 'index.php?view=archived' : 'index.php' ?>" class="pcms-filter-reset">Reset</a>
    </div>
</form>

<?php include "maintenance_table.php"; ?>
<?php include "maintenance_modals.php"; ?>

</div>
</div>

<script src="<?= BASE_URL ?>assets/js/asset_typeahead.js?v=<?= filemtime(__DIR__ . '/../../assets/js/asset_typeahead.js') ?>"></script>
<script src="<?= BASE_URL ?>assets/js/maintenance.js?v=<?= filemtime(__DIR__ . '/../../assets/js/maintenance.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
