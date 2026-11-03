<?php

require_once __DIR__ . '/auth/check_auth.php';
require_once __DIR__ . '/includes/dashboard_functions.php';
require_once __DIR__ . '/includes/ai_v2_recommendations.php';

$pdo = getDbConnection();
$dashboard = buildDashboardData($pdo, isAdministrator());
$dashboardDate = (new DateTimeImmutable(
    $dashboard['today'],
    new DateTimeZone(DASHBOARD_TIMEZONE)
))->format('F j, Y');
$dashboardRole = currentUserRoleLabel();
$highestAttention = $dashboard['ai']['highest'];

$aiV2Evidence = loadAiV2Evidence($pdo, $dashboard['today']);
$aiV2Portfolio = summarizeAiV2Portfolio(
    buildAiV2Portfolio($aiV2Evidence, $dashboard['today'])
);
$depreciationSummary = $aiV2Portfolio['depreciation'] ?? [
    'total_original_value' => 0.0,
    'total_accumulated_depreciation' => 0.0,
    'current_portfolio_book_value' => 0.0,
    'near_or_full_depreciation_count' => 0,
    'fully_depreciated_count' => 0,
    'valued_asset_count' => 0,
    'unvalued_asset_count' => 0,
];

$totalAssets = max(0, (int) ($dashboard['kpis']['total'] ?? 0));
$availableAssets = (int) ($dashboard['kpis']['available'] ?? 0);
$assignedAssets = (int) ($dashboard['kpis']['assigned'] ?? 0);
$maintenanceAssets = (int) ($dashboard['kpis']['under_maintenance'] ?? 0);
$lostAssets = (int) ($dashboard['kpis']['lost'] ?? 0);
$needsAttentionAssets = (int) ($dashboard['kpis']['needs_attention'] ?? 0);

$availablePct = $totalAssets > 0
    ? (int) round(($availableAssets / $totalAssets) * 100)
    : 0;
$assignedPct = $totalAssets > 0
    ? (int) round(($assignedAssets / $totalAssets) * 100)
    : 0;
$maintenancePct = $totalAssets > 0
    ? (int) round(($maintenanceAssets / $totalAssets) * 100)
    : 0;
$lostPct = $totalAssets > 0
    ? (int) round(($lostAssets / $totalAssets) * 100)
    : 0;
$attentionPct = $totalAssets > 0
    ? min(100, (int) round(($needsAttentionAssets / $totalAssets) * 100))
    : 0;

$totalPurchaseValue = (float) ($depreciationSummary['total_original_value'] ?? 0.0);
$totalAccumDepreciation = (float) ($depreciationSummary['total_accumulated_depreciation'] ?? 0.0);
$netBookValue = (float) ($depreciationSummary['current_portfolio_book_value'] ?? 0.0);
$retentionPct = $totalPurchaseValue > 0
    ? max(0, min(100, (int) round(($netBookValue / $totalPurchaseValue) * 100)))
    : 0;

$sixMonthTotalEvents = 0;
$peakMonthLabel = 'None';
$peakMonthCount = -1;
foreach ($dashboard['activity_months'] as $monthRow) {
    $mCount = (int) ($monthRow['count'] ?? 0);
    $sixMonthTotalEvents += $mCount;
    if ($mCount > $peakMonthCount) {
        $peakMonthCount = $mCount;
        $peakMonthLabel = (string) ($monthRow['short_label'] ?? $monthRow['label'] ?? '');
    }
}

$pageStyles = [
    BASE_URL . 'assets/css/dashboard.css?v=' .
        filemtime(__DIR__ . '/assets/css/dashboard.css'),
];

include __DIR__ . '/includes/header.php';

?>

<div class="layout">

<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="main-content dashboard-page">

