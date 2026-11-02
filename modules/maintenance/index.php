<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$summaryCounts = [
    'preventive_scheduled' => 0,
    'upcoming_preventive_due' => 0,
    'in_progress' => 0,
    'completed' => 0,
];

try {
    $summaryRow = $pdo->query(
        "SELECT
            COUNT(*) FILTER (
                WHERE maintenance_type = 'Preventive'
                  AND status = 'Scheduled'
            ) AS preventive_scheduled,
            COUNT(*) FILTER (
                WHERE maintenance_type = 'Preventive'
                  AND next_due_date IS NOT NULL
                  AND next_due_date >= CURRENT_DATE
            ) AS upcoming_preventive_due,
            COUNT(*) FILTER (
                WHERE status = 'In Progress'
            ) AS in_progress,
            COUNT(*) FILTER (
                WHERE status = 'Completed'
            ) AS completed
         FROM maintenance"
    )->fetch();

    if (is_array($summaryRow)) {
        $summaryCounts['preventive_scheduled'] = (int) ($summaryRow['preventive_scheduled'] ?? 0);
        $summaryCounts['upcoming_preventive_due'] = (int) ($summaryRow['upcoming_preventive_due'] ?? 0);
        $summaryCounts['in_progress'] = (int) ($summaryRow['in_progress'] ?? 0);
        $summaryCounts['completed'] = (int) ($summaryRow['completed'] ?? 0);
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

<h1>Maintenance Management</h1>
<p class="section-heading" style="margin-top:4px;color:#4b5563;">Preventive Maintenance Scheduling &amp; Corrective Repair Tracking</p>

<hr>

<br>

<?php if (($_GET['error'] ?? '') === 'invalid_id'): ?>
<div class="error-message" role="alert">
The Maintenance ID is invalid or was not issued for this session. Please reopen Add Maintenance and try again.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset'): ?>
<div class="error-message" role="alert">
Please select a valid registered Asset.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_unavailable'): ?>
<div class="error-message" role="alert">
The selected Asset is not currently available for a new Maintenance record.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_sold'): ?>
<div class="error-message" role="alert">
Sold Assets are terminal historical records and cannot be changed through Maintenance.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'delete_forbidden'): ?>
<div class="error-message" role="alert">
Delete Validation Failed: In-Progress or Completed maintenance records cannot be deleted because they are part of the Asset's official maintenance history.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'save_failed'): ?>
<div class="error-message" role="alert">
The Maintenance record could not be saved. Please check the entered values and try again.
</div>
<br>
<?php endif; ?>

<div class="dashboard-cards" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px;">
    <div class="card" style="padding:16px;border-left:4px solid #2563eb;background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
        <div style="font-size:0.85rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Preventive Scheduled</div>
        <div style="font-size:1.75rem;font-weight:700;color:#1e3a8a;margin-top:4px;"><?= $summaryCounts['preventive_scheduled'] ?></div>
        <small style="color:#4b5563;">Scheduled preventive cycles</small>
    </div>
    <div class="card" style="padding:16px;border-left:4px solid #0d9488;background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
        <div style="font-size:0.85rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Upcoming Preventive Due</div>
        <div style="font-size:1.75rem;font-weight:700;color:#115e59;margin-top:4px;"><?= $summaryCounts['upcoming_preventive_due'] ?></div>
        <small style="color:#4b5563;">Next recurring due dates tracked</small>
    </div>
    <div class="card" style="padding:16px;border-left:4px solid #d97706;background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
        <div style="font-size:0.85rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Active / In Progress</div>
        <div style="font-size:1.75rem;font-weight:700;color:#92400e;margin-top:4px;"><?= $summaryCounts['in_progress'] ?></div>
        <small style="color:#4b5563;">Currently undergoing maintenance</small>
    </div>
    <div class="card" style="padding:16px;border-left:4px solid #16a34a;background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
        <div style="font-size:0.85rem;color:#6b7280;font-weight:600;text-transform:uppercase;">Completed</div>
        <div style="font-size:1.75rem;font-weight:700;color:#166534;margin-top:4px;"><?= $summaryCounts['completed'] ?></div>
        <small style="color:#4b5563;">Finished maintenance logs</small>
    </div>
</div>

<div class="search-toolbar">

<form
    method="GET"
    action="search_maintenance.php"
    style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;"
>

<input
    type="text"
    id="searchInput"
    name="search"
    placeholder="Search by Maintenance ID, Asset Name, Technician..."
    value="<?= htmlspecialchars($searchFilter) ?>"
>

<select id="typeFilter" name="maintenance_type" aria-label="Maintenance Type">
    <option value="">All Types</option>
    <option value="Preventive" <?= $typeFilter === 'Preventive' ? 'selected' : '' ?>>Preventive</option>
    <option value="Corrective" <?= $typeFilter === 'Corrective' ? 'selected' : '' ?>>Corrective</option>
</select>

<select id="frequencyFilter" name="frequency" aria-label="Schedule Frequency">
    <option value="">All Frequencies</option>
    <?php foreach (['One-Time', 'Monthly', 'Quarterly', 'Semi-Annual', 'Annual'] as $freqOption): ?>
    <option value="<?= htmlspecialchars($freqOption) ?>" <?= $frequencyFilter === $freqOption ? 'selected' : '' ?>>
        <?= htmlspecialchars($freqOption) ?>
    </option>
    <?php endforeach; ?>
</select>

<select id="statusFilter" name="status" aria-label="Maintenance Status">
    <option value="">All Status</option>
    <option value="Scheduled" <?= $statusFilter === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
    <option value="In Progress" <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
    <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
</select>

<button type="submit" class="btn btn-outline">Search</button>
<a href="index.php" class="btn btn-outline">Clear Filters</a>

</form>

<button
    type="button"
    id="openMaintenanceModal"
    class="btn btn-primary"
>
Add Maintenance
</button>

</div>

<br>

<?php include "maintenance_table.php"; ?>

<?php include "maintenance_modals.php"; ?>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/maintenance.js?v=<?= filemtime(__DIR__ . '/../../assets/js/maintenance.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
