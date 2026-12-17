<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

requireAdministrator();
requireValidAccessCsrfPost();
$assetId = propertyCoreBusinessId($_POST['asset_id'] ?? null, 'AST');

if ($assetId === null) {
    header('Location: index.php?view=archived&error=not_found');
    exit;
}

try {
    getPropertyCoreServiceClient()->deleteAsset(
        $assetId,
        currentPropertyCoreActor()
    );
} catch (Throwable $error) {
    header('Location: index.php?view=archived&error=' . rawurlencode(assetGatewayErrorKey($error)));
    exit;
}

header('Location: index.php?view=archived&status_msg=deleted');
exit;
