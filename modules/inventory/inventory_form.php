<?php

$isEdit = isset($inventory) && is_array($inventory);
$unitOptions = ['Unit', 'Set', 'Piece', 'Box', 'Pack'];
$currentUnit = trim((string) ($inventory['unit'] ?? 'Unit')) ?: 'Unit';
if (!in_array($currentUnit, $unitOptions, true)) {
    $unitOptions[] = $currentUnit;
}

?>

<?php require_once __DIR__ . "/../../auth/check_auth.php"; ?>

<form method="POST" action="save_inventory.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

<input type="hidden" name="mode" value="<?= $isEdit ? 'edit' : 'create' ?>">

<h2><?= $isEdit ? 'Edit Inventory' : 'Add Inventory' ?></h2>

<div class="pcms-form-grid">
<div class="form-row">
    <label>Inventory ID</label>
    <input
        type="text"
        id="inventoryID"
        name="inventory_id"
        value="<?= htmlspecialchars($inventory['inventory_id'] ?? '') ?>"
        readonly
    >
</div>

<div class="form-row">
    <label>Item / Asset Name</label>
    <input
        type="text"
        name="asset_name"
        value="<?= htmlspecialchars($inventory['asset_name'] ?? '') ?>"
        required
    >
</div>

<div class="form-row">
    <label>Category</label>
    <select name="category">
        <option <?= (($inventory['category'] ?? '') === 'Computer') ? 'selected' : '' ?>>Computer</option>
        <option <?= (($inventory['category'] ?? '') === 'ICT Equipment') ? 'selected' : '' ?>>ICT Equipment</option>
        <option <?= (($inventory['category'] ?? '') === 'Furniture') ? 'selected' : '' ?>>Furniture</option>
        <option <?= (($inventory['category'] ?? '') === 'Office Equipment') ? 'selected' : '' ?>>Office Equipment</option>
        <option <?= (($inventory['category'] ?? '') === 'Laboratory Equipment') ? 'selected' : '' ?>>Laboratory Equipment</option>
        <option <?= (($inventory['category'] ?? '') === 'Electronics') ? 'selected' : '' ?>>Electronics</option>
    </select>
</div>

<div class="form-row">
    <label>Condition</label>
    <select name="condition">
        <option <?= (($inventory['condition'] ?? '') === 'Good') ? 'selected' : '' ?>>Good</option>
        <option <?= (($inventory['condition'] ?? '') === 'Fair') ? 'selected' : '' ?>>Fair</option>
        <option <?= (($inventory['condition'] ?? '') === 'Needs Repair') ? 'selected' : '' ?>>Needs Repair</option>
        <option <?= (($inventory['condition'] ?? '') === 'Unserviceable') ? 'selected' : '' ?>>Unserviceable</option>
    </select>
</div>

<div class="form-row">
    <label>Brand Name</label>
    <input
        type="text"
        name="brand"
        placeholder="e.g. Dell, Epson, HP"
        value="<?= htmlspecialchars($inventory['brand'] ?? '') ?>"
    >
</div>

<div class="form-row">
    <label>Model</label>
    <input
        type="text"
        name="model"
        placeholder="e.g. Latitude 5440, EB-E01"
        value="<?= htmlspecialchars($inventory['model'] ?? '') ?>"
    >
</div>

<div class="form-row">
    <label>Quantity</label>
    <input
        type="number"
        name="quantity"
        min="<?= $isEdit ? '0' : '1' ?>"
        value="<?= htmlspecialchars((string) ($inventory['quantity'] ?? 1)) ?>"
        required
    >
</div>

<div class="form-row">
    <label>Unit of Measure</label>
    <select name="unit">
        <?php foreach ($unitOptions as $unitOption): ?>
        <option value="<?= htmlspecialchars($unitOption) ?>" <?= $currentUnit === $unitOption ? 'selected' : '' ?>>
            <?= htmlspecialchars($unitOption) ?>
        </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="form-row pcms-form-span-2">
    <label>Item Specifications</label>
    <textarea
        name="specifications"
        rows="3"
        placeholder="Technical details such as CPU/RAM/storage, dimensions, material, or voltage"
    ><?= htmlspecialchars($inventory['specifications'] ?? '') ?></textarea>
</div>
</div>

<button type="submit" class="btn btn-primary">
    <?= $isEdit ? 'Update Inventory' : 'Save Inventory' ?>
</button>

</form>
