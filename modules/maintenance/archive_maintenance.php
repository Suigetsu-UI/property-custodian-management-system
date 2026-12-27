<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";
require_once __DIR__ . "/../../includes/event_functions.php";

requireValidAccessCsrfPost();

$id = filter_var(
    $_POST['id'] ?? null,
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

$archiveReason = trim((string) ($_POST['archive_reason'] ?? ''));
if (function_exists('mb_strlen') ? mb_strlen($archiveReason, 'UTF-8') > 500 : strlen($archiveReason) > 500) {
    header("Location: index.php?error=save_failed");
    exit;
}
$archiveReason = $archiveReason === '' ? null : $archiveReason;

$pdo = null;

try {
    $pdo = getDbConnection();
    $pdo->beginTransaction();

    $maintenanceStmt = $pdo->prepare(
        "SELECT
            id,
            asset_id,
            maintenance_id,
            asset_name_snap,
            category_snap,
            maintenance_type,
            status,
            archived_at
         FROM maintenance
         WHERE id = :id
         FOR UPDATE"
    );
    $maintenanceStmt->execute(['id' => $id]);
    $maintenance = $maintenanceStmt->fetch();

    if (!$maintenance) {
        $pdo->rollBack();
        header("Location: index.php?error=not_found");
        exit;
    }

    if (($maintenance['archived_at'] ?? null) !== null) {
        $pdo->rollBack();
        header("Location: index.php?error=already_archived");
        exit;
    }

    if (in_array($maintenance['status'] ?? '', ['In Progress', 'Completed'], true)) {
        $pdo->rollBack();
        header("Location: index.php?error=delete_forbidden");
        exit;
    }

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
    $assetStmt->execute(['id' => $maintenance['asset_id']]);
    $asset = $assetStmt->fetch();

    if (!$asset) {
        throw new RuntimeException('MAINTENANCE_ASSET_MISSING');
    }

    if (($asset['status'] ?? '') === 'Sold') {
        $pdo->rollBack();
        header("Location: index.php?error=asset_sold");
        exit;
    }

    $archiveStmt = $pdo->prepare(
        "UPDATE maintenance
         SET
            archived_at = now(),
            archived_by = :archived_by,
            archive_reason = :archive_reason,
            updated_at = now()
         WHERE id = :id"
    );
    $archiveStmt->execute([
        'archived_by' => currentPropertyEventActor() ?? 'SYSTEM',
        'archive_reason' => $archiveReason,
        'id' => $id,
    ]);

    if (($asset['archived_at'] ?? null) === null) {
        $activeStmt = $pdo->prepare(
            "SELECT 1
             FROM maintenance
             WHERE asset_id = :asset_id
               AND archived_at IS NULL
               AND status <> 'Completed'
             LIMIT 1"
        );
        $activeStmt->execute(['asset_id' => $maintenance['asset_id']]);
        $hasActiveMaintenance = (bool) $activeStmt->fetch();

        if ($hasActiveMaintenance) {
            $newAssetStatus = 'Under Maintenance';
        } else {
            $latestAuditStmt = $pdo->prepare(
                "SELECT result
                 FROM audits
                 WHERE asset_id = :asset_id
                   AND archived_at IS NULL
                   AND status = 'Completed'
                 ORDER BY audit_date DESC NULLS LAST, id DESC
                 LIMIT 1"
            );
            $latestAuditStmt->execute(['asset_id' => $maintenance['asset_id']]);
            $latestAudit = $latestAuditStmt->fetch();
            $latestAuditResult = $latestAudit['result'] ?? null;

            if ($latestAuditResult === 'Missing') {
                $newAssetStatus = 'Lost';
            } elseif ($latestAuditResult === 'Damaged') {
                $newAssetStatus = 'Under Maintenance';
            } else {
                $newAssetStatus = !empty($asset['custodian']) ? 'Assigned' : 'Available';
            }
        }

        $updateAsset = $pdo->prepare(
            "UPDATE assets
             SET status = :status, updated_at = now()
             WHERE id = :id"
        );
        $updateAsset->execute([
            'status' => $newAssetStatus,
            'id' => $maintenance['asset_id'],
        ]);

        recordAssetStatusChangeEvent(
            $pdo,
            $asset,
            $newAssetStatus,
            currentPropertyEventDate(),
            $maintenance['maintenance_id'],
            'Asset status recalculated after Maintenance archive.'
        );
    }

    recordPropertyEvent($pdo, [
        'module' => 'Maintenance',
        'event_type' => 'Archived',
        'business_id' => $maintenance['maintenance_id'],
        'related_business_id' => $asset['asset_id'],
        'record_name_snap' => $maintenance['asset_name_snap'],
        'category_snap' => $maintenance['category_snap'],
        'event_date' => currentPropertyEventDate(),
        'from_status' => $maintenance['status'],
        'outcome' => $maintenance['maintenance_type'],
        'performed_by' => currentPropertyEventActor(),
        'description' => $archiveReason ?? 'Maintenance schedule archived.',
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: index.php?error=save_failed");
    exit;
}

header("Location: index.php?status_msg=archived");
exit;
