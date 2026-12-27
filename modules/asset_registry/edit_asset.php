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

if (($asset['archived_at'] ?? null) !== null) {
    header('Location: index.php?error=archived');
    exit;
}

if (($asset['status'] ?? '') === 'Sold') {
    header('Location: index.php?error=sold');
    exit;
}

$categories = ['Computer', 'Furniture', 'Laboratory Equipment', 'Office Equipment', 'Electronics'];
if (!in_array($asset['category'] ?? '', $categories, true)) {
    $categories[] = (string) ($asset['category'] ?? '');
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
                        <i class="fas fa-shield-halved"></i> Property Core Record
                    </span>
                    <h2>Edit Asset &bull; <?= htmlspecialchars($assetId) ?></h2>
                    <p>Update registered property specifications, brand/model, or location details.</p>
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
            <form method="POST" action="update_asset.php" class="pcms-form-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>">
                <div class="form-row"><label>Asset ID</label><input type="text" value="<?= htmlspecialchars($assetId) ?>" readonly></div>
                <div class="form-row"><label>Asset Name</label><input type="text" name="asset_name" value="<?= htmlspecialchars($asset['asset_name'] ?? '') ?>" required></div>
                <div class="form-row"><label>Category</label><select name="category" required><?php foreach ($categories as $category): ?><option value="<?= htmlspecialchars($category) ?>" <?= ($asset['category'] ?? '') === $category ? 'selected' : '' ?>><?= htmlspecialchars($category) ?></option><?php endforeach; ?></select></div>
                <?php foreach (['brand' => 'Brand', 'model' => 'Model', 'serial_number' => 'Serial Number', 'supplier' => 'Supplier', 'location' => 'Location'] as $field => $label): ?>
                <div class="form-row"><label><?= htmlspecialchars($label) ?></label><input type="text" name="<?= htmlspecialchars($field) ?>" value="<?= htmlspecialchars($asset[$field] ?? '') ?>"></div>
                <?php endforeach; ?>
                <div class="form-row pcms-form-span-2"><label>Item Specifications</label><textarea name="specifications" rows="3"><?= htmlspecialchars($asset['specifications'] ?? '') ?></textarea></div>
                <div class="form-row pcms-form-span-2"><label>Remarks</label><textarea name="remarks" rows="2"><?= htmlspecialchars($asset['remarks'] ?? '') ?></textarea></div>
                <div class="pcms-fallback-actions pcms-form-span-2">
                    <button class="btn btn-primary" type="submit">Update Asset</button>
                    <a href="index.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
