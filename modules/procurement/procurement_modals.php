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
$procurementStatuses = ['Pending', 'Approved', 'Rejected', 'Delivered'];
$procurementUnits = ['Unit', 'Set', 'Piece', 'Box', 'Pack'];
$defaultRequester = $_SESSION['user']['name'] ?? 'Property Custodian';
$defaultToday = date('Y-m-d');
?>

<div id="procurementModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="addProcurementTitle">
<div class="modal-content pcms-modal-dialog">
<form id="addProcurementForm" class="pcms-modal-form" method="POST" action="save_procurement.php" data-default-requester="<?= htmlspecialchars($defaultRequester, ENT_QUOTES, 'UTF-8') ?>" data-today="<?= htmlspecialchars($defaultToday, ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="id" value="">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Procurement Request &amp; Acquisition Coordination</span><h2 id="addProcurementTitle">New Procurement Request</h2><p>Submit a formal property acquisition request with specifications, justification, and delivery tracking.</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close New Procurement Request"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body">

<div class="pcms-preset-bar">
    <span class="pcms-preset-label">⚡ Quick-Fill Templates:</span>
    <button type="button" class="pcms-preset-chip" data-proc-preset="laptop">💻 Classroom Laptop</button>
    <button type="button" class="pcms-preset-chip" data-proc-preset="projector">📽️ LCD Projector</button>
    <button type="button" class="pcms-preset-chip" data-proc-preset="desktop">🖥️ Lab Desktop PC</button>
    <button type="button" class="pcms-preset-chip" data-proc-preset="printer">🖨️ Office Laser Printer</button>
    <button type="button" class="pcms-preset-chip" data-proc-preset="desk">🪑 Faculty Desk Set</button>
    <button type="button" class="pcms-preset-chip" data-proc-preset="microscope">🔬 Science Microscope</button>
</div>

