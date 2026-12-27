<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$filters = [
    'search' => substr(trim((string) ($_GET['search'] ?? '')), 0, 200),
    'status' => trim((string) ($_GET['status'] ?? '')),
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
    'per_page' => 25,
];
$result = [
    'records' => [],
    'pagination' => ['page' => 1, 'total_pages' => 1, 'total' => 0],
];
$serviceAvailable = true;

try {
    $result = getPropertyCoreServiceClient()->listDispositions($filters);
} catch (Throwable $error) {
    $serviceAvailable = false;
}

$records = array_values(array_filter(
    is_array($result['records'] ?? null) ? $result['records'] : [],
    static fn (mixed $r): bool => is_array($r) && ($r['archived_at'] ?? $r['asset_archived_at'] ?? null) === null
));
$errorMessages = [
    'archived' => 'Action Blocked: Archived Assets cannot enter or continue Disposition Reviews until restored.',
    'not_found' => 'The requested Asset or disposition record was not found.',
    'sold' => 'This Asset is Sold and retained as a terminal read-only historical record.',
    'state_changed' => 'The Asset or disposition state changed before the request completed. Refresh and try again.',
    'save_failed' => 'The disposition action could not be saved. Please try again.',
    'service_unavailable' => 'Property Core service is temporarily unavailable. Disposition records cannot be loaded.',
];
$errorKey = trim((string) ($_GET['error'] ?? ''));
$pagination = is_array($result['pagination'] ?? null) ? $result['pagination'] : [];
$currentPage = max(1, (int) ($pagination['page'] ?? 1));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$total = max(0, (int) ($pagination['total'] ?? 0));
$statuses = [
    'Pending Institutional Approval',
    'Approved for Sale/Bidding',
    'Sold',
    'Rejected',
    'Cancelled',
];
$statusStyleMap = [
    'Pending Institutional Approval' => 'pending',
    'Approved for Sale/Bidding' => 'approved',
    'Sold' => 'sold',
    'Rejected' => 'rejected',
    'Cancelled' => 'cancelled',
];

$pendingCount = 0;
$approvedCount = 0;
$soldCount = 0;
foreach ($records as $r) {
    $st = (string) ($r['status'] ?? '');
    if ($st === 'Pending Institutional Approval') {
        $pendingCount++;
    } elseif ($st === 'Approved for Sale/Bidding') {
        $approvedCount++;
    } elseif ($st === 'Sold') {
        $soldCount++;
    }
}

$pageUrl = static function (int $page) use ($filters): string {
    $query = array_filter(
        array_merge($filters, ['page' => $page]),
        static fn (mixed $value): bool => $value !== '' && $value !== null
    );
    unset($query['per_page']);
    return 'index.php?' . http_build_query($query);
};

include __DIR__ . '/../../includes/header.php';
?>

