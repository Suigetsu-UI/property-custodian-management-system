<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/procurement_gateway.php';

$viewMode = trim((string) ($_GET['view'] ?? '')) === 'archived' ? 'archived' : 'active';
$isArchiveView = $viewMode === 'archived';

$procurementFilters = [
    'search' => substr(trim((string) ($_GET['search'] ?? '')), 0, 100),
    'status' => trim((string) ($_GET['status'] ?? '')),
    'supplier' => substr(trim((string) ($_GET['supplier'] ?? '')), 0, 150),
    'archived' => $isArchiveView ? '1' : '',
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
    'per_page' => 25,
];
$procurementPage = [
    'records' => [],
    'pagination' => [
        'page' => 1,
        'per_page' => 25,
        'total' => 0,
        'total_pages' => 1,
    ],
    'filters' => $procurementFilters + ['suppliers' => []],
];
$procurementSummary = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'delivered' => 0,
    'rejected' => 0,
    'archived' => 0,
];
$procurementServiceAvailable = true;

try {
    $client = getProcurementServiceClient();
    $procurementPage = $client->list(
        $procurementFilters
    );
    $procurementSummary = array_replace(
        $procurementSummary,
        $client->summary()
    );
} catch (Throwable $error) {
    $procurementServiceAvailable = false;
}

include __DIR__ . '/../../includes/header.php';

$errorMessages = [
    'delivered' => 'Validation Blocked: Approved or Delivered procurement requests cannot be archived or permanently deleted to preserve institutional acquisition and stock history.',
    'delete_forbidden' => 'Validation Blocked: Approved or Delivered procurement requests cannot be archived or permanently deleted to preserve institutional acquisition and stock history.',
    'invalid_status' => 'That status change is not allowed for this procurement record.',
    'delivery_date' => 'A Delivery Date is required when Procurement status is Delivered.',
    'inventory_negative' => 'This change would reduce Inventory below zero. No changes were made.',
    'invalid_id' => 'The Procurement ID is invalid or was not issued for this session. Please reopen Add Procurement and try again.',
    'duplicate_id' => 'This Procurement ID has already been used. Please reopen Add Procurement if you intended to create a new record.',
    'not_found' => 'The requested Procurement record was not found.',
    'archived' => 'Action Blocked: Archived procurement requests cannot be modified until restored.',
    'already_archived' => 'This procurement request is already in the Archive.',
    'not_archived' => 'Only archived procurement requests can be restored or permanently deleted.',
    'save_failed' => 'The procurement record could not be saved. Please try again.',
    'service_unavailable' => 'Procurement service is temporarily unavailable. Other PCMS modules remain available.',
];
$statusMessages = [
    'archived' => 'Procurement request moved to the Archive.',
    'restored' => 'Procurement request restored to active records.',
    'deleted' => 'Archived procurement request permanently deleted.',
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
                    <i class="fas fa-cart-flatbed"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-file-signature"></i> Acquisitions
                    </span>
                    <h2>Procurement Requests</h2>
                    <p>Track purchase requests, approvals, and stockroom deliveries.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions">
                <?php if (!$isArchiveView): ?>
                <button
                    type="button"
                    id="openProcurementModal"
                    class="btn btn-primary"
                    <?= !$procurementServiceAvailable ? 'disabled' : '' ?>
                >
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>New Procurement Request</span>
                </button>
                <?php endif; ?>
            </div>
        </section>

        <nav class="pcms-view-tabs" aria-label="Procurement views">
            <a href="index.php" class="pcms-view-tab <?= !$isArchiveView ? 'is-active' : '' ?>">
                <i class="fas fa-list" aria-hidden="true"></i>
                <span>Active Requests</span>
            </a>
            <a href="index.php?view=archived" class="pcms-view-tab <?= $isArchiveView ? 'is-active' : '' ?>">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
                <span class="pcms-view-tab-count"><?= (int) $procurementSummary['archived'] ?></span>
            </a>
        </nav>

        <section class="pcms-module-kpis" aria-label="Procurement summary metrics">
            <article class="pcms-module-kpi" data-tone="plum">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Total Requests</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $procurementSummary['total'] ?></strong>
                    <span class="pcms-module-kpi-sub">All recorded acquisition requests</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-clipboard-list"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="amber">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Pending</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $procurementSummary['pending'] ?></strong>
                    <span class="pcms-module-kpi-sub">Awaiting administrative approval</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-hourglass-half"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="blue">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Approved</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $procurementSummary['approved'] ?></strong>
                    <span class="pcms-module-kpi-sub">Authorized for supplier delivery</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-stamp"></i></span>
            </article>
            <article class="pcms-module-kpi" data-tone="emerald">
                <div class="pcms-module-kpi-copy">
                    <span class="pcms-module-kpi-label">Delivered</span>
                    <strong class="pcms-module-kpi-value"><?= (int) $procurementSummary['delivered'] ?></strong>
                    <span class="pcms-module-kpi-sub">Received &amp; synced into Inventory</span>
                </div>
                <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-truck-ramp-box"></i></span>
            </article>
        </section>

        <?php if (!$procurementServiceAvailable): ?>
        <div class="error-message" role="alert">
            Procurement service is temporarily unavailable. Other PCMS modules remain available.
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

        <form method="GET" action="index.php" class="pcms-filter-card" id="procurementFilterForm">
            <?php if ($isArchiveView): ?>
            <input type="hidden" name="view" value="archived">
            <?php endif; ?>
            <div class="pcms-filter-field pcms-filter-field--search">
                <label for="searchInput">Search Keyword</label>
                <input
                    type="search"
                    id="searchInput"
                    name="search"
                    value="<?= htmlspecialchars($procurementFilters['search']) ?>"
                    placeholder="Request ID, Item, Brand, Supplier..."
                >
            </div>

            <div class="pcms-filter-field">
                <label for="statusFilter">Workflow Status</label>
                <select id="statusFilter" name="status">
                    <option value="">All Status</option>
                    <?php foreach (['Pending', 'Approved', 'Rejected', 'Delivered'] as $status): ?>
                    <option value="<?= htmlspecialchars($status) ?>" <?= $procurementFilters['status'] === $status ? 'selected' : '' ?>>
                        <?= htmlspecialchars($status) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pcms-filter-field">
                <label for="supplierFilter">Supplier</label>
                <select id="supplierFilter" name="supplier">
                    <option value="">All Suppliers</option>
                    <?php foreach (($procurementPage['filters']['suppliers'] ?? []) as $supplier): ?>
                    <option value="<?= htmlspecialchars($supplier) ?>" <?= $procurementFilters['supplier'] === $supplier ? 'selected' : '' ?>>
                        <?= htmlspecialchars($supplier) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pcms-filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
                <a href="<?= $isArchiveView ? 'index.php?view=archived' : 'index.php' ?>" class="pcms-filter-reset">Reset</a>
            </div>
        </form>

        <?php include __DIR__ . '/procurement_table.php'; ?>
        <?php include __DIR__ . '/procurement_modals.php'; ?>
    </div>
</div>

<script src="<?= BASE_URL ?>assets/js/procurement.js?v=<?= filemtime(__DIR__ . '/../../assets/js/procurement.js') ?>"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
