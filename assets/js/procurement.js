(function () {
    'use strict';

    var modal = window.PCMSModal;
    var addModal = document.getElementById('procurementModal');
    var viewModal = document.getElementById('viewProcurementModal');
    var editModal = document.getElementById('editProcurementModal');
    var archiveModal = document.getElementById('archiveProcurementModal');
    var addForm = document.getElementById('addProcurementForm');
    var addButton = document.getElementById('openProcurementModal');
    var editFromView = document.getElementById('editProcurementFromView');
    var addStatus = document.getElementById('procurementStatus');
    var addDeliveryDate = document.getElementById('procurementDeliveryDate');
    var editStatus = document.getElementById('editProcurementStatus');
    var editDeliveryDate = document.getElementById('editProcurementDeliveryDate');
    var currentRecord = null;

    var PROCUREMENT_TEMPLATES = {
        laptop: {
            item_name: 'Lenovo IdeaPad Slim 3 Laptop',
            category: 'Computer',
            brand: 'Lenovo',
            model: 'IdeaPad Slim 3 15IAH8',
            quantity: 5,
            unit: 'Unit',
            supplier: 'Octagon Computer Superstore',
            specifications: 'Intel Core i5-12450H, 16GB LPDDR5 RAM, 512GB NVMe SSD, 15.6" FHD IPS Display, Windows 11 Pro',
            purpose: 'For Computer Laboratory student workstations and digital instruction.'
        },
        projector: {
            item_name: 'Epson PowerLite Classroom Projector',
            category: 'ICT Equipment',
            brand: 'Epson',
            model: 'EB-X51 3LCD XGA',
            quantity: 3,
            unit: 'Unit',
            supplier: 'Silicon Valley Commercial',
            specifications: '3,800 Lumens Color/White Brightness, XGA (1024x768), HDMI & VGA inputs, 12,000-hr lamp life',
            purpose: 'For audiovisual classroom presentations across Senior High School rooms.'
        },
        desktop: {
            item_name: 'Dell OptiPlex Desktop Workstation',
            category: 'Computer',
            brand: 'Dell',
            model: 'OptiPlex 7090 Tower',
            quantity: 5,
            unit: 'Set',
            supplier: 'PC Express Institutional',
            specifications: 'Intel Core i7-11700, 16GB DDR4 RAM, 512GB SSD, 24" FHD Monitor, USB Keyboard & Mouse, UPS 650VA',
            purpose: 'Replacement of aging desktop units in Computer Laboratory 1.'
        },
        printer: {
            item_name: 'Brother Monochrome Laser Multifunction Printer',
            category: 'Office Equipment',
            brand: 'Brother',
            model: 'DCP-L2550DW',
            quantity: 2,
            unit: 'Unit',
            supplier: 'Office Warehouse Inc.',
            specifications: 'Print/Scan/Copy, 34 ppm print speed, Auto Duplex, 50-sheet ADF, Wi-Fi & Ethernet, 220V',
            purpose: 'For Registrar and Administration Office document printing and scanning.'
        },
        desk: {
            item_name: 'Steelcase Ergonomic Faculty Desk & Chair',
            category: 'Furniture',
            brand: 'Steelcase',
            model: 'Series-5 Institutional Desk',
            quantity: 6,
            unit: 'Set',
            supplier: 'Contract Furniture Phils.',
            specifications: '120x60x75cm powder-coated steel frame, scratch-resistant high-pressure laminate top, lockable pedestal drawer',
            purpose: 'For new faculty workstations in the Main Academic Building.'
        },
        microscope: {
            item_name: 'Olympus Binocular Compound Microscope',
            category: 'Laboratory Equipment',
            brand: 'Olympus',
            model: 'CX23 LED Educational',
            quantity: 4,
            unit: 'Unit',
            supplier: 'C&E Adaptive Learning Solutions',
            specifications: '4x, 10x, 40x, 100x oil immersion plan achromat objectives, built-in LED illumination, anti-fungus optics',
            purpose: 'For Biology and General Science laboratory classes.'
        }
    };

    var PURPOSE_PRESETS = {
        'computer-lab': 'For Computer Laboratory student workstations and digital instruction.',
        'av-room': 'For audiovisual classroom presentations across Senior High School rooms.',
        'office': 'For administrative, accounting, and student records processing.',
        'science-lab': 'For Biology and General Science laboratory classes.'
    };

    function syncDeliveryDateRequirement(statusSelect, dateInput) {
        if (!statusSelect || !dateInput) return;
        dateInput.required = statusSelect.value === 'Delivered';
    }

    function handleStatusChange(statusSelect, form) {
        if (!statusSelect || !form) return;
        var st = statusSelect.value;
        var today = form.dataset.today || new Date().toISOString().slice(0, 10);
        var appBy = form.querySelector('[name="approved_by"]');
        var appDate = form.querySelector('[name="approval_date"]');
        var delivDate = form.querySelector('[name="delivery_date"]');
        var remarks = form.querySelector('[name="remarks"]');

        if (st === 'Approved') {
            if (appBy && !appBy.value.trim()) appBy.value = 'School Director / Administrator';
            if (appDate && !appDate.value) appDate.value = today;
            if (remarks && !remarks.value.trim()) remarks.value = 'Approved for institutional procurement.';
        } else if (st === 'Delivered') {
            if (appBy && !appBy.value.trim()) appBy.value = 'School Director / Administrator';
            if (appDate && !appDate.value) appDate.value = today;
            if (delivDate && !delivDate.value) delivDate.value = today;
            if (remarks && !remarks.value.trim()) remarks.value = 'Delivered complete and inspected; synced to Stockroom Inventory.';
        }
    }

    function applyTemplate(form, templateKey) {
        var tpl = PROCUREMENT_TEMPLATES[templateKey];
        if (!tpl || !form) return;

        var setVal = function (name, val) {
            var el = form.querySelector('[name="' + name + '"]');
            if (!el) return;
            if (el.tagName === 'SELECT') {
                modal.setSelectValue(el, val);
            } else {
                el.value = val;
            }
        };

        setVal('item_name', tpl.item_name);
        setVal('category', tpl.category);
        setVal('brand', tpl.brand);
        setVal('model', tpl.model);
        setVal('quantity', tpl.quantity);
        setVal('unit', tpl.unit);
        setVal('supplier', tpl.supplier);
        setVal('specifications', tpl.specifications);
        setVal('purpose', tpl.purpose);
    }

    document.addEventListener('click', function (e) {
        var tplBtn = e.target.closest('[data-proc-preset]');
        if (tplBtn) {
            e.preventDefault();
            var form = tplBtn.closest('form');
            if (form) applyTemplate(form, tplBtn.dataset.procPreset);
            return;
        }

        var purposeBtn = e.target.closest('[data-purpose-preset]');
        if (purposeBtn) {
            e.preventDefault();
            var pForm = purposeBtn.closest('form');
            if (pForm) {
                var pField = pForm.querySelector('[name="purpose"]');
                var text = PURPOSE_PRESETS[purposeBtn.dataset.purposePreset];
                if (pField && text) {
                    pField.value = pField.value.trim() ? (pField.value.trim() + ' ' + text) : text;
                }
            }
        }
    });

    function populateView(record) {
        viewModal.querySelectorAll('[data-procurement-view]').forEach(function (field) {
            var name = field.dataset.procurementView;
            var emptyText;
            if (name === 'quantity_unit') {
                field.textContent = String(record.quantity ?? 0) + ' ' + (record.unit || 'Unit');
                return;
            }
            if (['approved_by', 'approval_date'].includes(name)) {
                emptyText = 'Not Yet Approved';
            } else if (name === 'delivery_date') {
                emptyText = 'Not Yet Delivered';
            } else {
                emptyText = '—';
            }
            field.textContent = ['request_date', 'approval_date', 'delivery_date'].includes(name)
                ? modal.date(record[name], emptyText)
                : modal.value(record[name], emptyText);
        });
        document.getElementById('viewProcurementSubtitle').textContent = [record.procurement_id, record.item_name].filter(Boolean).join(' — ');
        modal.setStatus(document.getElementById('viewProcurementStatus'), record.status);
    }

    function populateEdit(record) {
        var values = {
            editProcurementRowID: record.id,
            editProcurementID: record.procurement_id,
            editProcurementItem: record.item_name,
            editProcurementBrand: record.brand,
            editProcurementModel: record.model,
            editProcurementSpecifications: record.specifications,
            editProcurementPurpose: record.purpose,
            editProcurementQuantity: record.quantity,
            editProcurementSupplier: record.supplier,
            editProcurementRequestedBy: record.requested_by,
            editProcurementRequestDate: record.request_date,
            editProcurementApprovedBy: record.approved_by,
            editProcurementApprovalDate: record.approval_date,
            editProcurementDeliveryDate: record.delivery_date,
            editProcurementRemarks: record.remarks
        };
        Object.keys(values).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.value = values[id] == null ? '' : values[id];
        });
        modal.setSelectValue(document.getElementById('editProcurementCategory'), record.category);
        modal.setSelectValue(document.getElementById('editProcurementUnit'), record.unit || 'Unit');
        modal.setSelectValue(document.getElementById('editProcurementStatus'), record.status);
        syncDeliveryDateRequirement(editStatus, editDeliveryDate);
    }

    if (addStatus) {
        addStatus.addEventListener('change', function () {
            syncDeliveryDateRequirement(addStatus, addDeliveryDate);
            handleStatusChange(addStatus, addForm);
        });
    }

    if (editStatus) {
        editStatus.addEventListener('change', function () {
            syncDeliveryDateRequirement(editStatus, editDeliveryDate);
            handleStatusChange(editStatus, document.getElementById('editProcurementForm'));
        });
    }

    function populateArchive(record) {
        if (!archiveModal) return;
        document.getElementById('archiveProcurementBusinessID').value = record.procurement_id || '';
        document.getElementById('archiveProcurementIDText').textContent = record.procurement_id || '—';
        document.getElementById('archiveProcurementStatusText').textContent = record.status || '—';
        document.getElementById('archiveProcurementItemText').textContent = record.item_name || '—';
        var reasonInput = document.getElementById('archiveProcurementReason');
        if (reasonInput) reasonInput.value = '';

        var notice = document.getElementById('archiveProcurementPolicyNotice');
        var confirmBtn = document.getElementById('confirmArchiveProcurementBtn');
        var deliveredQty = Number(record.delivered_quantity || 0);
        var isBlocked = deliveredQty > 0 || record.status === 'Approved' || record.status === 'Delivered';

        if (notice) {
            if (isBlocked) {
                notice.classList.add('is-danger');
                notice.innerHTML = '<strong>Archive Blocked:</strong> This request has status <em>' +
                    (record.status || '') +
                    '</em> and cannot be archived because Approved or Delivered procurement history is protected.';
            } else {
                notice.classList.remove('is-danger');
                notice.innerHTML = '<strong>Institutional Archive Policy:</strong> Only <em>Pending</em> or <em>Rejected</em> requests with zero delivered quantity may be archived.';
            }
        }
        if (confirmBtn) {
            confirmBtn.disabled = isBlocked;
            confirmBtn.textContent = isBlocked ? 'Blocked by Policy' : 'Confirm Archive';
        }
    }

    document.querySelectorAll('[data-procurement-action]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            var record = modal.readRowData(trigger);
            if (!record) return;

            if (trigger.dataset.procurementAction === 'view') {
                populateView(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(viewModal, trigger);
            } else if (trigger.dataset.procurementAction === 'edit') {
                populateEdit(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(editModal, trigger);
            } else if (trigger.dataset.procurementAction === 'archive' && archiveModal) {
                populateArchive(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(archiveModal, trigger);
            }
        });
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
            var idField = document.getElementById('procurementID');
            if (!idField || !addForm) return;

            addForm.reset();
            syncDeliveryDateRequirement(addStatus, addDeliveryDate);
            idField.value = '';

            var reqBy = addForm.querySelector('[name="requested_by"]');
            var reqDate = addForm.querySelector('[name="request_date"]');
            if (reqBy && addForm.dataset.defaultRequester) reqBy.value = addForm.dataset.defaultRequester;
            if (reqDate && addForm.dataset.today) reqDate.value = addForm.dataset.today;

            addButton.disabled = true;

            try {
                var response = await fetch('next_procurement_id.php', {
                    method: 'POST',
                    headers: {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                    cache: 'no-store'
                });
                if (!response.ok) throw new Error('Could not generate Procurement ID.');
                var data = await response.json();
                if (!data || typeof data.procurement_id !== 'string' || !data.procurement_id) throw new Error('Invalid Procurement ID response.');
                idField.value = data.procurement_id;
                modal.open(addModal, addButton);
            } catch (error) {
                alert('Could not generate a Procurement ID. Please try again.');
            } finally {
                addButton.disabled = false;
            }
        });
    }

    var filterForm = document.getElementById('procurementFilterForm');
    var statusFilter = document.getElementById('statusFilter');
    var supplierFilter = document.getElementById('supplierFilter');

    function submitFilters() {
        if (filterForm) filterForm.submit();
    }

    if (statusFilter) statusFilter.addEventListener('change', submitFilters);
    if (supplierFilter) supplierFilter.addEventListener('change', submitFilters);
})();
