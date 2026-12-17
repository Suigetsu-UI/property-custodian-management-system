(function () {
    'use strict';

    var modal = window.PCMSModal;
    var addModal = document.getElementById('maintenanceModal');
    var viewModal = document.getElementById('viewMaintenanceModal');
    var editModal = document.getElementById('editMaintenanceModal');
    var archiveModal = document.getElementById('archiveMaintenanceModal');
    var permDeleteModal = document.getElementById('permanentDeleteMaintenanceModal');
    var addForm = document.getElementById('addMaintenanceForm');
    var editForm = document.getElementById('editMaintenanceForm');
    var addButton = document.getElementById('openMaintenanceModal');
    var editFromView = document.getElementById('editMaintenanceFromView');
    var assetSelect = document.getElementById('maintenanceAssetSelect');
    var currentRecord = null;

    var CHECKLIST_PRESETS = {
        preventive_it: "1. Internal dust cleaning & thermal fan inspection\n2. Power supply & cable safety verification\n3. OS / firmware update & antivirus check\n4. Display, keyboard, and port functional diagnostics",
        preventive_facility: "1. Structural stability & fastener tightening check\n2. Surface cleaning & protective coating inspection\n3. Moving parts lubrication & alignment check\n4. Safety compliance verification",
        corrective_repair: "1. Fault isolation & hardware diagnostic test\n2. Defective component replacement / repair\n3. Post-repair burn-in & safety verification\n4. Return-to-service operational sign-off"
    };

    function fillAssetFields() {
        if (!assetSelect) return;
        var option = assetSelect.options[assetSelect.selectedIndex];
        var nameInput = document.getElementById('maintenanceAssetName');
        var categoryInput = document.getElementById('maintenanceCategory');
        var custodianInput = document.getElementById('maintenanceCustodian');
        var statusInput = document.getElementById('maintenanceAssetStatus');
        if (nameInput) nameInput.value = option ? option.dataset.name || '' : '';
        if (categoryInput) categoryInput.value = option ? option.dataset.category || '' : '';
        if (custodianInput) custodianInput.value = option ? option.dataset.custodian || '' : '';
        if (statusInput) statusInput.value = option ? option.dataset.status || '' : '';
    }

    if (assetSelect) assetSelect.addEventListener('change', fillAssetFields);

    function computeNextDueDate(scheduledDateStr, frequency) {
        if (!scheduledDateStr || !frequency || frequency === 'One-Time') {
            return '';
        }
        var parts = scheduledDateStr.split('-');
        if (parts.length !== 3) return '';
        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1;
        var day = parseInt(parts[2], 10);
        if (isNaN(year) || isNaN(month) || isNaN(day)) return '';

        var monthsToAdd = 0;
        if (frequency === 'Monthly') monthsToAdd = 1;
        else if (frequency === 'Quarterly') monthsToAdd = 3;
        else if (frequency === 'Semi-Annual') monthsToAdd = 6;
        else if (frequency === 'Annual') monthsToAdd = 12;
        else return '';

        var targetDate = new Date(Date.UTC(year, month + monthsToAdd, day));
        var yyyy = targetDate.getUTCFullYear();
        var mm = String(targetDate.getUTCMonth() + 1).padStart(2, '0');
        var dd = String(targetDate.getUTCDate()).padStart(2, '0');
        return yyyy + '-' + mm + '-' + dd;
    }

    function bindScheduleAutoCalc(typeId, freqId, scheduledId, nextDueId) {
        var typeEl = document.getElementById(typeId);
        var freqEl = document.getElementById(freqId);
        var schedEl = document.getElementById(scheduledId);
        var nextEl = document.getElementById(nextDueId);
        if (!typeEl || !freqEl || !schedEl || !nextEl) return;

        function recalculate(triggeredByTypeChange) {
            if (triggeredByTypeChange) {
                if (typeEl.value === 'Preventive' && freqEl.value === 'One-Time') {
                    freqEl.value = 'Quarterly';
                } else if (typeEl.value === 'Corrective') {
                    freqEl.value = 'One-Time';
                }
            }
            if (typeEl.value === 'Preventive' && freqEl.value !== 'One-Time' && schedEl.value) {
                nextEl.value = computeNextDueDate(schedEl.value, freqEl.value);
            } else if (typeEl.value === 'Corrective' || freqEl.value === 'One-Time') {
                nextEl.value = '';
            }
        }

        typeEl.addEventListener('change', function () { recalculate(true); });
        freqEl.addEventListener('change', function () { recalculate(false); });
        schedEl.addEventListener('change', function () { recalculate(false); });
    }

    bindScheduleAutoCalc('maintenanceType', 'maintenanceFrequency', 'maintenanceDate', 'maintenanceNextDueDate');
    bindScheduleAutoCalc('editMaintenanceType', 'editMaintenanceFrequency', 'editMaintenanceDate', 'editMaintenanceNextDueDate');

    document.querySelectorAll('[data-checklist-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var presetKey = btn.getAttribute('data-checklist-preset');
            var targetId = btn.getAttribute('data-target');
            var targetEl = targetId ? document.getElementById(targetId) : null;
            if (targetEl && CHECKLIST_PRESETS[presetKey]) {
                targetEl.value = CHECKLIST_PRESETS[presetKey];
                targetEl.focus();
            }
        });
    });

    // Handle technician presets
    document.addEventListener('click', function (event) {
        var chip = event.target.closest('[data-tech-preset]');
        if (!chip) return;
        event.preventDefault();
        var targetId = chip.getAttribute('data-target') || 'maintenanceTechnician';
        var targetEl = document.getElementById(targetId);
        if (targetEl) {
            targetEl.value = chip.getAttribute('data-tech-preset');
            targetEl.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    function populateView(record) {
        if (!viewModal) return;
        viewModal.querySelectorAll('[data-maintenance-view]').forEach(function (field) {
            var name = field.dataset.maintenanceView;
            if (name === 'scheduled_date' || name === 'next_due_date') {
                field.textContent = record[name] ? modal.date(record[name]) : '—';
            } else if (name === 'current_custodian') {
                field.textContent = modal.value(record[name], 'Not Assigned');
            } else if (name === 'frequency') {
                field.textContent = modal.value(record[name], 'One-Time');
            } else {
                field.textContent = modal.value(record[name], '—');
            }
        });
        document.getElementById('viewMaintenanceSubtitle').textContent = [record.maintenance_id, record.current_asset_name].filter(Boolean).join(' — ');
        modal.setStatus(document.getElementById('viewMaintenanceStatus'), record.status);
    }

    function populateEdit(record) {
        document.getElementById('editMaintenanceRowID').value = record.id || '';
        document.getElementById('editMaintenanceAssetID').value = record.asset_id || '';
        document.getElementById('editMaintenanceID').value = record.maintenance_id || '';
        document.getElementById('editMaintenanceAsset').value = [record.asset_business_id, record.current_asset_name].filter(Boolean).join(' — ');
        document.getElementById('editMaintenanceDate').value = record.scheduled_date || '';
        document.getElementById('editMaintenanceNextDueDate').value = record.next_due_date || '';
        document.getElementById('editMaintenanceTechnician').value = record.assigned_technician || '';
        document.getElementById('editMaintenanceChecklist').value = record.maintenance_checklist || '';
        modal.setSelectValue(document.getElementById('editMaintenanceType'), record.maintenance_type || 'Preventive');
        modal.setSelectValue(document.getElementById('editMaintenanceFrequency'), record.frequency || 'One-Time');
        modal.setSelectValue(document.getElementById('editMaintenanceStatus'), record.status || 'Scheduled');
    }

    function populateArchive(record) {
        document.getElementById('archiveMaintenanceRowID').value = record.id || '';
        document.getElementById('archiveMaintenanceIDText').textContent = record.maintenance_id || '—';
        document.getElementById('archiveMaintenanceStatusText').textContent = record.status || '—';
        document.getElementById('archiveMaintenanceAssetText').textContent = [record.asset_business_id, record.current_asset_name].filter(Boolean).join(' — ');
        var reasonInput = document.getElementById('archiveMaintenanceReason');
        if (reasonInput) reasonInput.value = '';

        var notice = document.getElementById('archiveMaintenancePolicyNotice');
        var confirmBtn = document.getElementById('confirmArchiveMaintenanceBtn');
        var isBlocked = record.status === 'In Progress' || record.status === 'Completed';
        if (notice) {
            if (isBlocked) {
                notice.classList.add('is-danger');
                notice.innerHTML = '<strong>Archive Blocked:</strong> This record has status <em>' +
                    (record.status || '') +
                    '</em>. In-Progress or Completed maintenance records cannot be archived because they are part of the Asset\'s official maintenance history.';
            } else {
                notice.classList.remove('is-danger');
                notice.innerHTML = '<strong>Institutional Archive Policy:</strong> Only <em>Scheduled</em> maintenance entries that have not started may be archived. Confirming moves this schedule to Archive and recalculates Asset status.';
            }
        }
        if (confirmBtn) {
            confirmBtn.disabled = isBlocked;
            confirmBtn.textContent = isBlocked ? 'Blocked by Policy' : 'Confirm Archive';
        }
    }

    function populatePermDelete(record) {
        if (!permDeleteModal) return;
        document.getElementById('permDeleteMaintenanceRowID').value = record.id || '';
        document.getElementById('permDeleteMaintenanceIDText').textContent = record.maintenance_id || '—';
        document.getElementById('permDeleteMaintenanceStatusText').textContent = record.status || '—';
        document.getElementById('permDeleteMaintenanceAssetText').textContent = [record.asset_business_id, record.current_asset_name].filter(Boolean).join(' — ');
    }

    document.querySelectorAll('[data-maintenance-action]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            var record = modal ? modal.readRowData(trigger) : null;
            if (!record) return;
            if (trigger.dataset.maintenanceAction === 'view') {
                populateView(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(viewModal, trigger);
            } else if (trigger.dataset.maintenanceAction === 'edit') {
                populateEdit(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(editModal, trigger);
            } else if (trigger.dataset.maintenanceAction === 'archive' && archiveModal) {
                populateArchive(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(archiveModal, trigger);
            } else if (trigger.dataset.maintenanceAction === 'permanent-delete' && permDeleteModal) {
                populatePermDelete(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(permDeleteModal, trigger);
            }
        });
    });

    if (editFromView) editFromView.addEventListener('click', function () {
        if (!currentRecord) return;
        populateEdit(currentRecord);
        modal.open(editModal, editFromView);
    });

    if (addButton) addButton.addEventListener('click', async function () {
        var idField = document.getElementById('maintenanceID');
        if (!idField || !addForm) return;
        addForm.reset();
        fillAssetFields();
        var todayStr = new Date().toISOString().split('T')[0];
        var dateField = document.getElementById('maintenanceDate');
        if (dateField) {
            dateField.value = todayStr;
            var freqField = document.getElementById('maintenanceFrequency');
            var nextDueField = document.getElementById('maintenanceNextDueDate');
            if (freqField && nextDueField && freqField.value) {
                nextDueField.value = computeNextDueDate(todayStr, freqField.value);
            }
        }
        idField.value = '';
        addButton.disabled = true;
        try {
            var response = await fetch('next_maintenance_id.php', {
                method: 'POST',
                headers: {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                cache: 'no-store'
            });
            if (!response.ok) throw new Error('Could not generate Maintenance ID.');
            var data = await response.json();
            if (!data || typeof data.maintenance_id !== 'string' || !data.maintenance_id) throw new Error('Invalid Maintenance ID response.');
            idField.value = data.maintenance_id;
            modal.open(addModal, addButton);
        } catch (error) {
            alert('Could not generate a Maintenance ID. Please try again.');
        } finally {
            addButton.disabled = false;
        }
    });

    var searchInput = document.getElementById('searchInput');
    var typeFilter = document.getElementById('typeFilter');
    var frequencyFilter = document.getElementById('frequencyFilter');
    var statusFilter = document.getElementById('statusFilter');

    function applyFilters() {
        var search = (searchInput ? searchInput.value : '').toLowerCase();
        var typeVal = (typeFilter ? typeFilter.value : '').toLowerCase();
        var freqVal = (frequencyFilter ? frequencyFilter.value : '').toLowerCase();
        var statusVal = (statusFilter ? statusFilter.value : '').toLowerCase();

        document.querySelectorAll('#maintenanceTable tbody tr.maintenance-row').forEach(function (row) {
            var rowText = row.textContent.toLowerCase();
            var rowType = (row.getAttribute('data-type') || '').toLowerCase();
            var rowFreq = (row.getAttribute('data-frequency') || '').toLowerCase();
            var rowStatus = (row.getAttribute('data-status') || '').toLowerCase();

            var matchesSearch = !search || rowText.includes(search);
            var matchesType = !typeVal || rowType === typeVal;
            var matchesFreq = !freqVal || rowFreq === freqVal;
            var matchesStatus = !statusVal || rowStatus === statusVal;

            row.style.display = (matchesSearch && matchesType && matchesFreq && matchesStatus) ? '' : 'none';
        });
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (typeFilter) typeFilter.addEventListener('change', applyFilters);
    if (frequencyFilter) frequencyFilter.addEventListener('change', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);
})();
