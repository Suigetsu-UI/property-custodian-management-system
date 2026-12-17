<?php
require_once __DIR__ . "/../../auth/check_auth.php";

if (!isset($maintenanceAssets)) {
    require_once __DIR__ . "/../../includes/database.php";
    $maintenancePdo = getDbConnection();
    $maintenanceAssets = $maintenancePdo->query(
        "SELECT id, asset_id, asset_name, category, custodian, status FROM assets WHERE archived_at IS NULL AND status IN ('Available', 'Assigned') ORDER BY id ASC"
    )->fetchAll();
}
$maintenanceTypes = ['Preventive', 'Corrective'];
$maintenanceFrequencies = ['Quarterly', 'Monthly', 'Semi-Annual', 'Annual', 'One-Time'];
$maintenanceStatuses = ['Scheduled', 'In Progress', 'Completed'];
$checklistPlaceholder = "1. Physical cleaning & dust removal\n2. Power & cable safety check\n3. Hardware/functional diagnostics\n4. Preventive calibration";
?>

<div id="maintenanceModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="addMaintenanceTitle">
<div class="modal-content pcms-modal-dialog"><form id="addMaintenanceForm" class="pcms-modal-form" method="POST" action="save_maintenance.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Maintenance</span><h2 id="addMaintenanceTitle">Schedule Preventive / Corrective Maintenance</h2><p>Schedule recurring preventive maintenance or log corrective service for an eligible registered Asset.</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Add Maintenance"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body"><div class="pcms-form-grid">
    <div class="form-row"><label for="maintenanceID">Maintenance ID</label><input type="text" id="maintenanceID" name="maintenance_id" readonly></div>
    <div class="form-row"><label for="maintenanceAssetSelect">Registered Asset</label><select id="maintenanceAssetSelect" name="asset_id" required><option value="">Select Registered Asset</option><?php foreach ($maintenanceAssets as $asset): ?><option value="<?= (int) $asset['id'] ?>" data-name="<?= htmlspecialchars($asset['asset_name']) ?>" data-category="<?= htmlspecialchars($asset['category']) ?>" data-custodian="<?= htmlspecialchars($asset['custodian'] ?? '') ?>" data-status="<?= htmlspecialchars($asset['status']) ?>"><?= htmlspecialchars($asset['asset_id'] . ' - ' . $asset['asset_name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="maintenanceAssetName">Asset Name</label><input type="text" id="maintenanceAssetName" name="asset_name" readonly placeholder="Auto-filled from Asset Registry"></div>
    <div class="form-row"><label for="maintenanceCategory">Category</label><input type="text" id="maintenanceCategory" name="category" readonly placeholder="Auto-filled from Asset Registry"></div>
    <div class="form-row"><label for="maintenanceCustodian">Custodian</label><input type="text" id="maintenanceCustodian" name="custodian" readonly placeholder="Not Assigned"></div>
    <div class="form-row"><label for="maintenanceAssetStatus">Current Asset Status</label><input type="text" id="maintenanceAssetStatus" readonly placeholder="Auto-filled from Asset Registry"></div>
    <div class="form-row"><label for="maintenanceType">Maintenance Type</label><select id="maintenanceType" name="maintenance_type" required><?php foreach ($maintenanceTypes as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="maintenanceFrequency">Schedule Frequency</label><select id="maintenanceFrequency" name="frequency" required><?php foreach ($maintenanceFrequencies as $freq): ?><option value="<?= htmlspecialchars($freq) ?>" <?= $freq === 'Quarterly' ? 'selected' : '' ?>><?= htmlspecialchars($freq) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="maintenanceDate">Scheduled Date</label><input type="date" id="maintenanceDate" name="scheduled_date" required></div>
    <div class="form-row"><label for="maintenanceNextDueDate">Next Preventive Due Date</label><input type="date" id="maintenanceNextDueDate" name="next_due_date"><small class="pcms-form-hint">Auto-calculated for Preventive schedules (+1m / +3m / +6m / +1y).</small></div>
    <div class="form-row">
        <label for="maintenanceTechnician">Assigned Technician / Personnel</label>
        <div class="pcms-preset-bar" style="margin-bottom:6px;">
            <button type="button" class="pcms-preset-chip" data-tech-preset="ICT Maintenance Technician" data-target="maintenanceTechnician">👨‍💻 ICT Tech</button>
            <button type="button" class="pcms-preset-chip" data-tech-preset="Facilities &amp; General Services" data-target="maintenanceTechnician">🏢 Facilities Team</button>
            <button type="button" class="pcms-preset-chip" data-tech-preset="Lab Equipment Specialist" data-target="maintenanceTechnician">🔬 Lab Specialist</button>
            <button type="button" class="pcms-preset-chip" data-tech-preset="Authorized Service Center" data-target="maintenanceTechnician">🛠️ Authorized Center</button>
        </div>
        <input type="text" id="maintenanceTechnician" name="assigned_technician" maxlength="150" placeholder="e.g., ICT Maintenance Technician">
    </div>
    <div class="form-row"><label for="maintenanceStatus">Status</label><select id="maintenanceStatus" name="status" required><?php foreach ($maintenanceStatuses as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row pcms-form-span-2">
        <label for="maintenanceChecklist">Preventive Maintenance Schedule &amp; Task Checklist</label>
        <div class="pcms-preset-bar" style="margin-bottom:6px;">
            <span class="pcms-preset-label">⚡ 1-Click Checklists:</span>
            <button type="button" class="pcms-preset-chip" data-checklist-preset="preventive_it" data-target="maintenanceChecklist">💻 IT / Computer PM</button>
            <button type="button" class="pcms-preset-chip" data-checklist-preset="preventive_facility" data-target="maintenanceChecklist">🪑 Equipment / Furniture</button>
            <button type="button" class="pcms-preset-chip" data-checklist-preset="corrective_repair" data-target="maintenanceChecklist">🔧 Corrective Repair</button>
        </div>
        <textarea id="maintenanceChecklist" name="maintenance_checklist" rows="3" placeholder="<?= htmlspecialchars($checklistPlaceholder) ?>"></textarea>
    </div>
</div></div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary">Save Maintenance</button></footer>
</form></div></div>

<div id="viewMaintenanceModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="viewMaintenanceTitle">
<div class="modal-content pcms-modal-dialog">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Maintenance</span><div class="pcms-modal-title-row"><h2 id="viewMaintenanceTitle">Maintenance Details</h2><span id="viewMaintenanceStatus" class="pcms-status-badge">Scheduled</span></div><p id="viewMaintenanceSubtitle">Maintenance record information</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Maintenance Details"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body"><section class="pcms-detail-section"><h3>Asset Information</h3><dl class="pcms-detail-grid">
    <div><dt>Maintenance ID</dt><dd data-maintenance-view="maintenance_id">—</dd></div><div><dt>Asset ID</dt><dd data-maintenance-view="asset_business_id">—</dd></div>
    <div><dt>Asset Name</dt><dd data-maintenance-view="current_asset_name">—</dd></div><div><dt>Category</dt><dd data-maintenance-view="current_category">—</dd></div>
    <div class="pcms-detail-span-2"><dt>Custodian</dt><dd data-maintenance-view="current_custodian">Not Assigned</dd></div>
</dl></section>
<section class="pcms-detail-section"><h3>Preventive Schedule &amp; Task Details</h3><dl class="pcms-detail-grid">
    <div><dt>Maintenance Type</dt><dd data-maintenance-view="maintenance_type">—</dd></div><div><dt>Schedule Frequency</dt><dd data-maintenance-view="frequency">—</dd></div>
    <div><dt>Scheduled Date</dt><dd data-maintenance-view="scheduled_date">—</dd></div><div><dt>Next Preventive Due Date</dt><dd data-maintenance-view="next_due_date">—</dd></div>
    <div><dt>Assigned Technician</dt><dd data-maintenance-view="assigned_technician">—</dd></div><div><dt>Status</dt><dd data-maintenance-view="status">—</dd></div>
    <div class="pcms-detail-span-2"><dt>Maintenance Task Checklist</dt><dd data-maintenance-view="maintenance_checklist" style="white-space:pre-line;">—</dd></div>
</dl></section></div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Close</button><button type="button" class="btn btn-warning" id="editMaintenanceFromView" <?= !empty($isArchiveView) ? 'hidden' : '' ?>>Edit Maintenance</button></footer>
</div></div>

<div id="editMaintenanceModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="editMaintenanceTitle">
<div class="modal-content pcms-modal-dialog"><form id="editMaintenanceForm" class="pcms-modal-form" method="POST" action="edit_maintenance.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" id="editMaintenanceRowID" name="id">
<input type="hidden" id="editMaintenanceAssetID" name="asset_id">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Maintenance</span><h2 id="editMaintenanceTitle">Edit Maintenance</h2><p>The linked Asset remains fixed while preventive schedule, technician, and status are updated.</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Edit Maintenance"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body"><div class="pcms-form-grid">
    <div class="form-row"><label for="editMaintenanceID">Maintenance ID</label><input type="text" id="editMaintenanceID" readonly></div>
    <div class="form-row"><label for="editMaintenanceAsset">Registered Asset</label><input type="text" id="editMaintenanceAsset" readonly></div>
    <div class="form-row"><label for="editMaintenanceType">Maintenance Type</label><select id="editMaintenanceType" name="maintenance_type" required><?php foreach ($maintenanceTypes as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="editMaintenanceFrequency">Schedule Frequency</label><select id="editMaintenanceFrequency" name="frequency" required><?php foreach ($maintenanceFrequencies as $freq): ?><option value="<?= htmlspecialchars($freq) ?>"><?= htmlspecialchars($freq) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="editMaintenanceDate">Scheduled Date</label><input type="date" id="editMaintenanceDate" name="scheduled_date" required></div>
    <div class="form-row"><label for="editMaintenanceNextDueDate">Next Preventive Due Date</label><input type="date" id="editMaintenanceNextDueDate" name="next_due_date"></div>
    <div class="form-row">
        <label for="editMaintenanceTechnician">Assigned Technician / Personnel</label>
        <div class="pcms-preset-bar" style="margin-bottom:6px;">
            <button type="button" class="pcms-preset-chip" data-tech-preset="ICT Maintenance Technician" data-target="editMaintenanceTechnician">👨‍💻 ICT Tech</button>
            <button type="button" class="pcms-preset-chip" data-tech-preset="Facilities &amp; General Services" data-target="editMaintenanceTechnician">🏢 Facilities Team</button>
            <button type="button" class="pcms-preset-chip" data-tech-preset="Lab Equipment Specialist" data-target="editMaintenanceTechnician">🔬 Lab Specialist</button>
            <button type="button" class="pcms-preset-chip" data-tech-preset="Authorized Service Center" data-target="editMaintenanceTechnician">🛠️ Authorized Center</button>
        </div>
        <input type="text" id="editMaintenanceTechnician" name="assigned_technician" maxlength="150" placeholder="e.g., ICT Maintenance Technician">
    </div>
    <div class="form-row"><label for="editMaintenanceStatus">Status</label><select id="editMaintenanceStatus" name="status" required><?php foreach ($maintenanceStatuses as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row pcms-form-span-2">
        <label for="editMaintenanceChecklist">Preventive Maintenance Schedule &amp; Task Checklist</label>
        <div class="pcms-preset-bar" style="margin-bottom:6px;">
            <span class="pcms-preset-label">⚡ 1-Click Checklists:</span>
            <button type="button" class="pcms-preset-chip" data-checklist-preset="preventive_it" data-target="editMaintenanceChecklist">💻 IT / Computer PM</button>
            <button type="button" class="pcms-preset-chip" data-checklist-preset="preventive_facility" data-target="editMaintenanceChecklist">🪑 Equipment / Furniture</button>
            <button type="button" class="pcms-preset-chip" data-checklist-preset="corrective_repair" data-target="editMaintenanceChecklist">🔧 Corrective Repair</button>
        </div>
        <textarea id="editMaintenanceChecklist" name="maintenance_checklist" rows="3" placeholder="<?= htmlspecialchars($checklistPlaceholder) ?>"></textarea>
    </div>
</div></div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-warning">Update Maintenance</button></footer>
</form></div></div>

<div id="archiveMaintenanceModal" class="modal pcms-modal pcms-modal--sm" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="archiveMaintenanceTitle">
<div class="modal-content pcms-modal-dialog"><form id="archiveMaintenanceForm" class="pcms-modal-form" method="POST" action="archive_maintenance.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" id="archiveMaintenanceRowID" name="id">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Archive Validation</span><h2 id="archiveMaintenanceTitle">Archive Maintenance Schedule</h2><p id="archiveMaintenanceSubtitle">Verify eligibility before moving this maintenance record to the Archive.</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Archive Maintenance"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body">
    <dl class="pcms-detail-grid" style="margin-bottom:12px;">
        <div><dt>Maintenance ID</dt><dd id="archiveMaintenanceIDText">—</dd></div>
        <div><dt>Current Status</dt><dd id="archiveMaintenanceStatusText">—</dd></div>
        <div class="pcms-detail-span-2"><dt>Linked Asset</dt><dd id="archiveMaintenanceAssetText">—</dd></div>
    </dl>
    <div id="archiveMaintenancePolicyNotice" class="pcms-delete-policy-box" style="margin-bottom:12px;">
        <strong>Institutional Archive Policy:</strong> Only <em>Scheduled</em> maintenance entries that have not started may be archived. <em>In Progress</em> or <em>Completed</em> maintenance records are protected as part of the Asset's official maintenance history.
    </div>
    <div class="form-row">
        <label for="archiveMaintenanceReason">Archive Reason <span class="pcms-cell-meta">(Optional)</span></label>
        <input type="text" id="archiveMaintenanceReason" name="archive_reason" maxlength="500" placeholder="e.g., Superseded schedule, entered by mistake...">
    </div>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" id="confirmArchiveMaintenanceBtn" class="btn pcms-btn-archive">Confirm Archive</button></footer>
</form></div></div>

<?php if (isAdministrator()): ?>
<div id="permanentDeleteMaintenanceModal" class="modal pcms-modal pcms-modal--sm" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="permDeleteMaintenanceTitle">
<div class="modal-content pcms-modal-dialog"><form id="permanentDeleteMaintenanceForm" class="pcms-modal-form" method="POST" action="delete_maintenance.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" id="permDeleteMaintenanceRowID" name="id">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Administrator Action</span><h2 id="permDeleteMaintenanceTitle">Permanently Delete Maintenance</h2><p>This action is permanent and cannot be undone.</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Permanent Delete Maintenance"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body">
    <dl class="pcms-detail-grid" style="margin-bottom:12px;">
        <div><dt>Maintenance ID</dt><dd id="permDeleteMaintenanceIDText">—</dd></div>
        <div><dt>Status</dt><dd id="permDeleteMaintenanceStatusText">—</dd></div>
        <div class="pcms-detail-span-2"><dt>Linked Asset</dt><dd id="permDeleteMaintenanceAssetText">—</dd></div>
    </dl>
    <div class="pcms-delete-policy-box is-danger">
        <strong>Irreversible Warning:</strong> Permanently deleting this archived record removes it from the database forever while preserving historical audit-trail events.
    </div>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-danger">Delete Permanently</button></footer>
</form></div></div>
<?php endif; ?>