<section class="pcms-detail-section">
<h3>Procurement Request Details</h3>
<div class="pcms-form-grid">
    <div class="form-row"><label for="procurementID">Procurement Request ID</label><input type="text" id="procurementID" name="procurement_id" readonly></div>
    <div class="form-row"><label for="procurementItemName">Requested Item Name</label><input type="text" id="procurementItemName" name="item_name" required></div>
    <div class="form-row"><label for="procurementCategory">Category</label><select id="procurementCategory" name="category"><?php foreach ($procurementCategories as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="procurementSupplier">Preferred Supplier</label><input type="text" id="procurementSupplier" name="supplier" list="procurementSuppliersList" required></div>
    <div class="form-row"><label for="procurementBrand">Brand Name</label><input type="text" id="procurementBrand" name="brand" list="procurementBrandsList" placeholder="e.g. Dell, Epson, HP"></div>
    <div class="form-row"><label for="procurementModel">Model</label><input type="text" id="procurementModel" name="model" placeholder="e.g. Latitude 5440, EB-E01"></div>
    <div class="form-row"><label for="procurementQuantity">Quantity</label><input type="number" id="procurementQuantity" name="quantity" min="1" value="1" required></div>
    <div class="form-row"><label for="procurementUnit">Unit</label><select id="procurementUnit" name="unit"><?php foreach ($procurementUnits as $unit): ?><option value="<?= htmlspecialchars($unit) ?>"><?= htmlspecialchars($unit) ?></option><?php endforeach; ?></select></div>
    <div class="form-row pcms-form-span-2"><label for="procurementSpecifications">Item Specifications</label><textarea id="procurementSpecifications" name="specifications" rows="2" placeholder="Enter technical details such as CPU/RAM/storage, dimensions, material, or voltage"></textarea></div>
    <div class="form-row pcms-form-span-2">
        <label for="procurementPurpose">Request Purpose / Justification</label>
        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:6px;">
            <button type="button" class="pcms-preset-chip" data-purpose-preset="computer-lab">+ Computer Lab Upgrade</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="av-room">+ Classroom AV Equipment</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="office">+ Office Operations</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="science-lab">+ Science Lab Instruction</button>
        </div>
        <textarea id="procurementPurpose" name="purpose" rows="2" placeholder="Describe the institutional purpose or departmental justification for this procurement request"></textarea>
    </div>
    <div class="form-row"><label for="procurementRequestedBy">Requested By</label><input type="text" id="procurementRequestedBy" name="requested_by" value="<?= htmlspecialchars($defaultRequester) ?>" required></div>
    <div class="form-row"><label for="procurementRequestDate">Request Date</label><input type="date" id="procurementRequestDate" name="request_date" value="<?= htmlspecialchars($defaultToday) ?>" required></div>
</div>
</section>

<section class="pcms-detail-section">
<h3>Approval &amp; Delivery Status</h3>
<div class="pcms-form-grid">
    <div class="form-row"><label for="procurementStatus">Request Status</label><select id="procurementStatus" name="status"><?php foreach ($procurementStatuses as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="procurementApprovedBy">Approved By</label><input type="text" id="procurementApprovedBy" name="approved_by"></div>
    <div class="form-row"><label for="procurementApprovalDate">Approval Date</label><input type="date" id="procurementApprovalDate" name="approval_date"></div>
    <div class="form-row"><label for="procurementDeliveryDate">Delivery Date</label><input type="date" id="procurementDeliveryDate" name="delivery_date"></div>
    <div class="form-row pcms-form-span-2"><label for="procurementRemarks">Remarks</label><textarea id="procurementRemarks" name="remarks" rows="2"></textarea></div>
</div>
</section>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary">Submit Procurement Request</button></footer>
</form></div></div>

<div id="viewProcurementModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="viewProcurementTitle">
<div class="modal-content pcms-modal-dialog">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Procurement Request &amp; Acquisition Coordination</span><div class="pcms-modal-title-row"><h2 id="viewProcurementTitle">Procurement Request Details</h2><span id="viewProcurementStatus" class="pcms-status-badge">Pending</span></div><p id="viewProcurementSubtitle">Request information</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Procurement Details"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body">
<section class="pcms-detail-section"><h3>Procurement Request Details</h3><dl class="pcms-detail-grid">
    <div><dt>Procurement Request ID</dt><dd data-procurement-view="procurement_id">—</dd></div>
    <div><dt>Requested Item Name</dt><dd data-procurement-view="item_name">—</dd></div>
    <div><dt>Category</dt><dd data-procurement-view="category">—</dd></div>
    <div><dt>Quantity &amp; Unit</dt><dd data-procurement-view="quantity_unit">—</dd></div>
    <div><dt>Brand Name</dt><dd data-procurement-view="brand">—</dd></div>
    <div><dt>Model</dt><dd data-procurement-view="model">—</dd></div>
    <div><dt>Preferred Supplier</dt><dd data-procurement-view="supplier">—</dd></div>
    <div><dt>Requested By</dt><dd data-procurement-view="requested_by">—</dd></div>
    <div><dt>Request Date</dt><dd data-procurement-view="request_date">—</dd></div>
    <div><dt>Request Status</dt><dd data-procurement-view="status">—</dd></div>
    <div class="pcms-detail-span-2"><dt>Item Specifications</dt><dd data-procurement-view="specifications">—</dd></div>
    <div class="pcms-detail-span-2"><dt>Request Purpose / Justification</dt><dd data-procurement-view="purpose">—</dd></div>
</dl></section>
<section class="pcms-detail-section"><h3>Approval &amp; Delivery Status</h3><dl class="pcms-detail-grid">
    <div><dt>Approved By</dt><dd data-procurement-view="approved_by">Not Yet Approved</dd></div>
    <div><dt>Approval Date</dt><dd data-procurement-view="approval_date">Not Yet Approved</dd></div>
    <div><dt>Delivery Date</dt><dd data-procurement-view="delivery_date">Not Yet Delivered</dd></div>
    <div><dt>Delivered Quantity</dt><dd data-procurement-view="delivered_quantity">0</dd></div>
    <div class="pcms-detail-span-2"><dt>Remarks</dt><dd data-procurement-view="remarks">—</dd></div>
</dl></section>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Close</button><button type="button" class="btn btn-warning" id="editProcurementFromView" <?= !empty($isArchiveView) ? 'hidden' : '' ?>>Edit Procurement Request</button></footer>
</div></div>

<div id="editProcurementModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="editProcurementTitle">
<div class="modal-content pcms-modal-dialog">
<form id="editProcurementForm" class="pcms-modal-form" method="POST" action="save_procurement.php" data-default-requester="<?= htmlspecialchars($defaultRequester, ENT_QUOTES, 'UTF-8') ?>" data-today="<?= htmlspecialchars($defaultToday, ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" id="editProcurementRowID" name="id">
<header class="pcms-modal-header"><div><span class="pcms-modal-eyebrow">Procurement Request &amp; Acquisition Coordination</span><h2 id="editProcurementTitle">Edit Procurement Request</h2><p>Update request specifications, approval details, or mark as Delivered to automatically update Inventory.</p></div><button type="button" class="close-modal" data-modal-close aria-label="Close Edit Procurement"><span aria-hidden="true">&times;</span></button></header>
<div class="pcms-modal-body">
<section class="pcms-detail-section">
<h3>Procurement Request Details</h3>
<div class="pcms-form-grid">
    <div class="form-row"><label for="editProcurementID">Procurement Request ID</label><input type="text" id="editProcurementID" name="procurement_id" readonly></div>
    <div class="form-row"><label for="editProcurementItem">Requested Item Name</label><input type="text" id="editProcurementItem" name="item_name" required></div>
    <div class="form-row"><label for="editProcurementCategory">Category</label><select id="editProcurementCategory" name="category"><?php foreach ($procurementCategories as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="editProcurementSupplier">Preferred Supplier</label><input type="text" id="editProcurementSupplier" name="supplier" list="procurementSuppliersList" required></div>
    <div class="form-row"><label for="editProcurementBrand">Brand Name</label><input type="text" id="editProcurementBrand" name="brand" list="procurementBrandsList" placeholder="e.g. Dell, Epson, HP"></div>
    <div class="form-row"><label for="editProcurementModel">Model</label><input type="text" id="editProcurementModel" name="model" placeholder="e.g. Latitude 5440, EB-E01"></div>
    <div class="form-row"><label for="editProcurementQuantity">Quantity</label><input type="number" id="editProcurementQuantity" name="quantity" min="1" required></div>
    <div class="form-row"><label for="editProcurementUnit">Unit</label><select id="editProcurementUnit" name="unit"><?php foreach ($procurementUnits as $unit): ?><option value="<?= htmlspecialchars($unit) ?>"><?= htmlspecialchars($unit) ?></option><?php endforeach; ?></select></div>
    <div class="form-row pcms-form-span-2"><label for="editProcurementSpecifications">Item Specifications</label><textarea id="editProcurementSpecifications" name="specifications" rows="2" placeholder="Enter technical details such as CPU/RAM/storage, dimensions, material, or voltage"></textarea></div>
    <div class="form-row pcms-form-span-2">
        <label for="editProcurementPurpose">Request Purpose / Justification</label>
        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:6px;">
            <button type="button" class="pcms-preset-chip" data-purpose-preset="computer-lab">+ Computer Lab Upgrade</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="av-room">+ Classroom AV Equipment</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="office">+ Office Operations</button>
            <button type="button" class="pcms-preset-chip" data-purpose-preset="science-lab">+ Science Lab Instruction</button>
        </div>
        <textarea id="editProcurementPurpose" name="purpose" rows="2" placeholder="Describe the institutional purpose or departmental justification for this procurement request"></textarea>
    </div>
    <div class="form-row"><label for="editProcurementRequestedBy">Requested By</label><input type="text" id="editProcurementRequestedBy" name="requested_by" required></div>
    <div class="form-row"><label for="editProcurementRequestDate">Request Date</label><input type="date" id="editProcurementRequestDate" name="request_date" required></div>
</div>
</section>

<section class="pcms-detail-section">
<h3>Approval &amp; Delivery Status</h3>
<div class="pcms-form-grid">
    <div class="form-row"><label for="editProcurementStatus">Request Status</label><select id="editProcurementStatus" name="status"><?php foreach ($procurementStatuses as $value): ?><option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($value) ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="editProcurementApprovedBy">Approved By</label><input type="text" id="editProcurementApprovedBy" name="approved_by"></div>
    <div class="form-row"><label for="editProcurementApprovalDate">Approval Date</label><input type="date" id="editProcurementApprovalDate" name="approval_date"></div>
    <div class="form-row"><label for="editProcurementDeliveryDate">Delivery Date</label><input type="date" id="editProcurementDeliveryDate" name="delivery_date"></div>
    <div class="form-row pcms-form-span-2"><label for="editProcurementRemarks">Remarks</label><textarea id="editProcurementRemarks" name="remarks" rows="2"></textarea></div>
</div>
</section>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-warning">Update Procurement Request</button></footer>
</form></div></div>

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

<div id="archiveProcurementModal" class="modal pcms-modal pcms-modal--sm" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="archiveProcurementTitle">
<div class="modal-content pcms-modal-dialog">
<form id="archiveProcurementForm" class="pcms-modal-form" method="POST" action="archive_procurement.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" id="archiveProcurementBusinessID" name="procurement_id">
<header class="pcms-modal-header">
    <div><span class="pcms-modal-eyebrow">Archive Validation</span><h2 id="archiveProcurementTitle">Archive Procurement Request</h2><p>Move an eligible Pending or Rejected request to the Archive.</p></div>
    <button type="button" class="close-modal" data-modal-close aria-label="Close Archive Procurement"><span aria-hidden="true">&times;</span></button>
</header>
<div class="pcms-modal-body">
    <dl class="pcms-detail-grid" style="margin-bottom:12px;">
        <div><dt>Request ID</dt><dd id="archiveProcurementIDText">—</dd></div>
        <div><dt>Status</dt><dd id="archiveProcurementStatusText">—</dd></div>
        <div class="pcms-detail-span-2"><dt>Item Name</dt><dd id="archiveProcurementItemText">—</dd></div>
    </dl>
    <div id="archiveProcurementPolicyNotice" class="pcms-delete-policy-box" style="margin-bottom:12px;">
        <strong>Institutional Archive Policy:</strong> Only <em>Pending</em> or <em>Rejected</em> requests with zero delivered quantity may be archived. Approved or Delivered requests are protected.
    </div>
    <div class="form-row">
        <label for="archiveProcurementReason">Archive Reason <span class="pcms-cell-meta">(Optional)</span></label>
        <input type="text" id="archiveProcurementReason" name="archive_reason" maxlength="500" placeholder="e.g., Cancelled request, superseded by new quote...">
    </div>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" id="confirmArchiveProcurementBtn" class="btn pcms-btn-archive">Confirm Archive</button></footer>
</form>
</div>
</div>
