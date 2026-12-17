<?php require_once __DIR__ . "/../../auth/check_auth.php"; ?>

<div id="inventoryModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="addInventoryTitle">
<div class="modal-content pcms-modal-dialog">
<form id="addInventoryForm" class="pcms-modal-form" method="POST" action="save_inventory.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="mode" value="create">
<header class="pcms-modal-header">
    <div><span class="pcms-modal-eyebrow">Inventory</span><h2 id="addInventoryTitle">Add Inventory</h2><p>Create a stock record with brand, model, unit, and technical specifications that can later be registered as an Asset.</p></div>
    <button type="button" class="close-modal" data-modal-close aria-label="Close Add Inventory"><span aria-hidden="true">&times;</span></button>
</header>
<div class="pcms-modal-body">
    <div class="pcms-preset-bar" style="margin-bottom:14px;">
        <span class="pcms-preset-label">⚡ 1-Click Equipment Templates:</span>
        <button type="button" class="pcms-preset-chip" data-inv-preset="laptop">💻 Laptop</button>
        <button type="button" class="pcms-preset-chip" data-inv-preset="projector">📽️ Projector</button>
        <button type="button" class="pcms-preset-chip" data-inv-preset="desktop">🖥️ Desktop Set</button>
        <button type="button" class="pcms-preset-chip" data-inv-preset="printer">🖨️ Laser Printer</button>
        <button type="button" class="pcms-preset-chip" data-inv-preset="desk">🪑 Faculty Desk</button>
        <button type="button" class="pcms-preset-chip" data-inv-preset="microscope">🔬 Microscope</button>
    </div>
    <div class="pcms-form-grid">
    <div class="form-row"><label for="inventoryID">Inventory ID</label><input type="text" id="inventoryID" name="inventory_id" readonly></div>
    <div class="form-row"><label for="inventoryAssetName">Item / Asset Name</label><input type="text" id="inventoryAssetName" name="asset_name" required></div>
    <div class="form-row"><label for="inventoryCategory">Category</label><select id="inventoryCategory" name="category"><option>Computer</option><option>ICT Equipment</option><option>Furniture</option><option>Office Equipment</option><option>Laboratory Equipment</option><option>Electronics</option></select></div>
    <div class="form-row"><label for="inventoryCondition">Condition</label><select id="inventoryCondition" name="condition"><option>Good</option><option>Fair</option><option>Needs Repair</option><option>Unserviceable</option></select></div>
    <div class="form-row"><label for="inventoryBrand">Brand Name</label><input type="text" id="inventoryBrand" name="brand" list="inventoryBrandsList" placeholder="e.g. Dell, Epson, HP"></div>
    <div class="form-row"><label for="inventoryModel">Model</label><input type="text" id="inventoryModel" name="model" list="inventoryModelsList" placeholder="e.g. Latitude 5440, EB-E01"></div>
    <div class="form-row"><label for="inventoryQuantity">Quantity</label><input type="number" id="inventoryQuantity" name="quantity" min="1" value="1" required></div>
    <div class="form-row"><label for="inventoryUnit">Unit of Measure</label><select id="inventoryUnit" name="unit"><option value="Unit">Unit</option><option value="Set">Set</option><option value="Piece">Piece</option><option value="Box">Box</option><option value="Pack">Pack</option></select></div>
    <div class="form-row pcms-form-span-2">
        <label for="inventorySpecifications">Item Specifications</label>
        <div class="pcms-preset-bar" style="margin-bottom:6px;">
            <span class="pcms-preset-label">⚡ Quick Specs:</span>
            <button type="button" class="pcms-preset-chip" data-spec-target="inventorySpecifications" data-spec-preset="Core i5-1235U / 16GB DDR4 / 512GB NVMe SSD / 14'' FHD">+ Core i5 / 16GB / 512GB SSD</button>
            <button type="button" class="pcms-preset-chip" data-spec-target="inventorySpecifications" data-spec-preset="3,800 Lumens / XGA (1024x768) / HDMI & VGA / 12,000 hrs lamp">+ 3,800 Lumens / HDMI / VGA</button>
            <button type="button" class="pcms-preset-chip" data-spec-target="inventorySpecifications" data-spec-preset="Heavy-duty steel frame / Melamine laminated MDF / 120cm x 60cm">+ Steel Frame / Laminate Top</button>
            <button type="button" class="pcms-preset-chip" data-spec-target="inventorySpecifications" data-spec-preset="Monochrome Laser / 40 ppm / Duplex / Gigabit Ethernet & Wi-Fi">+ 220V AC / Wi-Fi / Duplex</button>
        </div>
        <textarea id="inventorySpecifications" name="specifications" rows="3" placeholder="Enter technical details such as CPU/RAM/storage, dimensions, material, or voltage"></textarea>
    </div>
