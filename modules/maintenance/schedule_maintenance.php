<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/database.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . "/save_maintenance.php";
    exit;
}

try {
    $pdo = getDbConnection();
    $maintenanceIdForForm = nextBusinessId($pdo, 'maintenance', 'MNT');

    if (!isset($_SESSION['pending_maintenance_ids'])) {
        $_SESSION['pending_maintenance_ids'] = [];
    }
    $_SESSION['pending_maintenance_ids'][$maintenanceIdForForm] = true;
} catch (Throwable $e) {
    header("Location: index.php?error=save_failed");
    exit;
}

include "../../includes/header.php";

?>

<div class="layout">

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

<h1>Schedule Maintenance</h1>

<hr>

<?php include "maintenance_form.php"; ?>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/maintenance.js?v=<?= filemtime(__DIR__ . '/../../assets/js/maintenance.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
