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

$pageUrl = static function (int $page) use ($inventoryFilters): string {
    $query = $inventoryFilters;
    $query['page'] = $page;
    unset($query['per_page']);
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
    <th>Specifications</th>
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
$deleteConfirmMsg = sprintf(
    "Delete Inventory Record %s (%s)?\n\nInstitutional Delete Validation Policy:\nInventory items linked to any registered Asset cannot be deleted. Only unlinked stock entries may be removed.",
    (string) ($item['inventory_id'] ?? ''),
    (string) ($item['asset_name'] ?? '')
);
?>
<tr class="inventory-row" data-inventory-id="<?= htmlspecialchars($item['inventory_id']) ?>">
    <td class="pcms-nowrap"><strong><?= htmlspecialchars($item['inventory_id']) ?></strong></td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($item['asset_name']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($brandModel !== '' ? $brandModel : 'No brand / model specified') ?></span>
    </td>
    <td class="pcms-nowrap"><?= htmlspecialchars($item['category']) ?></td>
    <td>
        <div class="pcms-cell-clamp" title="<?= htmlspecialchars($specs !== '' ? $specs : 'No specifications recorded') ?>">
            <?= htmlspecialchars($specs !== '' ? $specs : '—') ?>
        </div>
    </td>
    <td class="pcms-nowrap"><strong><?= (int) $item['quantity'] ?></strong> <?= htmlspecialchars($unitLabel) ?></td>
    <td class="pcms-nowrap">
        <span class="pcms-condition-badge" data-condition="<?= htmlspecialchars($conditionSlug) ?>">
            <?= htmlspecialchars($conditionVal) ?>
        </span>
    </td>
    <td class="pcms-nowrap"><?= htmlspecialchars($dateAdded !== '' ? $dateAdded : '—') ?></td>
    <td class="actions-cell">
        <div class="action-buttons">
            <a href="view_inventory.php?inventory_id=<?= rawurlencode($item['inventory_id']) ?>" class="btn btn-primary" data-inventory-action="view">View</a>
            <a href="edit_inventory.php?inventory_id=<?= rawurlencode($item['inventory_id']) ?>" class="btn btn-warning" data-inventory-action="edit">Edit</a>
            <form method="POST" action="delete_inventory.php" class="pcms-inline-action" onsubmit="return confirm(<?= htmlspecialchars(json_encode($deleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="inventory_id" value="<?= htmlspecialchars($item['inventory_id']) ?>">
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php if ($inventoryRows === []): ?>
<tr>
    <td colspan="8" style="text-align:center;padding:40px;">
        <?= $inventoryServiceAvailable
            ? 'No inventory records found.'
            : 'Inventory records are temporarily unavailable.' ?>
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<nav class="pcms-pagination" aria-label="Inventory pagination">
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
