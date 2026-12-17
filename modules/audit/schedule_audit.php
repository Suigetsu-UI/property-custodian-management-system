<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";
require_once __DIR__ . "/../../includes/asset_functions.php";
require_once __DIR__ . "/../../includes/event_functions.php";

$pdo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireValidAccessCsrfPost();

    $auditBusinessId =
        trim($_POST['audit_id'] ?? '');

    $validId =
        preg_match(
            '/^AUD-\d{6}$/',
            $auditBusinessId
        ) === 1;

    $issuedToSession =
        isset(
            $_SESSION['pending_audit_ids'][$auditBusinessId]
        );

    if (!$validId || !$issuedToSession) {
        header("Location: index.php?error=invalid_id");
        exit;
    }

    $assetId = filter_var(
        $_POST['asset_id'] ?? null,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

    if ($assetId === false) {
        header("Location: index.php?error=asset");
        exit;
    }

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

    $createdAuditId = null;

    try {
        $pdo = getDbConnection();

        $pdo->beginTransaction();

        /*
         * Asset Registry is the current authoritative Asset record.
         */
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
            'id' => $assetId
        ]);

        $asset = $assetStmt->fetch();

        if (!$asset) {
            $pdo->rollBack();

            header("Location: index.php?error=asset");
            exit;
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
         * Preserve current Asset values as the historical Audit snapshot.
         */
        $insert = $pdo->prepare(
            "INSERT INTO audits (
                audit_id,
                asset_id,
                asset_name_snap,
                category_snap,
                custodian_snap,
                audited_location,
                tag_verified,
                physical_condition,
                custodian_verified,
                specific_findings,
                auditor,
                audit_date,
                result,
                remarks,
                status
             )
             VALUES (
                :audit_id,
                :asset_id,
                :asset_name_snap,
                :category_snap,
                :custodian_snap,
                :audited_location,
                :tag_verified,
                :physical_condition,
                :custodian_verified,
                :specific_findings,
                :auditor,
                :audit_date,
                :result,
                :remarks,
                :status
             )"
        );

        $insert->execute([
            'audit_id' => $auditBusinessId,
            'asset_id' => $asset['id'],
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
        ]);

        /*
         * Existing business behavior:
         *
         * Missing  -> Lost
         * Damaged  -> Under Maintenance
         * Verified -> Assigned/Available unless Maintenance owns status
         * For Investigation -> keep current status
         */
        $activeMaintenanceStmt = $pdo->prepare(
            "SELECT 1
             FROM maintenance
             WHERE asset_id = :asset_id
               AND archived_at IS NULL
               AND status <> 'Completed'
             LIMIT 1"
        );

        $activeMaintenanceStmt->execute([
            'asset_id' => $asset['id']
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
            /*
             * Maintenance owns Under Maintenance.
             * Do not override it with a normal Audit result.
             */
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
                'id' => $asset['id']
            ]);
        }

        $auditEventType = match ($status) {
            'Ongoing' => 'Started',
            'Completed' => 'Completed',
            default => 'Scheduled',
        };

        $todayDate = currentPropertyEventDate();
        $effectiveEventDate = $auditDate > $todayDate ? $todayDate : $auditDate;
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
            'business_id' => $auditBusinessId,
            'related_business_id' => $asset['asset_id'],
            'record_name_snap' => $asset['asset_name'],
            'category_snap' => $asset['category'],
            'event_date' => $effectiveEventDate,
            'to_status' => $status,
            'outcome' => $result,
            'performed_by' => currentPropertyEventActor(),
            'description' => $eventDescription,
        ]);

        if ($newAssetStatus !== null) {
            recordAssetStatusChangeEvent(
                $pdo,
                $asset,
                $newAssetStatus,
                $effectiveEventDate,
                $auditBusinessId,
                'Asset status synchronized from Audit result: ' . $result . '.'
            );
        }

        $createdAuditId =
            $auditBusinessId;

        $pdo->commit();

        unset(
            $_SESSION['pending_audit_ids'][$createdAuditId]
        );

        if (
            isset($_SESSION['pending_audit_ids']) &&
            empty($_SESSION['pending_audit_ids'])
        ) {
            unset($_SESSION['pending_audit_ids']);
        }

    } catch (Throwable $e) {

        if (
            $pdo instanceof PDO &&
            $pdo->inTransaction()
        ) {
            $pdo->rollBack();
        }

        header("Location: index.php?error=save_failed");
        exit;
    }

    header("Location: index.php");
    exit;
}

/*
 * Standalone GET Add route.
 *
 * The modal obtains its ID from next_audit_id.php instead.
 */
try {
    $pdo = getDbConnection();

    $auditIdForForm =
        nextBusinessId(
            $pdo,
            'audit',
            'AUD'
        );

    if (!isset($_SESSION['pending_audit_ids'])) {
        $_SESSION['pending_audit_ids'] = [];
    }

    $_SESSION['pending_audit_ids'][$auditIdForForm] = true;

} catch (Throwable $e) {
    header("Location: index.php?error=save_failed");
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
            <i class="fas fa-clipboard-check"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-magnifying-glass-location"></i> Physical Verification
            </span>
            <h2>Schedule Property Audit</h2>
            <p>Schedule an on-site physical inspection to verify barcode tags, location, and asset custody.</p>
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