<!-- ZONE 1: Executive Hero Banner -->
<section class="dashboard-hero" aria-label="Executive overview banner">
    <div class="dashboard-hero-copy">
        <div class="dashboard-hero-chip">
            <i class="fas fa-school" aria-hidden="true"></i>
            <span>ST. AGNES ACADEMY OF CALOOCAN &bull; SMART ASSETTRACK PCMS</span>
        </div>
        <h1>Welcome back, <?= htmlspecialchars($_SESSION['user']['name'] ?? 'Administrator') ?>!</h1>
        <p class="dashboard-hero-subtitle">
            Managing <strong><?= (int) $dashboard['kpis']['total'] ?></strong> registered assets and <strong><?= (int) $dashboard['operational']['inventory_units'] ?></strong> stockroom units as of <?= htmlspecialchars($dashboardDate) ?>.
        </p>
    </div>

    <div class="dashboard-hero-actions">
        <a class="dashboard-hero-btn dashboard-hero-btn--primary" href="<?= BASE_URL ?>modules/asset_registry/index.php">
            <i class="fas fa-plus" aria-hidden="true"></i>
            <span>Register Asset</span>
        </a>
        <a class="dashboard-hero-btn dashboard-hero-btn--glass" href="<?= BASE_URL ?>modules/ai_insights/index.php">
            <i class="fas fa-brain" aria-hidden="true"></i>
            <span>AI Asset Insights</span>
        </a>
        <a class="dashboard-hero-btn dashboard-hero-btn--glass" href="<?= BASE_URL ?>modules/reports/index.php">
            <i class="fas fa-file-lines" aria-hidden="true"></i>
            <span>Generate Report</span>
        </a>
    </div>
</section>

<div class="dashboard-zone-divider">
    <span class="dashboard-zone-pill"><i class="fas fa-diagram-project" aria-hidden="true"></i> 01 &bull; WORKFLOW PIPELINE</span>
    <span class="dashboard-zone-line" aria-hidden="true"></span>
