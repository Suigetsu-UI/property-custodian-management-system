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

<?php if (!$isEdit): ?>
<div class="pcms-preset-bar" style="margin-bottom:16px;">
    <span class="pcms-preset-label">⚡ 1-Click Equipment Templates:</span>
    <button type="button" class="pcms-preset-chip" data-inv-preset="laptop">💻 Laptop</button>
    <button type="button" class="pcms-preset-chip" data-inv-preset="projector">📽️ Projector</button>
    <button type="button" class="pcms-preset-chip" data-inv-preset="desktop">🖥️ Desktop Set</button>
    <button type="button" class="pcms-preset-chip" data-inv-preset="printer">🖨️ Laser Printer</button>
    <button type="button" class="pcms-preset-chip" data-inv-preset="desk">🪑 Faculty Desk</button>
    <button type="button" class="pcms-preset-chip" data-inv-preset="microscope">🔬 Microscope</button>
</div>
<?php endif; ?>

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
        list="inventoryBrandsList"
        placeholder="e.g. Dell, Epson, HP"
        value="<?= htmlspecialchars($inventory['brand'] ?? '') ?>"
    >
</div>

<div class="form-row">
    <label>Model</label>
    <input
        type="text"
        name="model"
        list="inventoryModelsList"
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
    <label for="formSpecifications">Item Specifications</label>
    <div class="pcms-preset-bar" style="margin-bottom:6px;">
        <span class="pcms-preset-label">⚡ Quick Specs:</span>
        <button type="button" class="pcms-preset-chip" data-spec-target="formSpecifications" data-spec-preset="Core i5-1235U / 16GB DDR4 / 512GB NVMe SSD / 14'' FHD">+ Core i5 / 16GB / 512GB SSD</button>
        <button type="button" class="pcms-preset-chip" data-spec-target="formSpecifications" data-spec-preset="3,800 Lumens / XGA (1024x768) / HDMI & VGA / 12,000 hrs lamp">+ 3,800 Lumens / HDMI / VGA</button>
        <button type="button" class="pcms-preset-chip" data-spec-target="formSpecifications" data-spec-preset="Heavy-duty steel frame / Melamine laminated MDF / 120cm x 60cm">+ Steel Frame / Laminate Top</button>
        <button type="button" class="pcms-preset-chip" data-spec-target="formSpecifications" data-spec-preset="Monochrome Laser / 40 ppm / Duplex / Gigabit Ethernet & Wi-Fi">+ 220V AC / Wi-Fi / Duplex</button>
    </div>
    <textarea
        id="formSpecifications"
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

<datalist id="inventoryBrandsList">
    <option value="Dell">
    <option value="HP">
    <option value="Lenovo">
    <option value="Acer">
    <option value="Epson">
    <option value="Canon">
    <option value="Brother">
    <option value="Sony">
    <option value="Logitech">
    <option value="Olympus">
    <option value="Mandaue Foam">
</datalist>

<datalist id="inventoryModelsList">
    <option value="Latitude 3420">
    <option value="Latitude 5440">
    <option value="ProDesk 400 G7">
    <option value="ThinkPad E14">
    <option value="EB-E01 3LCD">
    <option value="LaserJet Pro M404dn">
    <option value="CX23 Microscope">
    <option value="FD-120 Steel Desk">
</datalist>
