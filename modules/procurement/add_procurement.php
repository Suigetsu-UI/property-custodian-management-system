<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/procurement_gateway.php';

try {
    $newProcurementId = getProcurementServiceClient()->nextBusinessId(
        currentProcurementActor()
    );
    $_SESSION['pending_procurement_ids'] ??= [];
    $_SESSION['pending_procurement_ids'][$newProcurementId] = true;
} catch (Throwable $error) {
    header('Location: index.php?error=service_unavailable');
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="layout">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-cart-plus"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-file-signature"></i> Acquisitions Workflow
            </span>
            <h2>New Procurement Request</h2>
            <p>Create a school purchase request for administrative review and supplier delivery.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to Procurement</span>
        </a>
    </div>
</section>

<div class="pcms-fallback-card">
<?php include __DIR__ . '/procurement_form.php'; ?>
</div>
</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
