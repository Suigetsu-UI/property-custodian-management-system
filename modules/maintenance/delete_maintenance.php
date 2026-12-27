<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";
require_once __DIR__ . "/../../includes/event_functions.php";

requireAdministrator();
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
    header("Location: index.php?view=archived");
    exit;
}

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

    $maintenanceStmt->execute([
        'id' => $id
    ]);

    $maintenance = $maintenanceStmt->fetch();

    if (!$maintenance) {
        $pdo->rollBack();

        header("Location: index.php?view=archived&error=not_found");
        exit;
    }

    if (($maintenance['archived_at'] ?? null) === null) {
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=not_archived");
        exit;
    }

    if (in_array($maintenance['status'] ?? '', ['In Progress', 'Completed'], true)) {
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=delete_forbidden");
        exit;
    }

    /*
     * Lock the linked Asset while status is recalculated.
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
        'id' => $maintenance['asset_id']
    ]);

    $asset = $assetStmt->fetch();

    if (!$asset) {
        throw new RuntimeException(
            'MAINTENANCE_ASSET_MISSING'
        );
    }

    if (($asset['status'] ?? '') === 'Sold') {
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=asset_sold");
        exit;
    }

    $deleteStmt = $pdo->prepare(
        "DELETE FROM maintenance
         WHERE id = :id"
    );

    $deleteStmt->execute([
        'id' => $id
    ]);

    if (($asset['archived_at'] ?? null) === null) {
        /*
         * Determine whether another active record still owns the
         * Under Maintenance state.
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
            'asset_id' => $maintenance['asset_id']
        ]);

        $hasActiveMaintenance =
            (bool) $activeStmt->fetch();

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
            $latestAuditStmt->execute([
                'asset_id' => $maintenance['asset_id']
            ]);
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
             SET
                status = :status,
                updated_at = now()
             WHERE id = :id"
        );

        $updateAsset->execute([
            'status' => $newAssetStatus,
            'id' => $maintenance['asset_id']
        ]);

        recordAssetStatusChangeEvent(
            $pdo,
            $asset,
            $newAssetStatus,
            currentPropertyEventDate(),
            $maintenance['maintenance_id'],
            'Asset status recalculated after permanent Maintenance deletion.'
        );
    }

    recordPropertyEvent($pdo, [
        'module' => 'Maintenance',
        'event_type' => 'Permanently Deleted',
        'business_id' => $maintenance['maintenance_id'],
        'related_business_id' => $asset['asset_id'],
        'record_name_snap' => $maintenance['asset_name_snap'],
        'category_snap' => $maintenance['category_snap'],
        'event_date' => currentPropertyEventDate(),
        'from_status' => $maintenance['status'],
        'outcome' => $maintenance['maintenance_type'],
        'performed_by' => currentPropertyEventActor(),
        'description' => 'Archived maintenance record permanently deleted.',
    ]);

    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: index.php?view=archived&error=save_failed");
    exit;
}

header("Location: index.php?view=archived&status_msg=deleted");
exit;
