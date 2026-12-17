<?php

require_once __DIR__ . "/../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$isEdit =
    isset($maintenance) &&
    is_array($maintenance);

$formAction = $isEdit
    ? "edit_maintenance.php"
    : "save_maintenance.php";

$maintenanceIdValue = $isEdit
    ? ($maintenance['maintenance_id'] ?? '')
    : ($maintenanceIdForForm ?? '');

$availableAssets = [];

if (!$isEdit) {
    $assetStmt = $pdo->query(
        "SELECT
            id,
            asset_id,
            asset_name,
            category,
            custodian,
            status
         FROM assets
         WHERE archived_at IS NULL
           AND status IN ('Available', 'Assigned')
         ORDER BY id ASC"
    );

    $availableAssets = $assetStmt->fetchAll();
}

$selectedType = $maintenance['maintenance_type'] ?? 'Preventive';
$selectedFrequency = $maintenance['frequency'] ?? ($selectedType === 'Preventive' ? 'Quarterly' : 'One-Time');
$checklistPlaceholder = "1. Physical cleaning & dust removal\n2. Power & cable safety check\n3. Hardware/functional diagnostics\n4. Preventive calibration";

?>

<form
    class="asset-form"
    method="POST"
    action="<?= htmlspecialchars($formAction) ?>"
>

<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<?php if ($isEdit): ?>
<input type="hidden" name="id" value="<?= (int) $maintenance['id'] ?>">
<?php endif; ?>

<h2><?= $isEdit ? 'Edit Maintenance' : 'Schedule Preventive / Corrective Maintenance' ?></h2>

<div class="form-row">
<label>Maintenance ID</label>
<input
    type="text"
    id="maintenanceID"
    name="maintenance_id"
    value="<?= htmlspecialchars($maintenanceIdValue) ?>"
    readonly
>
</div>

<div class="form-row">
<label>Registered Asset</label>

<?php if ($isEdit): ?>
<input
    type="text"
    value="<?= htmlspecialchars(
        ($maintenance['asset_business_id'] ?? '') .
        ' - ' .
        ($maintenance['current_asset_name'] ?? $maintenance['asset_name_snap'] ?? '')
    ) ?>"
    readonly
>
<input
    type="hidden"
    name="asset_id"
    value="<?= (int) $maintenance['asset_id'] ?>"
>
<?php else: ?>
<select
    name="asset_id"
    id="maintenanceAssetSelect"
    required
>
<option value="">Select Registered Asset</option>
<?php foreach ($availableAssets as $asset): ?>
<option
    value="<?= (int) $asset['id'] ?>"
    data-name="<?= htmlspecialchars($asset['asset_name']) ?>"
    data-category="<?= htmlspecialchars($asset['category']) ?>"
    data-custodian="<?= htmlspecialchars($asset['custodian'] ?? '') ?>"
    data-status="<?= htmlspecialchars($asset['status']) ?>"
>
    <?= htmlspecialchars(
        $asset['asset_id'] .
        ' - ' .
        $asset['asset_name']
    ) ?>
</option>
<?php endforeach; ?>
</select>
<?php endif; ?>
</div>

<div class="form-row">
<label>Asset Name</label>
<input
    type="text"
    id="maintenanceAssetName"
    name="asset_name"
    value="<?= htmlspecialchars(
        $maintenance['current_asset_name']
            ?? $maintenance['asset_name_snap']
            ?? ''
    ) ?>"
    readonly
    placeholder="Auto-filled from Asset Registry"
>
</div>

<div class="form-row">
<label>Category</label>
<input
    type="text"
    id="maintenanceCategory"
    name="category"
    value="<?= htmlspecialchars(
        $maintenance['current_category']
            ?? $maintenance['category_snap']
            ?? ''
    ) ?>"
    readonly
    placeholder="Auto-filled from Asset Registry"
>
</div>

<div class="form-row">
<label>Custodian</label>
<input
    type="text"
    id="maintenanceCustodian"
    name="custodian"
    value="<?= htmlspecialchars(
        $maintenance['current_custodian']
            ?? $maintenance['custodian_snap']
            ?? ''
    ) ?>"
    readonly
    placeholder="Not Assigned"
>
</div>

