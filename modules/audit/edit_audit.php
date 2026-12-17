<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";
require_once __DIR__ . "/../../includes/event_functions.php";

$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

if ($isPost) {
    requireValidAccessCsrfPost();
}

$id = filter_var(
    $isPost ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null),
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1
        ]
    ]
);

if ($id === false) {
    header("Location: index.php");
    exit;
}

$pdo = getDbConnection();

if ($isPost) {

    $auditedLocation =
        substr(trim($_POST['audited_location'] ?? ''), 0, 150);

    $tagVerified =
        trim($_POST['tag_verified'] ?? 'Verified Intact') ?: 'Verified Intact';

    $physicalCondition =
        trim($_POST['physical_condition'] ?? 'Good / Operational') ?: 'Good / Operational';

    $custodianVerified =
        trim($_POST['custodian_verified'] ?? 'Custodian Confirmed') ?: 'Custodian Confirmed';

    $specificFindings =
        substr(trim($_POST['specific_findings'] ?? ''), 0, 2000);

    $auditor =
        trim($_POST['auditor'] ?? '');

    $auditDate =
        trim($_POST['audit_date'] ?? '');

    $result =
        trim($_POST['result'] ?? '');

    $remarks =
        trim($_POST['remarks'] ?? '');

    $status =
        trim($_POST['status'] ?? '');

    $allowedResults = [
        'Verified',
        'Missing',
        'Damaged',
        'For Investigation',
    ];

    $allowedStatuses = [
        'Scheduled',
        'Ongoing',
        'Completed',
    ];

    if (
        $auditor === '' ||
        $auditDate === '' ||
        !in_array($result, $allowedResults, true) ||
        !in_array($status, $allowedStatuses, true)
    ) {
        header("Location: index.php?error=save_failed");
        exit;
    }

    try {
        $pdo->beginTransaction();

        /*
         * Lock the Audit row. Linked Asset remains immutable.
         */
        $auditStmt = $pdo->prepare(
            "SELECT
                id,
                asset_id,
                audit_id,
                audited_location,
                tag_verified,
                physical_condition,
                custodian_verified,
                specific_findings,
                auditor,
                audit_date,
                result,
                remarks,
                status,
                archived_at
             FROM audits
             WHERE id = :id
             FOR UPDATE"
        );

        $auditStmt->execute([
            'id' => $id
        ]);

        $existing = $auditStmt->fetch();

        if (!$existing) {
            $pdo->rollBack();

            header("Location: index.php");
            exit;
        }

        if (($existing['archived_at'] ?? null) !== null) {
            $pdo->rollBack();
            header("Location: index.php?view=archived&error=archived");
            exit;
        }

        $assetStmt = $pdo->prepare(
            "SELECT
                id,
                asset_id,
                asset_name,
                category,
                custodian,
                location,
                status,
                archived_at
             FROM assets
             WHERE id = :id
             FOR UPDATE"
        );

        $assetStmt->execute([
            'id' => $existing['asset_id']
        ]);

        $asset = $assetStmt->fetch();

        if (!$asset) {
            throw new RuntimeException(
                'AUDIT_ASSET_MISSING'
            );
        }

        if (($asset['archived_at'] ?? null) !== null) {
            $pdo->rollBack();
            header("Location: index.php?error=asset_archived");
            exit;
        }

        if (($asset['status'] ?? '') === 'Sold') {
            $pdo->rollBack();
            header("Location: index.php?error=asset_sold");
            exit;
        }

        if ($auditedLocation === '' && !empty($asset['location'])) {
            $auditedLocation = substr(trim((string) $asset['location']), 0, 150);
        }

        /*
         * Existing session implementation refreshed the stored
         * Asset snapshot when an Audit was edited.
         */
        $updateAudit = $pdo->prepare(
            "UPDATE audits
             SET
                asset_name_snap = :asset_name_snap,
                category_snap = :category_snap,
                custodian_snap = :custodian_snap,
                audited_location = :audited_location,
                tag_verified = :tag_verified,
                physical_condition = :physical_condition,
                custodian_verified = :custodian_verified,
                specific_findings = :specific_findings,
                auditor = :auditor,
                audit_date = :audit_date,
                result = :result,
                remarks = :remarks,
                status = :status,
                updated_at = now()
             WHERE id = :id"
        );

        $updateAudit->execute([
            'asset_name_snap' => $asset['asset_name'],
            'category_snap' => $asset['category'],
            'custodian_snap' => $asset['custodian'],
            'audited_location' => $auditedLocation === '' ? null : $auditedLocation,
            'tag_verified' => $tagVerified,
            'physical_condition' => $physicalCondition,
            'custodian_verified' => $custodianVerified,
            'specific_findings' => $specificFindings === '' ? null : $specificFindings,
            'auditor' => $auditor,
            'audit_date' => $auditDate,
            'result' => $result,
            'remarks' => $remarks,
            'status' => $status,
            'id' => $id,
        ]);

        $activeMaintenanceStmt = $pdo->prepare(
            "SELECT 1
             FROM maintenance
             WHERE asset_id = :asset_id
               AND archived_at IS NULL
               AND status <> 'Completed'
             LIMIT 1"
        );

        $activeMaintenanceStmt->execute([
            'asset_id' => $existing['asset_id']
        ]);

        $hasActiveMaintenance =
            (bool) $activeMaintenanceStmt->fetch();

        $newAssetStatus = null;

        if (
            $hasActiveMaintenance &&
            in_array(
                $result,
                ['Verified', 'For Investigation'],
                true
            )
        ) {
            $newAssetStatus = null;

        } else {
            switch ($result) {

                case 'Missing':
                    $newAssetStatus = 'Lost';
                    break;

                case 'Damaged':
                    $newAssetStatus = 'Under Maintenance';
                    break;

                case 'Verified':
                    $newAssetStatus =
                        !empty($asset['custodian'])
                            ? 'Assigned'
                            : 'Available';
                    break;

                case 'For Investigation':
                default:
                    $newAssetStatus = null;
                    break;
            }
        }

        if ($newAssetStatus !== null) {
            $updateAsset = $pdo->prepare(
                "UPDATE assets
                 SET
                    status = :status,
                    updated_at = now()
                 WHERE id = :id"
            );

            $updateAsset->execute([
                'status' => $newAssetStatus,
                'id' => $existing['asset_id']
            ]);
        }

        $auditChanged =
            (string) ($existing['audited_location'] ?? '') !== $auditedLocation ||
            (string) ($existing['tag_verified'] ?? '') !== $tagVerified ||
            (string) ($existing['physical_condition'] ?? '') !== $physicalCondition ||
            (string) ($existing['custodian_verified'] ?? '') !== $custodianVerified ||
            (string) ($existing['specific_findings'] ?? '') !== $specificFindings ||
            $existing['auditor'] !== $auditor ||
            $existing['audit_date'] !== $auditDate ||
            $existing['result'] !== $result ||
            (string) ($existing['remarks'] ?? '') !== $remarks ||
            $existing['status'] !== $status;

        $todayDate = currentPropertyEventDate();
        $effectiveEventDate = $auditDate > $todayDate ? $todayDate : $auditDate;

        if ($auditChanged) {
            $statusChanged =
                $existing['status'] !== $status;

            $resultChanged =
                $existing['result'] !== $result;

            if ($statusChanged) {
                $auditEventType = match ($status) {
                    'Ongoing' => 'Started',
                    'Completed' => 'Completed',
                    default => 'Scheduled',
                };
            } elseif ($resultChanged) {
                $auditEventType = 'Result Changed';
            } else {
                $auditEventType = 'Updated';
            }

            $eventDescription = trim(
                implode(
                    ' | ',
                    array_filter([
                        $auditedLocation !== '' ? "Location: {$auditedLocation}" : '',
                        "Tag: {$tagVerified}",
                        "Condition: {$physicalCondition}",
                        $specificFindings,
                        $remarks,
                    ])
                )
            );

            recordPropertyEvent($pdo, [
                'module' => 'Audit',
                'event_type' => $auditEventType,
                'business_id' => $existing['audit_id'],
                'related_business_id' => $asset['asset_id'],
                'record_name_snap' => $asset['asset_name'],
                'category_snap' => $asset['category'],
                'event_date' => $effectiveEventDate,
                'from_status' => $existing['status'],
                'to_status' => $status,
                'outcome' => $result,
                'performed_by' => currentPropertyEventActor(),
                'description' => $eventDescription,
            ]);
        }

        if ($newAssetStatus !== null) {
            recordAssetStatusChangeEvent(
                $pdo,
                $asset,
                $newAssetStatus,
                $effectiveEventDate,
                $existing['audit_id'],
                'Asset status synchronized from Audit update: ' . $result . '.'
            );
        }

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        header("Location: index.php?error=save_failed");
        exit;
    }

    header("Location: index.php");
    exit;
}

/*
 * GET before HTML output.
 */
$stmt = $pdo->prepare(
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
     WHERE au.id = :id
       AND au.archived_at IS NULL"
);

$stmt->execute([
    'id' => $id
]);

$audit = $stmt->fetch();

if (!$audit) {
    header("Location: index.php?error=archived");
    exit;
}

include "../../includes/header.php";

?>

<div class="layout">

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-pen-to-square"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-magnifying-glass-location"></i> Physical Verification Record
            </span>
            <h2>Edit Audit &bull; <?= htmlspecialchars($audit['audit_id']) ?></h2>
            <p>Update physical verification criteria, room inspection notes, and official audit findings.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to Property Audits</span>
        </a>
    </div>
</section>

<div class="pcms-fallback-card">
<?php include "audit_form.php"; ?>
</div>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/audit.js?v=<?= filemtime(__DIR__ . '/../../assets/js/audit.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
