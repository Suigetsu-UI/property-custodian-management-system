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

    $maintenanceType =
        trim($_POST['maintenance_type'] ?? '');

    $frequency =
        trim($_POST['frequency'] ?? '');

    $scheduledDate =
        trim($_POST['scheduled_date'] ?? '');

    $nextDueDate =
        trim($_POST['next_due_date'] ?? '');

    $assignedTechnician =
        substr(trim($_POST['assigned_technician'] ?? ''), 0, 150);

    $maintenanceChecklist =
        substr(trim($_POST['maintenance_checklist'] ?? ''), 0, 2000);

    $status =
        trim($_POST['status'] ?? '');

    $allowedTypes = [
        'Preventive',
        'Corrective',
    ];

    $allowedFrequencies = [
        'One-Time',
        'Monthly',
        'Quarterly',
        'Semi-Annual',
        'Annual',
    ];

    $allowedStatuses = [
        'Scheduled',
        'In Progress',
        'Completed',
    ];

    if ($frequency === '' || !in_array($frequency, $allowedFrequencies, true)) {
        $frequency = $maintenanceType === 'Preventive' ? 'Quarterly' : 'One-Time';
    }

    if (
        !in_array($maintenanceType, $allowedTypes, true) ||
        !in_array($status, $allowedStatuses, true) ||
        $scheduledDate === ''
    ) {
        header("Location: index.php?error=save_failed");
        exit;
    }

    if ($nextDueDate === '' && $maintenanceType === 'Preventive' && $frequency !== 'One-Time') {
        $baseDate = DateTimeImmutable::createFromFormat('!Y-m-d', $scheduledDate);
        if ($baseDate instanceof DateTimeImmutable) {
            $nextDueDate = match ($frequency) {
                'Monthly' => $baseDate->modify('+1 month')->format('Y-m-d'),
                'Quarterly' => $baseDate->modify('+3 months')->format('Y-m-d'),
                'Semi-Annual' => $baseDate->modify('+6 months')->format('Y-m-d'),
                'Annual' => $baseDate->modify('+1 year')->format('Y-m-d'),
                default => '',
            };
        }
    }

    try {
        $pdo->beginTransaction();

        /*
         * Lock the Maintenance record.
         * Its linked Asset is immutable during this edit.
         */
        $maintenanceStmt = $pdo->prepare(
            "SELECT
                id,
                asset_id,
                maintenance_id,
                maintenance_type,
                frequency,
                scheduled_date,
                next_due_date,
                assigned_technician,
                maintenance_checklist,
                status,
                archived_at
             FROM maintenance
             WHERE id = :id
             FOR UPDATE"
        );

        $maintenanceStmt->execute([
            'id' => $id
        ]);

        $existing = $maintenanceStmt->fetch();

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

        /*
         * Lock and read the current Asset so snapshot fields and final
         * status are calculated from persistent current state.
         */
        $assetStmt = $pdo->prepare(
            "SELECT
                id,
                asset_id,
                asset_name,
                category,
                custodian,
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
                'MAINTENANCE_ASSET_MISSING'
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

        $updateMaintenance = $pdo->prepare(
            "UPDATE maintenance
             SET
                asset_name_snap = :asset_name_snap,
                category_snap = :category_snap,
                custodian_snap = :custodian_snap,
                maintenance_type = :maintenance_type,
                frequency = :frequency,
                scheduled_date = :scheduled_date,
                next_due_date = :next_due_date,
                assigned_technician = :assigned_technician,
                maintenance_checklist = :maintenance_checklist,
                status = :status,
                updated_at = now()
             WHERE id = :id"
        );

        $updateMaintenance->execute([
            'asset_name_snap' => $asset['asset_name'],
            'category_snap' => $asset['category'],
            'custodian_snap' => $asset['custodian'],
            'maintenance_type' => $maintenanceType,
            'frequency' => $frequency,
            'scheduled_date' => $scheduledDate,
            'next_due_date' => $nextDueDate === '' ? null : $nextDueDate,
            'assigned_technician' => $assignedTechnician === '' ? null : $assignedTechnician,
            'maintenance_checklist' => $maintenanceChecklist === '' ? null : $maintenanceChecklist,
            'status' => $status,
            'id' => $id,
        ]);

        /*
         * Recalculate from ALL Maintenance records for this Asset.
         * One completed record must not restore the Asset if another
         * active Maintenance record still exists.
         */
        $activeStmt = $pdo->prepare(
            "SELECT 1
             FROM maintenance
             WHERE asset_id = :asset_id
               AND archived_at IS NULL
               AND status <> 'Completed'
             LIMIT 1"
        );

        $activeStmt->execute([
            'asset_id' => $existing['asset_id']
        ]);

        $hasActiveMaintenance =
            (bool) $activeStmt->fetch();

        $newAssetStatus =
            $hasActiveMaintenance
                ? 'Under Maintenance'
                : (
                    !empty($asset['custodian'])
                        ? 'Assigned'
                        : 'Available'
                );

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

        $maintenanceChanged =
            $existing['maintenance_type'] !== $maintenanceType ||
            (string) ($existing['frequency'] ?? '') !== $frequency ||
            $existing['scheduled_date'] !== $scheduledDate ||
            (string) ($existing['next_due_date'] ?? '') !== $nextDueDate ||
            (string) ($existing['assigned_technician'] ?? '') !== $assignedTechnician ||
            (string) ($existing['maintenance_checklist'] ?? '') !== $maintenanceChecklist ||
            $existing['status'] !== $status;

        if ($maintenanceChanged) {
            $statusChanged =
                $existing['status'] !== $status;

            $maintenanceEventType =
                $statusChanged
                    ? match ($status) {
                        'In Progress' => 'Started',
                        'Completed' => 'Completed',
                        default => 'Scheduled',
                    }
                    : 'Updated';

            $maintenanceEventDate = currentPropertyEventDate();

            recordPropertyEvent($pdo, [
                'module' => 'Maintenance',
                'event_type' => $maintenanceEventType,
                'business_id' => $existing['maintenance_id'],
                'related_business_id' => $asset['asset_id'],
                'record_name_snap' => $asset['asset_name'],
                'category_snap' => $asset['category'],
                'event_date' => $maintenanceEventDate,
                'from_status' => $existing['status'],
                'to_status' => $status,
                'outcome' => $maintenanceType,
                'performed_by' => currentPropertyEventActor(),
                'description' => "{$maintenanceType} ({$frequency}) scheduled for {$scheduledDate}",
            ]);
        }

        recordAssetStatusChangeEvent(
            $pdo,
            $asset,
            $newAssetStatus,
            currentPropertyEventDate(),
            $existing['maintenance_id'],
            'Asset status synchronized from Maintenance update.'
        );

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
 * GET — load the record before any HTML output.
 */
$stmt = $pdo->prepare(
    "SELECT
        m.*,
        a.asset_id AS asset_business_id,
        a.asset_name AS current_asset_name,
        a.category AS current_category,
        a.custodian AS current_custodian,
        a.status AS current_asset_status
     FROM maintenance m
     JOIN assets a
       ON a.id = m.asset_id
     WHERE m.id = :id
       AND m.archived_at IS NULL"
);

$stmt->execute([
    'id' => $id
]);

$maintenance = $stmt->fetch();

if (!$maintenance) {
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
                <i class="fas fa-calendar-check"></i> Upkeep &amp; Service
            </span>
            <h2>Edit Maintenance &bull; <?= htmlspecialchars($maintenance['maintenance_id']) ?></h2>
            <p>Update preventive maintenance cycles, technician notes, or service resolution.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to Maintenance</span>
        </a>
    </div>
</section>

<div class="pcms-fallback-card">
<?php include "maintenance_form.php"; ?>
</div>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/maintenance.js?v=<?= filemtime(__DIR__ . '/../../assets/js/maintenance.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
