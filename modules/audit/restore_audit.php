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

    $auditStmt = $pdo->prepare(
        "SELECT
            id,
            asset_id,
            audit_id,
            asset_name_snap,
            category_snap,
            result,
            status,
            archived_at
         FROM audits
         WHERE id = :id
         FOR UPDATE"
    );
    $auditStmt->execute(['id' => $id]);
    $audit = $auditStmt->fetch();

    if (!$audit) {
        $pdo->rollBack();
        header("Location: index.php?view=archived&error=not_found");
        exit;
    }

    if (($audit['archived_at'] ?? null) === null) {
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
    $assetStmt->execute(['id' => $audit['asset_id']]);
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
        "UPDATE audits
         SET
            archived_at = NULL,
            archived_by = NULL,
            archive_reason = NULL,
            updated_at = now()
         WHERE id = :id"
    );
    $restoreStmt->execute(['id' => $id]);

    $activeMaintenanceStmt = $pdo->prepare(
        "SELECT 1
         FROM maintenance
         WHERE asset_id = :asset_id
           AND archived_at IS NULL
           AND status <> 'Completed'
         LIMIT 1"
    );
    $activeMaintenanceStmt->execute(['asset_id' => $audit['asset_id']]);
    $hasActiveMaintenance = (bool) $activeMaintenanceStmt->fetch();

    $newAssetStatus = null;

    if (!$hasActiveMaintenance) {
        $remainingStmt = $pdo->prepare(
            "SELECT result
             FROM audits
             WHERE asset_id = :asset_id
               AND archived_at IS NULL
               AND status = 'Completed'
             ORDER BY audit_date DESC NULLS LAST, id DESC
             LIMIT 1"
        );
        $remainingStmt->execute(['asset_id' => $audit['asset_id']]);
        $remaining = $remainingStmt->fetch();
        $remainingResult = $remaining['result'] ?? null;

        if ($remainingResult === 'Missing') {
            $newAssetStatus = 'Lost';
        } elseif ($remainingResult === 'Damaged') {
            $newAssetStatus = 'Under Maintenance';
        } else {
            $newAssetStatus = !empty($asset['custodian']) ? 'Assigned' : 'Available';
        }

        $updateAsset = $pdo->prepare(
            "UPDATE assets
             SET status = :status, updated_at = now()
             WHERE id = :id"
        );
        $updateAsset->execute([
            'status' => $newAssetStatus,
            'id' => $audit['asset_id'],
        ]);
    }

    recordPropertyEvent($pdo, [
        'module' => 'Audit',
        'event_type' => 'Restored',
        'business_id' => $audit['audit_id'],
        'related_business_id' => $asset['asset_id'],
        'record_name_snap' => $audit['asset_name_snap'],
        'category_snap' => $audit['category_snap'],
        'event_date' => currentPropertyEventDate(),
        'to_status' => $audit['status'],
        'outcome' => $audit['result'],
        'performed_by' => currentPropertyEventActor(),
        'description' => 'Audit record restored from archive.',
    ]);

    if ($newAssetStatus !== null) {
        recordAssetStatusChangeEvent(
            $pdo,
            $asset,
            $newAssetStatus,
            currentPropertyEventDate(),
            $audit['audit_id'],
            'Asset status recalculated after Audit restore.'
        );
    }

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
