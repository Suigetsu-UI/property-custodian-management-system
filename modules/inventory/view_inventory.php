<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$inventoryId = propertyCoreBusinessId(
    $_GET['inventory_id'] ?? $_GET['id'] ?? null,
    'INV'
);
$inventory = null;
$errorKey = null;

if ($inventoryId !== null) {
    try {
        $inventory = getPropertyCoreServiceClient()->findInventory(
            $inventoryId
        );
    } catch (Throwable $error) {
        $errorKey = inventoryGatewayErrorKey($error);
    }
}

$wantsJson = ($_GET['format'] ?? '') === 'json' || str_contains(
    strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')),
    'application/json'
);

if ($wantsJson) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    if (is_array($inventory)) {
        echo json_encode(['success' => true, 'inventory' => $inventory]);
    } else {
        http_response_code($errorKey === 'service_unavailable' ? 503 : 404);
        echo json_encode([
            'success' => false,
            'error' => $errorKey ?? 'not_found',
        ]);
    }
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="layout">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <section class="pcms-module-hero">
            <div class="pcms-module-hero-main">
                <span class="pcms-module-hero-icon" aria-hidden="true">
                    <i class="fas fa-boxes-stacked"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-warehouse"></i> Stockroom Record
                    </span>
                    <h2><?= htmlspecialchars($inventory['inventory_id'] ?? 'Inventory Details') ?></h2>
                    <p>Stockroom item specifications, unit balances, and physical condition.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions">
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    <span>Back to Inventory</span>
                </a>
            </div>
        </section>

        <div class="pcms-fallback-card">
            <?php if ($inventory): ?>
            <div class="pcms-table-scroll pcms-card-table-shell">
            <table class="asset-table">
                <tr><th style="width:220px;">Inventory ID</th><td><span class="pcms-id-pill"><?= htmlspecialchars($inventory['inventory_id']) ?></span></td></tr>
                <tr><th>Item / Asset Name</th><td><strong><?= htmlspecialchars($inventory['asset_name']) ?></strong></td></tr>
                <tr><th>Category</th><td><?= htmlspecialchars($inventory['category']) ?></td></tr>
                <tr><th>Brand</th><td><?= htmlspecialchars($inventory['brand'] ?? '—') ?></td></tr>
                <tr><th>Model</th><td><?= htmlspecialchars($inventory['model'] ?? '—') ?></td></tr>
                <tr><th>Item Specifications</th><td><?= htmlspecialchars($inventory['specifications'] ?? '—') ?></td></tr>
                <tr><th>Quantity</th><td><strong><?= (int) $inventory['quantity'] ?></strong>&nbsp;<?= htmlspecialchars($inventory['unit'] ?? 'Unit') ?></td></tr>
                <tr><th>Condition</th><td><span class="pcms-condition-badge" data-condition="<?= htmlspecialchars(strtolower(str_replace(' ', '-', (string)$inventory['condition']))) ?>"><?= htmlspecialchars($inventory['condition']) ?></span></td></tr>
                <tr><th>Date Added</th><td><?= htmlspecialchars($inventory['created_date'] ?? substr((string) ($inventory['created_at'] ?? ''), 0, 10)) ?></td></tr>
            </table>
            </div>
            <?php else: ?>
            <div class="error-message" role="alert">
                <?= $errorKey === 'service_unavailable'
                    ? 'Inventory details are temporarily unavailable.'
                    : 'Inventory record not found.' ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
