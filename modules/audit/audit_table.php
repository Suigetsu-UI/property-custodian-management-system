<?php

require_once __DIR__ . "/../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

$pdo = getDbConnection();

$keyword = trim($_GET['search'] ?? '');
$statusParam = trim($_GET['status'] ?? '');
$resultParam = trim($_GET['result'] ?? '');
$isArchiveView = ($isArchiveView ?? (trim($_GET['view'] ?? '') === 'archived'));

$sql =
    "SELECT
        au.*,
        a.asset_id AS asset_business_id,
        a.asset_name AS current_asset_name,
        a.category AS current_category,
        a.custodian AS current_custodian,
        a.location AS current_location,
        a.status AS current_asset_status
     FROM audits au
     JOIN assets a
       ON a.id = au.asset_id
     WHERE " . ($isArchiveView ? "au.archived_at IS NOT NULL" : "au.archived_at IS NULL");

$params = [];

if ($keyword !== '') {
    $searchValue = '%' . strtolower($keyword) . '%';

    $sql .=
        " AND (
            lower(au.audit_id) LIKE :kw_audit_id
            OR lower(a.asset_id) LIKE :kw_asset_id
            OR lower(au.asset_name_snap) LIKE :kw_asset_name
            OR lower(au.auditor) LIKE :kw_auditor
            OR lower(COALESCE(au.audited_location, '')) LIKE :kw_location
            OR lower(au.status) LIKE :kw_status
            OR lower(au.result) LIKE :kw_result
          )";

    $params['kw_audit_id'] = $searchValue;
    $params['kw_asset_id'] = $searchValue;
    $params['kw_asset_name'] = $searchValue;
    $params['kw_auditor'] = $searchValue;
    $params['kw_location'] = $searchValue;
    $params['kw_status'] = $searchValue;
    $params['kw_result'] = $searchValue;
}

if ($statusParam !== '') {
    $sql .= " AND au.status = :status";
    $params['status'] = $statusParam;
}

if ($resultParam !== '') {
    $sql .= " AND au.result = :result";
    $params['result'] = $resultParam;
}

$sql .= $isArchiveView
    ? " ORDER BY au.archived_at DESC, au.id DESC"
    : " ORDER BY au.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$auditRows = $stmt->fetchAll();

?>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Audit records" tabindex="0">
<table
    class="asset-table pcms-mobile-card-table"
    id="auditTable"
>

<thead>
<tr>
    <th>Audit ID</th>
    <th>Asset &amp; Inspected Location</th>
    <?php if ($isArchiveView): ?>
    <th>Archive Details</th>
    <?php else: ?>
    <th>Verification Checks &amp; Findings</th>
    <th>Auditor &amp; Date</th>
    <?php endif; ?>
    <th>Status</th>
    <th>Result</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php foreach ($auditRows as $item): ?>
<?php
$auditPayload = htmlspecialchars(
    json_encode($item, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE),
    ENT_QUOTES,
    'UTF-8'
);
$inspectedLoc = trim((string) ($item['audited_location'] ?? ''));
if ($inspectedLoc === '') {
    $inspectedLoc = trim((string) ($item['current_location'] ?? '')) ?: '—';
}
$tagCheck = trim((string) ($item['tag_verified'] ?? '')) ?: 'Verified Intact';
$condCheck = trim((string) ($item['physical_condition'] ?? '')) ?: 'Good / Operational';
$custCheck = trim((string) ($item['custodian_verified'] ?? '')) ?: 'Custodian Confirmed';
$findingsText = trim((string) ($item['specific_findings'] ?? ''));
if ($findingsText === '') {
    $findingsText = trim((string) ($item['remarks'] ?? ''));
}
$statusVal = trim((string) ($item['status'] ?? 'Scheduled')) ?: 'Scheduled';
$statusSlug = strtolower(str_replace(' ', '-', $statusVal));
$resultVal = trim((string) ($item['result'] ?? 'Verified')) ?: 'Verified';
$resultSlug = strtolower(str_replace(' ', '-', $resultVal));
$archivedDate = substr(trim((string) ($item['archived_at'] ?? '')), 0, 10);
$archivedBy = trim((string) ($item['archived_by'] ?? '')) ?: '—';
$archiveReason = trim((string) ($item['archive_reason'] ?? ''));
$archiveConfirmMsg = sprintf(
    "Archive Audit Record %s (%s)?\n\nInstitutional Archive Policy:\nOnly 'Scheduled' audits that have not started may be archived. Ongoing or Completed audit records serve as official physical verification evidence and cannot be archived.",
    (string) ($item['audit_id'] ?? ''),
    (string) ($item['asset_name_snap'] ?? '')
);
$permDeleteConfirmMsg = sprintf(
    "PERMANENTLY DELETE Audit Record %s (%s)?\n\nThis action is IRREVERSIBLE and removes the audit record from the database.",
    (string) ($item['audit_id'] ?? ''),
    (string) ($item['asset_name_snap'] ?? '')
);
?>

