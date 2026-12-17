<?php

require_once __DIR__ . '/../../auth/check_auth.php';

$inventoryRows = is_array($inventoryPage['records'] ?? null)
    ? $inventoryPage['records']
    : [];
$pagination = is_array($inventoryPage['pagination'] ?? null)
    ? $inventoryPage['pagination']
    : [];
$currentPage = max(1, (int) ($pagination['page'] ?? 1));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$perPage = max(1, (int) ($pagination['per_page'] ?? 25));
$totalRecords = max(0, (int) ($pagination['total'] ?? 0));
$firstRecord = $totalRecords === 0 ? 0 : (($currentPage - 1) * $perPage) + 1;
$lastRecord = min($totalRecords, $currentPage * $perPage);

$isArchiveView = ($isArchiveView ?? (trim((string) ($_GET['view'] ?? '')) === 'archived'));

$pageUrl = static function (int $page) use ($inventoryFilters, $isArchiveView): string {
    $query = $inventoryFilters;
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
$pageStart = max(1, $currentPage - 2);
$pageEnd = min($totalPages, $currentPage + 2);
?>

<div class="pcms-results-summary">
    Showing <?= $firstRecord ?>–<?= $lastRecord ?> of <?= $totalRecords ?> Inventory records
</div>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Inventory records" tabindex="0">
<table class="asset-table pcms-mobile-card-table" id="inventoryTable">
<thead>
<tr>
    <th>Inventory ID</th>
    <th>Item &amp; Brand / Model</th>
    <th>Category</th>
    <?php if ($isArchiveView): ?>
    <th>Archive Details</th>
    <?php else: ?>
    <th>Specifications</th>
    <?php endif; ?>
    <th>Qty &amp; Unit</th>
    <th>Condition</th>
    <th>Date Added</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>

<?php foreach ($inventoryRows as $item): ?>
<?php
$brandModel = trim(
    implode(
        ' ',
        array_filter([
            trim((string) ($item['brand'] ?? '')),
            trim((string) ($item['model'] ?? '')),
        ])
    )
);
$specs = trim((string) ($item['specifications'] ?? ''));
$unitLabel = trim((string) ($item['unit'] ?? '')) ?: 'Unit';
$conditionVal = trim((string) ($item['condition'] ?? 'Good')) ?: 'Good';
$conditionSlug = strtolower(str_replace(' ', '-', $conditionVal));
$dateAdded = trim((string) ($item['created_date'] ?? ''));
if ($dateAdded === '' && !empty($item['created_at'])) {
    $dateAdded = substr((string) $item['created_at'], 0, 10);
}
$archivedDate = trim((string) ($item['archived_date'] ?? ''));
if ($archivedDate === '' && !empty($item['archived_at'])) {
    $archivedDate = substr((string) $item['archived_at'], 0, 10);
}
$archivedBy = trim((string) ($item['archived_by'] ?? '')) ?: '—';
$archiveReason = trim((string) ($item['archive_reason'] ?? ''));
$permDeleteConfirmMsg = sprintf(
    "PERMANENTLY DELETE Inventory Record %s (%s)?\n\nThis action is IRREVERSIBLE and permanently removes the archived inventory record.",
    (string) ($item['inventory_id'] ?? ''),
    (string) ($item['asset_name'] ?? '')
);
?>
<tr class="inventory-row" data-inventory-id="<?= htmlspecialchars($item['inventory_id']) ?>">
    <td class="pcms-nowrap">
        <span class="pcms-id-pill"><?= htmlspecialchars($item['inventory_id']) ?></span>
    </td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($item['asset_name']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($brandModel !== '' ? $brandModel : '—') ?></span>
    </td>
    <td class="pcms-nowrap"><?= htmlspecialchars($item['category']) ?></td>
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
        <div class="pcms-cell-clamp" title="<?= htmlspecialchars($specs !== '' ? $specs : 'No specifications recorded') ?>">
            <?= htmlspecialchars($specs !== '' ? $specs : '—') ?>
        </div>
    </td>
    <?php endif; ?>
    <td class="pcms-nowrap">
        <span class="pcms-check-pill">
            <strong><?= (int) $item['quantity'] ?></strong>&nbsp;<?= htmlspecialchars($unitLabel) ?>
        </span>
    </td>
    <td class="pcms-nowrap">
        <span class="pcms-condition-badge" data-condition="<?= htmlspecialchars($conditionSlug) ?>">
            <?= htmlspecialchars($conditionVal) ?>
        </span>
    </td>
    <td class="pcms-nowrap"><?= htmlspecialchars($dateAdded !== '' ? $dateAdded : '—') ?></td>
    <td class="actions-cell">
        <div class="action-buttons pcms-action-bar <?= $isArchiveView ? 'pcms-action-bar--archived' : '' ?>">
            <a href="view_inventory.php?inventory_id=<?= rawurlencode($item['inventory_id']) ?>" class="btn pcms-btn-view" data-inventory-action="view">
                <i class="fas fa-eye" aria-hidden="true"></i>
                <span>View</span>
            </a>
            <?php if ($isArchiveView): ?>
            <form method="POST" action="restore_inventory.php" class="pcms-inline-action" onsubmit="return confirm('Restore Inventory Item <?= htmlspecialchars($item['inventory_id'], ENT_QUOTES, 'UTF-8') ?> to the active stockroom?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="inventory_id" value="<?= htmlspecialchars($item['inventory_id']) ?>">
                <button type="submit" class="btn pcms-btn-restore" title="Restore Inventory" aria-label="Restore Inventory">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i>
                    <span>Restore</span>
                </button>
            </form>
            <?php if (isAdministrator()): ?>
            <form method="POST" action="delete_inventory.php" class="pcms-inline-action" onsubmit="return confirm(<?= htmlspecialchars(json_encode($permDeleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="inventory_id" value="<?= htmlspecialchars($item['inventory_id']) ?>">
                <button type="submit" class="btn btn-danger pcms-btn-perm-delete" data-inventory-action="permanent-delete" title="Delete Permanently" aria-label="Delete Permanently">
                    <i class="fas fa-trash-can" aria-hidden="true"></i>
                    <span>Delete Permanently</span>
                </button>
            </form>
            <?php else: ?>
            <span class="pcms-admin-only-note">Permanent deletion requires a System Administrator</span>
            <?php endif; ?>
            <?php else: ?>
            <a href="edit_inventory.php?inventory_id=<?= rawurlencode($item['inventory_id']) ?>" class="btn btn-warning pcms-icon-btn pcms-icon-btn--edit" data-inventory-action="edit" title="Edit Inventory" aria-label="Edit Inventory">
                <i class="fas fa-pen" aria-hidden="true"></i>
                <span>Edit</span>
            </a>
            <?php if ((int) ($item['quantity'] ?? 0) > 0): ?>
            <a href="../asset_registry/index.php?register_from=<?= rawurlencode($item['inventory_id']) ?>" class="btn btn-success pcms-icon-btn pcms-icon-btn--tag" title="Register an Asset from this stock" aria-label="Tag Asset">
                <i class="fas fa-barcode" aria-hidden="true"></i>
                <span>Tag Asset</span>
            </a>
            <?php else: ?>
            <span class="pcms-action-lock pcms-icon-lock" title="Out of stock" aria-label="Out of stock">
                <i class="fas fa-ban" aria-hidden="true"></i>
            </span>
            <?php endif; ?>
            <button type="button" class="btn pcms-icon-btn pcms-icon-btn--archive" data-inventory-action="archive" title="Archive Inventory" aria-label="Archive Inventory">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
            </button>
            <?php endif; ?>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php if ($inventoryRows === []): ?>
<tr>
    <td colspan="8" style="text-align:center;padding:40px;">
        <?= $inventoryServiceAvailable
            ? ($isArchiveView ? 'No archived inventory records found.' : 'No inventory records found.')
            : 'Inventory records are temporarily unavailable.' ?>
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<nav class="pcms-pagination" aria-label="Inventory pages">
    <?php if ($currentPage > 1): ?>
    <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage - 1)) ?>">Previous</a>
    <?php endif; ?>

    <?php for ($page = $pageStart; $page <= $pageEnd; $page++): ?>
    <a
        class="btn <?= $page === $currentPage ? 'btn-primary' : 'btn-outline' ?>"
        href="<?= htmlspecialchars($pageUrl($page)) ?>"
        <?= $page === $currentPage ? 'aria-current="page"' : '' ?>
    >
        <?= $page ?>
    </a>
    <?php endfor; ?>

    <?php if ($currentPage < $totalPages): ?>
    <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage + 1)) ?>">Next</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
