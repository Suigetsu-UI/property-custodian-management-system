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

<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-calendar-plus"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-calendar-check"></i> Upkeep &amp; Service
            </span>
            <h2>Schedule Maintenance</h2>
            <p>Schedule recurring preventive maintenance cycles, technician assignment, and checklists.</p>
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
