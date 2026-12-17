<?php

require_once __DIR__ . "/../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$keyword = trim($_GET['search'] ?? '');
$statusParam = trim($_GET['status'] ?? '');
$typeParam = trim($_GET['maintenance_type'] ?? '');
$frequencyParam = trim($_GET['frequency'] ?? '');
$isArchiveView = ($isArchiveView ?? (trim($_GET['view'] ?? '') === 'archived'));

$sql =
    "SELECT
        m.id,
        m.maintenance_id,
        m.asset_id,
        m.asset_name_snap,
        m.category_snap,
        m.custodian_snap,
        m.maintenance_type,
        m.frequency,
        m.scheduled_date,
        m.next_due_date,
        m.assigned_technician,
        m.maintenance_checklist,
        m.status,
        m.archived_at,
        m.archived_by,
        m.archive_reason,
        a.asset_id AS asset_business_id,
        a.asset_name AS current_asset_name,
        a.category AS current_category,
        a.custodian AS current_custodian,
        a.status AS current_asset_status
     FROM maintenance m
     JOIN assets a
       ON a.id = m.asset_id
     WHERE " . ($isArchiveView ? "m.archived_at IS NOT NULL" : "m.archived_at IS NULL");

$params = [];

if ($keyword !== '') {
    $searchValue = '%' . strtolower($keyword) . '%';

    $sql .=
        " AND (
            lower(m.maintenance_id) LIKE :kw_maintenance_id
            OR lower(a.asset_name) LIKE :kw_asset_name
            OR lower(a.asset_id) LIKE :kw_asset_id
            OR lower(m.maintenance_type) LIKE :kw_maintenance_type
            OR lower(COALESCE(m.assigned_technician, '')) LIKE :kw_technician
          )";

    $params['kw_maintenance_id'] = $searchValue;
    $params['kw_asset_name'] = $searchValue;
    $params['kw_asset_id'] = $searchValue;
    $params['kw_maintenance_type'] = $searchValue;
    $params['kw_technician'] = $searchValue;
}

if ($statusParam !== '') {
    $sql .= " AND m.status = :status";
    $params['status'] = $statusParam;
}

if ($typeParam !== '') {
    $sql .= " AND m.maintenance_type = :maintenance_type";
    $params['maintenance_type'] = $typeParam;
}

if ($frequencyParam !== '') {
    $sql .= " AND m.frequency = :frequency";
    $params['frequency'] = $frequencyParam;
}

$sql .= $isArchiveView
    ? " ORDER BY m.archived_at DESC, m.id DESC"
    : " ORDER BY m.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$maintenanceRows = $stmt->fetchAll();

?>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Maintenance records" tabindex="0">
<table
    class="asset-table pcms-mobile-card-table"
    id="maintenanceTable"
>

<thead>
<tr>
    <th>Maintenance ID</th>
    <th>Asset</th>
    <th>Type &amp; Frequency</th>
    <th>Scheduled Date</th>
    <?php if ($isArchiveView): ?>
    <th>Archive Details</th>
    <?php else: ?>
    <th>Next Preventive Due</th>
    <th>Technician</th>
    <?php endif; ?>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php foreach ($maintenanceRows as $item): ?>
<?php
$maintenancePayload = htmlspecialchars(
    json_encode($item, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE),
    ENT_QUOTES,
    'UTF-8'
);
$freqLabel = trim((string) ($item['frequency'] ?? '')) ?: 'One-Time';
$nextDueLabel = trim((string) ($item['next_due_date'] ?? ''));
$techLabel = trim((string) ($item['assigned_technician'] ?? ''));
$archivedDate = substr(trim((string) ($item['archived_at'] ?? '')), 0, 10);
$archivedBy = trim((string) ($item['archived_by'] ?? '')) ?: '—';
$archiveReason = trim((string) ($item['archive_reason'] ?? ''));
$archiveConfirmMsg = sprintf(
    "Archive Maintenance Record %s (%s)?\n\nInstitutional Archive Policy:\nOnly 'Scheduled' maintenance entries that have not started may be archived. In-Progress or Completed maintenance records are permanently protected as official Asset maintenance history.",
    (string) ($item['maintenance_id'] ?? ''),
    (string) ($item['current_asset_name'] ?? '')
);
$permDeleteConfirmMsg = sprintf(
    "PERMANENTLY DELETE Maintenance Record %s (%s)?\n\nThis action is IRREVERSIBLE and removes the record from the database.",
    (string) ($item['maintenance_id'] ?? ''),
    (string) ($item['current_asset_name'] ?? '')
);
?>

<tr
    class="maintenance-row"
    data-record="<?= $maintenancePayload ?>"
    data-type="<?= htmlspecialchars((string) ($item['maintenance_type'] ?? '')) ?>"
    data-frequency="<?= htmlspecialchars($freqLabel) ?>"
    data-status="<?= htmlspecialchars((string) ($item['status'] ?? '')) ?>"
>

<td class="pcms-nowrap">
    <span class="pcms-id-pill"><?= htmlspecialchars($item['maintenance_id']) ?></span>
</td>