</div>
<!-- ZONE 2: Interactive 5-Stage Property Lifecycle Pipeline Strip -->
<section class="dashboard-pipeline-section" aria-label="Property lifecycle pipeline">
    <div class="dashboard-pipeline-header">
        <span class="dashboard-pipeline-eyebrow">
            <i class="fas fa-diagram-project" aria-hidden="true"></i>
            End-to-End Institutional Property Lifecycle Pipeline
        </span>
        <span class="dashboard-pipeline-caption">Click any stage to open its operational module</span>
    </div>

    <div class="dashboard-pipeline-strip">
        <!-- Step 1: Procurement Requests -->
        <a class="dashboard-pipeline-step" href="<?= BASE_URL ?>modules/procurement/index.php">
            <span class="dashboard-pipeline-step-num">STEP 1</span>
            <div class="dashboard-pipeline-step-body">
                <span class="dashboard-pipeline-icon" data-stage="procurement" aria-hidden="true">
                    <i class="fas fa-cart-shopping"></i>
                </span>
                <div class="dashboard-pipeline-copy">
                    <strong>Procurement Requests</strong>
                    <?php if (empty($dashboard['operational']['procurement_available'])): ?>
                        <span class="dashboard-pipeline-metric dashboard-pipeline-metric--warn">Service temporarily unavailable</span>
                    <?php else: ?>
                        <span class="dashboard-pipeline-metric"><?= (int) $dashboard['operational']['open_procurement'] ?> Open Requests</span>
                    <?php endif; ?>

                </div>
            </div>
        </a>

        <span class="dashboard-pipeline-arrow" aria-hidden="true">&rarr;</span>

        <!-- Step 2: Stockroom Inventory -->
        <a class="dashboard-pipeline-step" href="<?= BASE_URL ?>modules/inventory/index.php">
            <span class="dashboard-pipeline-step-num">STEP 2</span>
            <div class="dashboard-pipeline-step-body">
                <span class="dashboard-pipeline-icon" data-stage="inventory" aria-hidden="true">
                    <i class="fas fa-warehouse"></i>
                </span>
                <div class="dashboard-pipeline-copy">
                    <strong>Stockroom Inventory</strong>
                    <span class="dashboard-pipeline-metric"><?= (int) $dashboard['operational']['inventory_units'] ?> Units in Stock</span>

                </div>
            </div>
        </a>

        <span class="dashboard-pipeline-arrow" aria-hidden="true">&rarr;</span>

        <!-- Step 3: Registered Assets -->
        <a class="dashboard-pipeline-step" href="<?= BASE_URL ?>modules/asset_registry/index.php">
            <span class="dashboard-pipeline-step-num">STEP 3</span>
            <div class="dashboard-pipeline-step-body">
                <span class="dashboard-pipeline-icon" data-stage="registry" aria-hidden="true">
                    <i class="fas fa-boxes-stacked"></i>
                </span>
                <div class="dashboard-pipeline-copy">
                    <strong>Registered Assets</strong>
                    <span class="dashboard-pipeline-metric"><?= (int) $dashboard['kpis']['total'] ?> Tagged Assets</span>

                </div>
            </div>
        </a>

        <span class="dashboard-pipeline-arrow" aria-hidden="true">&rarr;</span>

        <!-- Step 4: Issued to Custodians -->
        <a class="dashboard-pipeline-step" href="<?= BASE_URL ?>modules/asset_registry/index.php?status=Assigned">
            <span class="dashboard-pipeline-step-num">STEP 4</span>
            <div class="dashboard-pipeline-step-body">
                <span class="dashboard-pipeline-icon" data-stage="custody" aria-hidden="true">
                    <i class="fas fa-user-check"></i>
                </span>
                <div class="dashboard-pipeline-copy">
                    <strong>Issued to Custodians</strong>
                    <span class="dashboard-pipeline-metric"><?= (int) $dashboard['kpis']['assigned'] ?> Assigned Assets</span>

                </div>
            </div>
        </a>

        <span class="dashboard-pipeline-arrow" aria-hidden="true">&rarr;</span>

        <!-- Step 5: Maintenance & Audits -->
        <a class="dashboard-pipeline-step" href="<?= BASE_URL ?>modules/maintenance/index.php">
            <span class="dashboard-pipeline-step-num">STEP 5</span>
            <div class="dashboard-pipeline-step-body">
                <span class="dashboard-pipeline-icon" data-stage="compliance" aria-hidden="true">
                    <i class="fas fa-screwdriver-wrench"></i>
                </span>
                <div class="dashboard-pipeline-copy">
                    <strong>Maintenance &amp; Audits</strong>
                    <span class="dashboard-pipeline-metric"><?= (int) $dashboard['operational']['active_maintenance'] ?> Maint. &bull; <?= (int) $dashboard['operational']['pending_audits'] ?> Audits</span>

                </div>
            </div>
        </a>
    </div>
</section>

<div class="dashboard-zone-divider">
    <span class="dashboard-zone-pill"><i class="fas fa-heart-pulse" aria-hidden="true"></i> 02 &bull; PORTFOLIO HEALTH &amp; RISK METRICS</span>
    <span class="dashboard-zone-line" aria-hidden="true"></span>
