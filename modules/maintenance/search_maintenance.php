<?php

require_once "../../auth/check_auth.php";

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$maintenanceType = trim($_GET['maintenance_type'] ?? '');
$frequency = trim($_GET['frequency'] ?? '');
$view = trim($_GET['view'] ?? '') === 'archived' ? 'archived' : '';

$query = http_build_query(
    array_filter(
        [
            'view' => $view,
            'search' => $search,
            'status' => $status,
            'maintenance_type' => $maintenanceType,
            'frequency' => $frequency,
        ],
        static function ($value) {
            return $value !== '';
        }
    )
);

header(
    "Location: index.php" .
    ($query !== '' ? '?' . $query : '')
);

exit;
