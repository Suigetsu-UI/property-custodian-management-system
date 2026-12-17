(function () {
    'use strict';

    var modal = window.PCMSModal;
    var addModal = document.getElementById('inventoryModal');
    var viewModal = document.getElementById('viewInventoryModal');
    var editModal = document.getElementById('editInventoryModal');
    var archiveModal = document.getElementById('archiveInventoryModal');
    var addForm = document.getElementById('addInventoryForm');
    var addButton = document.getElementById('openInventoryModal');
    var editFromView = document.getElementById('editInventoryFromView');
    var searchForm = document.getElementById('inventorySearchForm');
    var searchInput = document.getElementById('searchInput');
    var categoryFilter = document.getElementById('categoryFilter');
    var conditionFilter = document.getElementById('conditionFilter');
    var startDateFilter = document.getElementById('startDateFilter');
    var endDateFilter = document.getElementById('endDateFilter');
    var currentRecord = null;
    var searchTimer = null;

    var INVENTORY_TEMPLATES = {
        laptop: {
            name: 'Dell Latitude 3420 Laptop',
            category: 'Computer',
            brand: 'Dell',
            model: 'Latitude 3420',
            unit: 'Unit',
            quantity: 5,
            condition: 'Good',
            specs: 'Intel Core i5-1135G7 / 16GB DDR4 / 512GB NVMe SSD / 14-inch Full HD display / Windows 11 Pro'
        },
        projector: {
            name: 'Epson EB-E01 3LCD Projector',
            category: 'ICT Equipment',
            brand: 'Epson',
            model: 'EB-E01',
            unit: 'Unit',
            quantity: 2,
            condition: 'Good',
            specs: '3,300 ANSI Lumens / XGA Resolution (1024x768) / HDMI & VGA Input / 12,000 hrs Lamp Life'
        },
        desktop: {
            name: 'HP ProDesk 400 G7 Desktop Set',
            category: 'Computer',
            brand: 'HP',
            model: 'ProDesk 400 G7',
            unit: 'Set',
            quantity: 10,
            condition: 'Good',
            specs: 'Core i5-10500 / 16GB DDR4 / 256GB SSD + 1TB HDD / 21.5" IPS Monitor / Keyboard & Mouse'
        },
        printer: {
            name: 'HP LaserJet Pro M404dn Monochrome Printer',
            category: 'Office Equipment',
            brand: 'HP',
            model: 'LaserJet Pro M404dn',
            unit: 'Unit',
            quantity: 2,
            condition: 'Good',
            specs: 'Monochrome Laser / Up to 40 ppm / Automatic 2-sided printing / Gigabit Ethernet / 220V AC'
        },
        desk: {
            name: 'Faculty Steel Office Desk with Drawers',
            category: 'Furniture',
            brand: 'Mandaue Foam',
            model: 'FD-120',
            unit: 'Unit',
            quantity: 4,
            condition: 'Good',
            specs: 'Heavy-gauge steel frame with central locking 3-drawer pedestal, mahogany melamine finish, 120x60x75cm'
        },
        microscope: {
            name: 'Olympus CX23 Biological Microscope',
            category: 'Laboratory Equipment',
            brand: 'Olympus',
            model: 'CX23',
            unit: 'Unit',
            quantity: 6,
            condition: 'Good',
            specs: 'Binocular tube / Plan Achromat 4x, 10x, 40x, 100x Oil / LED illumination / Coaxial coarse & fine focus'
        }
    };

    function populateView(record) {
        viewModal.querySelectorAll('[data-inventory-view]').forEach(function (field) {
            var key = field.dataset.inventoryView;
            var val = record[key];
            if (key === 'created_date') {
                val = val || (record.created_at ? String(record.created_at).slice(0, 10) : '');
                field.textContent = modal.date(val, '—');
            } else {
                field.textContent = modal.value(val);
            }
        });
        document.getElementById('viewInventorySubtitle').textContent = [
            record.inventory_id,
            record.asset_name
        ].filter(Boolean).join(' — ');
    }

    function populateEdit(record) {
        document.getElementById('editInventoryBusinessID').value =
            record.inventory_id || '';
        document.getElementById('editInventoryID').value =
            record.inventory_id || '';
        document.getElementById('editInventoryName').value =
            record.asset_name || '';
        document.getElementById('editInventoryBrand').value =
            record.brand || '';
        document.getElementById('editInventoryModel').value =
            record.model || '';
        document.getElementById('editInventorySpecifications').value =
            record.specifications || '';
        document.getElementById('editInventoryQuantity').value =
            record.quantity ?? 0;
        modal.setSelectValue(
            document.getElementById('editInventoryCategory'),
            record.category
        );
        modal.setSelectValue(
            document.getElementById('editInventoryUnit'),
            record.unit || 'Unit'
        );
        modal.setSelectValue(
            document.getElementById('editInventoryCondition'),
            record.condition
        );
    }

    async function loadInventory(inventoryId) {
        var response = await fetch(
            'view_inventory.php?' + new URLSearchParams({
                inventory_id: inventoryId,
                format: 'json'
            }).toString(),
            {
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            }
        );
        var data = await response.json();

        if (!response.ok || !data || data.success !== true || !data.inventory) {
            throw new Error('Inventory details are unavailable.');
        }

        return data.inventory;
    }

    document.addEventListener('click', async function (event) {
        var trigger = event.target.closest('[data-inventory-action]');

        if (!trigger) return;

        var row = trigger.closest('tr[data-inventory-id]');
        var inventoryId = row ? row.dataset.inventoryId : '';

        if (!inventoryId) return;

        if (trigger.dataset.inventoryAction === 'archive' && archiveModal) {
            event.preventDefault();
            var nameEl = row.querySelector('.pcms-cell-title');
            document.getElementById('archiveInventoryBusinessID').value = inventoryId;
            document.getElementById('archiveInventoryIDText').textContent = inventoryId;
            document.getElementById('archiveInventoryNameText').textContent = nameEl ? nameEl.textContent.trim() : '—';
            var reasonInput = document.getElementById('archiveInventoryReason');
            if (reasonInput) reasonInput.value = '';
            modal.open(archiveModal, trigger);
            return;
        }

        if (trigger.dataset.inventoryAction === 'permanent-delete') {
            return;
        }

        event.preventDefault();
        trigger.setAttribute('aria-busy', 'true');

        try {
            var record = await loadInventory(inventoryId);

            currentRecord = record;

            if (trigger.dataset.inventoryAction === 'view' && viewModal) {
                populateView(record);
                modal.open(viewModal, trigger);
            } else if (
                trigger.dataset.inventoryAction === 'edit' &&
                editModal
            ) {
                populateEdit(record);
                modal.open(editModal, trigger);
            }
        } catch (error) {
            alert('Inventory details are temporarily unavailable. Please try again.');
        } finally {
            trigger.removeAttribute('aria-busy');
        }
    });

    if (editFromView) {
        editFromView.addEventListener('click', function () {
            if (!currentRecord) return;
            populateEdit(currentRecord);
            modal.open(editModal, editFromView);
        });
    }

    if (addButton) {
        addButton.addEventListener('click', async function () {
            var idField = document.getElementById('inventoryID');

            if (!idField || !addForm) return;

            addForm.reset();
            idField.value = '';
            addButton.disabled = true;

            try {
                var response = await fetch('next_inventory_id.php', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content
                    },
                    cache: 'no-store'
                });
                var data = await response.json();

                if (
                    !response.ok ||
                    !data ||
                    typeof data.inventory_id !== 'string' ||
                    !data.inventory_id
                ) {
                    throw new Error('Invalid Inventory ID response.');
                }

                idField.value = data.inventory_id;
                modal.open(addModal, addButton);
            } catch (error) {
                alert('Could not generate an Inventory ID. Please try again.');
            } finally {
                addButton.disabled = false;
            }
        });
    }

    // Handle 1-click inventory equipment template chips
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-inv-preset]');
        if (!btn) return;
        event.preventDefault();
        var key = btn.getAttribute('data-inv-preset');
        var tpl = INVENTORY_TEMPLATES[key];
        if (!tpl) return;

        var form = btn.closest('form') || addForm;
        if (!form) return;

        var nameInput = form.querySelector('[name="asset_name"]');
        var catInput = form.querySelector('[name="category"]');
        var brandInput = form.querySelector('[name="brand"]');
        var modelInput = form.querySelector('[name="model"]');
        var unitInput = form.querySelector('[name="unit"]');
        var qtyInput = form.querySelector('[name="quantity"]');
        var condInput = form.querySelector('[name="condition"]');
        var specInput = form.querySelector('[name="specifications"]');

        if (nameInput) nameInput.value = tpl.name;
        if (catInput) catInput.value = tpl.category;
        if (brandInput) brandInput.value = tpl.brand;
        if (modelInput) modelInput.value = tpl.model;
        if (unitInput) unitInput.value = tpl.unit;
        if (qtyInput) qtyInput.value = tpl.quantity;
        if (condInput) condInput.value = tpl.condition;
        if (specInput) specInput.value = tpl.specs;
    });

    // Handle quick specification snippet chips
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-spec-preset]');
        if (!btn) return;
        event.preventDefault();
        var text = btn.getAttribute('data-spec-preset');
        var targetId = btn.getAttribute('data-spec-target');
        var target = targetId ? document.getElementById(targetId) : (btn.closest('form') ? btn.closest('form').querySelector('[name="specifications"]') : null);
        if (!target) return;

        if (target.value && target.value.trim() !== '') {
            target.value = target.value.trim() + ' / ' + text;
        } else {
            target.value = text;
        }
        target.dispatchEvent(new Event('input', { bubbles: true }));
    });

    function submitFilters() {
        if (searchForm) searchForm.requestSubmit();
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(submitFilters, 400);
        });
    }
    if (categoryFilter) categoryFilter.addEventListener('change', submitFilters);
    if (conditionFilter) conditionFilter.addEventListener('change', submitFilters);
    if (startDateFilter) startDateFilter.addEventListener('change', submitFilters);
    if (endDateFilter) endDateFilter.addEventListener('change', submitFilters);
})();