</div>
<!-- ZONE 3A: 4 High-Impact Asset Health KPI Cards -->
<section class="dashboard-kpi-grid" aria-label="Executive property health indicators">
    <!-- Card 1: Available Ready Assets -->
    <article class="dashboard-kpi" data-tone="success">
        <div class="dashboard-kpi-top">
            <span class="dashboard-kpi-icon" aria-hidden="true">
                <i class="fas fa-circle-check"></i>
            </span>
            <span class="dashboard-kpi-pill"><?= $availablePct ?>% of portfolio</span>
        </div>
        <div class="dashboard-kpi-body">
            <strong><?= $availableAssets ?></strong>
            <span>Available Ready Assets</span>

        </div>
        <div class="dashboard-kpi-progress" aria-hidden="true">
            <span style="width: <?= $availablePct ?>%;"></span>
        </div>
    </article>

    <!-- Card 2: Assigned in Custody -->
    <article class="dashboard-kpi" data-tone="info">
        <div class="dashboard-kpi-top">
            <span class="dashboard-kpi-icon" aria-hidden="true">
                <i class="fas fa-user-check"></i>
            </span>
            <span class="dashboard-kpi-pill"><?= $assignedPct ?>% of portfolio</span>
        </div>
        <div class="dashboard-kpi-body">
            <strong><?= $assignedAssets ?></strong>
            <span>Assigned in Custody</span>

        </div>
        <div class="dashboard-kpi-progress" aria-hidden="true">
            <span style="width: <?= $assignedPct ?>%;"></span>
        </div>
    </article>

    <!-- Card 3: Under Maintenance -->
    <article class="dashboard-kpi" data-tone="warning">
        <div class="dashboard-kpi-top">
            <span class="dashboard-kpi-icon" aria-hidden="true">
                <i class="fas fa-wrench"></i>
            </span>
            <span class="dashboard-kpi-pill"><?= (int) $dashboard['operational']['active_maintenance'] ?> active logs</span>
        </div>
        <div class="dashboard-kpi-body">
            <strong><?= $maintenanceAssets ?></strong>
            <span>Under Maintenance</span>

        </div>
        <div class="dashboard-kpi-progress" aria-hidden="true">
            <span style="width: <?= max($maintenancePct, $maintenanceAssets > 0 ? 12 : 0) ?>%;"></span>
        </div>
    </article>

    <!-- Card 4: Critical / Lost / Needs Attention -->
    <a class="dashboard-kpi dashboard-kpi-link" data-tone="danger" href="<?= BASE_URL ?>modules/ai_insights/index.php?level=attention">
        <div class="dashboard-kpi-top">
            <span class="dashboard-kpi-icon" aria-hidden="true">
                <i class="fas fa-triangle-exclamation"></i>
            </span>
            <span class="dashboard-kpi-pill"><?= $lostAssets ?> lost units</span>
        </div>
        <div class="dashboard-kpi-body">
            <strong><?= $needsAttentionAssets ?></strong>
            <span>Critical / Needs Attention</span>

        </div>
        <div class="dashboard-kpi-progress" aria-hidden="true">
            <span style="width: <?= max($attentionPct, $needsAttentionAssets > 0 ? 15 : 0) ?>%;"></span>
        </div>
    </a>
</section>

<div class="dashboard-zone-divider">
    <span class="dashboard-zone-pill"><i class="fas fa-brain" aria-hidden="true"></i> 03 &bull; AI DECISION SUPPORT &amp; PRIORITY ALERTS</span>
    <span class="dashboard-zone-line" aria-hidden="true"></span>
