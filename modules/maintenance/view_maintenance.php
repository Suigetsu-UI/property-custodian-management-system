<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1
        ]
    ]
);

$maintenance = null;

if ($id !== false) {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        "SELECT
            m.*,
            a.asset_id AS asset_business_id,
            a.asset_name AS current_asset_name,
            a.category AS current_category,
            a.custodian AS current_custodian
         FROM maintenance m
         JOIN assets a
           ON a.id = m.asset_id
         WHERE m.id = :id"
    );

    $stmt->execute([
        'id' => $id
    ]);

    $maintenance =
        $stmt->fetch() ?: null;
}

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
            <h2><?= htmlspecialchars($maintenance['maintenance_id'] ?? 'Maintenance Details') ?></h2>
            <p>Preventive maintenance schedule, technician checklist, and service resolution.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to Maintenance</span>
        </a>
    </div>
</section>

<div class="pcms-fallback-card">
<?php if ($maintenance): ?>

<div class="pcms-table-scroll pcms-card-table-shell">
<table class="asset-table">

<tr>
<th style="width:220px;">Maintenance ID</th>
<td><?= htmlspecialchars($maintenance['maintenance_id']) ?></td>
</tr>

<tr>
<th>Asset ID</th>
<td><?= htmlspecialchars($maintenance['asset_business_id']) ?></td>
</tr>

<tr>
<th>Asset Name</th>
<td><?= htmlspecialchars($maintenance['current_asset_name']) ?></td>
</tr>

<tr>
<th>Category</th>
<td><?= htmlspecialchars($maintenance['current_category'] ?? $maintenance['category_snap'] ?? '—') ?></td>
</tr>

<tr>
<th>Custodian</th>
<td>
<?= !empty($maintenance['current_custodian'])
    ? htmlspecialchars($maintenance['current_custodian'])
    : 'Not Assigned' ?>
</td>
</tr>

<tr>
<th>Maintenance Type</th>
<td><?= htmlspecialchars($maintenance['maintenance_type']) ?></td>
</tr>

<tr>
<th>Schedule Frequency</th>
<td><?= htmlspecialchars($maintenance['frequency'] ?? 'One-Time') ?></td>
</tr>

<tr>
<th>Scheduled Date</th>
<td><?= htmlspecialchars($maintenance['scheduled_date'] ?? '') ?></td>
</tr>

<tr>
<th>Next Preventive Due Date</th>
<td><?= !empty($maintenance['next_due_date']) ? htmlspecialchars($maintenance['next_due_date']) : '—' ?></td>
</tr>

<tr>
<th>Assigned Technician</th>
<td><?= !empty($maintenance['assigned_technician']) ? htmlspecialchars($maintenance['assigned_technician']) : '—' ?></td>
</tr>

<tr>
<th>Maintenance Task Checklist</th>
<td style="white-space:pre-line;"><?= !empty($maintenance['maintenance_checklist']) ? htmlspecialchars($maintenance['maintenance_checklist']) : '—' ?></td>
</tr>

<tr>
<th>Status</th>
<td><?= htmlspecialchars($maintenance['status']) ?></td>
</tr>

</table>
</div>

<?php else: ?>

<div class="error-message" role="alert">Maintenance record not found.</div>

<?php endif; ?>
</div>

</div>

</div>

<?php include "../../includes/footer.php"; ?>
