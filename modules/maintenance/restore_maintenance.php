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
    $maintenanceStmt->execute(['id' => $id]);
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
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=asset");
        exit;
    }

    if (($asset['archived_at'] ?? null) !== null) {
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=asset_archived");
        exit;
    }

    if (($asset['status'] ?? '') === 'Sold') {
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=asset_sold");
        exit;
    }

    $restoreStmt = $pdo->prepare(
        "UPDATE maintenance
         SET
            archived_at = NULL,
            archived_by = NULL,
            archive_reason = NULL,
            updated_at = now()
         WHERE id = :id"
    );
    $restoreStmt->execute(['id' => $id]);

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

    $newAssetStatus = $hasActiveMaintenance
        ? 'Under Maintenance'
        : (!empty($asset['custodian']) ? 'Assigned' : 'Available');

    $updateAsset = $pdo->prepare(
        "UPDATE assets
         SET status = :status, updated_at = now()
         WHERE id = :id"
    );
    $updateAsset->execute([
        'status' => $newAssetStatus,
        'id' => $maintenance['asset_id'],
    ]);

    recordPropertyEvent($pdo, [
        'module' => 'Maintenance',
        'event_type' => 'Restored',
        'business_id' => $maintenance['maintenance_id'],
        'related_business_id' => $asset['asset_id'],
        'record_name_snap' => $maintenance['asset_name_snap'],
        'category_snap' => $maintenance['category_snap'],
        'event_date' => currentPropertyEventDate(),
        'to_status' => $maintenance['status'],
        'outcome' => $maintenance['maintenance_type'],
        'performed_by' => currentPropertyEventActor(),
        'description' => 'Maintenance schedule restored from archive.',
    ]);

    recordAssetStatusChangeEvent(
        $pdo,
        $asset,
        $newAssetStatus,
        currentPropertyEventDate(),
        $maintenance['maintenance_id'],
        'Asset status recalculated after Maintenance restore.'
    );

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: index.php?view=archived&error=save_failed");
    exit;
}

header("Location: index.php?view=archived&status_msg=restored");
exit;
