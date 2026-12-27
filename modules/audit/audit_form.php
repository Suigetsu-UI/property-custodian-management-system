<?php

require_once __DIR__ . "/../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$isEdit =
    isset($audit) &&
    is_array($audit);

$formAction = $isEdit
    ? "edit_audit.php"
    : "schedule_audit.php";

$auditIdValue = $isEdit
    ? ($audit['audit_id'] ?? '')
    : ($auditIdForForm ?? '');

$assetRows = [];

if (!$isEdit) {
    $assetStmt = $pdo->query(
        "SELECT
            id,
            asset_id,
            asset_name,
            category,
            custodian,
            location,
            status
         FROM assets
         WHERE archived_at IS NULL
           AND status <> 'Sold'
         ORDER BY id ASC"
    );

    $assetRows = $assetStmt->fetchAll();
}

$auditTagOptions = [
    'Verified Intact',
    'Readable / Minor Wear',
    'Faded / Needs Re-tagging',
    'Missing Tag',
];
$auditConditionOptions = [
    'Good / Operational',
    'Fair / Minor Wear',
    'Damaged / Needs Repair',
    'Unserviceable / For Disposal',
    'Cannot Locate',
];
$auditCustodianOptions = [
    'Custodian Confirmed',
    'In Stockroom / Unassigned',
    'Custodian Mismatch / Unauthorized Transfer',
    'Pending Verification',
];

$selectedTagVerified = $audit['tag_verified'] ?? 'Verified Intact';
$selectedPhysicalCondition = $audit['physical_condition'] ?? 'Good / Operational';
$selectedCustodianVerified = $audit['custodian_verified'] ?? 'Custodian Confirmed';

?>

<form
    class="asset-form"
    method="POST"
    action="<?= htmlspecialchars($formAction) ?>"
>

<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<?php if ($isEdit): ?>
<input type="hidden" name="id" value="<?= (int) $audit['id'] ?>">
<?php endif; ?>

<div class="pcms-preset-bar" style="margin-bottom:16px;">
    <span class="pcms-preset-label">⚡ 1-Click Verification Outcome:</span>
    <button type="button" class="pcms-preset-chip" data-audit-preset="intact">✅ All Verified &amp; Intact</button>
    <button type="button" class="pcms-preset-chip" data-audit-preset="faded">⚠️ Minor Wear / Faded Tag</button>
    <button type="button" class="pcms-preset-chip" data-audit-preset="damaged">🔧 Damaged — Needs Repair</button>
    <button type="button" class="pcms-preset-chip" data-audit-preset="missing">🚨 Missing / For Investigation</button>
</div>

<div class="form-row">
<label>Audit ID</label>
<input
    type="text"
    id="auditID"
    name="audit_id"
    value="<?= htmlspecialchars($auditIdValue) ?>"
    readonly
>
</div>

<div class="form-row">
<label>Registered Asset</label>

<?php if ($isEdit): ?>
<input
    type="text"
    value="<?= htmlspecialchars(
        ($audit['asset_business_id'] ?? '') .
        ' - ' .
        ($audit['current_asset_name'] ?? $audit['asset_name_snap'] ?? '')
    ) ?>"
    readonly
>
<input
    type="hidden"
    name="asset_id"
    value="<?= (int) $audit['asset_id'] ?>"
>
<?php else: ?>
<select
    name="asset_id"
    id="auditAssetSelect"
    required
>
<option value="">Select Registered Asset</option>
<?php foreach ($assetRows as $asset): ?>
<option
    value="<?= (int) $asset['id'] ?>"
    data-name="<?= htmlspecialchars($asset['asset_name']) ?>"
    data-category="<?= htmlspecialchars($asset['category']) ?>"
    data-custodian="<?= htmlspecialchars($asset['custodian'] ?? '') ?>"
    data-location="<?= htmlspecialchars($asset['location'] ?? '') ?>"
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
    id="auditAssetName"
    name="asset_name"
    value="<?= htmlspecialchars(
        $audit['current_asset_name']
            ?? $audit['asset_name_snap']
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
    id="auditCategory"
    name="category"
    value="<?= htmlspecialchars(
        $audit['current_category']
            ?? $audit['category_snap']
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
    id="auditCustodian"
    name="custodian"
    value="<?= htmlspecialchars(
        $audit['current_custodian']
            ?? $audit['custodian_snap']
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
    id="auditAssetStatus"
    value="<?= htmlspecialchars(
        $audit['current_asset_status'] ?? ''
    ) ?>"
    readonly
    placeholder="Auto-filled from Asset Registry"
