<?php

require_once __DIR__ . '/../../auth/check_auth.php';

$procurementRows = is_array($procurementPage['records'] ?? null)
    ? $procurementPage['records']
    : [];
$pagination = is_array($procurementPage['pagination'] ?? null)
    ? $procurementPage['pagination']
    : [];
$currentPage = max(1, (int) ($pagination['page'] ?? 1));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$perPage = max(1, (int) ($pagination['per_page'] ?? 25));
$totalRecords = max(0, (int) ($pagination['total'] ?? 0));
$firstRecord = $totalRecords === 0 ? 0 : (($currentPage - 1) * $perPage) + 1;
$lastRecord = min($totalRecords, $currentPage * $perPage);

$pageUrl = static function (int $page) use ($procurementFilters): string {
    $query = $procurementFilters;
    $query['page'] = $page;
    unset($query['per_page']);
    $query = array_filter(
        $query,
        static fn (mixed $value): bool => $value !== '' && $value !== null
    );
    return 'index.php?' . http_build_query($query);
};
?>

<div class="pcms-results-summary">
    Showing <?= $firstRecord ?>–<?= $lastRecord ?> of <?= $totalRecords ?> Procurement records
</div>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Procurement records" tabindex="0">
<table class="asset-table pcms-mobile-card-table" id="procurementTable">
<thead>
<tr>
    <th>Request ID</th>
    <th>Requested Item</th>
    <th>Category</th>
    <th>Brand &amp; Model</th>
    <th>Purpose / Specifications</th>
    <th>Qty &amp; Unit</th>
    <th>Supplier</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>

<?php foreach ($procurementRows as $item): ?>
<?php
$procurementPayload = htmlspecialchars(
    json_encode(
        $item,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS |
        JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    ),
    ENT_QUOTES,
    'UTF-8'
);
$brandModel = trim(
    implode(
        ' ',
        array_filter([
            trim((string) ($item['brand'] ?? '')),
            trim((string) ($item['model'] ?? '')),
        ])
    )
);
$purposeText = trim((string) ($item['purpose'] ?? ''));
$specsText = trim((string) ($item['specifications'] ?? ''));
$unitLabel = trim((string) ($item['unit'] ?? '')) ?: 'Unit';
$deleteConfirmMsg = sprintf(
    "Delete Procurement Request %s (%s)?\n\nInstitutional Delete Validation Policy:\nApproved or Delivered procurement requests cannot be deleted to preserve institutional acquisition and stock history. Only Pending or Rejected requests may be removed.",
    (string) ($item['procurement_id'] ?? ''),
    (string) ($item['item_name'] ?? '')
);
?>
<tr class="procurement-row" data-record="<?= $procurementPayload ?>">
    <td><?= htmlspecialchars($item['procurement_id']) ?></td>
    <td><?= htmlspecialchars($item['item_name']) ?></td>
    <td><?= htmlspecialchars($item['category']) ?></td>
    <td><?= htmlspecialchars($brandModel !== '' ? $brandModel : '—') ?></td>
    <td>
        <?php if ($purposeText !== ''): ?>
        <div><strong><?= htmlspecialchars($purposeText) ?></strong></div>
        <?php endif; ?>
        <?php if ($specsText !== ''): ?>
        <small style="color:#4b5563;"><?= htmlspecialchars($specsText) ?></small>
        <?php endif; ?>
        <?php if ($purposeText === '' && $specsText === ''): ?>
        —
        <?php endif; ?>
    </td>
    <td><?= (int) $item['quantity'] ?> <?= htmlspecialchars($unitLabel) ?></td>
    <td><?= htmlspecialchars($item['supplier']) ?></td>
    <td><?= htmlspecialchars($item['status']) ?></td>
    <td>
        <a href="view_procurement.php?id=<?= rawurlencode($item['procurement_id']) ?>" class="btn btn-primary" data-procurement-action="view">View</a>
        <a href="edit_procurement.php?id=<?= rawurlencode($item['procurement_id']) ?>" class="btn btn-warning" data-procurement-action="edit">Edit</a>
        <form method="POST" action="delete_procurement.php" class="pcms-inline-action" onsubmit="return confirm(<?= htmlspecialchars(json_encode($deleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="procurement_id" value="<?= htmlspecialchars($item['procurement_id']) ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

<?php if ($procurementRows === []): ?>
<tr>
    <td colspan="9" style="text-align:center;padding:40px;">
        <?= $procurementServiceAvailable
            ? 'No procurement records found.'
            : 'Procurement records are temporarily unavailable.' ?>
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<nav class="pcms-pagination" aria-label="Procurement pagination">
    <?php if ($currentPage > 1): ?>
    <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage - 1)) ?>">Previous</a>
    <?php endif; ?>
    <span>Page <?= $currentPage ?> of <?= $totalPages ?></span>
    <?php if ($currentPage < $totalPages): ?>
    <a class="btn btn-outline" href="<?= htmlspecialchars($pageUrl($currentPage + 1)) ?>">Next</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
