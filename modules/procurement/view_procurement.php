<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/procurement_gateway.php';

$businessId = trim((string) ($_GET['id'] ?? ''));
$procurement = null;
$serviceUnavailable = false;

if (preg_match('/^PRC-\d{6}$/', $businessId) === 1) {
    try {
        $procurement = getProcurementServiceClient()->find($businessId);
    } catch (ProcurementServiceUnavailableException $error) {
        $serviceUnavailable = true;
    } catch (ProcurementServiceException $error) {
        $procurement = null;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="layout">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-cart-shopping"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-file-signature"></i> Acquisitions Record
            </span>
            <h2><?= htmlspecialchars($procurement['procurement_id'] ?? 'Procurement Details') ?></h2>
            <p>Purchase request details, approval signatures, and stockroom delivery verification.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to Procurement</span>
        </a>
    </div>
</section>

<div class="pcms-fallback-card">
    <?php if ($serviceUnavailable): ?>
    <div class="error-message" role="alert">Procurement service is temporarily unavailable.</div>
    <?php elseif ($procurement): ?>
    <div class="pcms-table-scroll pcms-card-table-shell">
    <table class="asset-table">
    <tr><th style="width:240px;">Procurement Request ID</th><td><span class="pcms-id-pill"><?= htmlspecialchars($procurement['procurement_id']) ?></span></td></tr>
    <tr><th>Requested Item Name</th><td><strong><?= htmlspecialchars($procurement['item_name']) ?></strong></td></tr>
    <tr><th>Category</th><td><?= htmlspecialchars($procurement['category']) ?></td></tr>
    <tr><th>Brand Name</th><td><?= htmlspecialchars($procurement['brand'] ?? '—') ?></td></tr>
    <tr><th>Model</th><td><?= htmlspecialchars($procurement['model'] ?? '—') ?></td></tr>
    <tr><th>Item Specifications</th><td><?= htmlspecialchars($procurement['specifications'] ?? '—') ?></td></tr>
    <tr><th>Request Purpose / Justification</th><td><?= htmlspecialchars($procurement['purpose'] ?? '—') ?></td></tr>
    <tr><th>Quantity</th><td><strong><?= (int) $procurement['quantity'] ?></strong>&nbsp;<?= htmlspecialchars($procurement['unit'] ?? 'Unit') ?></td></tr>
    <tr><th>Preferred Supplier</th><td><?= htmlspecialchars($procurement['supplier']) ?></td></tr>
    <tr><th>Requested By</th><td><?= htmlspecialchars($procurement['requested_by'] ?? '—') ?></td></tr>
    <tr><th>Request Date</th><td><?= htmlspecialchars($procurement['request_date'] ?? '—') ?></td></tr>
    <tr><th>Request Status</th><td><span class="pcms-status-badge" data-status="<?= htmlspecialchars(strtolower(str_replace(' ', '-', (string)$procurement['status']))) ?>"><?= htmlspecialchars($procurement['status']) ?></span></td></tr>
    <tr><th>Approved By</th><td><?= !empty($procurement['approved_by']) ? htmlspecialchars($procurement['approved_by']) : '—' ?></td></tr>
    <tr><th>Approval Date</th><td><?= !empty($procurement['approval_date']) ? htmlspecialchars($procurement['approval_date']) : '—' ?></td></tr>
    <tr><th>Delivery Date</th><td><?= !empty($procurement['delivery_date']) ? htmlspecialchars($procurement['delivery_date']) : '—' ?></td></tr>
    <tr><th>Delivered Quantity</th><td><?= (int) ($procurement['delivered_quantity'] ?? 0) ?></td></tr>
    <tr><th>Remarks</th><td><?= htmlspecialchars($procurement['remarks'] ?? '—') ?></td></tr>
    </table>
    </div>
    <?php else: ?>
    <div class="error-message" role="alert">Procurement record not found.</div>
    <?php endif; ?>
</div>
</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
