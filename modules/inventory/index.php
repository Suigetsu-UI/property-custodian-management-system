<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$viewMode = trim((string) ($_GET['view'] ?? '')) === 'archived' ? 'archived' : 'active';
$isArchiveView = $viewMode === 'archived';

$inventoryFilters = [
    'search' => substr(trim((string) ($_GET['search'] ?? '')), 0, 200),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'condition' => trim((string) ($_GET['condition'] ?? '')),
    'start_date' => trim((string) ($_GET['start_date'] ?? '')),
    'end_date' => trim((string) ($_GET['end_date'] ?? '')),
    'archived' => $isArchiveView ? '1' : '',
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
    'per_page' => 25,
];
$inventoryPage = [
    'records' => [],
    'pagination' => [
        'page' => 1,
        'per_page' => 25,
        'total' => 0,
        'total_pages' => 1,
    ],
    'filters' => $inventoryFilters,
];
$inventorySummary = [
    'total_items' => 0,
    'total_quantity' => 0,
    'available_items' => 0,
    'low_stock_items' => 0,
    'zero_stock_items' => 0,
    'archived_items' => 0,
];
$inventoryServiceAvailable = true;

try {
    $client = getPropertyCoreServiceClient();
    $inventoryPage = $client->listInventory(
        $inventoryFilters
    );
    $inventorySummary = array_replace(
        $inventorySummary,
        $client->inventorySummary()
    );
} catch (Throwable $error) {
    $inventoryServiceAvailable = false;
}

include __DIR__ . '/../../includes/header.php';

$errorMessages = [
    'linked' => 'Validation Blocked: Cannot archive or permanently delete an Inventory item linked to any registered Asset (active or archived).',
    'duplicate_item' => 'An active Inventory item with this Asset Name and Category already exists. Rename or edit the existing active item instead.',
    'invalid_id' => 'The Inventory ID is invalid or was not issued for this session. Please reopen Add Inventory and try again.',
    'not_found' => 'The requested Inventory record was not found.',
    'archived' => 'Action Blocked: Archived Inventory records cannot be edited. Restore the record first.',
    'already_archived' => 'This Inventory item is already in the Archive.',
    'not_archived' => 'Only archived Inventory items can be restored or permanently deleted.',
    'save_failed' => 'The Inventory record could not be saved. Please check the entered values and try again.',
    'service_unavailable' => 'Property Core service is temporarily unavailable. Other PCMS modules remain available.',
];
$statusMessages = [
    'archived' => 'Inventory item moved to the Archive.',
    'restored' => 'Inventory item restored to active stockroom records.',
    'deleted' => 'Archived Inventory item permanently deleted.',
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
                    <i class="fas fa-boxes-stacked"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-warehouse"></i> Stockroom
                    </span>
                    <h2>Inventory</h2>
                    <p>Manage bulk stock quantities, item specifications, and conditions.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions">
                <?php if (!$isArchiveView): ?>
                <button
                    type="button"
                    id="openInventoryModal"
                    class="btn btn-primary"
                    <?= !$inventoryServiceAvailable ? 'disabled' : '' ?>
                >
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>Add Inventory</span>
                </button>
                <?php endif; ?>
            </div>
        </section>

        <nav class="pcms-view-tabs" aria-label="Inventory views">
            <a href="index.php" class="pcms-view-tab <?= !$isArchiveView ? 'is-active' : '' ?>">
                <i class="fas fa-list" aria-hidden="true"></i>
                <span>Active Stockroom</span>
            </a>
            <a href="index.php?view=archived" class="pcms-view-tab <?= $isArchiveView ? 'is-active' : '' ?>">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
                <span class="pcms-view-tab-count"><?= (int) $inventorySummary['archived_items'] ?></span>
            </a>
        </nav>

        <section class="pcms-module-kpis" aria-label="Inventory summary metrics">
            <article class="pcms-module-kpi" data-tone="plum">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Stock Lines</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $inventorySummary['total_items'] ?></strong>
                    <span class="pcms-module-kpi-sub">Registered catalog items in stockroom</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-layer-group"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="blue">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Total Units</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $inventorySummary['total_quantity'] ?></strong>
                    <span class="pcms-module-kpi-sub">Combined physical units across all items</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-cubes"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="emerald">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Available</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $inventorySummary['available_items'] ?></strong>
                    <span class="pcms-module-kpi-sub">Ready for Asset Registry tagging</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="amber">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Low / Out</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $inventorySummary['low_stock_items'] + (int) $inventorySummary['zero_stock_items'] ?></strong>
                    <span class="pcms-module-kpi-sub"><?= (int) $inventorySummary['low_stock_items'] ?> low (1–5) • <?= (int) $inventorySummary['zero_stock_items'] ?> zero stock</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-triangle-exclamation"></i></span>
            </article>
        </section>

        <?php if (!$inventoryServiceAvailable): ?>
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


        <form method="GET" action="index.php" class="pcms-filter-card" id="inventorySearchForm">
            <?php if ($isArchiveView): ?>
            <input type="hidden" name="view" value="archived">
            <?php endif; ?>
            <div class="pcms-filter-field pcms-filter-field--search">
                <label for="searchInput">Search Keyword</label>
                <input
                    type="search"
                    id="searchInput"
                    name="search"
                    placeholder="Inventory ID, Item, Brand, Model, Specs..."
                    value="<?= htmlspecialchars($inventoryFilters['search']) ?>"
                >
            </div>

            <div class="pcms-filter-field">
                <label for="categoryFilter">Category</label>
                <select id="categoryFilter" name="category">
                    <option value="">All Categories</option>
                    <?php foreach (['Computer', 'ICT Equipment', 'Furniture', 'Office Equipment', 'Laboratory Equipment', 'Electronics'] as $category): ?>
                    <option value="<?= htmlspecialchars($category) ?>" <?= $inventoryFilters['category'] === $category ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pcms-filter-field">
                <label for="conditionFilter">Condition</label>
                <select id="conditionFilter" name="condition">
                    <option value="">All Conditions</option>
                    <?php foreach (['Good', 'Fair', 'Needs Repair', 'Unserviceable'] as $condition): ?>
                    <option value="<?= htmlspecialchars($condition) ?>" <?= $inventoryFilters['condition'] === $condition ? 'selected' : '' ?>>
                        <?= htmlspecialchars($condition) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pcms-filter-field pcms-filter-field--date">
                <label for="startDateFilter">From Date</label>
                <input
                    type="date"
                    id="startDateFilter"
                    name="start_date"
                    aria-label="From Date"
                    title="From Date"
                    value="<?= htmlspecialchars($inventoryFilters['start_date']) ?>"
                >
            </div>

            <div class="pcms-filter-field pcms-filter-field--date">
                <label for="endDateFilter">To Date</label>
                <input
                    type="date"
                    id="endDateFilter"
                    name="end_date"
                    aria-label="To Date"
                    title="To Date"
                    value="<?= htmlspecialchars($inventoryFilters['end_date']) ?>"
                >
            </div>

            <div class="pcms-filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
                <a href="<?= $isArchiveView ? 'index.php?view=archived' : 'index.php' ?>" class="pcms-filter-reset">Reset</a>
            </div>
        </form>

        <?php include __DIR__ . '/inventory_table.php'; ?>
    </div>
</div>

<?php include __DIR__ . '/inventory_modals.php'; ?>

<script src="../../assets/js/inventory.js"></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