</div>
<!-- ZONE 3B: 2-Column Decision Support & Priority Center -->
<div class="dashboard-section-grid">
    <!-- Left Card: Explainable AI Asset Attention & Portfolio Depreciation Valuation -->
    <section class="dashboard-panel dashboard-ai-panel" aria-labelledby="aiSummaryHeading">
        <header class="dashboard-panel-header">
            <div>
                <p class="dashboard-panel-eyebrow">Explainable Decision Support &amp; Financial Health</p>
                <h2 id="aiSummaryHeading">AI Asset Attention &amp; Portfolio Valuation</h2>
            </div>
            <span class="dashboard-panel-icon" aria-hidden="true">
                <i class="fas fa-brain"></i>
            </span>
        </header>

        <div class="dashboard-ai-levels" aria-label="AI attention levels">
            <?php foreach (['critical', 'high', 'moderate', 'low'] as $level): ?>
            <div class="dashboard-ai-level-pill" data-level="<?= htmlspecialchars($level) ?>">
                <strong><?= (int) $dashboard['ai'][$level] ?></strong>
                <span><?= htmlspecialchars(ucfirst($level)) ?> Risk</span>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($highestAttention): ?>
        <div class="dashboard-ai-spotlight">
            <div class="dashboard-ai-spotlight-copy">
                <div class="dashboard-ai-spotlight-badges">
                    <span class="dashboard-ai-spotlight-tag">#1 Highest Attention Asset</span>
                    <span class="dashboard-ai-spotlight-level" data-level="<?= htmlspecialchars(strtolower((string) $highestAttention['level'])) ?>">
                        <?= htmlspecialchars($highestAttention['level']) ?> &bull; <?= (int) $highestAttention['score'] ?> / 100
                    </span>
                </div>
                <strong><?= htmlspecialchars($highestAttention['asset_id']) ?><?= !empty($highestAttention['asset_name']) ? ' — ' . htmlspecialchars((string) $highestAttention['asset_name']) : '' ?></strong>
                <small>Primary Driver: <?= htmlspecialchars(dashboardAiFactorLabel($highestAttention['primary_factor'])) ?></small>
            </div>
            <a class="dashboard-ai-spotlight-btn" href="<?= BASE_URL ?>modules/ai_insights/index.php?asset=<?= rawurlencode($highestAttention['asset_id']) ?>">
                <span>Inspect</span>
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <?php else: ?>
        <div class="dashboard-empty-state compact">
            <p>No registered Assets are available for AI attention analysis.</p>
        </div>
        <?php endif; ?>

        <!-- Live Portfolio Valuation & Straight-Line Depreciation Strip -->
        <div class="dashboard-valuation-strip" aria-label="Portfolio straight-line depreciation summary">
            <div class="dashboard-valuation-header">
                <span><i class="fas fa-coins" aria-hidden="true"></i> Straight-Line Depreciation Valuation</span>
                <a href="<?= BASE_URL ?>modules/ai_insights/index.php">Full Valuation Breakdown &rarr;</a>
            </div>
            <div class="dashboard-valuation-metrics">
                <div>
                    <small>Total Purchase Cost</small>
                    <strong>&#8369;<?= number_format($totalPurchaseValue, 2) ?></strong>
                </div>
                <div>
                    <small>Accum. Depreciation</small>
                    <strong class="dashboard-val-depreciated">&#8369;<?= number_format($totalAccumDepreciation, 2) ?></strong>
                </div>
                <div>
                    <small>Current Net Book Value</small>
                    <strong class="dashboard-val-book">&#8369;<?= number_format($netBookValue, 2) ?></strong>
                </div>
            </div>
            <div class="dashboard-valuation-bar-wrap">
                <div class="dashboard-valuation-bar" aria-hidden="true">
                    <span style="width: <?= $retentionPct ?>%;"></span>
                </div>
                <div class="dashboard-valuation-caption">
                    <span><strong><?= $retentionPct ?>%</strong> Net Book Value Retained</span>
                    <span><?= (int) ($depreciationSummary['valued_asset_count'] ?? 0) ?> valued assets &bull; <?= (int) ($depreciationSummary['near_or_full_depreciation_count'] ?? 0) ?> near/fully depreciated</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Right Card: Actionable Priority Queue (Requires Attention) -->
    <section class="dashboard-panel" aria-labelledby="attentionHeading">
        <header class="dashboard-panel-header">
            <div>
                <p class="dashboard-panel-eyebrow">Actionable Priority Queue</p>
                <h2 id="attentionHeading">Requires Immediate Attention</h2>
            </div>
            <span class="dashboard-count-badge"><?= count($dashboard['attention']) ?> items</span>
        </header>

        <?php if (empty($dashboard['attention'])): ?>
        <div class="dashboard-empty-state">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <p>No urgent property issues currently require attention.</p>
        </div>
        <?php else: ?>
        <div class="dashboard-attention-list">
            <?php foreach ($dashboard['attention'] as $item): ?>
            <?php
            $itemType = strtolower((string) ($item['type'] ?? 'warning'));
            $badgeLabel = match ($itemType) {
                'lost' => 'LOST ASSET',
                'audit' => 'AUDIT ALERT',
                'maintenance' => 'MAINTENANCE',
                'critical' => 'CRITICAL AI',
                'high' => 'HIGH AI RISK',
                default => 'ATTENTION',
            };
            ?>
            <a class="dashboard-attention-item" data-type="<?= htmlspecialchars($itemType) ?>" href="<?= htmlspecialchars($item['href']) ?>">
                <span class="dashboard-attention-marker" data-type="<?= htmlspecialchars($itemType) ?>" aria-hidden="true"></span>
                <span class="dashboard-attention-copy">
                    <span class="dashboard-attention-top">
                        <span class="dashboard-attention-badge" data-type="<?= htmlspecialchars($itemType) ?>"><?= htmlspecialchars($badgeLabel) ?></span>
                        <?php if (!empty($item['date'])): ?>
                        <time datetime="<?= htmlspecialchars($item['date']) ?>">
                            <?= htmlspecialchars(date('M j, Y', strtotime($item['date']))) ?>
                        </time>
                        <?php endif; ?>
                    </span>
                    <strong><?= htmlspecialchars($item['title']) ?></strong>
                    <small><?= htmlspecialchars($item['detail']) ?></small>
                </span>
                <span class="dashboard-attention-arrow" aria-hidden="true">
                    <i class="fas fa-arrow-right"></i>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>

