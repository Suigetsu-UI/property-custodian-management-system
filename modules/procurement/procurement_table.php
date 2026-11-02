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
    <th>Purpose &amp; Specifications</th>
    <th>Qty &amp; Unit</th>
    <th>Supplier</th>
    <th>Status &amp; Progression</th>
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
$itemMeta = implode(
    ' · ',
    array_filter([
        trim((string) ($item['category'] ?? '')),
        $brandModel,
    ])
);
$purposeText = trim((string) ($item['purpose'] ?? ''));
$specsText = trim((string) ($item['specifications'] ?? ''));
$combinedPurposeSpecs = implode(
    ' — ',
    array_filter([$purposeText, $specsText])
);
$unitLabel = trim((string) ($item['unit'] ?? '')) ?: 'Unit';
$statusVal = trim((string) ($item['status'] ?? 'Pending')) ?: 'Pending';
$statusSlug = strtolower(str_replace(' ', '-', $statusVal));

$step1Class = 'is-done';
$step2Class = '';
$step3Class = '';
if ($statusVal === 'Pending') {
    $step1Class = 'is-active';
} elseif ($statusVal === 'Approved') {
    $step2Class = 'is-active';
} elseif ($statusVal === 'Delivered') {
    $step2Class = 'is-done';
    $step3Class = 'is-done';
} elseif ($statusVal === 'Rejected') {
    $step2Class = 'is-rejected';
}

$deleteConfirmMsg = sprintf(
    "Delete Procurement Request %s (%s)?\n\nInstitutional Delete Validation Policy:\nApproved or Delivered procurement requests cannot be deleted to preserve institutional acquisition and stock history. Only Pending or Rejected requests may be removed.",
    (string) ($item['procurement_id'] ?? ''),
    (string) ($item['item_name'] ?? '')
);
?>
<tr class="procurement-row" data-record="<?= $procurementPayload ?>">
    <td class="pcms-nowrap">
        <span class="pcms-id-pill"><?= htmlspecialchars($item['procurement_id']) ?></span>
    </td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($item['item_name']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($itemMeta !== '' ? $itemMeta : 'General Acquisition') ?></span>
    </td>
    <td>
        <div class="pcms-cell-clamp pcms-cell-clamp--wide" title="<?= htmlspecialchars($combinedPurposeSpecs !== '' ? $combinedPurposeSpecs : 'No purpose or specifications recorded') ?>">
            <?php if ($purposeText !== ''): ?>
            <strong><?= htmlspecialchars($purposeText) ?></strong>
            <?php endif; ?>
            <?php if ($specsText !== ''): ?>
            <?= $purposeText !== '' ? ' · ' : '' ?><?= htmlspecialchars($specsText) ?>
            <?php endif; ?>
            <?php if ($purposeText === '' && $specsText === ''): ?>
            —
            <?php endif; ?>
        </div>
    </td>
    <td class="pcms-nowrap">
        <span class="pcms-check-pill">
            <strong><?= (int) $item['quantity'] ?></strong>&nbsp;<?= htmlspecialchars($unitLabel) ?>
        </span>
    </td>
    <td class="pcms-nowrap">
        <span class="pcms-cell-title"><?= htmlspecialchars($item['supplier']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars(trim((string) ($item['request_date'] ?? '')) ?: '—') ?></span>
    </td>
    <td class="pcms-nowrap">
        <div>
            <span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusSlug) ?>">
                <?= htmlspecialchars($statusVal) ?>
            </span>
        </div>
        <div class="pcms-step-progress" aria-label="Procurement workflow progression">
            <span class="pcms-step-node <?= $step1Class ?>">1. Req</span>
            <span class="pcms-step-node <?= $step2Class ?>"><?= $statusVal === 'Rejected' ? '2. Rej' : '2. Appr' ?></span>
            <span class="pcms-step-node <?= $step3Class ?>">3. Deliv</span>
        </div>
    </td>
    <td class="actions-cell">
        <div class="action-buttons pcms-action-bar">
            <a href="view_procurement.php?id=<?= rawurlencode($item['procurement_id']) ?>" class="btn btn-primary" data-procurement-action="view">
                <i class="fas fa-eye" aria-hidden="true"></i>
                <span>View</span>
            </a>
            <a href="edit_procurement.php?id=<?= rawurlencode($item['procurement_id']) ?>" class="btn btn-warning" data-procurement-action="edit">
                <i class="fas fa-pen" aria-hidden="true"></i>
                <span>Edit</span>
            </a>
            <form method="POST" action="delete_procurement.php" class="pcms-inline-action" onsubmit="return confirm(<?= htmlspecialchars(json_encode($deleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="procurement_id" value="<?= htmlspecialchars($item['procurement_id']) ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash-can" aria-hidden="true"></i>
                    <span>Delete</span>
                </button>
            </form>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php if ($procurementRows === []): ?>
<tr>
    <td colspan="7" style="text-align:center;padding:40px;">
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
