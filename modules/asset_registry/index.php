<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$assetFilters = [
    'search' => substr(trim((string) ($_GET['search'] ?? '')), 0, 200),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'status' => trim((string) ($_GET['status'] ?? '')),
    'location' => trim((string) ($_GET['location'] ?? '')),
    'lifecycle' => trim((string) ($_GET['lifecycle'] ?? '')),
    'sort' => trim((string) ($_GET['sort'] ?? '')),
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
    'per_page' => 25,
];
$assetPage = [
    'records' => [],
    'pagination' => [
        'page' => 1,
        'per_page' => 25,
        'total' => 0,
        'total_pages' => 1,
    ],
    'filters' => $assetFilters,
];
$assetFilterOptions = [
    'categories' => [],
    'locations' => [],
    'statuses' => ['Available', 'Assigned', 'Under Maintenance', 'Lost', 'Sold'],
    'lifecycles' => [
        'Active', 'Aging', 'Retirement Review',
        'Useful Life Not Configured', 'Age Not Recorded',
    ],
];
$assetSummary = [
    'total' => 0,
    'available' => 0,
    'assigned' => 0,
    'under_maintenance' => 0,
    'lost' => 0,
    'sold' => 0,
];
$assetServiceAvailable = true;
$availableStockOptions = [];

try {
    $client = getPropertyCoreServiceClient();
    $assetPage = $client->listAssets($assetFilters);
    $assetFilterOptions = $client->assetFilters();
    $assetSummary = array_replace($assetSummary, $client->assetSummary());
    $availableStockOptions = $client->listInventory(['page' => 1, 'per_page' => 10])['records'] ?? [];
} catch (Throwable $error) {
    $assetServiceAvailable = false;
    $availableStockOptions = [];
}

include __DIR__ . '/../../includes/header.php';

$errorMessages = [
    'assigned' => 'Delete Validation Blocked: Assigned Assets, Assets under Maintenance, or Assets with Maintenance/Audit/Disposition history cannot be deleted. Return the Asset from custody first.',
    'lost' => 'Delete Validation Blocked: This Asset is marked Lost and cannot be deleted or changed until its Audit status is resolved.',
    'maintenance' => 'Delete Validation Blocked: This Asset is currently under Maintenance. Complete the Maintenance record before changing or deleting it.',
    'history' => 'Delete Validation Blocked: Assigned Assets, Assets under Maintenance, or Assets with Maintenance/Audit/Disposition history cannot be deleted.',
    'sold' => 'Delete Validation Blocked: This Asset is Sold and is retained as a read-only historical record.',
    'invalid_id' => 'The Asset ID is invalid or was not issued for this session. Please reopen Register Asset and try again.',
    'stock' => 'The selected Inventory item is no longer available for registration.',
    'inventory' => 'Please select a valid available Inventory item.',
    'not_found' => 'The requested Asset record was not found.',
    'state_changed' => 'The Asset state changed before the request completed. Refresh and try again.',
    'save_failed' => 'The Asset record could not be saved. Please check the entered values and try again.',
    'service_unavailable' => 'Property Core service is temporarily unavailable. Other PCMS modules remain available.',
];
$errorKey = trim((string) ($_GET['error'] ?? ''));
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
                        <i class="fas fa-shield-halved"></i> Property Registry
                    </span>
                    <h2>Asset Registry</h2>
                    <p>Tag individual school assets, assign custodians, and track useful life.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions">
                <button
                    type="button"
                    id="openAssetModal"
                    class="btn btn-primary"
                    <?= !$assetServiceAvailable ? 'disabled' : '' ?>
                >
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>Register Asset</span>
                </button>
            </div>
        </section>

        <section class="pcms-module-kpis" aria-label="Asset Registry summary metrics">
            <article class="pcms-module-kpi" data-tone="plum">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Total Registered Assets</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['total'] ?></strong>
                    <span class="pcms-module-kpi-sub">Tagged school property records</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-tags"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="emerald">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Available Ready</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['available'] ?></strong>
                    <span class="pcms-module-kpi-sub">Unassigned &amp; ready for issuance</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="blue">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Assigned in Custody</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['assigned'] ?></strong>
                    <span class="pcms-module-kpi-sub">Issued to accountable custodians</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-user-check"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="amber">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Maintenance / Lost / Sold</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['under_maintenance'] + (int) $assetSummary['lost'] + (int) $assetSummary['sold'] ?></strong>
                    <span class="pcms-module-kpi-sub"><?= (int) $assetSummary['under_maintenance'] ?> maint • <?= (int) $assetSummary['lost'] ?> lost • <?= (int) $assetSummary['sold'] ?> sold</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-screwdriver-wrench"></i></span>
            </article>
        </section>

        <?php if (!$assetServiceAvailable): ?>
        <div class="error-message" role="alert">
            Property Core service is temporarily unavailable. Other PCMS modules remain available.
        </div>

        <?php elseif (isset($errorMessages[$errorKey])): ?>
        <div class="error-message" role="alert">
            <?= htmlspecialchars($errorMessages[$errorKey]) ?>
        </div>

        <?php endif; ?>

        <?php include __DIR__ . '/asset_search.php'; ?>
        <?php include __DIR__ . '/asset_table.php'; ?>
        <?php include __DIR__ . '/asset_form.php'; ?>
        <?php include __DIR__ . '/asset_action_modals.php'; ?>
    </div>
</div>

<script src="<?= BASE_URL ?>assets/js/asset_typeahead.js?v=<?= filemtime(__DIR__ . '/../../assets/js/asset_typeahead.js') ?>"></script>
<script src="<?= BASE_URL ?>assets/js/asset_registry.js?v=<?= filemtime(__DIR__ . '/../../assets/js/asset_registry.js') ?>"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
