<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/procurement_gateway.php';

$id = trim((string) ($_GET['id'] ?? ''));
$procurement = null;

if (preg_match('/^PRC-\d{6}$/', $id) === 1) {
    try {
        $procurement = getProcurementServiceClient()->find($id);
    } catch (ProcurementServiceUnavailableException $error) {
        header('Location: index.php?error=service_unavailable');
        exit;
    } catch (ProcurementServiceException $error) {
        if (procurementGatewayErrorKey($error) === 'archived') {
            header('Location: index.php?error=archived');
            exit;
        }
        $procurement = null;
    }
}

if (!$procurement) {
    header('Location: index.php');
    exit;
}

if (($procurement['archived_at'] ?? null) !== null) {
    header('Location: index.php?error=archived');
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
            <i class="fas fa-pen-to-square"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-file-signature"></i> Acquisitions Workflow
            </span>
            <h2>Edit Procurement &bull; <?= htmlspecialchars($id) ?></h2>
            <p>Update purchase request items, supplier details, or workflow approval state.</p>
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
