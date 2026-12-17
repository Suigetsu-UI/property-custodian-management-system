<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/procurement_gateway.php';

requireValidAccessCsrfPost();

$businessId = trim((string) ($_POST['procurement_id'] ?? ''));

if (preg_match('/^PRC-\d{6}$/', $businessId) !== 1) {
    header('Location: index.php?error=invalid_id');
    exit;
}

$archiveReason = trim((string) ($_POST['archive_reason'] ?? ''));

try {
    getProcurementServiceClient()->archive(
        $businessId,
        ['archive_reason' => $archiveReason],
        currentProcurementActor()
    );
} catch (Throwable $error) {
    header(
        'Location: index.php?error=' .
        rawurlencode(procurementGatewayErrorKey($error))
    );
    exit;
}

header('Location: index.php?status_msg=archived');
exit;
