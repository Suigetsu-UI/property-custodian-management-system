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

<div class="main-content">
<h1>Historical Activity Report</h1>
<hr>
<br>

<div class="pcms-official-report-header" style="border:2px solid #1e3a8a;border-radius:8px;padding:18px 22px;margin-bottom:20px;background:#f8fafc;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;border-bottom:1px solid #cbd5e1;padding-bottom:12px;margin-bottom:12px;">
        <div>
            <div style="font-size:1.15rem;font-weight:800;letter-spacing:0.03em;color:#1e3a8a;"><?= htmlspecialchars($signatories['institution_name']) ?></div>
            <div style="font-size:0.95rem;font-weight:600;color:#334155;"><?= htmlspecialchars($signatories['system_title']) ?></div>
            <div style="font-size:0.85rem;color:#475569;margin-top:2px;">Official Period-Bounded Property &amp; Custodianship Activity Report</div>
        </div>
        <div style="text-align:right;font-size:0.85rem;color:#334155;">
            <div><strong>Document Control No.:</strong> <code><?= htmlspecialchars($signatories['control_number']) ?></code></div>
            <div><strong>Date/Time Generated:</strong> <?= htmlspecialchars($signatories['generated_at']) ?></div>
            <div><strong>Validity Status:</strong> <span style="color:#166534;font-weight:700;">Verified Historical Record</span></div>
        </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;font-size:0.9rem;">
        <div><strong>Report Domain:</strong> <?= htmlspecialchars($type) ?></div>
        <div><strong>Reporting Period Covered:</strong> <?= htmlspecialchars($periodLabel) ?> (<?= htmlspecialchars($dateRange['start_date']) ?> to <?= htmlspecialchars($dateRange['end_date']) ?>)</div>
        <div><strong>Included Modules:</strong> <?= htmlspecialchars(implode(', ', getReportEventModules($type))) ?></div>
        <div><strong>Total Verified Events:</strong> <?= (int) $history['total_events'] ?></div>
    </div>
</div>

<details class="pcms-no-print" style="margin-bottom:20px;border:1px solid #cbd5e1;border-radius:8px;padding:12px 16px;background:#ffffff;">
    <summary style="cursor:pointer;font-weight:600;color:#1e3a8a;">Customize Official Signatories &amp; Designations Before Printing / Downloading</summary>
    <form method="GET" action="view_report.php" style="margin-top:12px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;align-items:end;">
        <input type="hidden" name="report_type" value="<?= htmlspecialchars($type) ?>">
        <input type="hidden" name="generated_by" value="<?= htmlspecialchars($generatedBy) ?>">
        <input type="hidden" name="report_period" value="<?= htmlspecialchars($reportPeriod) ?>">
        <input type="hidden" name="start_date" value="<?= htmlspecialchars($dateRange['start_date']) ?>">
        <input type="hidden" name="end_date" value="<?= htmlspecialchars($dateRange['end_date']) ?>">
        <div>
            <label style="display:block;font-size:0.8rem;font-weight:600;">Prepared By (Name)</label>
            <input type="text" name="prepared_by_name" value="<?= htmlspecialchars($signatories['prepared_by_name']) ?>" style="width:100%;">
        </div>
        <div>
            <label style="display:block;font-size:0.8rem;font-weight:600;">Prepared By (Title)</label>
            <input type="text" name="prepared_by_title" value="<?= htmlspecialchars($signatories['prepared_by_title']) ?>" style="width:100%;">
        </div>
        <div>
            <label style="display:block;font-size:0.8rem;font-weight:600;">Verified &amp; Checked By (Name)</label>
            <input type="text" name="verified_by_name" value="<?= htmlspecialchars($signatories['verified_by_name']) ?>" style="width:100%;">
        </div>
        <div>
            <label style="display:block;font-size:0.8rem;font-weight:600;">Verified &amp; Checked By (Title)</label>
            <input type="text" name="verified_by_title" value="<?= htmlspecialchars($signatories['verified_by_title']) ?>" style="width:100%;">
        </div>
        <div>
            <label style="display:block;font-size:0.8rem;font-weight:600;">Approved By (Name)</label>
            <input type="text" name="approved_by_name" value="<?= htmlspecialchars($signatories['approved_by_name']) ?>" style="width:100%;">
        </div>
        <div>
            <label style="display:block;font-size:0.8rem;font-weight:600;">Approved By (Title)</label>
            <input type="text" name="approved_by_title" value="<?= htmlspecialchars($signatories['approved_by_title']) ?>" style="width:100%;">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Apply Signatories</button>
        </div>
    </form>
</details>

<table class="asset-table">
<tr><th style="width:220px;">Report Name</th><td><?= htmlspecialchars($type . ' - ' . $periodLabel) ?></td></tr>
<tr><th>Document Control Number</th><td><code><?= htmlspecialchars($signatories['control_number']) ?></code></td></tr>
<tr><th>Report Type</th><td><?= htmlspecialchars($type) ?></td></tr>
<tr><th>Generated By</th><td><?= htmlspecialchars($signatories['prepared_by_name']) ?> (<?= htmlspecialchars($signatories['prepared_by_title']) ?>)</td></tr>
<tr><th>Date Generated</th><td><?= htmlspecialchars(getReportToday()) ?></td></tr>
<tr><th>Report Period</th><td><?= htmlspecialchars($reportPeriod) ?></td></tr>
<tr><th>Activity Period</th><td><?= htmlspecialchars($periodLabel) ?> (<?= htmlspecialchars($dateRange['start_date']) ?> to <?= htmlspecialchars($dateRange['end_date']) ?>)</td></tr>
<tr><th>Historical Events</th><td><?= (int) $history['total_events'] ?></td></tr>
<tr><th>Status</th><td>Generated</td></tr>
</table>