>
</div>

<div class="form-row">
<label>Actual Location Inspected</label>
<input
    type="text"
    id="auditLocation"
    name="audited_location"
    maxlength="150"
    value="<?= htmlspecialchars($audit['audited_location'] ?? '') ?>"
    placeholder="e.g., Computer Lab 1, Admin Office"
>
</div>

<div class="form-row">
<label>Asset Tag / Barcode Verification</label>
<select id="auditTagVerified" name="tag_verified" required>
<?php foreach ($auditTagOptions as $opt): ?>
<option value="<?= htmlspecialchars($opt) ?>" <?= ($selectedTagVerified === $opt) ? 'selected' : '' ?>>
    <?= htmlspecialchars($opt) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>Physical Condition Specification</label>
<select id="auditPhysicalCondition" name="physical_condition" required>
<?php foreach ($auditConditionOptions as $opt): ?>
<option value="<?= htmlspecialchars($opt) ?>" <?= ($selectedPhysicalCondition === $opt) ? 'selected' : '' ?>>
    <?= htmlspecialchars($opt) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>Custodian &amp; Assignment Verification</label>
<select id="auditCustodianVerified" name="custodian_verified" required>
<?php foreach ($auditCustodianOptions as $opt): ?>
<option value="<?= htmlspecialchars($opt) ?>" <?= ($selectedCustodianVerified === $opt) ? 'selected' : '' ?>>
    <?= htmlspecialchars($opt) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>Auditor</label>
<input
    type="text"
    name="auditor"
    value="<?= htmlspecialchars($audit['auditor'] ?? ($_SESSION['user']['full_name'] ?? $_SESSION['user']['username'] ?? 'Property Custodian')) ?>"
    required
>
</div>

<div class="form-row">
<label>Audit Date</label>
<input
    type="date"
    name="audit_date"
    value="<?= htmlspecialchars($audit['audit_date'] ?? pcmsToday(), ENT_QUOTES, 'UTF-8') ?>"
    required
>
</div>

<div class="form-row">
<label>Audit Outcome / Result</label>
<select id="auditResult" name="result" required>
<option value="Verified" <?= (($audit['result'] ?? '') === 'Verified') ? 'selected' : '' ?>>Verified</option>
<option value="For Investigation" <?= (($audit['result'] ?? '') === 'For Investigation') ? 'selected' : '' ?>>For Investigation</option>
<option value="Damaged" <?= (($audit['result'] ?? '') === 'Damaged') ? 'selected' : '' ?>>Damaged</option>
<option value="Missing" <?= (($audit['result'] ?? '') === 'Missing') ? 'selected' : '' ?>>Missing</option>
</select>
</div>

<div class="form-row">
<label>Specific Audit Findings &amp; Verification Notes</label>
<textarea
    id="auditSpecificFindings"
    name="specific_findings"
    rows="3"
    placeholder="Serial number match, missing accessories, physical damage specifics..."
><?= htmlspecialchars($audit['specific_findings'] ?? '') ?></textarea>
</div>

<div class="form-row">
<label>Remarks</label>
<textarea name="remarks"><?= htmlspecialchars($audit['remarks'] ?? '') ?></textarea>
</div>

<div class="form-row">
<label>Status</label>
<select name="status" required>
<option value="Scheduled" <?= (($audit['status'] ?? '') === 'Scheduled') ? 'selected' : '' ?>>Scheduled</option>
<option value="Ongoing" <?= (($audit['status'] ?? '') === 'Ongoing') ? 'selected' : '' ?>>Ongoing</option>
<option value="Completed" <?= (($audit['status'] ?? '') === 'Completed') ? 'selected' : '' ?>>Completed</option>
</select>
</div>

<button
    type="submit"
    class="btn btn-primary"
>
    <?= $isEdit ? 'Update Audit' : 'Save Audit' ?>
</button>

</form>