<tr
    class="audit-row"
    data-record="<?= $auditPayload ?>"
    data-status="<?= htmlspecialchars((string) ($item['status'] ?? '')) ?>"
    data-result="<?= htmlspecialchars((string) ($item['result'] ?? '')) ?>"
>

<td class="pcms-nowrap">
    <span class="pcms-id-pill"><?= htmlspecialchars($item['audit_id']) ?></span>
</td>

<td>
    <span class="pcms-cell-title"><?= htmlspecialchars($item['asset_name_snap']) ?></span>
    <span class="pcms-cell-meta"><?= htmlspecialchars(($item['asset_business_id'] ?? '') . ' · ' . $inspectedLoc) ?></span>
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
    <div class="pcms-audit-checks">
        <span class="pcms-check-pill">Tag: <?= htmlspecialchars($tagCheck) ?></span>
        <span class="pcms-check-pill">Cond: <?= htmlspecialchars($condCheck) ?></span>
        <span class="pcms-check-pill">Custody: <?= htmlspecialchars($custCheck) ?></span>
    </div>
    <?php if ($findingsText !== ''): ?>
    <div class="pcms-cell-clamp pcms-cell-clamp--wide" title="<?= htmlspecialchars($findingsText) ?>">
        <?= htmlspecialchars($findingsText) ?>
    </div>
    <?php endif; ?>
</td>

<td class="pcms-nowrap">
    <span class="pcms-cell-title"><?= htmlspecialchars($item['auditor']) ?></span>
    <span class="pcms-cell-meta"><?= htmlspecialchars($item['audit_date'] ?? '—') ?></span>
</td>
<?php endif; ?>

<td class="pcms-nowrap">
    <span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusSlug) ?>">
        <?= htmlspecialchars($statusVal) ?>
    </span>
</td>

<td class="pcms-nowrap">
    <span class="pcms-status-badge" data-status="<?= htmlspecialchars($resultSlug) ?>">
        <?= htmlspecialchars($resultVal) ?>
    </span>
</td>

<td class="actions-cell">
    <div class="action-buttons pcms-action-bar <?= $isArchiveView ? 'pcms-action-bar--archived' : '' ?>">
        <a
            href="view_audit.php?id=<?= (int) $item['id'] ?>"
            class="btn pcms-btn-view"
            data-audit-action="view"
        >
            <i class="fas fa-eye" aria-hidden="true"></i>
            <span>View</span>
        </a>

        <?php if ($isArchiveView): ?>
        <form method="POST" action="restore_audit.php" class="pcms-inline-action" onsubmit="return confirm('Restore Audit Record <?= htmlspecialchars($item['audit_id'], ENT_QUOTES, 'UTF-8') ?> to active audits?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button type="submit" class="btn pcms-btn-restore" title="Restore Audit Record" aria-label="Restore Audit Record">
                <i class="fas fa-rotate-left" aria-hidden="true"></i>
                <span>Restore</span>
            </button>
        </form>
        <?php if (isAdministrator()): ?>
        <form
            method="POST"
            action="delete_audit.php"
            class="pcms-inline-action"
            onsubmit="return confirm(<?= htmlspecialchars(json_encode($permDeleteConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button type="submit" class="btn btn-danger pcms-btn-perm-delete" data-audit-action="permanent-delete" title="Delete Permanently" aria-label="Delete Permanently">
                <i class="fas fa-trash-can" aria-hidden="true"></i>
                <span>Delete Permanently</span>
            </button>
        </form>
        <?php else: ?>
        <span class="pcms-admin-only-note">Permanent deletion requires a System Administrator</span>
        <?php endif; ?>
        <?php else: ?>
        <a
            href="edit_audit.php?id=<?= (int) $item['id'] ?>"
            class="btn btn-warning pcms-icon-btn pcms-icon-btn--edit"
            data-audit-action="edit"
            title="Edit Audit Record"
            aria-label="Edit Audit Record"
        >
            <i class="fas fa-pen" aria-hidden="true"></i>
            <span>Edit</span>
        </a>

        <form
            method="POST"
            action="archive_audit.php"
            class="pcms-inline-action"
            data-archive-policy-form="audit"
            data-business-id="<?= htmlspecialchars($item['audit_id']) ?>"
            data-record-name="<?= htmlspecialchars($item['asset_name_snap']) ?>"
            data-record-status="<?= htmlspecialchars($item['status']) ?>"
            onsubmit="return confirm(<?= htmlspecialchars(json_encode($archiveConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button type="submit" class="btn pcms-icon-btn pcms-icon-btn--archive" data-audit-action="archive" title="Archive Audit Record" aria-label="Archive Audit Record">
                <i class="fas fa-box-archive" aria-hidden="true"></i>
                <span>Archive</span>
            </button>
        </form>
        <?php endif; ?>
    </div>
</td>

</tr>

<?php endforeach; ?>

<?php if (empty($auditRows)): ?>
<tr>
    <td colspan="<?= $isArchiveView ? 6 : 7 ?>" style="text-align:center; padding:40px;">
        <?= $isArchiveView ? 'No archived audit records found.' : 'No audit records found.' ?>
    </td>
</tr>
<?php endif; ?>

</tbody>

</table>
</div>
