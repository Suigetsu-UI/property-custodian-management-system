<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/report_functions.php";

$type = trim($_GET['report_type'] ?? '');
$generatedBy = trim($_GET['generated_by'] ?? '');
$reportPeriod = trim($_GET['report_period'] ?? 'Monthly');
$dateRange = normalizeReportDateRange(
    $_GET['start_date'] ?? null,
    $_GET['end_date'] ?? null
);

if (!isAllowedReportType($type)) {
    header("Location: index.php");
    exit;
}

if (
    !in_array($reportPeriod, getAllowedReportPeriods(), true) ||
    $dateRange === null
) {
    header("Location: index.php?error=invalid_date_range");
    exit;
}

$signatories = buildReportSignatories([
    'report_type' => $type,
    'generated_by' => $generatedBy,
    'start_date' => $dateRange['start_date'],
    'end_date' => $dateRange['end_date'],
    'prepared_by_name' => $_GET['prepared_by_name'] ?? '',
    'prepared_by_title' => $_GET['prepared_by_title'] ?? '',
    'verified_by_name' => $_GET['verified_by_name'] ?? '',
    'verified_by_title' => $_GET['verified_by_title'] ?? '',
    'approved_by_name' => $_GET['approved_by_name'] ?? '',
    'approved_by_title' => $_GET['approved_by_title'] ?? '',
], $_SESSION['user'] ?? null);

if ($generatedBy === '' || $generatedBy === 'On Demand') {
    $generatedBy = $signatories['prepared_by_name'];
}

$history = generateHistoricalActivityReport(
    $type,
    $dateRange['start_date'],
    $dateRange['end_date']
);
$periodLabel = formatReportPeriodLabel(
    $reportPeriod,
    $dateRange['start_date'],
    $dateRange['end_date']
);
$downloadQuery = http_build_query([
    'report_type' => $type,
    'generated_by' => $generatedBy,
    'report_period' => $reportPeriod,
    'start_date' => $dateRange['start_date'],
    'end_date' => $dateRange['end_date'],
    'prepared_by_name' => $signatories['prepared_by_name'],
    'prepared_by_title' => $signatories['prepared_by_title'],
    'verified_by_name' => $signatories['verified_by_name'],
    'verified_by_title' => $signatories['verified_by_title'],
    'approved_by_name' => $signatories['approved_by_name'],
    'approved_by_title' => $signatories['approved_by_title'],
]);
$txtDownloadQuery = $downloadQuery . '&format=txt';
$csvDownloadQuery = $downloadQuery . '&format=csv';

include "../../includes/header.php";

?>

