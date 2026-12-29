(function () {
    'use strict';

    var modal = window.PCMSModal;
    var registerModal = document.getElementById('assetModal');
    var registerForm = document.getElementById('registerAssetForm');
    var openRegister = document.getElementById('openAssetModal');
    var viewModal = document.getElementById('viewAssetModal');
    var editModal = document.getElementById('editAssetModal');
    var assignModal = document.getElementById('assignCustodianModal');
    var transferModal = document.getElementById('transferAssetModal');
    var archiveModal = document.getElementById('archiveAssetModal');
    var editFromView = document.getElementById('editAssetFromView');
    var filterForm = document.getElementById('assetFilterForm');
    var searchInput = document.getElementById('searchInput');
    var currentAsset = null;
    var filterTimer = null;

    function money(value) {
        if (value === null || value === undefined || value === '') return '—';
        var amount = Number(value);
        if (!Number.isFinite(amount)) return String(value);
        return new Intl.NumberFormat('en-PH', {
            style: 'currency', currency: 'PHP'
        }).format(amount);
    }

    function populateView(asset) {
        var dep = asset.depreciation || {};
        viewModal.querySelectorAll('[data-view-field]').forEach(function (field) {
            var name = field.dataset.viewField;
            var value = asset[name];

            if (name === 'purchase_cost') {
                var cost = value !== undefined && value !== null ? value : dep.purchase_cost;
                field.textContent = (cost !== null && cost !== undefined && Number(cost) > 0)
                    ? money(cost)
                    : 'Cost Not Recorded';
            } else if (name === 'monthly_depreciation') {
                var monthly = dep.monthly_depreciation !== undefined ? dep.monthly_depreciation : value;
                field.textContent = (monthly !== null && monthly !== undefined)
                    ? money(monthly) + ' / mo'
                    : (dep.status || '—');
            } else if (name === 'accumulated_depreciation') {
                var accum = dep.accumulated_depreciation !== undefined ? dep.accumulated_depreciation : value;
                var rate = dep.depreciation_rate_percent !== undefined ? dep.depreciation_rate_percent : asset.depreciation_rate_percent;
                field.textContent = (accum !== null && accum !== undefined)
                    ? money(accum) + (rate !== null && rate !== undefined ? ' (' + rate + '%)' : '')
                    : (dep.status || '—');
            } else if (name === 'current_book_value') {
                var book = dep.current_book_value !== undefined ? dep.current_book_value : value;
                field.textContent = (book !== null && book !== undefined)
                    ? money(book)
                    : (dep.status || '—');
            } else if (name === 'depreciation_status') {
                field.textContent = dep.status || value || '—';
            } else if (name === 'acquisition_date' || name === 'date_assigned') {
                field.textContent = modal.date(value, 'Not Assigned');
            } else if (['employee_id', 'custodian', 'department'].includes(name)) {
                field.textContent = modal.value(value, 'Not Assigned');
            } else {
                field.textContent = modal.value(value);
            }
        });
        document.getElementById('viewAssetSubtitle').textContent = [
            asset.asset_id, asset.asset_name
        ].filter(Boolean).join(' — ');
        modal.setStatus(document.getElementById('viewAssetStatus'), asset.status);
        var printParBtn = document.getElementById('printAssetParFromView');
        if (printParBtn) {
            if (asset.asset_id && !asset.archived_at) {
                printParBtn.href = 'print_accountability.php?asset_id=' + encodeURIComponent(asset.asset_id);
                printParBtn.hidden = false;
            } else {
                printParBtn.hidden = true;
            }
        }
    }

    function populateEdit(asset) {
        document.getElementById('editAssetBusinessID').value = asset.asset_id || '';
        document.getElementById('editAssetID').value = asset.asset_id || '';
        document.getElementById('editAssetName').value = asset.asset_name || '';
        modal.setSelectValue(
            document.getElementById('editAssetCategory'),
            asset.category
        );
        document.getElementById('editAssetBrand').value = asset.brand || '';
        document.getElementById('editAssetModel').value = asset.model || '';
        var editSpecs = document.getElementById('editAssetSpecifications');
        if (editSpecs) editSpecs.value = asset.specifications || '';
        document.getElementById('editAssetSerial').value = asset.serial_number || '';
        document.getElementById('editAssetSupplier').value = asset.supplier || '';
        document.getElementById('editAssetLocation').value = asset.location || '';
        document.getElementById('editAssetRemarks').value = asset.remarks || '';
    }

    function populateAssignment(asset) {
        document.getElementById('assignAssetBusinessID').value = asset.asset_id || '';
        document.getElementById('assignAssetLabel').textContent = [
            asset.asset_id, asset.asset_name
        ].filter(Boolean).join(' — ');
        document.getElementById('assignEmployeeID').value = '';
        document.getElementById('assignCustodianName').value = '';
        var todayStr = new Date().toISOString().split('T')[0];
        var dateField = document.getElementById('assignDate');
        if (dateField) dateField.value = todayStr;
    }

    function populateTransfer(asset) {
        if (!transferModal) return;
        document.getElementById('transferAssetBusinessID').value = asset.asset_id || '';
        document.getElementById('transferAssetLabel').textContent = [
            asset.asset_id, asset.asset_name
        ].filter(Boolean).join(' — ');
        var currentCustody = document.getElementById('transferCurrentCustody');
        if (currentCustody) {
            currentCustody.textContent = 'From: ' + (asset.custodian || 'Unassigned') +
                (asset.department ? ' (' + asset.department + ')' : '') +
                (asset.location ? ' · ' + asset.location : '');
        }
        document.getElementById('transferEmployeeID').value = '';
        document.getElementById('transferCustodianName').value = '';
        document.getElementById('transferLocation').value = asset.location || '';
        var reasonField = document.getElementById('transferReason');
        if (reasonField) reasonField.value = '';
        var dateField = document.getElementById('transferDate');
        if (dateField) {
            dateField.value = dateField.dataset.today || dateField.max || new Date().toISOString().split('T')[0];
        }
    }

    async function loadAsset(assetId) {
        var response = await fetch(
            'view_asset.php?' + new URLSearchParams({
                asset_id: assetId,
                format: 'json'
            }).toString(),
            { cache: 'no-store', headers: { 'Accept': 'application/json' } }
        );
        var data = await response.json();

        if (!response.ok || !data || !data.asset) {
            throw new Error('Asset details are unavailable.');
        }
        return data.asset;
    }

    document.addEventListener('click', async function (event) {
        var trigger = event.target.closest('[data-asset-action]');
        if (!trigger) return;

        var row = trigger.closest('tr[data-asset-id]');
        var assetId = row ? row.dataset.assetId : '';
        if (!assetId) return;

        if (trigger.dataset.assetAction === 'archive' && archiveModal) {
            event.preventDefault();
            var nameEl = row.querySelector('.pcms-cell-title');
            document.getElementById('archiveAssetBusinessID').value = assetId;
            document.getElementById('archiveAssetIDText').textContent = assetId;
            document.getElementById('archiveAssetNameText').textContent = nameEl ? nameEl.textContent.trim() : '—';
            var reasonInput = document.getElementById('archiveAssetReason');
            if (reasonInput) reasonInput.value = '';
            modal.open(archiveModal, trigger);
            return;
        }

        if (trigger.dataset.assetAction === 'permanent-delete') {
            return;
        }

        event.preventDefault();
        trigger.setAttribute('aria-busy', 'true');

        try {
            var asset = await loadAsset(assetId);
            currentAsset = asset;

            if (trigger.dataset.assetAction === 'view') {
                populateView(asset);
                modal.open(viewModal, trigger);
            } else if (trigger.dataset.assetAction === 'edit') {
                populateEdit(asset);
                modal.open(editModal, trigger);
            } else if (trigger.dataset.assetAction === 'assign') {
                if (asset.status !== 'Available') {
                    throw new Error('Asset state changed.');
                }
                populateAssignment(asset);
                modal.open(assignModal, trigger);
            } else if (trigger.dataset.assetAction === 'transfer' && transferModal) {
                if (asset.status !== 'Assigned') {
                    throw new Error('Only Assigned Assets can be transferred.');
                }
                populateTransfer(asset);
                modal.open(transferModal, trigger);
            }
        } catch (error) {
            alert('Asset details are temporarily unavailable. Please refresh and try again.');
        } finally {
            trigger.removeAttribute('aria-busy');
        }
    });

    if (editFromView) {
        editFromView.addEventListener('click', function () {
            if (!currentAsset) return;
            populateEdit(currentAsset);
            modal.open(editModal, editFromView);
        });
    }

    var inventorySearch = document.getElementById('inventoryItemSearch');
    var inventoryId = document.getElementById('inventoryItemID');
    var inventorySuggestions = document.getElementById('inventoryItemSuggestions');
    var assetName = document.getElementById('assetNameField');
    var assetCategory = document.getElementById('assetCategoryField');
    var inventoryTimer = null;
    var inventoryRequest = null;

    function clearInventorySelection(clearSearch) {
        if (inventoryId) inventoryId.value = '';
        if (assetName) assetName.value = '';
        if (assetCategory) assetCategory.value = '';
        if (clearSearch && inventorySearch) inventorySearch.value = '';
    }

    function closeInventorySuggestions() {
        if (!inventorySuggestions || !inventorySearch) return;
        inventorySuggestions.hidden = true;
        inventorySearch.setAttribute('aria-expanded', 'false');
    }

    function renderInventoryOptions(options) {
        inventorySuggestions.replaceChildren();

        if (!Array.isArray(options) || options.length === 0) {
            var empty = document.createElement('div');
            empty.className = 'pcms-typeahead-empty';
            empty.textContent = 'No available Inventory items found.';
            inventorySuggestions.appendChild(empty);
        } else {
            options.forEach(function (option) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'pcms-typeahead-option';
                button.setAttribute('role', 'option');
                button.textContent = [
                    option.inventory_id,
                    option.asset_name,
                    option.category,
                    [option.brand, option.model].filter(Boolean).join(' '),
                    'Qty ' + String(option.quantity ?? 0) + ' ' + (option.unit || 'Unit')
                ].filter(Boolean).join(' — ');
                button.addEventListener('click', function () {
                    inventoryId.value = option.inventory_id || '';
                    inventorySearch.value = [
                        option.inventory_id, option.asset_name
                    ].filter(Boolean).join(' — ');
                    assetName.value = option.asset_name || '';
                    assetCategory.value = option.category || '';
                    var brandInput = document.getElementById('registerAssetBrand');
                    var modelInput = document.getElementById('registerAssetModel');
                    var specsInput = document.getElementById('registerAssetSpecifications');
                    if (brandInput && option.brand) {
                        brandInput.value = option.brand;
                    }
                    if (modelInput && option.model) {
                        modelInput.value = option.model;
                    }
                    if (specsInput && option.specifications) {
                        specsInput.value = option.specifications;
                    }
                    closeInventorySuggestions();
                });
                inventorySuggestions.appendChild(button);
            });
        }

        inventorySuggestions.hidden = false;
        inventorySearch.setAttribute('aria-expanded', 'true');
    }

    async function searchInventory(query) {
        if (inventoryRequest) inventoryRequest.abort();
        inventoryRequest = new AbortController();

        try {
            var response = await fetch(
                'inventory_options.php?' + new URLSearchParams({ q: query }),
                {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' },
                    signal: inventoryRequest.signal
                }
            );
            var data = await response.json();
            if (!response.ok || !data) throw new Error('Options unavailable.');
            renderInventoryOptions(data.options || []);
        } catch (error) {
            if (error.name !== 'AbortError') renderInventoryOptions([]);
        }
    }

    if (inventorySearch) {
        inventorySearch.addEventListener('input', function () {
            clearInventorySelection(false);
            window.clearTimeout(inventoryTimer);
            var query = inventorySearch.value.trim();
            if (query.length < 2) {
                closeInventorySuggestions();
                return;
            }
            inventoryTimer = window.setTimeout(function () {
                searchInventory(query);
            }, 250);
        });
        inventorySearch.addEventListener('blur', function () {
            window.setTimeout(closeInventorySuggestions, 150);
        });
    }

    if (registerForm) {
        registerForm.addEventListener('submit', function (event) {
            if (!inventoryId || !inventoryId.value) {
                event.preventDefault();
                alert('Select an available Inventory item from the search results.');
                if (inventorySearch) inventorySearch.focus();
            }
        });
    }

    if (openRegister) {
        openRegister.addEventListener('click', async function () {
            var idField = document.getElementById('assetID');
            if (!idField || !registerForm) return;

            registerForm.reset();
            clearInventorySelection(true);
            closeInventorySuggestions();
            idField.value = '';
            openRegister.disabled = true;

            try {
                var response = await fetch('next_asset_id.php', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content
                    },
                    cache: 'no-store'
                });
                var data = await response.json();
                if (!response.ok || !data || !data.asset_id) {
                    throw new Error('Invalid Asset ID response.');
                }
                idField.value = data.asset_id;
                modal.open(registerModal, openRegister);
            } catch (error) {
                alert('Could not generate an Asset ID. Please try again.');
            } finally {
                openRegister.disabled = false;
            }
        });
    }

    var today = new Date().toISOString().split('T')[0];
    var acquisitionDate = document.getElementById('acquisitionDate');
    var assignmentDate = document.getElementById('assignDate');
    if (acquisitionDate) acquisitionDate.max = today;
    if (assignmentDate) assignmentDate.max = today;

    // Auto-Generate Serial Number button
    var genSerialBtn = document.getElementById('generateSerialBtn');
    if (genSerialBtn) {
        genSerialBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var serialField = document.getElementById('registerAssetSerial');
            if (serialField) {
                var randNum = Math.floor(1000 + Math.random() * 9000);
                serialField.value = 'SN-SAAC-2026-' + randNum;
                serialField.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    }

    // 1-Click Available Stock Quick-Picker
    document.addEventListener('click', function (event) {
        var chip = event.target.closest('[data-pick-inventory-id]');
        if (!chip) return;
        event.preventDefault();

        var invId = chip.dataset.pickInventoryId || '';
        var name = chip.dataset.pickName || '';
        var cat = chip.dataset.pickCategory || '';
        var brand = chip.dataset.pickBrand || '';
        var model = chip.dataset.pickModel || '';
        var specs = chip.dataset.pickSpecs || '';

        if (inventoryId) inventoryId.value = invId;
        if (inventorySearch) inventorySearch.value = invId + ' — ' + name;
        if (assetName) assetName.value = name;
        if (assetCategory) assetCategory.value = cat;

        var brandInput = document.getElementById('registerAssetBrand');
        var modelInput = document.getElementById('registerAssetModel');
        var specsInput = document.getElementById('registerAssetSpecifications');
        var costInput = document.getElementById('registerAssetCost');
        var acqInput = document.getElementById('acquisitionDate');
        var suppInput = document.getElementById('registerAssetSupplier');
        var locInput = document.getElementById('registerAssetLocation');
        var serialField = document.getElementById('registerAssetSerial');

        if (brandInput && brand) brandInput.value = brand;
        if (modelInput && model) modelInput.value = model;
        if (specsInput && specs) specsInput.value = specs;
        if (acqInput && !acqInput.value) acqInput.value = today;

        if (costInput && (!costInput.value || Number(costInput.value) <= 0)) {
            var costMap = {
                'Computer': 42500,
                'ICT Equipment': 28000,
                'Furniture': 8500,
                'Laboratory Equipment': 35000,
                'Office Equipment': 16500,
                'Electronics': 19500
            };
            costInput.value = costMap[cat] || 15000;
        }

        if (suppInput && !suppInput.value) {
            suppInput.value = 'Columbia Technologies, Inc.';
        }

        if (locInput && !locInput.value) {
            var locMap = {
                'Computer': 'Computer Laboratory 1',
                'ICT Equipment': 'Audio-Visual Room (AVR)',
                'Furniture': 'Faculty Room',
                'Laboratory Equipment': 'Science Laboratory',
                'Office Equipment': 'Administration Office',
                'Electronics': 'Audio-Visual Room (AVR)'
            };
            locInput.value = locMap[cat] || 'Administration Office';
        }

        if (serialField && !serialField.value) {
            var randNum = Math.floor(1000 + Math.random() * 9000);
            serialField.value = 'SN-SAAC-2026-' + randNum;
        }

        closeInventorySuggestions();
    });

    // 1-Click Custodian Staff Presets
    document.addEventListener('click', function (event) {
        var chip = event.target.closest('[data-staff-preset]');
        if (!chip) return;
        event.preventDefault();

        var form = chip.closest('form') || document.getElementById('assignCustodianForm');
        if (!form) return;

        var empField = form.querySelector('[name="employee_id"]') || document.getElementById('assignEmployeeID');
        var nameField = form.querySelector('[name="custodian"]') || document.getElementById('assignCustodianName');
        var deptField = form.querySelector('[name="department"]') || document.getElementById('assignDepartment');
        var dateField = form.querySelector('[name="date_assigned"]') || document.getElementById('assignDate');

        if (empField) empField.value = chip.dataset.empId || '';
        if (nameField) nameField.value = chip.dataset.staffName || '';
        if (deptField && chip.dataset.dept) {
            if (deptField.tagName === 'SELECT') {
                var targetDept = chip.dataset.dept;
                var hasOption = Array.prototype.some.call(deptField.options, function (opt) {
                    return opt.value === targetDept;
                });
                if (!hasOption) {
                    var opt = document.createElement('option');
                    opt.value = targetDept;
                    opt.textContent = targetDept;
                    deptField.appendChild(opt);
                }
            }
            deptField.value = chip.dataset.dept;
        }
        if (dateField && !dateField.value) {
            dateField.value = today;
        }
    });

    // Auto-open Register modal if navigated from Inventory with ?register_from=INV-XXXXXX
    (function checkUrlRegistration() {
        var params = new URLSearchParams(window.location.search);
        var registerFrom = params.get('register_from');
        if (!registerFrom || !openRegister) return;

        window.setTimeout(function () {
            openRegister.click();
            var checkInterval = window.setInterval(function () {
                var chip = document.querySelector('[data-pick-inventory-id="' + registerFrom + '"]');
                if (chip) {
                    chip.click();
                    window.clearInterval(checkInterval);
                }
            }, 100);
            window.setTimeout(function () { window.clearInterval(checkInterval); }, 2000);
        }, 200);
    })();

    function submitFilters() {
        if (filterForm) filterForm.requestSubmit();
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            window.clearTimeout(filterTimer);
            filterTimer = window.setTimeout(submitFilters, 400);
        });
    }
    ['categoryFilter', 'statusFilter', 'locationFilter', 'lifecycleFilter', 'sortFilter'].forEach(function (id) {
        var field = document.getElementById(id);
        if (field) field.addEventListener('change', submitFilters);
    });
})();