<div class="layout">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<main class="main-content disposition-page">
    <section class="pcms-module-hero">
        <div class="pcms-module-hero-main">
            <span class="pcms-module-hero-icon" aria-hidden="true">
                <i class="fas fa-gavel"></i>
            </span>
            <div class="pcms-module-hero-copy">
                <span class="pcms-module-eyebrow">
                    <i class="fas fa-scale-balanced"></i> Asset Retirement
                </span>
                <h2>Disposition Reviews</h2>
                <p>Record externally approved sale or bidding dispositions.</p>
            </div>
        </div>
        <div class="pcms-module-hero-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>modules/asset_registry/index.php?sort=highest_usage">
                <i class="fas fa-hourglass-end" aria-hidden="true"></i>
                <span>Find Aging Assets</span>
            </a>
        </div>
    </section>

    <section class="pcms-module-kpis" aria-label="Disposition summary metrics">
        <article class="pcms-module-kpi" data-tone="plum">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Total Reviews</span>
                <strong class="pcms-module-kpi-value"><?= $total ?></strong>
                <span class="pcms-module-kpi-sub">Recorded disposition workflows</span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-file-signature"></i></span>
        </article>
        <article class="pcms-module-kpi" data-tone="amber">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Pending</span>
                <strong class="pcms-module-kpi-value"><?= $pendingCount ?></strong>
                <span class="pcms-module-kpi-sub">Awaiting external school authorization</span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-hourglass-half"></i></span>
        </article>
        <article class="pcms-module-kpi" data-tone="blue">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Approved</span>
                <strong class="pcms-module-kpi-value"><?= $approvedCount ?></strong>
                <span class="pcms-module-kpi-sub">Cleared by institutional resolution</span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-stamp"></i></span>
        </article>
        <article class="pcms-module-kpi" data-tone="emerald">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Sold</span>
                <strong class="pcms-module-kpi-value"><?= $soldCount ?></strong>
                <span class="pcms-module-kpi-sub">Retained as terminal historical records</span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
        </article>
    </section>

    <?php if (!isPropertyCustodian()): ?>
    <div class="pcms-form-notice" role="note">
        System Administrators have read-only access here. Disposition transactions are performed by the Property Custodian after external institutional approval.
    </div>
    <?php endif; ?>

    <?php if (!$serviceAvailable): ?>
    <div class="error-message" role="alert">Property Core service is temporarily unavailable. Disposition records cannot be loaded.</div>
    <?php endif; ?>

    <?php if (isset($errorMessages[$errorKey]) && !(!$serviceAvailable && $errorKey === 'service_unavailable')): ?>
    <div class="error-message" role="alert"><?= htmlspecialchars($errorMessages[$errorKey]) ?></div>
    <?php endif; ?>

    <form method="GET" class="pcms-filter-card">
        <div class="pcms-filter-field pcms-filter-field--search">
            <label for="dispositionSearch">Search Keyword</label>
            <input id="dispositionSearch" type="search" name="search" maxlength="200" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Disposition ID, Asset, or approval reference...">
        </div>
        <div class="pcms-filter-field">
            <label for="dispositionStatus">Disposition Status</label>
            <select id="dispositionStatus" name="status" aria-label="Filter disposition status">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $status): ?>
                <option value="<?= htmlspecialchars($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pcms-filter-actions">
            <button class="btn btn-primary" type="submit">
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                <span>Search</span>
            </button>
            <a class="pcms-filter-reset" href="index.php">Reset</a>
        </div>
    </form>

    <p class="pcms-results-summary">Showing <?= $total ?> disposition record<?= $total === 1 ? '' : 's' ?></p>
    <div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Asset disposition records" tabindex="0">
    <table class="asset-table pcms-mobile-card-table" id="dispositionTable">
        <thead><tr><th>Disposition ID</th><th>Asset</th><th>Method</th><th>Status</th><th>Requested</th><th>Approval Reference</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($records as $record): ?>
        <tr>
            <td class="pcms-nowrap">
                <span class="pcms-id-pill"><?= htmlspecialchars((string) ($record['disposition_id'] ?? '')) ?></span>
            </td>
            <td>
                <span class="pcms-cell-title"><?= htmlspecialchars((string) ($record['asset_name'] ?? '')) ?></span>
                <span class="pcms-cell-meta"><?= htmlspecialchars((string) ($record['asset_business_id'] ?? '')) ?></span>
            </td>
            <td class="pcms-nowrap"><?= htmlspecialchars((string) ($record['proposed_method'] ?? '')) ?></td>
            <?php $recordStatus = (string) ($record['status'] ?? ''); ?>
            <td class="pcms-nowrap"><span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusStyleMap[$recordStatus] ?? 'inactive') ?>"><?= htmlspecialchars($recordStatus) ?></span></td>
            <td class="pcms-nowrap">
                <span class="pcms-cell-title"><?= htmlspecialchars((string) ($record['requested_at'] ?? '')) ?></span>
                <span class="pcms-cell-meta"><?= htmlspecialchars((string) ($record['requested_by'] ?? '')) ?></span>
            </td>
            <td>
                <?php $approvalRef = trim((string) ($record['institutional_approval_reference'] ?? '')); ?>
                <div class="pcms-cell-clamp" title="<?= htmlspecialchars($approvalRef !== '' ? $approvalRef : 'No approval reference recorded') ?>">
                    <?= htmlspecialchars($approvalRef !== '' ? $approvalRef : '—') ?>
                </div>
            </td>
            <td class="actions-cell">
                <div class="action-buttons pcms-action-bar">
                    <a class="btn pcms-btn-view" href="review.php?asset_id=<?= rawurlencode((string) ($record['asset_business_id'] ?? '')) ?>">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                        <span>Review</span>
                    </a>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if ($records === []): ?>
        <tr><td colspan="7" class="pcms-empty-cell"><?= $serviceAvailable ? 'No disposition records found.' : 'Disposition records are temporarily unavailable.' ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="pcms-pagination" aria-label="Disposition pagination">
        <?php if ($currentPage > 1): ?><a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage - 1)) ?>">Previous</a><?php endif; ?>
        <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
        <?php if ($currentPage < $totalPages): ?><a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage + 1)) ?>">Next</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</main>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
