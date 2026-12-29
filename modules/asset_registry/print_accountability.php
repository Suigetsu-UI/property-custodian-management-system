<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$assetId = propertyCoreBusinessId($_GET['asset_id'] ?? null, 'AST');
if ($assetId === null) {
    header('Location: index.php?error=not_found');
    exit;
}

try {
    $asset = getPropertyCoreServiceClient()->findAsset($assetId);
} catch (Throwable $error) {
    header('Location: index.php?error=' . rawurlencode(assetGatewayErrorKey($error)));
    exit;
}

if (($asset['archived_at'] ?? null) !== null) {
    header('Location: index.php?error=archived');
    exit;
}

$todayManila = pcmsToday();
$nowManila = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$dateStamp = $nowManila->format('Ymd');
$refSuffix = strtoupper(substr(hash('sha256', $assetId . '|' . $dateStamp), 0, 6));
$parReference = 'SAAC-PAR-' . $dateStamp . '-' . $refSuffix;
$generatedLabel = $nowManila->format('F j, Y \a\t h:i A');

$brand = trim((string) ($asset['brand'] ?? ''));
$model = trim((string) ($asset['model'] ?? ''));
$brandModel = trim(implode(' / ', array_filter([$brand, $model], static fn (string $v): bool => $v !== '')));
if ($brandModel === '') {
    $brandModel = '—';
}

$purchaseCostRaw = $asset['purchase_cost'] ?? null;
$purchaseCostFormatted = ($purchaseCostRaw !== null && $purchaseCostRaw !== '' && is_numeric($purchaseCostRaw) && (float) $purchaseCostRaw > 0)
    ? '₱' . number_format((float) $purchaseCostRaw, 2)
    : 'Not Recorded';

$custodianName = trim((string) ($asset['custodian'] ?? ''));
$employeeId = trim((string) ($asset['employee_id'] ?? ''));
$department = trim((string) ($asset['department'] ?? ''));
$dateAssigned = trim((string) ($asset['date_assigned'] ?? ''));
$hasCustodian = $custodianName !== '';

$specs = trim((string) ($asset['specifications'] ?? ''));
$serial = trim((string) ($asset['serial_number'] ?? ''));
$acqDate = trim((string) ($asset['acquisition_date'] ?? ''));
$location = trim((string) ($asset['location'] ?? ''));
$status = trim((string) ($asset['status'] ?? 'Available'));
$category = trim((string) ($asset['category'] ?? '—'));
$assetName = trim((string) ($asset['asset_name'] ?? '—'));

$issuedByName = trim((string) ($_SESSION['user']['name'] ?? ''));
$issuedByTitle = trim((string) ($_SESSION['user']['role'] ?? '')) ?: 'Property Custodian';

include __DIR__ . '/../../includes/header.php';
?>

<style>
.pcms-par-page {
    max-width: 860px;
    margin: 0 auto;
}

.pcms-par-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 16px;
}

.pcms-par-toolbar-group {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 8px;
}

.pcms-par-sheet {
    background: #ffffff;
    color: #111827;
    border: 1px solid #d8c8d4;
    border-radius: 14px;
    padding: 26px 28px 24px;
    box-shadow: 0 10px 30px rgba(43, 18, 34, 0.08);
    font-family: 'Inter', 'Segoe UI', Roboto, Arial, sans-serif;
    line-height: 1.38;
}

.pcms-par-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 14px;
    border-bottom: 2.5px solid #3a0a2e;
    margin-bottom: 14px;
}

.pcms-par-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.pcms-par-logo {
    width: 56px;
    height: 56px;
    object-fit: contain;
    flex-shrink: 0;
}

.pcms-par-school {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: #2b1222;
}

.pcms-par-system {
    margin: 2px 0 0;
    font-size: 12px;
    font-weight: 600;
    color: #6b7280;
}

.pcms-par-meta {
    text-align: right;
    flex-shrink: 0;
    font-size: 11px;
    color: #374151;
}