</div></div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-primary">Save Inventory</button></footer>
</form>
</div>
</div>

<div id="viewInventoryModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="viewInventoryTitle">
<div class="modal-content pcms-modal-dialog">
<header class="pcms-modal-header">
    <div><span class="pcms-modal-eyebrow">Inventory</span><h2 id="viewInventoryTitle">Inventory Details</h2><p id="viewInventorySubtitle">Stock record information</p></div>
    <button type="button" class="close-modal" data-modal-close aria-label="Close Inventory Details"><span aria-hidden="true">&times;</span></button>
</header>
<div class="pcms-modal-body"><section class="pcms-detail-section"><dl class="pcms-detail-grid">
    <div><dt>Inventory ID</dt><dd data-inventory-view="inventory_id">—</dd></div>
    <div><dt>Item / Asset Name</dt><dd data-inventory-view="asset_name">—</dd></div>
    <div><dt>Category</dt><dd data-inventory-view="category">—</dd></div>
    <div><dt>Condition</dt><dd data-inventory-view="condition">—</dd></div>
    <div><dt>Brand</dt><dd data-inventory-view="brand">—</dd></div>
    <div><dt>Model</dt><dd data-inventory-view="model">—</dd></div>
    <div><dt>Quantity</dt><dd data-inventory-view="quantity">—</dd></div>
    <div><dt>Unit of Measure</dt><dd data-inventory-view="unit">—</dd></div>
    <div><dt>Date Added</dt><dd data-inventory-view="created_date">—</dd></div>
    <div class="pcms-detail-span-2"><dt>Item Specifications</dt><dd data-inventory-view="specifications">—</dd></div>
</dl></section></div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Close</button><button type="button" class="btn btn-warning" id="editInventoryFromView" <?= !empty($isArchiveView) ? 'hidden' : '' ?>>Edit Inventory</button></footer>
</div>
</div>

<div id="editInventoryModal" class="modal pcms-modal pcms-modal--lg" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="editInventoryTitle">
<div class="modal-content pcms-modal-dialog">
<form id="editInventoryForm" class="pcms-modal-form" method="POST" action="save_inventory.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="mode" value="edit">
<input type="hidden" id="editInventoryBusinessID" name="inventory_id">
<header class="pcms-modal-header">
    <div><span class="pcms-modal-eyebrow">Inventory</span><h2 id="editInventoryTitle">Edit Inventory</h2><p>Update stock details, brand, model, unit, and technical specifications while keeping the Inventory ID unchanged.</p></div>
    <button type="button" class="close-modal" data-modal-close aria-label="Close Edit Inventory"><span aria-hidden="true">&times;</span></button>