<div class="form-row">
<label>Current Asset Status</label>
<input
    type="text"
    id="maintenanceAssetStatus"
    value="<?= htmlspecialchars(
        $maintenance['current_asset_status'] ?? ''
    ) ?>"
    readonly
    placeholder="Auto-filled from Asset Registry"
>
</div>

<div class="form-row">
<label>Maintenance Type</label>
<select name="maintenance_type" id="maintenanceType" required>
<option value="Preventive" <?= ($selectedType === 'Preventive') ? 'selected' : '' ?>>Preventive</option>
<option value="Corrective" <?= ($selectedType === 'Corrective') ? 'selected' : '' ?>>Corrective</option>
</select>
</div>

<div class="form-row">
<label>Schedule Frequency</label>
<select name="frequency" id="maintenanceFrequency" required>
<?php foreach (['Quarterly', 'Monthly', 'Semi-Annual', 'Annual', 'One-Time'] as $freq): ?>
<option value="<?= htmlspecialchars($freq) ?>" <?= ($selectedFrequency === $freq) ? 'selected' : '' ?>>
    <?= htmlspecialchars($freq) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>Scheduled Date</label>
<input
    type="date"
    id="maintenanceDate"
    name="scheduled_date"
    value="<?= htmlspecialchars($maintenance['scheduled_date'] ?? '') ?>"
    required
>
</div>

<div class="form-row">
<label>Next Preventive Due Date</label>
<input
    type="date"
    id="maintenanceNextDueDate"
    name="next_due_date"
    value="<?= htmlspecialchars($maintenance['next_due_date'] ?? '') ?>"
>
</div>

<div class="form-row">
<label>Assigned Technician / Personnel</label>
<div class="pcms-preset-bar" style="margin-bottom:6px;">
    <button type="button" class="pcms-preset-chip" data-tech-preset="ICT Maintenance Technician" data-target="maintenanceTechnician">👨‍💻 ICT Tech</button>
    <button type="button" class="pcms-preset-chip" data-tech-preset="Facilities &amp; General Services" data-target="maintenanceTechnician">🏢 Facilities Team</button>
    <button type="button" class="pcms-preset-chip" data-tech-preset="Lab Equipment Specialist" data-target="maintenanceTechnician">🔬 Lab Specialist</button>
    <button type="button" class="pcms-preset-chip" data-tech-preset="Authorized Service Center" data-target="maintenanceTechnician">🛠️ Authorized Center</button>
</div>
<input
    type="text"
    id="maintenanceTechnician"
    name="assigned_technician"
    maxlength="150"
    value="<?= htmlspecialchars($maintenance['assigned_technician'] ?? '') ?>"
    placeholder="e.g., ICT Maintenance Technician"
>
</div>

<div class="form-row">
<label>Preventive Maintenance Schedule &amp; Task Checklist</label>
<div class="pcms-preset-bar" style="margin-bottom:6px;">
    <span class="pcms-preset-label">⚡ 1-Click Checklists:</span>
    <button type="button" class="pcms-preset-chip" data-checklist-preset="preventive_it" data-target="maintenanceChecklist">💻 IT / Computer PM</button>
    <button type="button" class="pcms-preset-chip" data-checklist-preset="preventive_facility" data-target="maintenanceChecklist">🪑 Equipment / Furniture</button>
    <button type="button" class="pcms-preset-chip" data-checklist-preset="corrective_repair" data-target="maintenanceChecklist">🔧 Corrective Repair</button>
</div>
<textarea
    id="maintenanceChecklist"
    name="maintenance_checklist"
    rows="4"
    placeholder="<?= htmlspecialchars($checklistPlaceholder) ?>"
><?= htmlspecialchars($maintenance['maintenance_checklist'] ?? '') ?></textarea>
</div>

<div class="form-row">
<label>Status</label>
<select name="status" required>
<option value="Scheduled" <?= (($maintenance['status'] ?? '') === 'Scheduled') ? 'selected' : '' ?>>Scheduled</option>
<option value="In Progress" <?= (($maintenance['status'] ?? '') === 'In Progress') ? 'selected' : '' ?>>In Progress</option>
<option value="Completed" <?= (($maintenance['status'] ?? '') === 'Completed') ? 'selected' : '' ?>>Completed</option>
</select>
</div>

<button
    type="submit"
    class="btn btn-primary"
>
    <?= $isEdit ? 'Update Maintenance' : 'Save Maintenance' ?>
</button>

</form>
