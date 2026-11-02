(function () {
    'use strict';

    var modal = window.PCMSModal;
    var addModal = document.getElementById('auditModal');
    var viewModal = document.getElementById('viewAuditModal');
    var editModal = document.getElementById('editAuditModal');
    var deleteModal = document.getElementById('deleteAuditModal');
    var addForm = document.getElementById('addAuditForm');
    var editForm = document.getElementById('editAuditForm');
    var addButton = document.getElementById('openAuditModal');
    var editFromView = document.getElementById('editAuditFromView');
    var assetSelect = document.getElementById('auditAssetSelect');
    var currentRecord = null;

    function fillAssetFields() {
        if (!assetSelect) return;
        var option = assetSelect.options[assetSelect.selectedIndex];
        var nameInput = document.getElementById('auditAssetName');
        var categoryInput = document.getElementById('auditCategory');
        var custodianInput = document.getElementById('auditCustodian');
        var statusInput = document.getElementById('auditAssetStatus');
        var locationInput = document.getElementById('auditLocation');

        if (nameInput) nameInput.value = option ? option.dataset.name || '' : '';
        if (categoryInput) categoryInput.value = option ? option.dataset.category || '' : '';
        if (custodianInput) custodianInput.value = option ? option.dataset.custodian || '' : '';
        if (statusInput) statusInput.value = option ? option.dataset.status || '' : '';
        if (locationInput && option && option.value) {
            locationInput.value = option.dataset.location || '';
        }
    }
    if (assetSelect) assetSelect.addEventListener('change', fillAssetFields);

    function bindVerificationSuggestions(conditionId, custodianId, tagId, resultId) {
        var conditionEl = document.getElementById(conditionId);
        var custodianEl = document.getElementById(custodianId);
        var tagEl = document.getElementById(tagId);
        var resultEl = document.getElementById(resultId);
        if (!conditionEl || !custodianEl || !resultEl) return;

        function autoSuggestResult() {
            var cond = conditionEl.value;
            var cust = custodianEl.value;
            var tag = tagEl ? tagEl.value : '';

            if (cond === 'Cannot Locate') {
                resultEl.value = 'Missing';
            } else if (cond === 'Damaged / Needs Repair' || cond === 'Unserviceable / For Disposal') {
                resultEl.value = 'Damaged';
            } else if (
                cust === 'Custodian Mismatch / Unauthorized Transfer' ||
                tag === 'Missing Tag'
            ) {
                resultEl.value = 'For Investigation';
            } else if (
                (cond === 'Good / Operational' || cond === 'Fair / Minor Wear') &&
                (cust === 'Custodian Confirmed' || cust === 'In Stockroom / Unassigned')
            ) {
                resultEl.value = 'Verified';
            }
        }

        conditionEl.addEventListener('change', autoSuggestResult);
        custodianEl.addEventListener('change', autoSuggestResult);
        if (tagEl) tagEl.addEventListener('change', autoSuggestResult);
    }

    bindVerificationSuggestions('auditPhysicalCondition', 'auditCustodianVerified', 'auditTagVerified', 'auditResult');
    bindVerificationSuggestions('editAuditPhysicalCondition', 'editAuditCustodianVerified', 'editAuditTagVerified', 'editAuditResult');

    function populateView(record) {
        if (!viewModal) return;
        viewModal.querySelectorAll('[data-audit-view]').forEach(function (field) {
            var name = field.dataset.auditView;
            if (name === 'audit_date') {
                field.textContent = modal.date(record[name]);
            } else if (name === 'custodian_snap') {
                field.textContent = modal.value(record[name], 'Not Assigned');
            } else if (name === 'audited_location') {
                field.textContent = modal.value(record.audited_location || record.current_location, '—');
            } else if (name === 'tag_verified') {
                field.textContent = modal.value(record[name], 'Verified Intact');
            } else if (name === 'physical_condition') {
                field.textContent = modal.value(record[name], 'Good / Operational');
            } else if (name === 'custodian_verified') {
                field.textContent = modal.value(record[name], 'Custodian Confirmed');
            } else {
                field.textContent = modal.value(record[name], '—');
            }
        });
        document.getElementById('viewAuditSubtitle').textContent = [record.audit_id, record.asset_name_snap].filter(Boolean).join(' — ');
        modal.setStatus(document.getElementById('viewAuditStatus'), record.status);
    }

    function populateEdit(record) {
        document.getElementById('editAuditRowID').value = record.id || '';
        document.getElementById('editAuditAssetID').value = record.asset_id || '';
        document.getElementById('editAuditID').value = record.audit_id || '';
        document.getElementById('editAuditAsset').value = [record.asset_business_id, record.current_asset_name || record.asset_name_snap].filter(Boolean).join(' — ');
        document.getElementById('editAuditLocation').value = record.audited_location || record.current_location || '';
        document.getElementById('editAuditAuditor').value = record.auditor || '';
        document.getElementById('editAuditDate').value = record.audit_date || '';
        document.getElementById('editAuditSpecificFindings').value = record.specific_findings || '';
        document.getElementById('editAuditRemarks').value = record.remarks || '';
        modal.setSelectValue(document.getElementById('editAuditTagVerified'), record.tag_verified || 'Verified Intact');
        modal.setSelectValue(document.getElementById('editAuditPhysicalCondition'), record.physical_condition || 'Good / Operational');
        modal.setSelectValue(document.getElementById('editAuditCustodianVerified'), record.custodian_verified || 'Custodian Confirmed');
        modal.setSelectValue(document.getElementById('editAuditResult'), record.result || 'Verified');
        modal.setSelectValue(document.getElementById('editAuditStatus'), record.status || 'Scheduled');
    }

    function populateDelete(record) {
        document.getElementById('deleteAuditRowID').value = record.id || '';
        document.getElementById('deleteAuditIDText').textContent = record.audit_id || '—';
        document.getElementById('deleteAuditStatusText').textContent = record.status || '—';
        document.getElementById('deleteAuditAssetText').textContent = [record.asset_business_id, record.asset_name_snap].filter(Boolean).join(' — ');

        var notice = document.getElementById('deleteAuditPolicyNotice');
        var confirmBtn = document.getElementById('confirmDeleteAuditBtn');
        var isBlocked = record.status === 'Ongoing' || record.status === 'Completed';
        if (notice) {
            if (isBlocked) {
                notice.style.borderLeftColor = '#dc2626';
                notice.style.background = '#fef2f2';
                notice.innerHTML = '<strong>Delete Validation Blocked:</strong> This audit has status <em>' +
                    (record.status || '') +
                    '</em>. Ongoing or Completed audit records cannot be deleted because they serve as official physical verification evidence.';
            } else {
                notice.style.borderLeftColor = '#2563eb';
                notice.style.background = '#f8fafc';
                notice.innerHTML = '<strong>Institutional Delete Validation Policy:</strong> Only <em>Scheduled</em> audits that have not started may be deleted. Confirming will remove this scheduled audit entry.';
            }
        }
        if (confirmBtn) {
            confirmBtn.textContent = isBlocked ? 'Attempt Delete (Blocked by Policy)' : 'Confirm Delete';
        }
    }

    document.querySelectorAll('[data-audit-action]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            var record = modal ? modal.readRowData(trigger) : null;
            if (!record) return;
            if (trigger.dataset.auditAction === 'view') {
                populateView(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(viewModal, trigger);
            } else if (trigger.dataset.auditAction === 'edit') {
                populateEdit(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(editModal, trigger);
            } else if (trigger.dataset.auditAction === 'delete' && deleteModal) {
                populateDelete(record);
                event.preventDefault();
                currentRecord = record;
                modal.open(deleteModal, trigger);
            }
        });
    });

    if (editFromView) editFromView.addEventListener('click', function () {
        if (!currentRecord) return;
        populateEdit(currentRecord);
        modal.open(editModal, editFromView);
    });

    if (addButton) addButton.addEventListener('click', async function () {
        var idField = document.getElementById('auditID');
        if (!idField || !addForm) return;
        addForm.reset();
        fillAssetFields();
        idField.value = '';
        addButton.disabled = true;
        try {
            var response = await fetch('next_audit_id.php', {
                method: 'POST',
                headers: {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                cache: 'no-store'
            });
            if (!response.ok) throw new Error('Could not generate Audit ID.');
            var data = await response.json();
            if (!data || typeof data.audit_id !== 'string' || !data.audit_id) throw new Error('Invalid Audit ID response.');
            idField.value = data.audit_id;
            modal.open(addModal, addButton);
        } catch (error) {
            alert('Could not generate an Audit ID. Please try again.');
        } finally {
            addButton.disabled = false;
        }
    });

    var searchInput = document.getElementById('searchInput');
    var statusFilter = document.getElementById('statusFilter');
    var resultFilter = document.getElementById('resultFilter');
    function applyFilters() {
        var search = (searchInput ? searchInput.value : '').toLowerCase();
        var status = (statusFilter ? statusFilter.value : '').toLowerCase();
        var result = (resultFilter ? resultFilter.value : '').toLowerCase();
        document.querySelectorAll('#auditTable tbody tr.audit-row').forEach(function (row) {
            var rowText = row.textContent.toLowerCase();
            var rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            var rowResult = (row.getAttribute('data-result') || '').toLowerCase();

            var matchesSearch = !search || rowText.includes(search);
            var matchesStatus = !status || rowStatus === status;
            var matchesResult = !result || rowResult === result;
            row.style.display = matchesSearch && matchesStatus && matchesResult ? '' : 'none';
        });
    }
    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);
    if (resultFilter) resultFilter.addEventListener('change', applyFilters);
})();