<div class="dashboard-zone-divider">
    <span class="dashboard-zone-pill"><i class="fas fa-chart-pie" aria-hidden="true"></i> 04 &bull; ANALYTICS &amp; AUDIT LEDGER</span>
    <span class="dashboard-zone-line" aria-hidden="true"></span>
</div>
<!-- ZONE 4A: Visual Analytics (Asset Status Distribution + 6-Month Property Activity Trend) -->
<div class="dashboard-section-grid">
    <!-- Left Panel: Asset Status Distribution (Segmented Bar + Detailed Legend) -->
    <section class="dashboard-panel" aria-labelledby="assetStatusHeading">
        <header class="dashboard-panel-header">
            <div>
                <p class="dashboard-panel-eyebrow">Portfolio Composition</p>
                <h2 id="assetStatusHeading">Asset Status Distribution</h2>
            </div>
            <span class="dashboard-count-badge"><?= $totalAssets ?> Total</span>
        </header>

        <!-- Segmented Multi-Color Portfolio Bar -->
        <div class="dashboard-segmented-bar" role="img" aria-label="Segmented asset status bar">
            <?php
            $statusSegments = [
                ['label' => 'Available', 'count' => $availableAssets, 'tone' => 'available'],
                ['label' => 'Assigned', 'count' => $assignedAssets, 'tone' => 'assigned'],
                ['label' => 'Under Maintenance', 'count' => $maintenanceAssets, 'tone' => 'maintenance'],
                ['label' => 'Lost', 'count' => $lostAssets, 'tone' => 'lost'],
            ];
            ?>
            <?php foreach ($statusSegments as $seg): ?>
                <?php
                $segPct = $totalAssets > 0 ? round(($seg['count'] / $totalAssets) * 100, 1) : 0;
                if ($seg['count'] <= 0) {
                    continue;
                }
                ?>
                <span
                    class="dashboard-segment"
                    data-status="<?= htmlspecialchars($seg['tone']) ?>"
                    style="width: <?= $segPct ?>%;"
                    title="<?= htmlspecialchars($seg['label']) ?>: <?= (int) $seg['count'] ?> (<?= $segPct ?>%)"
                ></span>
            <?php endforeach; ?>
        </div>

        <div class="dashboard-horizontal-chart" data-dashboard-chart="horizontal">
            <?php foreach ($dashboard['asset_status'] as $label => $count): ?>
            <?php
            $rowCount = (int) $count;
            $rowPct = $totalAssets > 0 ? (int) round(($rowCount / $totalAssets) * 100) : 0;
            $rowTone = strtolower(str_replace(' ', '-', (string) $label));
            ?>
            <div class="dashboard-horizontal-row" data-status="<?= htmlspecialchars($rowTone) ?>">
                <div class="dashboard-chart-label">
                    <span class="dashboard-status-dot-label">
                        <i class="dashboard-status-dot" data-status="<?= htmlspecialchars($rowTone) ?>" aria-hidden="true"></i>
                        <?= htmlspecialchars($label) ?>
                    </span>
                    <div class="dashboard-chart-metrics">
                        <strong><?= $rowCount ?></strong>
                        <small><?= $rowPct ?>%</small>
                    </div>
                </div>
                <div class="dashboard-chart-track" aria-hidden="true">
                    <span class="dashboard-chart-bar" data-status="<?= htmlspecialchars($rowTone) ?>" data-value="<?= $rowCount ?>"></span>
                </div>
                <span class="sr-only"><?= htmlspecialchars($label) ?>: <?= $rowCount ?> Assets (<?= $rowPct ?>%)</span>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Right Panel: 6-Month Property Activity Trend -->
    <section class="dashboard-panel" aria-labelledby="activityHeading">
        <header class="dashboard-panel-header">
            <div>
                <p class="dashboard-panel-eyebrow">Historical Events Through Today</p>
                <h2 id="activityHeading">6-Month Property Activity Trend</h2>
            </div>
            <div class="dashboard-activity-summary-pills">
                <span class="dashboard-meta-chip">
                    <strong><?= $sixMonthTotalEvents ?></strong> Total Events
                </span>
                <span class="dashboard-meta-chip dashboard-meta-chip--accent">
                    Peak: <strong><?= htmlspecialchars($peakMonthLabel) ?></strong> (<?= max(0, $peakMonthCount) ?>)
                </span>
            </div>
        </header>

        <div class="dashboard-column-chart" data-dashboard-chart="columns" role="img" aria-label="Property events by month">
            <?php foreach ($dashboard['activity_months'] as $month): ?>
            <div class="dashboard-column-item">
                <strong class="dashboard-column-badge"><?= (int) $month['count'] ?></strong>
                <div class="dashboard-column-track" aria-hidden="true">
                    <span class="dashboard-column-bar" data-value="<?= (int) $month['count'] ?>"></span>
                </div>
                <span class="dashboard-column-month"><?= htmlspecialchars($month['short_label']) ?></span>
                <small class="sr-only"><?= htmlspecialchars($month['label']) ?>: <?= (int) $month['count'] ?> events</small>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<!-- ZONE 4B: Maintenance & Audit Workflow Progress + Quick Shortcuts & Recent Activity Feed -->
