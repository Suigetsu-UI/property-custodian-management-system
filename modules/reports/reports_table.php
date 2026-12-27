<?php

require_once __DIR__ . "/../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/report_functions.php";

$search =
    strtolower(
        trim($_GET['search'] ?? '')
    );

$selectedType =
    trim($_GET['report_type'] ?? '');

$descriptions = [
    'Asset Report' =>
        'Asset Registry events that occurred inside the selected reporting period.',

    'Inventory Report' =>
        'Inventory additions, adjustments, and movements inside the selected reporting period.',

    'Maintenance Report' =>
        'Maintenance lifecycle events that occurred inside the selected reporting period.',

    'Procurement Report' =>
        'Procurement events that occurred inside the selected reporting period.',

    'Audit Report' =>
        'Audit lifecycle and finding events inside the selected reporting period.',

    'Full System Report' =>
        'Combined dated activity from all supported modules inside the selected reporting period.'
];

$reportCodes = [
    'Asset Report' => 'RPT-AST',
    'Inventory Report' => 'RPT-INV',
    'Maintenance Report' => 'RPT-MNT',
    'Procurement Report' => 'RPT-PRC',
    'Audit Report' => 'RPT-AUD',
    'Full System Report' => 'RPT-ALL',
];

$reportRows = [];
$defaultDateRange = getDefaultReportDateRange();
$defaultSignatories = buildReportSignatories($_GET, $_SESSION['user'] ?? null);

foreach (getAllowedReportTypes() as $reportType) {

    if (
        $selectedType !== '' &&
        $reportType !== $selectedType
    ) {
        continue;
    }

    $description =
        $descriptions[$reportType] ?? '';

    if (
        $search !== '' &&
        strpos(
            strtolower(
                $reportType . ' ' . $description
            ),
            $search
        ) === false
    ) {
        continue;
    }

    $reportRows[] = [
        'code' => $reportCodes[$reportType] ?? 'RPT-GEN',
        'report_type' => $reportType,
        'modules' => implode(', ', getReportEventModules($reportType)),
        'description' => $description
    ];
}

?>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="Available reports" tabindex="0">
<table
    class="asset-table pcms-mobile-card-table"
    id="reportTable"
>

<thead>

<tr>

<th>Code</th>
<th>Report Type &amp; Scope</th>
<th>Description</th>
<th>Actions</th>

</tr>

</thead>

<tbody>

<?php foreach ($reportRows as $report): ?>

<tr class="report-row">

<td class="pcms-nowrap">
    <span class="pcms-id-pill"><?= htmlspecialchars($report['code']) ?></span>
</td>

<td>
    <span class="pcms-cell-title"><?= htmlspecialchars($report['report_type']) ?></span>
    <span class="pcms-cell-meta">Scope: <?= htmlspecialchars($report['modules']) ?></span>
</td>

<td>
<?= htmlspecialchars($report['description']) ?>
</td>

<td class="actions-cell">
<div class="action-buttons pcms-action-bar">

<?php

$query = http_build_query([
    'report_type' => $report['report_type'],
    'report_period' => $defaultDateRange['report_period'],
    'start_date' => $defaultDateRange['start_date'],
    'end_date' => $defaultDateRange['end_date'],
    'prepared_by_name' => $defaultSignatories['prepared_by_name'],
    'prepared_by_title' => $defaultSignatories['prepared_by_title'],
    'verified_by_name' => $defaultSignatories['verified_by_name'],
    'verified_by_title' => $defaultSignatories['verified_by_title'],
    'approved_by_name' => $defaultSignatories['approved_by_name'],
    'approved_by_title' => $defaultSignatories['approved_by_title'],
]);

?>

<a
    href="view_report.php?<?= htmlspecialchars($query) ?>"
    class="btn pcms-btn-view"
    data-report-action="view"
    data-report-type="<?= htmlspecialchars($report['report_type']) ?>"
>
    <i class="fas fa-eye" aria-hidden="true"></i>
    <span>View</span>
</a>

<a
    href="download_report.php?<?= htmlspecialchars($query . '&format=txt') ?>"
    class="btn btn-warning pcms-icon-btn pcms-icon-btn--edit"
    data-report-action="download"
    title="Download TXT Report"
    aria-label="Download TXT Report"
>
    <i class="fas fa-download" aria-hidden="true"></i>
    <span>Download</span>
</a>

<a
    href="download_report.php?<?= htmlspecialchars($query . '&format=csv') ?>"
    class="btn btn-success pcms-icon-btn pcms-icon-btn--csv"
    data-report-action="download-csv"
    title="Export CSV (Excel)"
    aria-label="Export CSV (Excel)"
>
    <i class="fas fa-file-csv" aria-hidden="true"></i>
    <span>CSV</span>
</a>

</div>
</td>

</tr>

<?php endforeach; ?>

<?php if (empty($reportRows)): ?>

<tr>

<td
    colspan="4"
    style="text-align:center; padding:40px;"
>
No reports found.
</td>

</tr>

<?php endif; ?>

</tbody>

</table>
</div>
