<?php
require_once __DIR__ . "/../../auth/check_auth.php";

$procurementCategories = [
    'Computer',
    'ICT Equipment',
    'Furniture',
    'Office Equipment',
    'Laboratory Equipment',
    'Electronics',
];
$currentCategory = trim((string) ($procurement['category'] ?? 'Computer'));
if ($currentCategory !== '' && !in_array($currentCategory, $procurementCategories, true)) {
    $procurementCategories[] = $currentCategory;
}
$unitOptions = ['Unit', 'Set', 'Piece', 'Box', 'Pack'];
$currentUnit = trim((string) ($procurement['unit'] ?? 'Unit')) ?: 'Unit';
if (!in_array($currentUnit, $unitOptions, true)) {
    $unitOptions[] = $currentUnit;
}
$defaultRequester = $_SESSION['user']['name'] ?? 'Property Custodian';
$defaultToday = date('Y-m-d');
?>
<form class="asset-form" method="POST" action="save_procurement.php" data-default-requester="<?= htmlspecialchars($defaultRequester, ENT_QUOTES, 'UTF-8') ?>" data-today="<?= htmlspecialchars($defaultToday, ENT_QUOTES, 'UTF-8') ?>">

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <h2><?= isset($procurement) ? "Edit Procurement Request" : "New Procurement Request" ?></h2>

    <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($id ?? '')) ?>">

    <div class="pcms-preset-bar">
        <span class="pcms-preset-label">⚡ Quick-Fill Templates:</span>
        <button type="button" class="pcms-preset-chip" data-proc-preset="laptop">💻 Classroom Laptop</button>
        <button type="button" class="pcms-preset-chip" data-proc-preset="projector">📽️ LCD Projector</button>
        <button type="button" class="pcms-preset-chip" data-proc-preset="desktop">🖥️ Lab Desktop PC</button>
        <button type="button" class="pcms-preset-chip" data-proc-preset="printer">🖨️ Office Laser Printer</button>
        <button type="button" class="pcms-preset-chip" data-proc-preset="desk">🪑 Faculty Desk Set</button>
        <button type="button" class="pcms-preset-chip" data-proc-preset="microscope">🔬 Science Microscope</button>
    </div>

    <h3>Procurement Request Details</h3>

    <div class="form-row">
        <label>Procurement Request ID</label>
        <input
            type="text"
            id="procurementID"
            name="procurement_id"
            value="<?= htmlspecialchars($procurement['procurement_id'] ?? ($newProcurementId ?? '')) ?>"
            readonly>
    </div>

    <div class="form-row">
        <label>Requested Item Name</label>
        <input
            type="text"
            name="item_name"
            value="<?= htmlspecialchars($procurement['item_name'] ?? '') ?>"
            required>
    </div>

    <div class="form-row">
        <label>Category</label>
        <select name="category">
            <?php foreach ($procurementCategories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= $currentCategory === $cat ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-row">
        <label>Preferred Supplier</label>
        <input
            type="text"
            name="supplier"
            list="procurementSuppliersList"
            value="<?= htmlspecialchars($procurement['supplier'] ?? '') ?>"
            required>
    </div>

    <div class="form-row">
        <label>Brand Name</label>
        <input
            type="text"
            name="brand"
            list="procurementBrandsList"
            placeholder="e.g. Dell, Epson, HP"
            value="<?= htmlspecialchars($procurement['brand'] ?? '') ?>">
    </div>

    <div class="form-row">
        <label>Model</label>
        <input
            type="text"
            name="model"
            placeholder="e.g. Latitude 5440, EB-E01"
            value="<?= htmlspecialchars($procurement['model'] ?? '') ?>">
    </div>

    <div class="form-row">
        <label>Quantity</label>
        <input
            type="number"
            name="quantity"
            min="1"
            value="<?= (int) ($procurement['quantity'] ?? 1) ?>"
            required>
    </div>

    <div class="form-row">
        <label>Unit</label>
        <select name="unit">
            <?php foreach ($unitOptions as $unitOption): ?>
            <option value="<?= htmlspecialchars($unitOption) ?>" <?= $currentUnit === $unitOption ? 'selected' : '' ?>>
                <?= htmlspecialchars($unitOption) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-row">
        <label>Item Specifications</label>
        <textarea
            name="specifications"
            rows="3"
            placeholder="Technical details such as CPU/RAM/storage, dimensions, material, or voltage"
        ><?= htmlspecialchars($procurement['specifications'] ?? '') ?></textarea>
    </div>

    <div class="form-row">
        <label>Request Purpose / Justification</label>
        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:6px;">
            <button type="button" class="pcms-preset-chip" data-purpose-preset="computer-lab">+ Computer Lab Upgrade</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="av-room">+ Classroom AV Equipment</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="office">+ Office Operations</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="science-lab">+ Science Lab Instruction</button>
        </div>
        <textarea
            name="purpose"
            rows="3"
            placeholder="Institutional purpose or departmental justification for requesting this item"
        ><?= htmlspecialchars($procurement['purpose'] ?? '') ?></textarea>
    </div>

    <div class="form-row">
        <label>Requested By</label>
        <input
            type="text"
            name="requested_by"
            value="<?= htmlspecialchars($procurement['requested_by'] ?? $defaultRequester) ?>"
            required>
    </div>

    <div class="form-row">
        <label>Request Date</label>
        <input
            type="date"
            name="request_date"
            value="<?= htmlspecialchars($procurement['request_date'] ?? $defaultToday) ?>"
            required>
    </div>

    <h3>Approval &amp; Delivery Status</h3>

    <div class="form-row">
        <label>Request Status</label>
        <select name="status">
            <option <?= (($procurement['status'] ?? '') == 'Pending') ? 'selected' : '' ?>>Pending</option>
            <option <?= (($procurement['status'] ?? '') == 'Approved') ? 'selected' : '' ?>>Approved</option>
            <option <?= (($procurement['status'] ?? '') == 'Rejected') ? 'selected' : '' ?>>Rejected</option>
            <option <?= (($procurement['status'] ?? '') == 'Delivered') ? 'selected' : '' ?>>Delivered</option>
        </select>
    </div>

    <div class="form-row">
        <label>Approved By</label>
        <input
            type="text"
            name="approved_by"
            value="<?= htmlspecialchars($procurement['approved_by'] ?? '') ?>">
    </div>

    <div class="form-row">
        <label>Approval Date</label>
        <input
            type="date"
            name="approval_date"
            value="<?= htmlspecialchars($procurement['approval_date'] ?? '') ?>">
    </div>

    <div class="form-row">
        <label>Delivery Date</label>
        <input
            type="date"
            name="delivery_date"
            value="<?= htmlspecialchars($procurement['delivery_date'] ?? '') ?>">
    </div>

    <div class="form-row">
        <label>Remarks</label>
        <textarea name="remarks"><?= htmlspecialchars($procurement['remarks'] ?? '') ?></textarea>
    </div>

    <div class="pcms-fallback-actions">
        <button type="submit" class="btn btn-primary">
            <?= isset($procurement) ? "Update Procurement Request" : "Submit Procurement Request"; ?>
        </button>
        <a href="index.php" class="btn btn-outline">Cancel</a>
    </div>

</form>

<datalist id="procurementSuppliersList">
    <option value="Octagon Computer Superstore">
    <option value="Silicon Valley Commercial">
    <option value="PC Express Institutional">
    <option value="Office Warehouse Inc.">
    <option value="Contract Furniture Phils.">
    <option value="C&amp;E Adaptive Learning Solutions">
</datalist>

<datalist id="procurementBrandsList">
    <option value="Lenovo">
    <option value="Epson">
    <option value="Dell">
    <option value="Brother">
    <option value="Steelcase">
    <option value="Olympus">
    <option value="HP">
    <option value="Acer">
    <option value="Asus">
</datalist>
