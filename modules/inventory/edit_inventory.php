<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$inventoryId = propertyCoreBusinessId(
    $_GET['inventory_id'] ?? $_GET['id'] ?? null,
    'INV'
);

if ($inventoryId === null) {
    header('Location: index.php?error=invalid_id');
    exit;
}

try {
    $inventory = getPropertyCoreServiceClient()->findInventory($inventoryId);
} catch (Throwable $error) {
    header(
        'Location: index.php?error=' . rawurlencode(
            inventoryGatewayErrorKey($error)
        )
    );
    exit;
}

if (($inventory['archived_at'] ?? null) !== null) {
    header('Location: index.php?error=archived');
    exit;
}

$id = $inventoryId;
include __DIR__ . '/../../includes/header.php';
?>

<div class="layout">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <section class="pcms-module-hero">
            <div class="pcms-module-hero-main">
                <span class="pcms-module-hero-icon" aria-hidden="true">
                    <i class="fas fa-pen-to-square"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-warehouse"></i> Stockroom Record
                    </span>
                    <h2>Edit Inventory &bull; <?= htmlspecialchars($inventoryId) ?></h2>
                    <p>Update item specifications, unit quantities, or stockroom condition.</p>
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
            <?php include __DIR__ . '/inventory_form.php'; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
