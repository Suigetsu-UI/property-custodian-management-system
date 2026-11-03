<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$assetId = propertyCoreBusinessId($_GET['asset_id'] ?? null, 'AST');
if ($assetId === null) {
    header('Location: index.php?error=not_found');
    exit;
}

try {
    $asset = getPropertyCoreServiceClient()->findAsset($assetId);
} catch (Throwable $error) {
    header('Location: index.php?error=' . rawurlencode(assetGatewayErrorKey($error)));
    exit;
}

$status = (string) ($asset['status'] ?? '');
if ($status === 'Sold') {
    header('Location: index.php?error=sold');
    exit;
}
if ($status === 'Under Maintenance') {
    header('Location: index.php?error=maintenance');
    exit;
}
if ($status === 'Lost') {
    header('Location: index.php?error=lost');
    exit;
}
if ($status !== 'Available') {
    header('Location: index.php?error=state_changed');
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
                    <i class="fas fa-user-plus"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-shield-halved"></i> Property Custody Transfer
                    </span>
                    <h2>Assign Custodian &bull; <?= htmlspecialchars($assetId) ?></h2>
                    <p>Issue registered school property to an accountable staff custodian.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions">
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    <span>Back to Asset Registry</span>
                </a>
            </div>
        </section>

        <div class="pcms-fallback-card">
            <div class="pcms-preset-bar" style="margin-bottom:14px;">
                <span class="pcms-preset-label">⚡ 1-Click Custodian:</span>
                <button type="button" class="pcms-preset-chip" data-staff-preset="yuna" data-emp-id="EMP-2024-001" data-staff-name="Ms. Yuna Reyes" data-dept="ICT Office">Ms. Yuna Reyes - ICT</button>
                <button type="button" class="pcms-preset-chip" data-staff-preset="marco" data-emp-id="EMP-2024-002" data-staff-name="Mr. Marco Santos" data-dept="ICT Office">Mr. Marco Santos - Science Lab</button>
                <button type="button" class="pcms-preset-chip" data-staff-preset="clara" data-emp-id="EMP-2024-003" data-staff-name="Ms. Clara Mendoza" data-dept="Registrar">Ms. Clara Mendoza - Registrar</button>
                <button type="button" class="pcms-preset-chip" data-staff-preset="david" data-emp-id="EMP-2024-004" data-staff-name="Mr. David Villanueva" data-dept="Library">Mr. David Villanueva - Library</button>
                <button type="button" class="pcms-preset-chip" data-staff-preset="elena" data-emp-id="EMP-2024-005" data-staff-name="Ms. Elena Cruz" data-dept="Accounting">Ms. Elena Cruz - Accounting</button>
            </div>
            <form method="POST" action="save_assignment.php" class="pcms-form-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>">
                <div class="form-row"><label>Asset ID</label><input type="text" value="<?= htmlspecialchars($assetId) ?>" readonly></div>
                <div class="form-row"><label>Asset Name</label><input type="text" value="<?= htmlspecialchars($asset['asset_name'] ?? '') ?>" readonly></div>
                <div class="form-row"><label>Employee ID</label><input type="text" name="employee_id" required></div>
                <div class="form-row"><label>Custodian Name</label><input type="text" name="custodian" required></div>
                <div class="form-row"><label>Department</label><select name="department" required><option>ICT Office</option><option>Registrar</option><option>Accounting</option><option>Library</option><option>Guidance Office</option></select></div>
                <div class="form-row"><label>Date Assigned</label><input type="date" name="date_assigned" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required></div>
                <div class="pcms-fallback-actions pcms-form-span-2">
                    <button class="btn btn-success" type="submit">
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Assign Asset</span>
                    </button>
                    <a href="index.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