</header>
<div class="pcms-modal-body"><div class="pcms-form-grid">
    <div class="form-row"><label for="editInventoryID">Inventory ID</label><input type="text" id="editInventoryID" readonly></div>
    <div class="form-row"><label for="editInventoryName">Item / Asset Name</label><input type="text" id="editInventoryName" name="asset_name" required></div>
    <div class="form-row"><label for="editInventoryCategory">Category</label><select id="editInventoryCategory" name="category"><option>Computer</option><option>ICT Equipment</option><option>Furniture</option><option>Office Equipment</option><option>Laboratory Equipment</option><option>Electronics</option></select></div>
    <div class="form-row"><label for="editInventoryCondition">Condition</label><select id="editInventoryCondition" name="condition"><option>Good</option><option>Fair</option><option>Needs Repair</option><option>Unserviceable</option></select></div>
    <div class="form-row"><label for="editInventoryBrand">Brand Name</label><input type="text" id="editInventoryBrand" name="brand" list="inventoryBrandsList" placeholder="e.g. Dell, Epson, HP"></div>
    <div class="form-row"><label for="editInventoryModel">Model</label><input type="text" id="editInventoryModel" name="model" list="inventoryModelsList" placeholder="e.g. Latitude 5440, EB-E01"></div>
    <div class="form-row"><label for="editInventoryQuantity">Quantity</label><input type="number" id="editInventoryQuantity" name="quantity" min="0" required></div>
    <div class="form-row"><label for="editInventoryUnit">Unit of Measure</label><select id="editInventoryUnit" name="unit"><option value="Unit">Unit</option><option value="Set">Set</option><option value="Piece">Piece</option><option value="Box">Box</option><option value="Pack">Pack</option></select></div>
    <div class="form-row pcms-form-span-2">
        <label for="editInventorySpecifications">Item Specifications</label>
        <div class="pcms-preset-bar" style="margin-bottom:6px;">
            <span class="pcms-preset-label">⚡ Quick Specs:</span>
            <button type="button" class="pcms-preset-chip" data-spec-target="editInventorySpecifications" data-spec-preset="Core i5-1235U / 16GB DDR4 / 512GB NVMe SSD / 14'' FHD">+ Core i5 / 16GB / 512GB SSD</button>
            <button type="button" class="pcms-preset-chip" data-spec-target="editInventorySpecifications" data-spec-preset="3,800 Lumens / XGA (1024x768) / HDMI & VGA / 12,000 hrs lamp">+ 3,800 Lumens / HDMI / VGA</button>
            <button type="button" class="pcms-preset-chip" data-spec-target="editInventorySpecifications" data-spec-preset="Heavy-duty steel frame / Melamine laminated MDF / 120cm x 60cm">+ Steel Frame / Laminate Top</button>
            <button type="button" class="pcms-preset-chip" data-spec-target="editInventorySpecifications" data-spec-preset="Monochrome Laser / 40 ppm / Duplex / Gigabit Ethernet & Wi-Fi">+ 220V AC / Wi-Fi / Duplex</button>
        </div>
        <textarea id="editInventorySpecifications" name="specifications" rows="3" placeholder="Enter technical details such as CPU/RAM/storage, dimensions, material, or voltage"></textarea>
    </div>
</div></div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn btn-warning">Update Inventory</button></footer>
</form>
</div>
</div>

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

<div id="archiveInventoryModal" class="modal pcms-modal pcms-modal--sm" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="archiveInventoryTitle">
<div class="modal-content pcms-modal-dialog">
<form id="archiveInventoryForm" class="pcms-modal-form" method="POST" action="archive_inventory.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" id="archiveInventoryBusinessID" name="inventory_id">
<header class="pcms-modal-header">
    <div><span class="pcms-modal-eyebrow">Archive Validation</span><h2 id="archiveInventoryTitle">Archive Inventory Item</h2><p>Move an unlinked stockroom item to the Archive.</p></div>
    <button type="button" class="close-modal" data-modal-close aria-label="Close Archive Inventory"><span aria-hidden="true">&times;</span></button>
</header>
<div class="pcms-modal-body">
    <dl class="pcms-detail-grid" style="margin-bottom:12px;">
        <div><dt>Inventory ID</dt><dd id="archiveInventoryIDText">—</dd></div>
        <div><dt>Item Name</dt><dd id="archiveInventoryNameText">—</dd></div>
    </dl>
    <div class="pcms-delete-policy-box" style="margin-bottom:12px;">
        <strong>Institutional Archive Policy:</strong> Inventory items referenced by any registered Asset (active or archived) cannot be archived. You can restore archived items later.
    </div>
    <div class="form-row">
        <label for="archiveInventoryReason">Archive Reason <span class="pcms-cell-meta">(Optional)</span></label>
        <input type="text" id="archiveInventoryReason" name="archive_reason" maxlength="500" placeholder="e.g., Discontinued stock item, duplicate entry...">
    </div>
</div>
<footer class="pcms-modal-footer"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn pcms-btn-archive">Confirm Archive</button></footer>
</form>
</div>
</div>