<br>
<h2>Period Activity</h2>
<p>
<strong><?= htmlspecialchars($periodLabel) ?></strong>
— every figure and timeline row below comes only from
<?= htmlspecialchars(implode(', ', getReportEventModules($type))) ?> events dated inside the selected period.
</p>

<table class="asset-table">
<?php foreach ($history['period_metrics'] as $label => $value): ?>
<tr>
<th><?= htmlspecialchars($label) ?></th>
<td><?= (int) $value > 0 && str_contains($label, 'Change') ? '+' : '' ?><?= (int) $value ?></td>
</tr>
<?php endforeach; ?>
</table>

<?php if ($type === 'Full System Report'): ?>
<br>
<h3>Events by Module</h3>
<table class="asset-table">
<?php foreach ($history['module_totals'] as $module => $count): ?>
<tr><th><?= htmlspecialchars($module) ?></th><td><?= (int) $count ?></td></tr>
<?php endforeach; ?>
<?php if (empty($history['module_totals'])): ?>
<tr><td colspan="2">No historical activity in this period.</td></tr>
<?php endif; ?>
</table>
<?php endif; ?>

<br>
<h3>Events by Type</h3>
<table class="asset-table">
<?php foreach ($history['event_type_totals'] as $eventType => $count): ?>
<tr><th><?= htmlspecialchars($eventType) ?></th><td><?= (int) $count ?></td></tr>
<?php endforeach; ?>
<?php if (empty($history['event_type_totals'])): ?>
<tr><td colspan="2">No historical activity in this period.</td></tr>
<?php endif; ?>
</table>

<br>
<h3>Activity Timeline</h3>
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
<td><?= htmlspecialchars($event['event_date']) ?></td>
<td><?= htmlspecialchars($event['module']) ?></td>
<td><?= htmlspecialchars($event['event_type']) ?></td>
<td>
<strong><?= htmlspecialchars($event['business_id']) ?></strong>
<?php if (!empty($event['record_name_snap'])): ?>
<br><?= htmlspecialchars($event['record_name_snap']) ?>
<?php endif; ?>
<?php if (!empty($event['related_business_id'])): ?>
<br><small>Related: <?= htmlspecialchars($event['related_business_id']) ?></small>
<?php endif; ?>
</td>
<td><?= htmlspecialchars(describePropertyEvent($event)) ?></td>
<td><?= !empty($event['performed_by']) ? htmlspecialchars($event['performed_by']) : 'System' ?></td>
</tr>
<?php endforeach; ?>
<?php if (empty($history['events'])): ?>
<tr><td colspan="6">No historical events were recorded for this report module and date range.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<br>
<section class="pcms-report-signatories" style="margin-top:24px;padding:20px 24px;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;page-break-inside:avoid;">
    <h3 style="margin-top:0;color:#1e3a8a;">Report Validity &amp; Official Signatories</h3>
    <p style="font-style:italic;color:#334155;font-size:0.9rem;margin-bottom:28px;">
        "<?= htmlspecialchars($signatories['validity_statement']) ?>"
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:24px;text-align:center;">
        <div style="padding:12px;">
            <div style="font-size:0.8rem;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:36px;">Prepared By</div>
            <div style="border-top:1px solid #1e293b;padding-top:8px;">
                <strong style="font-size:1rem;color:#0f172a;"><?= htmlspecialchars($signatories['prepared_by_name']) ?></strong>
                <div style="font-size:0.85rem;color:#475569;"><?= htmlspecialchars($signatories['prepared_by_title']) ?></div>
                <small style="color:#64748b;">Date Signed: <?= htmlspecialchars($signatories['date_signed']) ?></small>
            </div>
        </div>
        <div style="padding:12px;">
            <div style="font-size:0.8rem;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:36px;">Verified &amp; Checked By</div>
            <div style="border-top:1px solid #1e293b;padding-top:8px;">
                <strong style="font-size:1rem;color:#0f172a;"><?= htmlspecialchars($signatories['verified_by_name']) ?></strong>
                <div style="font-size:0.85rem;color:#475569;"><?= htmlspecialchars($signatories['verified_by_title']) ?></div>
                <small style="color:#64748b;">Date Signed: <?= htmlspecialchars($signatories['date_signed']) ?></small>
            </div>
        </div>
        <div style="padding:12px;">
            <div style="font-size:0.8rem;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:36px;">Approved By</div>
            <div style="border-top:1px solid #1e293b;padding-top:8px;">
                <strong style="font-size:1rem;color:#0f172a;"><?= htmlspecialchars($signatories['approved_by_name']) ?></strong>
                <div style="font-size:0.85rem;color:#475569;"><?= htmlspecialchars($signatories['approved_by_title']) ?></div>
                <small style="color:#64748b;">Date Signed: <?= htmlspecialchars($signatories['date_signed']) ?></small>
            </div>
        </div>
    </div>
</section>

<br>
<div class="pcms-no-print">
<a href="index.php" class="btn btn-primary">Back to Reports</a>
<a href="download_report.php?<?= htmlspecialchars($downloadQuery) ?>" class="btn btn-warning">Download</a>
<button type="button" class="btn btn-primary pcms-print-trigger" onclick="window.print()">Print</button>
</div>
</div>
</div>

<?php include "../../includes/footer.php"; ?>
