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
$assetServiceAvailable = true;

try {
    $client = getPropertyCoreServiceClient();
    $assetPage = $client->listAssets($assetFilters);
    $assetFilterOptions = $client->assetFilters();
} catch (Throwable $error) {
    $assetServiceAvailable = false;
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
        <header class="pcms-module-header">
            <div>
                <p class="section-heading">Property Core Custody &amp; Lifecycle</p>
                <h1>Asset Registry</h1>
            </div>
            <button
                type="button"
                id="openAssetModal"
                class="btn btn-primary"
                <?= !$assetServiceAvailable ? 'disabled' : '' ?>
            >
                + Register Asset
            </button>
        </header>

        <?php if (!$assetServiceAvailable): ?>
        <div class="error-message" role="alert">
            Property Core service is temporarily unavailable. Other PCMS modules remain available.
        </div>
        <br>
        <?php elseif (isset($errorMessages[$errorKey])): ?>
        <div class="error-message" role="alert">
            <?= htmlspecialchars($errorMessages[$errorKey]) ?>
        </div>
        <br>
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
