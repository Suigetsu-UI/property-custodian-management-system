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

$audit = null;

if ($id !== false) {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        "SELECT
            au.*,
            a.asset_id AS asset_business_id,
            a.location AS current_location
         FROM audits au
         JOIN assets a
           ON a.id = au.asset_id
         WHERE au.id = :id"
    );

    $stmt->execute([
        'id' => $id
    ]);

    $audit =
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
            <i class="fas fa-clipboard-check"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-magnifying-glass-location"></i> Physical Verification Record
            </span>
            <h2><?= htmlspecialchars($audit['audit_id'] ?? 'Audit Inspection') ?></h2>
            <p>Physical room verification, barcode tag integrity, and custodian confirmation.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to Property Audits</span>
        </a>
    </div>
</section>

<div class="pcms-fallback-card">
<?php if ($audit): ?>

<div class="pcms-table-scroll pcms-card-table-shell">
<table class="asset-table">

<tr>
<th style="width:240px;">Audit ID</th>
<td><span class="pcms-id-pill"><?= htmlspecialchars($audit['audit_id']) ?></span></td>
</tr>

<tr>
<th>Asset ID</th>
<td><?= htmlspecialchars($audit['asset_business_id']) ?></td>
</tr>

<tr>
<th>Asset Name</th>
<td><strong><?= htmlspecialchars($audit['asset_name_snap']) ?></strong></td>
</tr>

<tr>
<th>Category</th>
<td><?= htmlspecialchars($audit['category_snap'] ?? '—') ?></td>
</tr>

<tr>
<th>Custodian</th>
<td>
<?= !empty($audit['custodian_snap'])
    ? htmlspecialchars($audit['custodian_snap'])
    : 'Not Assigned' ?>
</td>
</tr>

<tr>
<th>Actual Location Inspected</th>
<td><?= htmlspecialchars($audit['audited_location'] ?? $audit['current_location'] ?? '—') ?></td>
</tr>

<tr>
<th>Asset Tag / Barcode Check</th>
<td><?= htmlspecialchars($audit['tag_verified'] ?? 'Verified Intact') ?></td>
</tr>

<tr>
<th>Physical Condition Specification</th>
<td><?= htmlspecialchars($audit['physical_condition'] ?? 'Good / Operational') ?></td>
</tr>

<tr>
<th>Auditor</th>
<td><?= htmlspecialchars($audit['auditor']) ?></td>
</tr>

<tr>
<th>Audit Date</th>
<td><?= htmlspecialchars($audit['audit_date']) ?></td>
</tr>

<tr>
<th>Status</th>
<td><span class="pcms-status-badge" data-status="<?= htmlspecialchars(strtolower(str_replace(' ', '-', (string)$audit['status']))) ?>"><?= htmlspecialchars($audit['status']) ?></span></td>
</tr>

<tr>
<th>Result</th>
<td><span class="pcms-status-badge" data-status="<?= htmlspecialchars(strtolower(str_replace(' ', '-', (string)$audit['result']))) ?>"><?= htmlspecialchars($audit['result']) ?></span></td>
</tr>

<tr>
<th>Specific Audit Findings</th>
<td style="white-space:pre-line;"><?= !empty($audit['specific_findings']) ? htmlspecialchars($audit['specific_findings']) : '—' ?></td>
</tr>

<tr>
<th>Remarks</th>
<td><?= !empty($audit['remarks']) ? htmlspecialchars($audit['remarks']) : '—' ?></td>
</tr>

</table>
</div>

<?php else: ?>

<div class="error-message" role="alert">Audit record not found.</div>

<?php endif; ?>
</div>

</div>

</div>

<?php include "../../includes/footer.php"; ?>