<style>
@media print {
    .pcms-no-print,
    .sidebar,
    .topbar,
    .pcms-print-trigger {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
}
</style>

<div class="layout">
<?php include "../../includes/sidebar.php"; ?>

<div class="main-content pcms-report-certificate">

<div class="pcms-no-print action-buttons pcms-action-bar" style="justify-content:space-between;margin-bottom:18px;">
    <a href="index.php" class="btn btn-primary">
        <i class="fas fa-arrow-left" aria-hidden="true"></i>
        <span>Back to Reports</span>
    </a>
    <div style="display:inline-flex;gap:8px;flex-wrap:wrap;">
        <a href="download_report.php?<?= htmlspecialchars($txtDownloadQuery) ?>" class="btn btn-warning">
            <i class="fas fa-download" aria-hidden="true"></i>
            <span>Download TXT</span>
        </a>
        <a href="download_report.php?<?= htmlspecialchars($csvDownloadQuery) ?>" class="btn btn-success">
            <i class="fas fa-file-csv" aria-hidden="true"></i>
            <span>Export CSV (Excel)</span>
        </a>
        <button type="button" class="btn btn-primary pcms-print-trigger" onclick="window.print()">
            <i class="fas fa-print" aria-hidden="true"></i>
            <span>Print Certificate</span>
        </button>
    </div>
</div>

<div class="pcms-certificate-sheet">

<div class="pcms-cert-banner">
    <div class="pcms-cert-school">
        <span class="pcms-cert-school-eyebrow"><?= htmlspecialchars($signatories['institution_name']) ?></span>
        <h2><?= htmlspecialchars($type) ?> — Official Activity Certificate</h2>
        <p><?= htmlspecialchars($signatories['system_title']) ?> &bull; Reporting Period: <strong><?= htmlspecialchars($periodLabel) ?></strong> (<?= htmlspecialchars($dateRange['start_date']) ?> to <?= htmlspecialchars($dateRange['end_date']) ?>)</p>
    </div>
    <div class="pcms-cert-control">
        <span>Document Control Number</span>
        <strong><?= htmlspecialchars($signatories['control_number']) ?></strong>
        <small class="pcms-cert-verified-badge">Verified Historical Record &bull; <?= htmlspecialchars($signatories['generated_at']) ?></small>
    </div>
</div>

<details class="pcms-no-print pcms-cert-details">
    <summary class="pcms-cert-summary">Customize Official Signatories &amp; Designations Before Printing / Downloading</summary>
    <form method="GET" action="view_report.php" style="margin-top:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;align-items:end;">
        <input type="hidden" name="report_type" value="<?= htmlspecialchars($type) ?>">
        <input type="hidden" name="generated_by" value="<?= htmlspecialchars($generatedBy) ?>">
        <input type="hidden" name="report_period" value="<?= htmlspecialchars($reportPeriod) ?>">
        <input type="hidden" name="start_date" value="<?= htmlspecialchars($dateRange['start_date']) ?>">
        <input type="hidden" name="end_date" value="<?= htmlspecialchars($dateRange['end_date']) ?>">
        <div class="pcms-filter-field">
            <label>Prepared By (Name)</label>
            <input type="text" name="prepared_by_name" value="<?= htmlspecialchars($signatories['prepared_by_name']) ?>">
        </div>
        <div class="pcms-filter-field">
            <label>Prepared By (Title)</label>
            <input type="text" name="prepared_by_title" value="<?= htmlspecialchars($signatories['prepared_by_title']) ?>">
        </div>
        <div class="pcms-filter-field">
            <label>Verified &amp; Checked By (Name)</label>
            <input type="text" name="verified_by_name" value="<?= htmlspecialchars($signatories['verified_by_name']) ?>">
        </div>
        <div class="pcms-filter-field">
            <label>Verified &amp; Checked By (Title)</label>
            <input type="text" name="verified_by_title" value="<?= htmlspecialchars($signatories['verified_by_title']) ?>">
        </div>
        <div class="pcms-filter-field">
            <label>Approved By (Name)</label>
            <input type="text" name="approved_by_name" value="<?= htmlspecialchars($signatories['approved_by_name']) ?>">
        </div>
        <div class="pcms-filter-field">
            <label>Approved By (Title)</label>
            <input type="text" name="approved_by_title" value="<?= htmlspecialchars($signatories['approved_by_title']) ?>">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Apply Signatories</button>
        </div>
    </form>
</details>

<table class="asset-table">
<tr><th style="width:220px;">Report Name</th><td><?= htmlspecialchars($type . ' - ' . $periodLabel) ?></td></tr>
<tr><th>Document Control Number</th><td><span class="pcms-id-pill"><?= htmlspecialchars($signatories['control_number']) ?></span></td></tr>
<tr><th>Report Type</th><td><?= htmlspecialchars($type) ?></td></tr>
<tr><th>Generated By</th><td><?= htmlspecialchars($signatories['prepared_by_name']) ?> (<?= htmlspecialchars($signatories['prepared_by_title']) ?>)</td></tr>
<tr><th>Date Generated</th><td><?= htmlspecialchars(getReportToday()) ?></td></tr>
<tr><th>Report Period</th><td><?= htmlspecialchars($reportPeriod) ?></td></tr>
<tr><th>Activity Period</th><td><?= htmlspecialchars($periodLabel) ?> (<?= htmlspecialchars($dateRange['start_date']) ?> to <?= htmlspecialchars($dateRange['end_date']) ?>)</td></tr>
<tr><th>Historical Events</th><td><?= (int) $history['total_events'] ?></td></tr>
<tr><th>Status</th><td><span class="pcms-status-badge" data-status="completed">Generated</span></td></tr>
</table>

<div>
    <h3 class="pcms-cert-section-title">Period Activity</h3>
    <p class="pcms-cert-section-desc">
        <strong><?= htmlspecialchars($periodLabel) ?></strong>
        — every figure and timeline row below comes only from
        <?= htmlspecialchars(implode(', ', getReportEventModules($type))) ?> events dated inside the selected period.
    </p>

    <table class="asset-table">
    <?php foreach ($history['period_metrics'] as $label => $value): ?>
    <tr>
    <th><?= htmlspecialchars($label) ?></th>
    <td><strong><?= (int) $value > 0 && str_contains($label, 'Change') ? '+' : '' ?><?= (int) $value ?></strong></td>
    </tr>
    <?php endforeach; ?>
    </table>
</div>

<?php if ($type === 'Full System Report'): ?>
<div>
    <h3 class="pcms-cert-section-title">Events by Module</h3>
    <table class="asset-table">
    <?php foreach ($history['module_totals'] as $module => $count): ?>
    <tr><th><?= htmlspecialchars($module) ?></th><td><strong><?= (int) $count ?></strong></td></tr>
    <?php endforeach; ?>
    <?php if (empty($history['module_totals'])): ?>
    <tr><td colspan="2">No historical activity in this period.</td></tr>
    <?php endif; ?>
    </table>
</div>
<?php endif; ?>

<div>
    <h3 class="pcms-cert-section-title">Events by Type</h3>
    <table class="asset-table">
    <?php foreach ($history['event_type_totals'] as $eventType => $count): ?>
    <tr><th><?= htmlspecialchars($eventType) ?></th><td><strong><?= (int) $count ?></strong></td></tr>
    <?php endforeach; ?>
    <?php if (empty($history['event_type_totals'])): ?>
    <tr><td colspan="2">No historical activity in this period.</td></tr>
    <?php endif; ?>
    </table>
</div>

<div>
    <h3 class="pcms-cert-section-title">Activity Timeline</h3>
    <div class="pcms-table-scroll">
    <table class="asset-table">
    <thead>
    <tr>
    <th>Date</th>
    <th>Module</th>
    <th>Event</th>
    <th>Record</th>
    <th>Change / Outcome</th>
    <th>Performed By</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($history['events'] as $event): ?>
    <tr>
    <td class="pcms-nowrap"><?= htmlspecialchars($event['event_date']) ?></td>
    <td class="pcms-nowrap"><?= htmlspecialchars($event['module']) ?></td>
    <td class="pcms-nowrap"><span class="pcms-check-pill"><?= htmlspecialchars($event['event_type']) ?></span></td>
    <td>
    <span class="pcms-id-pill"><?= htmlspecialchars($event['business_id']) ?></span>
    <?php if (!empty($event['record_name_snap'])): ?>
    <span class="pcms-cell-title" style="margin-top:3px;"><?= htmlspecialchars($event['record_name_snap']) ?></span>
    <?php endif; ?>
    <?php if (!empty($event['related_business_id'])): ?>
    <span class="pcms-cell-meta">Related: <?= htmlspecialchars($event['related_business_id']) ?></span>
    <?php endif; ?>
    </td>
    <td><?= htmlspecialchars(describePropertyEvent($event)) ?></td>
    <td class="pcms-nowrap"><?= !empty($event['performed_by']) ? htmlspecialchars($event['performed_by']) : 'System' ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($history['events'])): ?>
    <tr><td colspan="6">No historical events were recorded for this report module and date range.</td></tr>
    <?php endif; ?>
    </tbody>
    </table>
    </div>