.pcms-par-meta-ref {
    display: inline-block;
    margin-top: 2px;
    padding: 3px 8px;
    border: 1px solid #3a0a2e;
    border-radius: 5px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    font-weight: 700;
    color: #3a0a2e;
}

.pcms-par-title-band {
    text-align: center;
    padding: 7px 12px;
    margin-bottom: 14px;
    background: #faf5f8;
    border: 1px solid #e5d5e1;
    border-radius: 6px;
}

.pcms-par-title-band h1 {
    margin: 0;
    font-size: 14.5px;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #3a0a2e;
}

.pcms-par-title-band p {
    margin: 2px 0 0;
    font-size: 11px;
    color: #4b5563;
}

.pcms-par-section {
    margin-bottom: 14px;
}

.pcms-par-section-title {
    margin: 0 0 6px;
    padding-bottom: 4px;
    border-bottom: 1px solid #d1d5db;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #3a0a2e;
}

.pcms-par-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.pcms-par-table th,
.pcms-par-table td {
    border: 1px solid #d1d5db;
    padding: 6px 9px;
    text-align: left;
    vertical-align: top;
}

.pcms-par-table th {
    width: 19%;
    background: #f9fafb;
    color: #374151;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.pcms-par-table td {
    width: 31%;
    color: #111827;
    font-weight: 500;
}

.pcms-par-table td strong {
    font-weight: 700;
}

.pcms-par-unassigned {
    padding: 8px 12px;
    border: 1px dashed #9ca3af;
    border-radius: 6px;
    background: #f9fafb;
    color: #374151;
    font-size: 12px;
    font-weight: 600;
}

.pcms-par-undertaking {
    margin: 10px 0 16px;
    padding: 9px 12px;
    border-left: 3px solid #3a0a2e;
    background: #fcf9fb;
    font-size: 11px;
    color: #374151;
    line-height: 1.45;
}

.pcms-par-signatures {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-top: 12px;
    break-inside: avoid;
    page-break-inside: avoid;
}

.pcms-par-sig-box {
    display: flex;
    flex-direction: column;
    font-size: 11px;
    color: #111827;
}

.pcms-par-sig-role {
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #3a0a2e;
    margin-bottom: 2px;
}

.pcms-par-sig-sub {
    font-size: 10px;
    color: #6b7280;
    margin-bottom: 26px;
}

.pcms-par-sig-line {
    border-top: 1px solid #111827;
    padding-top: 4px;
    text-align: center;
}

.pcms-par-sig-name {
    font-size: 11.5px;
    font-weight: 700;
    min-height: 15px;
}