<td>
    <span class="pcms-cell-title"><?= htmlspecialchars($item['current_asset_name']) ?></span>
    <span class="pcms-cell-meta"><?= htmlspecialchars(($item['asset_business_id'] ?? '') . ' · ' . ($item['current_category'] ?? '')) ?></span>
</td>

<td class="pcms-nowrap">
    <div>
        <span class="pcms-status-badge" data-status="<?= ($item['maintenance_type'] ?? '') === 'Preventive' ? 'approved' : 'pending' ?>">
            <?= htmlspecialchars($item['maintenance_type']) ?>
        </span>
    </div>
    <span class="pcms-cell-meta"><?= htmlspecialchars($freqLabel) ?></span>
</td>

<td class="pcms-nowrap"><?= htmlspecialchars($item['scheduled_date'] ?? '—') ?></td>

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
<td class="pcms-nowrap">
    <?php if ($nextDueLabel !== ''): ?>
        <span class="pcms-due-badge">
            <i class="fas fa-calendar-day" aria-hidden="true"></i>
            <?= htmlspecialchars($nextDueLabel) ?>
        </span>
    <?php elseif (($item['maintenance_type'] ?? '') === 'Preventive'): ?>
        <span class="pcms-cell-meta">Pending Schedule</span>
    <?php else: ?>
        <span class="pcms-cell-meta">N/A (Corrective)</span>
    <?php endif; ?>
</td>

<td>
    <?php $techDisplay = $techLabel !== '' ? $techLabel : 'Unassigned'; ?>
    <span class="pcms-truncate" title="<?= htmlspecialchars($techDisplay) ?>"><?= htmlspecialchars($techDisplay) ?></span>
</td>
<?php endif; ?>

<td class="pcms-nowrap">
    <span class="pcms-status-badge" data-status="<?= htmlspecialchars(strtolower(str_replace(' ', '-', (string) ($item['status'] ?? 'Scheduled')))) ?>">
        <?= htmlspecialchars($item['status']) ?>
    </span>
</td>

<td class="actions-cell">
    <div class="action-buttons pcms-action-bar <?= $isArchiveView ? 'pcms-action-bar--archived' : '' ?>">
        <a
            href="view_maintenance.php?id=<?= (int) $item['id'] ?>"
            class="btn pcms-btn-view"
            data-maintenance-action="view"
        >
            <i class="fas fa-eye" aria-hidden="true"></i>
            <span>View</span>
        </a>

        <?php if ($isArchiveView): ?>
        <form method="POST" action="restore_maintenance.php" class="pcms-inline-action" onsubmit="return confirm('Restore Maintenance Record <?= htmlspecialchars($item['maintenance_id'], ENT_QUOTES, 'UTF-8') ?> to active schedules?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button type="submit" class="btn pcms-btn-restore" title="Restore Maintenance Record" aria-label="Restore Maintenance Record">
                <i class="fas fa-rotate-left" aria-hidden="true"></i>
                <span>Restore</span>
            </button>
        </form>
        <?php if (isAdministrator()): ?>
        <form
            method="POST"
            action="delete_maintenance.php"
            class="pcms-inline-action"
            onsubmit="return confirm(<?= htmlspecialchars(json_encode($permDeleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button type="submit" class="btn btn-danger pcms-btn-perm-delete" data-maintenance-action="permanent-delete" title="Delete Permanently" aria-label="Delete Permanently">
                <i class="fas fa-trash-can" aria-hidden="true"></i>
                <span>Delete Permanently</span>
            </button>
        </form>
        <?php else: ?>
        <span class="pcms-admin-only-note">Permanent deletion requires a System Administrator</span>
        <?php endif; ?>
        <?php else: ?>
        <a
            href="edit_maintenance.php?id=<?= (int) $item['id'] ?>"
            class="btn btn-warning pcms-icon-btn pcms-icon-btn--edit"
            data-maintenance-action="edit"
            title="Edit Maintenance Record"
            aria-label="Edit Maintenance Record"
        >
            <i class="fas fa-pen" aria-hidden="true"></i>
            <span>Edit</span>
        </a>

        <form
            method="POST"
            action="archive_maintenance.php"
            class="pcms-inline-action"
            data-archive-policy-form="maintenance"
            data-business-id="<?= htmlspecialchars($item['maintenance_id']) ?>"
            data-record-name="<?= htmlspecialchars($item['current_asset_name']) ?>"
            data-record-status="<?= htmlspecialchars($item['status']) ?>"
            onsubmit="return confirm(<?= htmlspecialchars(json_encode($archiveConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button type="submit" class="btn pcms-icon-btn pcms-icon-btn--archive" data-maintenance-action="archive" title="Archive Maintenance Record" aria-label="Archive Maintenance Record">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
            </button>
        </form>
        <?php endif; ?>
    </div>
</td>

</tr>

<?php endforeach; ?>

<?php if (empty($maintenanceRows)): ?>
<tr>
    <td colspan="<?= $isArchiveView ? 7 : 8 ?>" style="text-align:center; padding:40px;">
        <?= $isArchiveView ? 'No archived maintenance records found.' : 'No maintenance records found.' ?>
    </td>
</tr>
<?php endif; ?>

</tbody>

</table>
</div>
