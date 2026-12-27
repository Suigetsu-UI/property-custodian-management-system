<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$viewMode = trim((string) ($_GET['view'] ?? '')) === 'archived' ? 'archived' : 'active';
$isArchiveView = $viewMode === 'archived';

$assetFilters = [
    'search' => substr(trim((string) ($_GET['search'] ?? '')), 0, 200),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'status' => trim((string) ($_GET['status'] ?? '')),
    'location' => trim((string) ($_GET['location'] ?? '')),
    'lifecycle' => trim((string) ($_GET['lifecycle'] ?? '')),
    'sort' => trim((string) ($_GET['sort'] ?? '')),
    'archived' => $isArchiveView ? '1' : '',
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
    'archived' => 0,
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
    'assigned' => 'Validation Blocked: Assigned Assets, Assets under Maintenance, or Assets with Maintenance/Audit/Disposition history cannot be archived or permanently deleted. Return the Asset from custody first.',
    'lost' => 'Validation Blocked: This Asset is marked Lost and cannot be archived, deleted, or changed until its Audit status is resolved.',
    'maintenance' => 'Validation Blocked: This Asset is currently under Maintenance. Complete the Maintenance record before changing or archiving it.',
    'history' => 'Validation Blocked: Assigned Assets, Assets under Maintenance, or Assets with Maintenance/Audit/Disposition history cannot be archived or permanently deleted.',
    'sold' => 'Validation Blocked: This Asset is Sold and is retained as a terminal read-only historical record.',
    'invalid_id' => 'The Asset ID is invalid or was not issued for this session. Please reopen Register Asset and try again.',
    'stock' => 'Insufficient Stock: The linked Inventory item has no available stock (quantity >= 1 required) to restore this Asset.',
    'inventory' => 'Please select a valid available Inventory item.',
    'not_found' => 'The requested Asset record was not found.',
    'archived' => 'Action Blocked: Archived Assets and Inventory items cannot be modified until restored.',
    'already_archived' => 'This Asset record is already in the Archive.',
    'not_archived' => 'Only archived Asset records can be restored or permanently deleted.',
    'state_changed' => 'The Asset state changed before the request completed. Refresh and try again.',
    'save_failed' => 'The Asset record could not be saved. Please check the entered values and try again.',
    'service_unavailable' => 'Property Core service is temporarily unavailable. Other PCMS modules remain available.',
];
$statusMessages = [
    'transferred' => 'Asset custody and location transferred in one atomic step.',
    'archived' => 'Asset moved to the Archive and 1 unit was restored to Inventory stock.',
    'restored' => 'Asset restored to active registry and 1 unit was deducted from Inventory stock.',
    'deleted' => 'Archived Asset permanently deleted.',
];
$errorKey = trim((string) ($_GET['error'] ?? ''));
$statusMsgKey = trim((string) ($_GET['status_msg'] ?? ''));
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
                <?php if (!$isArchiveView): ?>
                <button
                    type="button"
                    id="openAssetModal"
                    class="btn btn-primary"
                    <?= !$assetServiceAvailable ? 'disabled' : '' ?>
                >
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>Register Asset</span>
                </button>
                <?php endif; ?>
            </div>
        </section>

        <nav class="pcms-view-tabs" aria-label="Asset Registry views">
            <a href="index.php" class="pcms-view-tab <?= !$isArchiveView ? 'is-active' : '' ?>">
                <i class="fas fa-list" aria-hidden="true"></i>
                <span>Active Assets</span>
            </a>
            <a href="index.php?view=archived" class="pcms-view-tab <?= $isArchiveView ? 'is-active' : '' ?>">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
                <span class="pcms-view-tab-count"><?= (int) $assetSummary['archived'] ?></span>
            </a>
        </nav>

        <section class="pcms-module-kpis" aria-label="Asset Registry summary metrics">
            <article class="pcms-module-kpi" data-tone="plum">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Total Assets</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['total'] ?></strong>
                    <span class="pcms-module-kpi-sub">Tagged school property records</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-tags"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="emerald">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Available</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['available'] ?></strong>
                    <span class="pcms-module-kpi-sub">Unassigned &amp; ready for issuance</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="blue">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Assigned</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $assetSummary['assigned'] ?></strong>
                    <span class="pcms-module-kpi-sub">Issued to accountable custodians</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-user-check"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="amber">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Maint / Lost</span>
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

        <?php elseif (isset($statusMessages[$statusMsgKey])): ?>
        <div class="success-message" role="status">
            <?= htmlspecialchars($statusMessages[$statusMsgKey]) ?>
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
