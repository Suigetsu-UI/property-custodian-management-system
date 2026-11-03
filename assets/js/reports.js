(function () {
    'use strict';

    var modal = window.PCMSModal;
    var generateModal = document.getElementById('reportModal');
    var viewModal = document.getElementById('viewReportModal');
    var generateButton = document.getElementById('openReportModal');
    var generateForm = document.getElementById('generateReportForm');
    var previewBody = document.getElementById('reportPreviewBody');
    var previewTitle = document.getElementById('viewReportTitle');
    var previewSubtitle = document.getElementById('viewReportSubtitle');
    var previewDownload = document.getElementById('reportPreviewDownload');
    var previewPrint = document.getElementById('reportPreviewPrint');
    var reportPeriod = document.getElementById('reportPeriod');
    var reportPeriodFields = document.querySelectorAll('[data-report-period-field]');
    var reportStartDate = document.getElementById('reportStartDate');
    var reportEndDate = document.getElementById('reportEndDate');
    var generatedByInput = document.getElementById('reportGeneratedBy');
    var preparedByNameInput = document.getElementById('reportPreparedByName');

    if (generatedByInput && preparedByNameInput) {
        generatedByInput.addEventListener('input', function () {
            preparedByNameInput.value = generatedByInput.value;
        });
    }

    function readQuickSignatoryParams() {
        var params = {};
        var mapping = {
            prepared_by_name: 'quickPreparedByName',
            prepared_by_title: 'quickPreparedByTitle',
            verified_by_name: 'quickVerifiedByName',
            verified_by_title: 'quickVerifiedByTitle',
            approved_by_name: 'quickApprovedByName',
            approved_by_title: 'quickApprovedByTitle'
        };
        Object.keys(mapping).forEach(function (key) {
            var el = document.getElementById(mapping[key]);
            if (el && el.value.trim() !== '') {
                params[key] = el.value.trim();
            }
        });
        return params;
    }

    function withQuickSignatories(rawUrl) {
        try {
            var urlObj = new URL(rawUrl, window.location.href);
            var quick = readQuickSignatoryParams();
            Object.keys(quick).forEach(function (key) {
                urlObj.searchParams.set(key, quick[key]);
            });
            return urlObj.toString();
        } catch (err) {
            return rawUrl;
        }
    }

    function syncQuickSignatoriesToModal() {
        var quick = readQuickSignatoryParams();
        var modalMap = {
            prepared_by_name: 'reportPreparedByName',
            prepared_by_title: 'reportPreparedByTitle',
            verified_by_name: 'reportVerifiedByName',
            verified_by_title: 'reportVerifiedByTitle',
            approved_by_name: 'reportApprovedByName',
            approved_by_title: 'reportApprovedByTitle'
        };
        Object.keys(modalMap).forEach(function (key) {
            var el = document.getElementById(modalMap[key]);
            if (el && quick[key]) {
                el.value = quick[key];
            }
        });
        if (generatedByInput && quick.prepared_by_name) {
            generatedByInput.value = quick.prepared_by_name;
        }
    }

    var presetSAABtn = document.getElementById('presetSignatoriesSAA');
    if (presetSAABtn) {
        presetSAABtn.addEventListener('click', function (e) {
            e.preventDefault();
            var verName = document.getElementById('reportVerifiedByName');
            var verTitle = document.getElementById('reportVerifiedByTitle');
            var appName = document.getElementById('reportApprovedByName');
            var appTitle = document.getElementById('reportApprovedByTitle');
            if (verName) verName.value = 'Sr. Maria Teresa Gomez, OP';
            if (verTitle) verTitle.value = 'School Treasurer';
            if (appName) appName.value = 'Directress & School Principal';
            if (appTitle) appTitle.value = 'Office of the Principal';
        });
    }

    var presetAuditBtn = document.getElementById('presetSignatoriesAudit');
    if (presetAuditBtn) {
        presetAuditBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var verName = document.getElementById('reportVerifiedByName');
            var verTitle = document.getElementById('reportVerifiedByTitle');
            var appName = document.getElementById('reportApprovedByName');
            var appTitle = document.getElementById('reportApprovedByTitle');
            if (verName) verName.value = 'Commission on Audit / External Reviewer';
            if (verTitle) verTitle.value = 'Independent Auditor';
            if (appName) appName.value = 'Board of Trustees';
            if (appTitle) appTitle.value = 'Audit Committee Chairperson';
        });
    }

    function syncPeriodFields() {
        if (!reportPeriod) return;

        var selectedPeriod = reportPeriod.value;

        reportPeriodFields.forEach(function (field) {
            var periods = field.dataset.reportPeriodField.split(/\s+(?=[A-Z])/);
            var visible = periods.includes(selectedPeriod) ||
                field.dataset.reportPeriodField === selectedPeriod;

            field.hidden = !visible;

            field.querySelectorAll('input, select').forEach(function (input) {
                input.disabled = !visible;
                input.required = visible;
            });
        });

        validateDateRange();
    }

    function validateDateRange() {
        if (!reportStartDate || !reportEndDate) return true;

        if (reportPeriod && reportPeriod.value !== 'Custom Date Range') {
            reportEndDate.setCustomValidity('');
            return true;
        }

        var invalid = Boolean(
            reportStartDate.value &&
            reportEndDate.value &&
            reportStartDate.value > reportEndDate.value
        );

        reportEndDate.setCustomValidity(
            invalid ? 'End Date must be on or after Start Date.' : ''
        );

        return !invalid;
    }

    function loadingMarkup() {
        return '<div class="pcms-report-loading"><span class="pcms-loading-spinner" aria-hidden="true"></span><strong>Loading report…</strong></div>';
    }

    async function loadReport(url, options, reportType, opener) {
        previewTitle.textContent = reportType || 'Report Preview';
        previewSubtitle.textContent = 'Loading period-bounded historical activity report…';
        previewBody.innerHTML = loadingMarkup();
        previewDownload.href = url.replace('view_report.php', 'download_report.php');
        modal.open(viewModal, opener);

        var response = await fetch(url, options || {cache: 'no-store'});
        if (!response.ok) throw new Error('Could not load report.');

        var html = await response.text();
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var content = parsed.querySelector('.main-content');
        if (!content) throw new Error('Invalid report response.');

        var heading = content.querySelector('h1');
        if (heading) heading.remove();
        var divider = content.querySelector('hr');
        if (divider) divider.remove();

        var activityPeriod = '';
        content.querySelectorAll('tr').forEach(function (row) {
            var headingCell = row.querySelector('th');
            var valueCell = row.querySelector('td');
            if (
                !activityPeriod &&
                headingCell &&
                valueCell &&
                headingCell.textContent.trim() === 'Activity Period'
            ) {
                activityPeriod = valueCell.textContent.trim();
            }
        });

        content.querySelectorAll('a').forEach(function (link) {
            var text = link.textContent.trim().toLowerCase();
            if (text.includes('download')) {
                previewDownload.href = link.getAttribute('href') || previewDownload.href;
                link.remove();
            } else if (text.includes('back')) {
                link.remove();
            }
        });

        content.querySelectorAll('.pcms-print-trigger').forEach(function (button) {
            button.remove();
        });

        previewBody.innerHTML = content.innerHTML;
        previewSubtitle.textContent = (reportType || 'Report') +
            (activityPeriod ? ' — activity from ' + activityPeriod : ' — verified historical activity');
    }

    if (generateButton) generateButton.addEventListener('click', function () {
        generateForm.reset();
        syncQuickSignatoriesToModal();
        syncPeriodFields();
        modal.open(generateModal, generateButton);
    });

    if (reportPeriod) reportPeriod.addEventListener('change', syncPeriodFields);

    if (reportStartDate) reportStartDate.addEventListener('change', validateDateRange);
    if (reportEndDate) reportEndDate.addEventListener('change', validateDateRange);

    if (previewPrint) previewPrint.addEventListener('click', function () {
        window.print();
    });

    document.querySelectorAll('.pcms-print-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });

    document.querySelectorAll('[data-report-action="view"]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            var targetUrl = withQuickSignatories(trigger.href);
            loadReport(targetUrl, {cache: 'no-store'}, trigger.dataset.reportType, trigger).catch(function () {
                window.location.href = targetUrl;
            });
        });
    });

    document.querySelectorAll('[data-report-action="download"]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            trigger.href = withQuickSignatories(trigger.href);
        });
    });

    if (generateForm) generateForm.addEventListener('submit', function (event) {
        if (!validateDateRange()) {
            event.preventDefault();
            reportEndDate.reportValidity();
            return;
        }

        event.preventDefault();
        var formData = new FormData(generateForm);
        var reportType = formData.get('report_type');
        loadReport(
            generateForm.action,
            {method: 'POST', body: formData, cache: 'no-store'},
            reportType,
            generateButton
        ).catch(function () {
            generateForm.submit();
        });
    });

    var searchInput = document.getElementById('searchInput');
    var reportTypeFilter = document.getElementById('reportType');
    function applyFilters() {
        var search = (searchInput ? searchInput.value : '').toLowerCase();
        var reportType = (reportTypeFilter ? reportTypeFilter.value : '').toLowerCase();
        document.querySelectorAll('#reportTable tbody tr.report-row').forEach(function (row) {
            var type = row.cells[0].textContent.toLowerCase().trim();
            var description = row.cells[1].textContent.toLowerCase();
            var matchesSearch = type.includes(search) || description.includes(search);
            var matchesType = !reportType || type === reportType;
            row.style.display = matchesSearch && matchesType ? '' : 'none';
        });
    }
    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (reportTypeFilter) reportTypeFilter.addEventListener('change', applyFilters);

    syncPeriodFields();
})();