</div>

<section class="pcms-report-signatories">
    <h3 class="pcms-cert-section-title">Report Validity &amp; Official Signatories</h3>
    <p class="pcms-signatory-validity">
        "<?= htmlspecialchars($signatories['validity_statement']) ?>"
    </p>
    <div class="pcms-signatory-grid">
        <div class="pcms-signatory-card">
            <div class="pcms-signatory-role">Prepared By</div>
            <div class="pcms-signatory-line">
                <strong class="pcms-signatory-name"><?= htmlspecialchars($signatories['prepared_by_name']) ?></strong>
                <div class="pcms-signatory-title"><?= htmlspecialchars($signatories['prepared_by_title']) ?></div>
                <small class="pcms-signatory-date">Date Signed: <?= htmlspecialchars($signatories['date_signed']) ?></small>
            </div>
        </div>
        <div class="pcms-signatory-card">
            <div class="pcms-signatory-role">Verified &amp; Checked By</div>
            <div class="pcms-signatory-line">
                <strong class="pcms-signatory-name"><?= htmlspecialchars($signatories['verified_by_name']) ?></strong>
                <div class="pcms-signatory-title"><?= htmlspecialchars($signatories['verified_by_title']) ?></div>
                <small class="pcms-signatory-date">Date Signed: <?= htmlspecialchars($signatories['date_signed']) ?></small>
            </div>
        </div>
        <div class="pcms-signatory-card">
            <div class="pcms-signatory-role">Approved By</div>
            <div class="pcms-signatory-line">
                <strong class="pcms-signatory-name"><?= htmlspecialchars($signatories['approved_by_name']) ?></strong>
                <div class="pcms-signatory-title"><?= htmlspecialchars($signatories['approved_by_title']) ?></div>
                <small class="pcms-signatory-date">Date Signed: <?= htmlspecialchars($signatories['date_signed']) ?></small>
            </div>
        </div>
    </div>
</section>
</div>

<div class="pcms-no-print action-buttons pcms-action-bar" style="justify-content:flex-start;">
    <a href="index.php" class="btn btn-primary">
        <i class="fas fa-arrow-left" aria-hidden="true"></i>
        <span>Back to Reports</span>
    </a>
    <a href="download_report.php?<?= htmlspecialchars($txtDownloadQuery) ?>" class="btn btn-warning">
        <i class="fas fa-download" aria-hidden="true"></i>
        <span>Download TXT</span>
    </a>
    <a href="download_report.php?<?= htmlspecialchars($csvDownloadQuery) ?>" class="btn btn-success">
        <i class="fas fa-file-csv" aria-hidden="true"></i>
        <span>Export CSV (Excel)</span>
    </a>
    <button type="button" class="btn btn-primary pcms-print-trigger" onclick="window.print()">
        <i class="fas fa-print" aria-hidden="true"></i>
        <span>Print Certificate</span>
    </button>
</div>
</div>
</div>

<?php include "../../includes/footer.php"; ?>
