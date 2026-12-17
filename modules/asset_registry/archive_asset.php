<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

requireValidAccessCsrfPost();
$assetId = propertyCoreBusinessId($_POST['asset_id'] ?? null, 'AST');

if ($assetId === null) {
    header('Location: index.php?error=not_found');
    exit;
}

$archiveReason = trim((string) ($_POST['archive_reason'] ?? ''));

try {
    getPropertyCoreServiceClient()->archiveAsset(
        $assetId,
        ['archive_reason' => $archiveReason],
        currentPropertyCoreActor()
    );
} catch (Throwable $error) {
    header('Location: index.php?error=' . rawurlencode(assetGatewayErrorKey($error)));
    exit;
}

header('Location: index.php?status_msg=archived');
exit;
