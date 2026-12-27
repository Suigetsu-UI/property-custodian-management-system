<?php

require_once __DIR__ . '/../../auth/check_auth.php';

$assetRows = is_array($assetPage['records'] ?? null)
    ? $assetPage['records']
    : [];
$pagination = is_array($assetPage['pagination'] ?? null)
    ? $assetPage['pagination']
    : [];
$currentPage = max(1, (int) ($pagination['page'] ?? 1));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$perPage = max(1, (int) ($pagination['per_page'] ?? 25));
$totalRecords = max(0, (int) ($pagination['total'] ?? 0));
$firstRecord = $totalRecords === 0 ? 0 : (($currentPage - 1) * $perPage) + 1;
$lastRecord = min($totalRecords, $currentPage * $perPage);
$pageStart = max(1, $currentPage - 2);
$pageEnd = min($totalPages, $currentPage + 2);

$isArchiveView = ($isArchiveView ?? (trim((string) ($_GET['view'] ?? '')) === 'archived'));

$pageUrl = static function (int $page) use ($assetFilters, $isArchiveView): string {
    $query = $assetFilters;
    $query['page'] = $page;
    unset($query['per_page'], $query['archived']);
    if ($isArchiveView) {
        $query['view'] = 'archived';
    }
    $query = array_filter(
        $query,
        static fn (mixed $value): bool => $value !== '' && $value !== null
    );
    return 'index.php?' . http_build_query($query);
};
?>

<div class="pcms-results-summary" id="assetResultCount" aria-live="polite">
    Showing <?= $firstRecord ?>–<?= $lastRecord ?> of <?= $totalRecords ?> Assets
</div>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Asset Registry records" tabindex="0">
<table class="asset-table pcms-mobile-card-table" id="assetTable">
<thead>
<tr>
    <th>Asset ID</th>
    <th>Asset</th>
    <?php if ($isArchiveView): ?>
    <th>Archive Details</th>
    <?php else: ?>
    <th>Custodian</th>
    <?php endif; ?>
    <th>Acquisition &amp; Lifecycle</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>