.pcms-par-sig-caption {
    font-size: 9.5px;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.pcms-par-sig-date {
    margin-top: 12px;
    border-top: 1px solid #9ca3af;
    padding-top: 3px;
    text-align: center;
    font-size: 9.5px;
    color: #6b7280;
}

.pcms-par-footer {
    margin-top: 16px;
    padding-top: 8px;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 9.5px;
    color: #6b7280;
}

html[data-theme="dark"] .pcms-par-sheet {
    background: #151d2a;
    color: #f1f5f9;
    border-color: #263349;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.4);
}

html[data-theme="dark"] .pcms-par-header {
    border-bottom-color: #c084fc;
}

html[data-theme="dark"] .pcms-par-school,
html[data-theme="dark"] .pcms-par-title-band h1,
html[data-theme="dark"] .pcms-par-section-title,
html[data-theme="dark"] .pcms-par-sig-role {
    color: #f8fafc;
}

html[data-theme="dark"] .pcms-par-system,
html[data-theme="dark"] .pcms-par-meta,
html[data-theme="dark"] .pcms-par-title-band p,
html[data-theme="dark"] .pcms-par-sig-sub,
html[data-theme="dark"] .pcms-par-sig-caption,
html[data-theme="dark"] .pcms-par-sig-date,
html[data-theme="dark"] .pcms-par-footer {
    color: #94a3b8;
}

html[data-theme="dark"] .pcms-par-meta-ref {
    border-color: #c084fc;
    color: #e9d5ff;
}

html[data-theme="dark"] .pcms-par-title-band,
html[data-theme="dark"] .pcms-par-undertaking,
html[data-theme="dark"] .pcms-par-unassigned {
    background: #1c2637;
    border-color: #334155;
    color: #e2e8f0;
}

html[data-theme="dark"] .pcms-par-table th,
html[data-theme="dark"] .pcms-par-table td {
    border-color: #334155;
}

html[data-theme="dark"] .pcms-par-table th {
    background: #1c2637;
    color: #cbd5e1;
}

html[data-theme="dark"] .pcms-par-table td,
html[data-theme="dark"] .pcms-par-sig-box {
    color: #f1f5f9;
}

html[data-theme="dark"] .pcms-par-sig-line,
html[data-theme="dark"] .pcms-par-sig-date,
html[data-theme="dark"] .pcms-par-footer,
html[data-theme="dark"] .pcms-par-section-title {
    border-color: #475569;
}

@media (max-width: 640px) {
    .pcms-par-sheet {
        padding: 18px 14px;
    }

    .pcms-par-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .pcms-par-meta {
        text-align: left;
    }

    .pcms-par-table th,
    .pcms-par-table td {
        display: block;
        width: 100% !important;
    }

    .pcms-par-signatures {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}

@page {
    size: auto;
    margin: 12mm;
}

@media print {
    html,
    html[data-theme="dark"],
    body,
    html[data-theme="dark"] body,
    .layout,
    .main-content,
    html[data-theme="dark"] .main-content {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    .top-header,
    .sidebar,
    .sidebar-overlay,
    #pcmsMobileBottomNav,
    .pcms-mobile-bottom-nav,
    .pcms-no-print,
    #pcmsToastContainer,
    .pcms-cmd-overlay {
        display: none !important;
    }

    .pcms-par-page {
        max-width: 100% !important;
        margin: 0 !important;
    }

    .pcms-par-sheet,
    html[data-theme="dark"] .pcms-par-sheet {
        background: #ffffff !important;
        color: #000000 !important;
        border: 1px solid #000000 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding: 16px 20px 14px !important;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .pcms-par-header,
    html[data-theme="dark"] .pcms-par-header {
        border-bottom: 2px solid #000000 !important;
        padding-bottom: 10px !important;
        margin-bottom: 10px !important;
    }

    .pcms-par-school,
    .pcms-par-title-band h1,
    .pcms-par-section-title,
    .pcms-par-sig-role,
    .pcms-par-table td,
    .pcms-par-sig-box,
    html[data-theme="dark"] .pcms-par-school,
    html[data-theme="dark"] .pcms-par-title-band h1,
    html[data-theme="dark"] .pcms-par-section-title,
    html[data-theme="dark"] .pcms-par-sig-role,
    html[data-theme="dark"] .pcms-par-table td,
    html[data-theme="dark"] .pcms-par-sig-box {
        color: #000000 !important;
    }

    .pcms-par-system,
    .pcms-par-meta,
    .pcms-par-title-band p,
    .pcms-par-sig-sub,
    .pcms-par-sig-caption,
    .pcms-par-sig-date,
    .pcms-par-footer,
    .pcms-par-undertaking,
    .pcms-par-unassigned,
    html[data-theme="dark"] .pcms-par-system,
    html[data-theme="dark"] .pcms-par-meta,
    html[data-theme="dark"] .pcms-par-title-band p,
    html[data-theme="dark"] .pcms-par-sig-sub,
    html[data-theme="dark"] .pcms-par-sig-caption,
    html[data-theme="dark"] .pcms-par-sig-date,
    html[data-theme="dark"] .pcms-par-footer,
    html[data-theme="dark"] .pcms-par-undertaking,
    html[data-theme="dark"] .pcms-par-unassigned {
        color: #222222 !important;
    }

    .pcms-par-meta-ref,
    html[data-theme="dark"] .pcms-par-meta-ref {
        border-color: #000000 !important;
        color: #000000 !important;
    }

    .pcms-par-title-band,
    .pcms-par-table th,
    .pcms-par-undertaking,
    .pcms-par-unassigned,
    html[data-theme="dark"] .pcms-par-title-band,
    html[data-theme="dark"] .pcms-par-table th,
    html[data-theme="dark"] .pcms-par-undertaking,
    html[data-theme="dark"] .pcms-par-unassigned {
        background: #f5f5f5 !important;
        color: #000000 !important;
        border-color: #555555 !important;
    }

    .pcms-par-table td,
    html[data-theme="dark"] .pcms-par-table td {
        border-color: #555555 !important;
    }

    .pcms-par-sig-line,
    .pcms-par-sig-date,
    .pcms-par-section-title,
    .pcms-par-footer,
    html[data-theme="dark"] .pcms-par-sig-line,
    html[data-theme="dark"] .pcms-par-sig-date,
    html[data-theme="dark"] .pcms-par-section-title,
    html[data-theme="dark"] .pcms-par-footer {
        border-color: #000000 !important;
    }

    .pcms-par-sig-sub {
        margin-bottom: 24px !important;
    }

    .pcms-par-undertaking {
        border-left: 3px solid #000000 !important;
    }
}
</style>

<div class="layout">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="pcms-par-page">
            <div class="pcms-par-toolbar pcms-no-print">
                <div class="pcms-par-toolbar-group">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i>
                        <span>Back to Asset Registry</span>
                    </a>
                    <a href="view_asset.php?asset_id=<?= rawurlencode($assetId) ?>" class="btn btn-outline">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                        <span>Asset Details</span>
                    </a>
                </div>
                <div class="pcms-par-toolbar-group">
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print" aria-hidden="true"></i>
                        <span>Print / Save as PDF</span>
                    </button>
                </div>
            </div>

            <article class="pcms-par-sheet" aria-label="Property Acknowledgement Receipt">
                <header class="pcms-par-header">
                    <div class="pcms-par-brand">
                        <img
                            src="<?= BASE_URL ?>assets/images/logo.png"
                            alt="St. Agnes Academy of Caloocan Logo"
                            class="pcms-par-logo"
                            width="56"
                            height="56"
                        >
                        <div>
                            <h2 class="pcms-par-school">St. Agnes Academy of Caloocan</h2>
                            <p class="pcms-par-system">Smart AssetTrack &mdash; Property Custodian Management System</p>
                        </div>
                    </div>
                    <div class="pcms-par-meta">
                        <div>Reference No.</div>
                        <div class="pcms-par-meta-ref"><?= htmlspecialchars($parReference, ENT_QUOTES, 'UTF-8') ?></div>
                        <div style="margin-top:4px;">Date: <strong><?= htmlspecialchars($todayManila, ENT_QUOTES, 'UTF-8') ?></strong></div>
                    </div>
                </header>

                <div class="pcms-par-title-band">
                    <h1>Property Acknowledgement Receipt (PAR) / Accountability Slip</h1>
                    <p>Official Institutional Property Custody &amp; Turnover Record</p>
                </div>

                <section class="pcms-par-section" aria-labelledby="par-asset-heading">
                    <h3 id="par-asset-heading" class="pcms-par-section-title">1. Property / Asset Details</h3>
                    <table class="pcms-par-table">
                        <tr>
                            <th>Asset ID</th>
                            <td><strong><?= htmlspecialchars($assetId, ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <th>Current Status</th>
                            <td><strong><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></strong></td>
                        </tr>
                        <tr>
                            <th>Asset Name</th>
                            <td><?= htmlspecialchars($assetName, ENT_QUOTES, 'UTF-8') ?></td>
                            <th>Category</th>
                            <td><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <th>Brand / Model</th>
                            <td><?= htmlspecialchars($brandModel, ENT_QUOTES, 'UTF-8') ?></td>
                            <th>Serial Number</th>
                            <td><?= htmlspecialchars($serial !== '' ? $serial : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <th>Acquisition Date</th>
                            <td><?= htmlspecialchars($acqDate !== '' ? $acqDate : 'Not Recorded', ENT_QUOTES, 'UTF-8') ?></td>
                            <th>Purchase Cost</th>
                            <td><strong><?= htmlspecialchars($purchaseCostFormatted, ENT_QUOTES, 'UTF-8') ?></strong></td>
                        </tr>
                        <tr>
                            <th>Location</th>
                            <td colspan="3"><?= htmlspecialchars($location !== '' ? $location : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <th>Specifications</th>
                            <td colspan="3"><?= htmlspecialchars($specs !== '' ? $specs : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    </table>
                </section>

                <section class="pcms-par-section" aria-labelledby="par-custody-heading">
                    <h3 id="par-custody-heading" class="pcms-par-section-title">2. Custody &amp; Accountability Details</h3>
                    <?php if ($hasCustodian): ?>
                    <table class="pcms-par-table">
                        <tr>
                            <th>Custodian Name</th>
                            <td><strong><?= htmlspecialchars($custodianName, ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <th>Employee ID</th>
                            <td><?= htmlspecialchars($employeeId !== '' ? $employeeId : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <th>Department</th>
                            <td><?= htmlspecialchars($department !== '' ? $department : '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <th>Date Assigned</th>
                            <td><?= htmlspecialchars($dateAssigned !== '' ? $dateAssigned : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    </table>
                    <?php else: ?>
                    <div class="pcms-par-unassigned">
                        Unassigned / Available in Stockroom &mdash; No accountable custodian is currently recorded for this property.
                    </div>
                    <?php endif; ?>
                </section>

                <p class="pcms-par-undertaking">
                    <strong>Custody Undertaking:</strong> I acknowledge receipt of the above-described school property in good working condition unless otherwise noted. I assume responsibility for its proper care, safekeeping, official institutional use, and return upon reassignment, separation, or request by the Property Custodian Office.
                </p>

                <section class="pcms-par-signatures" aria-label="Official signatures">
                    <div class="pcms-par-sig-box">
                        <div class="pcms-par-sig-role">Issued By</div>
                        <div class="pcms-par-sig-sub">Property Custodian</div>
                        <div class="pcms-par-sig-line">
                            <div class="pcms-par-sig-name"><?= htmlspecialchars($issuedByName !== '' ? $issuedByName : ' ', ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="pcms-par-sig-caption">Printed Name &amp; Signature (<?= htmlspecialchars($issuedByTitle, ENT_QUOTES, 'UTF-8') ?>)</div>
                        </div>
                        <div class="pcms-par-sig-date">Date</div>
                    </div>

                    <div class="pcms-par-sig-box">
                        <div class="pcms-par-sig-role">Received By</div>
                        <div class="pcms-par-sig-sub">Accountable Custodian</div>
                        <div class="pcms-par-sig-line">
                            <div class="pcms-par-sig-name"><?= htmlspecialchars($hasCustodian ? $custodianName : ' ', ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="pcms-par-sig-caption">Printed Name &amp; Signature</div>
                        </div>
                        <div class="pcms-par-sig-date">Date</div>
                    </div>

                    <div class="pcms-par-sig-box">
                        <div class="pcms-par-sig-role">Noted By</div>
                        <div class="pcms-par-sig-sub">School Administrator / Head</div>
                        <div class="pcms-par-sig-line">
                            <div class="pcms-par-sig-name">&nbsp;</div>
                            <div class="pcms-par-sig-caption">Printed Name &amp; Signature</div>
                        </div>
                        <div class="pcms-par-sig-date">Date</div>
                    </div>
                </section>

                <footer class="pcms-par-footer">
                    <span>Generated via Smart AssetTrack PCMS on <?= htmlspecialchars($generatedLabel, ENT_QUOTES, 'UTF-8') ?> (PHT)</span>
                    <span><?= htmlspecialchars($parReference, ENT_QUOTES, 'UTF-8') ?> &bull; Read-Only Copy</span>
                </footer>
            </article>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
