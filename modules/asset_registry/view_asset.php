<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$assetId = propertyCoreBusinessId($_GET['asset_id'] ?? null, 'AST');
$jsonMode = ($_GET['format'] ?? '') === 'json';

if ($assetId === null) {
    if ($jsonMode) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(400);
        echo json_encode(['error' => 'Invalid Asset ID.']);
        exit;
    }
    header('Location: index.php?error=not_found');
    exit;
}

try {
    $asset = getPropertyCoreServiceClient()->findAsset($assetId);
} catch (Throwable $error) {
    if ($jsonMode) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        http_response_code($error instanceof PropertyCoreServiceException ? 404 : 503);
        echo json_encode(['error' => 'The Asset record could not be loaded.']);
        exit;
    }
    header('Location: index.php?error=' . rawurlencode(assetGatewayErrorKey($error)));
    exit;
}

if ($jsonMode) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode(
        ['success' => true, 'asset' => $asset],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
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
                    <i class="fas fa-barcode"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-shield-halved"></i> Property Core Record
                    </span>
                    <h2><?= htmlspecialchars($asset['asset_id'] ?? 'Asset Details') ?> &bull; <?= htmlspecialchars((string) ($asset['asset_name'] ?? 'Asset')) ?></h2>
                    <p>Tagged institutional asset details, custodian custody, and straight-line depreciation valuation.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions" style="display:inline-flex;gap:8px;flex-wrap:wrap;">
                <?php if (($asset['archived_at'] ?? null) === null): ?>
                <a href="print_accountability.php?asset_id=<?= rawurlencode($assetId) ?>" class="btn btn-primary">
                    <i class="fas fa-print" aria-hidden="true"></i>
                    <span>Print PAR / Slip</span>
                </a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    <span>Back to Asset Registry</span>
                </a>
            </div>
        </section>

        <div class="pcms-fallback-card">
            <div class="pcms-table-scroll pcms-card-table-shell">
            <table class="asset-table">
                <?php
                $labels = [
                    'asset_id' => 'Asset ID', 'asset_name' => 'Asset Name',
                    'category' => 'Category', 'status' => 'Status',
                    'brand' => 'Brand', 'model' => 'Model',
                    'specifications' => 'Item Specifications',
                    'serial_number' => 'Serial Number',
                    'acquisition_date' => 'Acquisition Date',
                    'asset_age' => 'Asset Age',
                    'useful_life' => 'Expected Useful Life',
                    'lifecycle' => 'Lifecycle',
                    'purchase_cost' => 'Purchase Cost',
                    'monthly_depreciation' => 'Monthly Depreciation',
                    'accumulated_depreciation' => 'Accumulated Depreciation',
                    'current_book_value' => 'Current Book Value',
                    'depreciation_status' => 'Depreciation Status',
                    'supplier' => 'Supplier',
                    'location' => 'Location', 'remarks' => 'Remarks',
                    'employee_id' => 'Employee ID', 'custodian' => 'Custodian',
                    'department' => 'Department', 'date_assigned' => 'Date Assigned',
                ];
                foreach ($labels as $field => $label):
                    $value = $asset[$field] ?? '';
                ?>
                <tr><th style="width:240px;"><?= htmlspecialchars($label) ?></th><td><?= htmlspecialchars(
                    $value === null || $value === '' ? '—' : (string) $value
                ) ?></td></tr>
                <?php endforeach; ?>
            </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