<?php foreach ($assetRows as $asset): ?>
<?php
$status = $asset['status'] ?? 'Available';
$statusSlug = strtolower(str_replace(' ', '-', $status));
$lifecycleLabel = (string) ($asset['lifecycle'] ?? 'Not configured');
$lifecycleSlug = strtolower(str_replace(' ', '-', $lifecycleLabel));
$acqDate = trim((string) ($asset['acquisition_date'] ?? '')) ?: 'Date unrecorded';
$ageLabel = trim((string) ($asset['asset_age'] ?? 'Age unrecorded'));
$usagePct = $asset['lifecycle_usage_percent'] ?? null;
$custodianName = trim((string) ($asset['custodian'] ?? ''));
$archivedDate = trim((string) ($asset['archived_date'] ?? ''));
if ($archivedDate === '' && !empty($asset['archived_at'])) {
    $archivedDate = substr((string) $asset['archived_at'], 0, 10);
}
$archivedBy = trim((string) ($asset['archived_by'] ?? '')) ?: '—';
$archiveReason = trim((string) ($asset['archive_reason'] ?? ''));
$permDeleteConfirmMsg = sprintf(
    "PERMANENTLY DELETE Registered Asset %s (%s)?\n\nThis action is IRREVERSIBLE. Inventory stock was already restored when archived and will NOT be incremented again.",
    (string) ($asset['asset_id'] ?? ''),
    (string) ($asset['asset_name'] ?? '')
);
?>
<tr class="asset-row" data-asset-id="<?= htmlspecialchars($asset['asset_id']) ?>">
    <td class="pcms-nowrap">
        <span class="pcms-id-pill"><?= htmlspecialchars($asset['asset_id']) ?></span>
    </td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($asset['asset_name']) ?></span>
        <span class="pcms-cell-meta asset-category"><?= htmlspecialchars($asset['category']) ?></span>
    </td>
    <?php if ($isArchiveView): ?>
    <td>
        <div class="pcms-archive-meta">
            <span class="pcms-cell-title"><?= htmlspecialchars($archivedDate !== '' ? $archivedDate : '—') ?> · by <?= htmlspecialchars($archivedBy) ?></span>
            <div class="pcms-cell-clamp" title="<?= htmlspecialchars($archiveReason !== '' ? $archiveReason : 'No archive reason recorded') ?>">
                <?= htmlspecialchars($archiveReason !== '' ? $archiveReason : 'No reason provided') ?>
            </div>
        </div>
    </td>
    <?php else: ?>
    <td>
        <?php if ($custodianName !== ''): ?>
        <span class="pcms-cell-title"><?= htmlspecialchars($custodianName) ?></span>
        <?php else: ?>
        <span class="pcms-cell-meta">Unassigned</span>
        <?php endif; ?>
    </td>
    <?php endif; ?>
    <td class="pcms-nowrap">
        <div>
            <span class="pcms-lifecycle-badge" data-lifecycle="<?= htmlspecialchars($lifecycleSlug) ?>">
                <?= htmlspecialchars($lifecycleLabel) ?>
            </span>
        </div>
        <span class="pcms-cell-meta">
            <?= htmlspecialchars($acqDate) ?> &middot; <?= htmlspecialchars($ageLabel) ?>
            <?php if ($usagePct !== null): ?>
            (<?= htmlspecialchars(number_format((float) $usagePct, 0)) ?>%)
            <?php endif; ?>
        </span>
    </td>
    <td class="asset-status pcms-nowrap">
        <span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusSlug) ?>"><?= htmlspecialchars($status) ?></span>
    </td>
    <td class="actions-cell">
        <div class="action-buttons pcms-action-bar <?= $isArchiveView ? 'pcms-action-bar--archived' : '' ?>">
            <a href="view_asset.php?asset_id=<?= rawurlencode($asset['asset_id']) ?>" class="btn pcms-btn-view" data-asset-action="view">
                <i class="fas fa-eye" aria-hidden="true"></i>
                <span>View</span>
            </a>
            <?php if ($isArchiveView): ?>
            <form method="POST" action="restore_asset.php" class="pcms-inline-action" onsubmit="return confirm('Restore Asset <?= htmlspecialchars($asset['asset_id'], ENT_QUOTES, 'UTF-8') ?>? This will deduct 1 stock unit from linked Inventory.');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="asset_id" value="<?= htmlspecialchars($asset['asset_id']) ?>">
                <button type="submit" class="btn pcms-btn-restore" title="Restore Asset" aria-label="Restore Asset">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i>
                    <span>Restore</span>
                </button>
            </form>
            <?php if (isAdministrator()): ?>
            <form method="POST" action="delete_asset.php" class="pcms-inline-action" onsubmit="return confirm(<?= htmlspecialchars(json_encode($permDeleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="asset_id" value="<?= htmlspecialchars($asset['asset_id']) ?>">
                <button type="submit" class="btn btn-danger pcms-btn-perm-delete" data-asset-action="permanent-delete" title="Delete Permanently" aria-label="Delete Permanently">
                    <i class="fas fa-trash-can" aria-hidden="true"></i>
                    <span>Delete Permanently</span>
                </button>
            </form>
            <?php else: ?>
            <span class="pcms-admin-only-note">Permanent deletion requires a System Administrator</span>
            <?php endif; ?>
            <?php else: ?>
            <?php if ($status !== 'Sold'): ?>
            <a href="edit_asset.php?asset_id=<?= rawurlencode($asset['asset_id']) ?>" class="btn btn-warning pcms-icon-btn pcms-icon-btn--edit" data-asset-action="edit" title="Edit Asset" aria-label="Edit Asset">
                <i class="fas fa-pen" aria-hidden="true"></i>
                <span>Edit</span>
            </a>
            <?php else: ?>
            <span class="pcms-action-placeholder" aria-hidden="true">—</span>
            <?php endif; ?>

            <?php if ($status === 'Sold'): ?>
            <span class="pcms-action-lock" title="Terminal — Sold">Sold</span>
            <?php elseif ($status === 'Under Maintenance'): ?>
            <span class="pcms-action-lock" title="Locked — Under Maintenance">In Maint.</span>
            <?php elseif ($status === 'Lost'): ?>
            <span class="pcms-action-lock" title="Locked — Marked Lost (Pending Audit Resolution)">Lost</span>
            <?php elseif ($status === 'Assigned'): ?>
            <form method="POST" action="return_asset.php" class="pcms-inline-action" onsubmit="return confirm('Return this Asset? It will become Available again.');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="asset_id" value="<?= htmlspecialchars($asset['asset_id']) ?>">
                <button type="submit" class="btn pcms-btn-state pcms-btn-state--return" title="Return Asset to Available">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i>
                    <span>Return</span>
                </button>
            </form>
            <?php else: ?>
            <a href="assign_custodian.php?asset_id=<?= rawurlencode($asset['asset_id']) ?>" class="btn pcms-btn-state pcms-btn-state--assign" data-asset-action="assign" title="Assign Custodian">
                <i class="fas fa-user-plus" aria-hidden="true"></i>
                <span>Assign</span>
            </a>
            <?php endif; ?>

            <?php if ($status === 'Assigned'): ?>
            <a href="transfer_asset.php?asset_id=<?= rawurlencode($asset['asset_id']) ?>" class="btn btn-outline pcms-icon-btn pcms-icon-btn--transfer" data-asset-action="transfer" title="Transfer Custody &amp; Location" aria-label="Transfer Custody &amp; Location">
                <i class="fas fa-right-left" aria-hidden="true"></i>
                <span>Transfer</span>
            </a>
            <?php else: ?>
            <span class="pcms-action-placeholder" aria-hidden="true">—</span>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>modules/dispositions/review.php?asset_id=<?= rawurlencode($asset['asset_id']) ?>" class="btn btn-outline pcms-icon-btn pcms-icon-btn--disposition" title="Disposition Review" aria-label="Disposition Review">
                <i class="fas fa-scale-balanced" aria-hidden="true"></i>
                <span>Disposition</span>
            </a>

            <button type="button" class="btn pcms-icon-btn pcms-icon-btn--archive" data-asset-action="archive" title="Archive Asset" aria-label="Archive Asset">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
            </button>
            <?php endif; ?>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php if ($assetRows === []): ?>
<tr>
    <td colspan="6" style="text-align:center;padding:40px;">
        <?= $assetServiceAvailable
            ? ($isArchiveView ? 'No archived Asset records found.' : 'No Asset records found.')
            : 'Asset records are temporarily unavailable.' ?>
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<nav class="pcms-pagination" aria-label="Asset Registry pagination">
    <?php if ($currentPage > 1): ?>
    <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage - 1)) ?>">Previous</a>
    <?php endif; ?>
    <?php for ($page = $pageStart; $page <= $pageEnd; $page++): ?>
        <?php if ($page === $currentPage): ?>
        <span aria-current="page">Page <?= $page ?></span>
        <?php else: ?>
        <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($page)) ?>"><?= $page ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($currentPage < $totalPages): ?>
    <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage + 1)) ?>">Next</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