<div class="dashboard-section-grid">
    <!-- Left Panel: Maintenance & Audit Workflow Progress + Quick Module Shortcuts -->
    <section class="dashboard-panel" aria-labelledby="workflowHeading">
        <header class="dashboard-panel-header">
            <div>
                <p class="dashboard-panel-eyebrow">Operational Compliance &amp; Shortcuts</p>
                <h2 id="workflowHeading">Maintenance &amp; Audit Workflows</h2>
            </div>
        </header>

        <div class="dashboard-workflow-chart" data-dashboard-chart="workflow">
            <?php foreach ($dashboard['workflow'] as $workflow): ?>
            <div class="dashboard-workflow-group">
                <div class="dashboard-workflow-group-header">
                    <h3><?= htmlspecialchars($workflow['label']) ?></h3>
                    <span><?= (int) $workflow['scheduled'] + (int) $workflow['active'] + (int) $workflow['completed'] ?> total records</span>
                </div>
                <?php
                $workflowRows = [
                    ['Scheduled', $workflow['scheduled'], 'scheduled'],
                    [$workflow['active_label'], $workflow['active'], 'active'],
                    ['Completed', $workflow['completed'], 'completed'],
                ];
                ?>
                <?php foreach ($workflowRows as [$label, $count, $wfState]): ?>
                <div class="dashboard-workflow-row">
                    <span><?= htmlspecialchars($label) ?></span>
                    <div class="dashboard-chart-track" aria-hidden="true">
                        <span class="dashboard-chart-bar" data-wf="<?= htmlspecialchars($wfState) ?>" data-value="<?= (int) $count ?>"></span>
                    </div>
                    <strong><?= (int) $count ?></strong>
                    <span class="sr-only"><?= htmlspecialchars($workflow['label']) ?> <?= htmlspecialchars($label) ?>: <?= (int) $count ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="dashboard-shortcuts-block">
            <h3 class="dashboard-shortcuts-title">Quick Module Shortcuts</h3>
            <div class="dashboard-quick-links">
                <?php foreach ($dashboard['quick_links'] as $link): ?>
                <a href="<?= htmlspecialchars($link['href']) ?>">
                    <i class="fas <?= htmlspecialchars($link['icon']) ?>" aria-hidden="true"></i>
                    <span>
                        <strong><?= htmlspecialchars($link['label']) ?></strong>
                        <small><?= htmlspecialchars($link['description']) ?></small>
                    </span>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Right Panel: Recent Property Activity Feed -->
    <section class="dashboard-panel" aria-labelledby="recentActivityHeading">
        <header class="dashboard-panel-header">
            <div>
                <p class="dashboard-panel-eyebrow">Immutable Audit Ledger</p>
                <h2 id="recentActivityHeading">Recent Property Activity</h2>
            </div>
            <a class="dashboard-panel-header-link" href="<?= BASE_URL ?>modules/reports/index.php">
                Historical Reports &rarr;
            </a>
        </header>

        <?php if (empty($dashboard['recent_events'])): ?>
        <div class="dashboard-empty-state compact">
            <p>No historical property activity has been recorded yet.</p>
        </div>
        <?php else: ?>
        <div class="dashboard-timeline">
            <?php foreach ($dashboard['recent_events'] as $event): ?>
            <?php
            $moduleSlug = strtolower(str_replace(' ', '-', (string) $event['module']));
            ?>
            <a href="<?= htmlspecialchars($event['href']) ?>" class="dashboard-timeline-item">
                <span class="dashboard-timeline-icon" data-module="<?= htmlspecialchars($moduleSlug) ?>" aria-hidden="true">
                    <i class="fas <?= match ($event['module']) {
                        'Procurement' => 'fa-cart-shopping',
                        'Inventory' => 'fa-warehouse',
                        'Asset Registry' => 'fa-boxes-stacked',
                        'Maintenance' => 'fa-wrench',
                        'Audit' => 'fa-clipboard-check',
                        default => 'fa-clock-rotate-left',
                    } ?>"></i>
                </span>
                <span class="dashboard-timeline-copy">
                    <span class="dashboard-timeline-meta">
                        <strong class="dashboard-business-pill"><?= htmlspecialchars($event['business_id']) ?></strong>
                        <span class="dashboard-module-tag"><?= htmlspecialchars($event['module']) ?></span>
                        <b class="dashboard-event-badge"><?= htmlspecialchars($event['event_type']) ?></b>
                    </span>
                    <small><?= htmlspecialchars($event['summary']) ?></small>
                </span>
                <time datetime="<?= htmlspecialchars($event['event_date']) ?>">
                    <?= htmlspecialchars(date('M j', strtotime($event['event_date']))) ?>
                </time>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>

</main>
</div>

<script src="<?= BASE_URL ?>assets/js/dashboard.js?v=<?= filemtime(__DIR__ . '/assets/js/dashboard.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
