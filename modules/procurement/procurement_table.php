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

$isArchiveView = ($isArchiveView ?? (trim((string) ($_GET['view'] ?? '')) === 'archived'));

$pageUrl = static function (int $page) use ($procurementFilters, $isArchiveView): string {
    $query = $procurementFilters;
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

<div class="pcms-results-summary">
    Showing <?= $firstRecord ?>–<?= $lastRecord ?> of <?= $totalRecords ?> Procurement records
</div>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Procurement records" tabindex="0">
<table class="asset-table pcms-mobile-card-table" id="procurementTable">
<thead>
<tr>
    <th>Request ID</th>
    <th>Requested Item</th>
    <?php if ($isArchiveView): ?>
    <th>Archive Details</th>
    <?php else: ?>
    <th>Purpose &amp; Specifications</th>
    <?php endif; ?>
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

$archivedDate = substr(trim((string) ($item['archived_at'] ?? '')), 0, 10);
$archivedBy = trim((string) ($item['archived_by'] ?? '')) ?: '—';
$archiveReason = trim((string) ($item['archive_reason'] ?? ''));
$permDeleteConfirmMsg = sprintf(
    "PERMANENTLY DELETE Procurement Request %s (%s)?\n\nThis action is IRREVERSIBLE and permanently removes the archived procurement request.",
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
    <?php endif; ?>
    <td class="pcms-nowrap">
        <span class="pcms-check-pill">
            <strong><?= (int) $item['quantity'] ?></strong>&nbsp;<?= htmlspecialchars($unitLabel) ?>
        </span>
    </td>
    <td>
        <?php $supplierText = trim((string) ($item['supplier'] ?? '')) ?: '—'; ?>
        <span class="pcms-cell-title pcms-truncate" title="<?= htmlspecialchars($supplierText) ?>"><?= htmlspecialchars($supplierText) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars(trim((string) ($item['request_date'] ?? '')) ?: '—') ?></span>
    </td>
    <td class="pcms-nowrap">
        <span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusSlug) ?>">
            <?= htmlspecialchars($statusVal) ?>
        </span>
    </td>
    <td class="actions-cell">
        <div class="action-buttons pcms-action-bar <?= $isArchiveView ? 'pcms-action-bar--archived' : '' ?>">
            <a href="view_procurement.php?id=<?= rawurlencode($item['procurement_id']) ?>" class="btn pcms-btn-view" data-procurement-action="view">
                <i class="fas fa-eye" aria-hidden="true"></i>
                <span>View</span>
            </a>
            <?php if ($isArchiveView): ?>
            <form method="POST" action="restore_procurement.php" class="pcms-inline-action" onsubmit="return confirm('Restore Procurement Request <?= htmlspecialchars($item['procurement_id'], ENT_QUOTES, 'UTF-8') ?> to active requests?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="procurement_id" value="<?= htmlspecialchars($item['procurement_id']) ?>">
                <button type="submit" class="btn pcms-btn-restore" title="Restore Procurement Request" aria-label="Restore Procurement Request">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i>
                    <span>Restore</span>
                </button>
            </form>
            <?php if (isAdministrator()): ?>
            <form method="POST" action="delete_procurement.php" class="pcms-inline-action" onsubmit="return confirm(<?= htmlspecialchars(json_encode($permDeleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="procurement_id" value="<?= htmlspecialchars($item['procurement_id']) ?>">
                <button type="submit" class="btn btn-danger pcms-btn-perm-delete" title="Delete Permanently" aria-label="Delete Permanently">
                    <i class="fas fa-trash-can" aria-hidden="true"></i>
                    <span>Delete Permanently</span>
                </button>
            </form>
            <?php else: ?>
            <span class="pcms-admin-only-note">Permanent deletion requires a System Administrator</span>
            <?php endif; ?>
            <?php else: ?>
            <a href="edit_procurement.php?id=<?= rawurlencode($item['procurement_id']) ?>" class="btn btn-warning pcms-icon-btn pcms-icon-btn--edit" data-procurement-action="edit" title="Edit Procurement Request" aria-label="Edit Procurement Request">
                <i class="fas fa-pen" aria-hidden="true"></i>
                <span>Edit</span>
            </a>
            <button type="button" class="btn pcms-icon-btn pcms-icon-btn--archive" data-procurement-action="archive" title="Archive Procurement Request" aria-label="Archive Procurement Request">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
            </button>
            <?php endif; ?>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php if ($procurementRows === []): ?>
<tr>
    <td colspan="7" style="text-align:center;padding:40px;">
        <?= $procurementServiceAvailable
            ? ($isArchiveView ? 'No archived procurement records found.' : 'No procurement records found.')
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
