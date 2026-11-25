<?php

require_once '../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/ai_v2_recommendations.php';
require_once __DIR__ . '/../../includes/ml/AiMlEngine.php';

$analysisDate = getAiInsightToday();
$evidence = loadAiV2Evidence(getDbConnection(), $analysisDate);
$assetAnalyses = buildAiV2Portfolio($evidence, $analysisDate);
$mlPortfolio = enrichAiPortfolioWithMl($assetAnalyses, $evidence, $analysisDate);
$assetAnalyses = $mlPortfolio['analyses'];
$mlBudgetForecast = $mlPortfolio['budget_forecast'];
$mlModelCard = $mlPortfolio['model_card'];
$portfolio = summarizeAiV2Portfolio($assetAnalyses);
$commonConcernPresentation = getAiConcernPresentation(
    $portfolio['most_common_concern'],
    ['evidence_summary' => ['condition_code' => 'normal']]
);
$analysisDateLabel = (new DateTimeImmutable(
    $analysisDate,
    new DateTimeZone('Asia/Manila')
))->format('F j, Y');
$depreciationSummary = $portfolio['depreciation'] ?? [
    'total_original_value' => 0.0,
    'total_accumulated_depreciation' => 0.0,
    'current_portfolio_book_value' => 0.0,
    'near_or_full_depreciation_count' => 0,
    'fully_depreciated_count' => 0,
    'valued_asset_count' => 0,
    'unvalued_asset_count' => 0,
];

function formatAiCurrency(?float $value, string $fallback = '—'): string
{
    if ($value === null) {
        return $fallback;
    }

    return '₱' . number_format($value, 2);
}

include '../../includes/header.php';
?>

<div class="layout">
<?php include '../../includes/sidebar.php'; ?>

<main class="main-content">

<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-wand-magic-sparkles"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-brain"></i> Decision Support
            </span>
            <h2>AI Asset Insights</h2>
            <p>Review asset attention scores, book values, and What-If scenarios.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <button type="button" id="openAiModelCard" class="btn btn-outline">
            <i class="fas fa-microchip" aria-hidden="true"></i>
            <span>Model Card (<?= htmlspecialchars(AI_ML_VERSION) ?>)</span>
        </button>
        <a href="<?= BASE_URL ?>modules/asset_registry/index.php" class="btn btn-outline">
            <i class="fas fa-barcode" aria-hidden="true"></i>
            <span>Open Asset Registry</span>
        </a>
    </div>
</section>

<div class="ai-advisory-notice" role="note">
    <i class="fas fa-circle-info" aria-hidden="true"></i>
    <p>
        Explainable AI decision support. Suggestions do not modify official records; institutional decisions remain with authorized school personnel.
    </p>
</div>

<section class="pcms-module-kpis" aria-label="Portfolio Valuation and Depreciation KPIs">
    <article class="pcms-module-kpi" data-tone="plum">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Total Original Asset Value</span>
            <strong class="pcms-module-kpi-value"><?= htmlspecialchars(formatAiCurrency((float) ($depreciationSummary['total_original_value'] ?? 0.0))) ?></strong>
            <span class="pcms-module-kpi-sub"><?= (int) ($depreciationSummary['valued_asset_count'] ?? 0) ?> valued active Assets in portfolio</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-coins"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="amber">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Accumulated Depreciation</span>
            <strong class="pcms-module-kpi-value"><?= htmlspecialchars(formatAiCurrency((float) ($depreciationSummary['total_accumulated_depreciation'] ?? 0.0))) ?></strong>
            <span class="pcms-module-kpi-sub">Straight-line useful-life consumption</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-arrow-trend-down"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="emerald">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Current Net Book Value</span>
            <strong class="pcms-module-kpi-value"><?= htmlspecialchars(formatAiCurrency((float) ($depreciationSummary['current_portfolio_book_value'] ?? 0.0))) ?></strong>
            <span class="pcms-module-kpi-sub">Remaining carrying value of active Assets</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-scale-balanced"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="rose">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Near / At Full Depreciation</span>
            <strong class="pcms-module-kpi-value"><?= (int) ($depreciationSummary['near_or_full_depreciation_count'] ?? 0) ?></strong>
            <span class="pcms-module-kpi-sub">&ge;80% useful-life cost consumed</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-hourglass-end"></i></span>
    </article>
</section>

<section class="ai-ml-forecast-strip" aria-label="ML predictive replacement budget and anomaly summary">
    <div class="ai-ml-forecast-item" data-tone="rose">
        <span class="ai-ml-forecast-label">0–6 Mo. Replacement Budget</span>
        <strong class="ai-ml-forecast-value"><?= htmlspecialchars(formatAiCurrency((float) ($mlBudgetForecast['horizon_6m']['estimated_budget'] ?? 0.0))) ?></strong>
        <small><?= (int) ($mlBudgetForecast['horizon_6m']['count'] ?? 0) ?> valued <?= ((int) ($mlBudgetForecast['horizon_6m']['count'] ?? 0)) === 1 ? 'asset' : 'assets' ?></small>
    </div>
    <div class="ai-ml-forecast-item" data-tone="amber">
        <span class="ai-ml-forecast-label">6–12 Mo. Replacement Budget</span>
        <strong class="ai-ml-forecast-value"><?= htmlspecialchars(formatAiCurrency((float) ($mlBudgetForecast['horizon_12m']['estimated_budget'] ?? 0.0))) ?></strong>
        <small><?= (int) ($mlBudgetForecast['horizon_12m']['count'] ?? 0) ?> valued <?= ((int) ($mlBudgetForecast['horizon_12m']['count'] ?? 0)) === 1 ? 'asset' : 'assets' ?></small>
    </div>
    <div class="ai-ml-forecast-item" data-tone="plum">
        <span class="ai-ml-forecast-label">High Failure Risk (&ge;65%)</span>
        <strong class="ai-ml-forecast-value"><?= (int) ($mlModelCard['high_risk_count'] ?? 0) ?></strong>
        <small>90-day logistic regression</small>
    </div>
    <div class="ai-ml-forecast-item" data-tone="blue">
        <span class="ai-ml-forecast-label">Peer Outliers (Z &ge; 1.5)</span>
        <strong class="ai-ml-forecast-value"><?= (int) ($mlModelCard['outlier_count'] ?? 0) ?></strong>
        <small>Category Z-score check</small>
    </div>
</section>

<section class="ai-summary-grid ai-summary-grid--portfolio" aria-label="AI portfolio summary">
<?php
$summaryCards = [
    ['critical', 'Critical Attention', $portfolio['levels']['Critical'], 'fa-triangle-exclamation'],
    ['high', 'High Attention', $portfolio['levels']['High'], 'fa-circle-exclamation'],
    ['moderate', 'Moderate Attention', $portfolio['levels']['Moderate'], 'fa-magnifying-glass'],
    ['low', 'Low / Normal', $portfolio['levels']['Low'], 'fa-circle-check'],
];
?>
<?php foreach ($summaryCards as [$tone, $label, $value, $icon]): ?>
<article class="ai-summary-card" data-level="<?= htmlspecialchars($tone) ?>">
    <div class="ai-summary-icon" aria-hidden="true"><i class="fas <?= htmlspecialchars($icon) ?>"></i></div>
    <div><strong><?= (int) $value ?></strong><span><?= htmlspecialchars($label) ?></span></div>
</article>
<?php endforeach; ?>
</section>

<section class="ai-portfolio-context" aria-label="Portfolio interpretation">
    <div>
        <span>What is drawing the most attention?</span>
        <strong><?= htmlspecialchars($commonConcernPresentation['label']) ?></strong>
        <small><?= htmlspecialchars($commonConcernPresentation['explanation']) ?></small>
    </div>
    <div>
        <span>Highest attention right now</span>
        <strong>
            <?= $portfolio['highest']
                ? htmlspecialchars($portfolio['highest']['asset_id'] . ' — ' .
                    $portfolio['highest']['score'] . ' / 100')
                : 'No Assets analyzed' ?>
        </strong>
    </div>
</section>

<div class="pcms-filter-card ai-insight-toolbar">
    <div class="pcms-filter-field pcms-filter-field--search">
        <label for="aiInsightSearch">Search Keyword</label>
        <input type="search" id="aiInsightSearch"
            placeholder="Asset ID, Name, Custodian, Status, or Reason..."
            aria-label="Search analyzed Assets" autocomplete="off">
    </div>
    <div class="pcms-filter-field">
        <label for="aiInsightLevelFilter">Attention Level</label>
        <select id="aiInsightLevelFilter" aria-label="Filter by attention level">
            <option value="">All Attention Levels</option>
            <option value="critical">Critical</option><option value="high">High</option>
            <option value="moderate">Moderate</option><option value="low">Low</option>
        </select>
    </div>
    <div class="pcms-filter-field">
        <label for="aiInsightStatusFilter">Custody Status</label>
        <select id="aiInsightStatusFilter" aria-label="Filter by current Asset status">
            <option value="">All Asset Statuses</option>
            <?php foreach (['Available', 'Assigned', 'Under Maintenance', 'Lost'] as $status): ?>
            <option value="<?= htmlspecialchars(strtolower(str_replace(' ', '-', $status))) ?>"><?= htmlspecialchars($status) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="pcms-filter-field">
        <label for="aiInsightConcernFilter">Primary Concern</label>
        <select id="aiInsightConcernFilter" aria-label="Filter by main reason for attention">
            <option value="">All Reasons for Attention</option>
            <?php foreach (['Audit / Condition', 'Maintenance', 'Recurring Maintenance', 'Asset Status', 'Asset Age', 'Multiple Concerns', 'No Significant Concern'] as $concern): ?>
            <?php $concernPresentation = getAiConcernPresentation($concern, ['evidence_summary' => ['condition_code' => 'normal']]); ?>
            <option value="<?= htmlspecialchars(strtolower(str_replace([' ', '/'], ['-', ''], $concern))) ?>"><?= htmlspecialchars($concernPresentation['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="pcms-filter-field">
        <label for="aiInsightCoverageFilter">Available History</label>
        <select id="aiInsightCoverageFilter" aria-label="Filter by available Asset history">
            <option value="">All Available History</option>
            <option value="strong">Good amount of information</option>
            <option value="moderate">Some useful information</option>
            <option value="limited">Only a small amount of history</option>
        </select>
    </div>
    <div class="pcms-filter-field">
        <label for="aiInsightSort">Sort Order</label>
        <select id="aiInsightSort" aria-label="Sort analyzed Assets">
            <option value="score">Highest Attention</option>
            <option value="recent">Most Recent Evidence</option>
            <option value="asset">Asset ID</option>
        </select>
    </div>
    <div class="pcms-filter-actions">
        <button type="button" class="pcms-filter-reset" id="clearAiInsightFilters">Reset</button>
    </div>
</div>

<div class="asset-filter-summary ai-filter-summary">
    <span id="aiInsightResultCount">Showing <?= count($assetAnalyses) ?> <?= count($assetAnalyses) === 1 ? 'Asset' : 'Assets' ?></span>
</div>

<div class="ai-comparison-bar" id="aiComparisonBar" hidden>
    <span id="aiComparisonCount">Select exactly two Assets to compare.</span>
    <button type="button" class="btn btn-primary" id="compareAiAssets" disabled>Compare Selected</button>
</div>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="AI Asset attention records" tabindex="0">
<table class="asset-table ai-insight-table pcms-mobile-card-table" id="aiInsightTable">
<thead><tr>
    <th><span class="sr-only">Compare</span></th>
    <th>Asset</th>
    <th>Status</th>
    <th>Attention Score</th>
    <th>Level</th>
    <th>Primary Concern</th>
    <th>Book Value &amp; Depreciation</th>
    <th>Available History</th>
    <th>Actions</th>
</tr></thead>
<tbody id="aiInsightTableBody">

<?php foreach ($assetAnalyses as $analysis): ?>
<?php
$analysisPayload = htmlspecialchars(json_encode(
    $analysis,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
), ENT_QUOTES, 'UTF-8');
$assetLabel = trim(implode(' ', array_filter([$analysis['brand'] ?? null, $analysis['model'] ?? null])));
$levelKey = strtolower($analysis['level']);
$statusKey = strtolower(str_replace(' ', '-', $analysis['current_status']));
$concernKey = strtolower(str_replace([' ', '/'], ['-', ''], $analysis['primary_concern']));
$coverageKey = strtolower($analysis['evidence_coverage']['label']);
$dep = $analysis['depreciation'] ?? [];
$depStatus = (string) ($dep['status'] ?? 'Cost Not Recorded');
$depStatusKey = strtolower(str_replace(' ', '-', $depStatus));
$purchaseCostVal = $dep['purchase_cost'] ?? null;
$monthlyDepVal = $dep['monthly_depreciation'] ?? null;
$accumDepVal = $dep['accumulated_depreciation'] ?? null;
$bookVal = $dep['current_book_value'] ?? null;
$depRateVal = $dep['depreciation_rate_percent'] ?? null;
$depPercentClamped = max(0, min(100, (int) round((float) ($depRateVal ?? 0))));
?>
<tr class="ai-insight-row"
    data-asset-id="<?= htmlspecialchars($analysis['asset_id']) ?>"
    data-level="<?= htmlspecialchars($levelKey) ?>"
    data-status="<?= htmlspecialchars($statusKey) ?>"
    data-concern="<?= htmlspecialchars($concernKey) ?>"
    data-coverage="<?= htmlspecialchars($coverageKey) ?>"
    data-score="<?= (int) $analysis['score'] ?>"
    data-recent="<?= htmlspecialchars($analysis['most_recent_concern_date']) ?>"
    data-search="<?= htmlspecialchars(strtolower(implode(' ', [
        $analysis['asset_id'], $analysis['asset_name'], $analysis['brand'] ?? '',
        $analysis['model'] ?? '', $analysis['custodian'] ?? '',
        $analysis['current_status'], $analysis['primary_concern'],
        $analysis['maintenance_pattern']['classification'],
        $depStatus,
    ]))) ?>"
    data-record="<?= $analysisPayload ?>">
    <td class="pcms-nowrap"><input type="checkbox" class="ai-compare-checkbox" data-ai-compare aria-label="Compare <?= htmlspecialchars($analysis['asset_id']) ?>"></td>
    <td>
        <div style="margin-bottom:3px;">
            <span class="pcms-id-pill"><?= htmlspecialchars($analysis['asset_id']) ?></span>
        </div>
        <span class="pcms-cell-title"><?= htmlspecialchars($analysis['asset_name']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($assetLabel !== '' ? $assetLabel : ($analysis['custodian'] ?: 'Not assigned')) ?></span>
    </td>
    <td class="pcms-nowrap"><span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusKey) ?>"><?= htmlspecialchars($analysis['current_status']) ?></span></td>
    <td class="pcms-nowrap">
        <?php
        $mlData = is_array($analysis['ml'] ?? null) ? $analysis['ml'] : [];
        $mlFailProb = (int) ($mlData['failure_probability'] ?? 0);
        $mlFailTier = (string) ($mlData['failure_tier'] ?? 'Stable');
        $mlTierKey = strtolower(str_replace(' ', '-', $mlFailTier));
        $mlAnomaly = is_array($mlData['anomaly'] ?? null) ? $mlData['anomaly'] : [];
        $mlZScore = (float) ($mlAnomaly['z_score'] ?? 0.0);
        $mlIsOutlier = ($mlZScore >= 1.5 && str_starts_with((string) ($mlAnomaly['status'] ?? ''), 'Statistical Outlier'));
        ?>
        <div class="pcms-score-widget">
            <div class="pcms-score-top">
                <strong class="ai-score-value"><?= (int) $analysis['score'] ?> / 100</strong>
            </div>
            <div class="pcms-score-track" aria-hidden="true">
                <div class="pcms-score-fill" data-level="<?= htmlspecialchars($levelKey) ?>" style="width: <?= max(4, min(100, (int) $analysis['score'])) ?>%;"></div>
            </div>
            <div class="ai-ml-cell-meta">
                <span class="ai-ml-risk-tag" data-ml-tier="<?= htmlspecialchars($mlTierKey) ?>">90d Fail Risk: <?= $mlFailProb ?>%</span>
                <?php if ($mlIsOutlier): ?>
                <span class="ai-ml-outlier-pill" title="<?= htmlspecialchars((string) ($mlAnomaly['explanation'] ?? '')) ?>">Outlier (Z=<?= htmlspecialchars(number_format($mlZScore, 1)) ?>)</span>
                <?php endif; ?>
            </div>
        </div>
    </td>
    <td class="pcms-nowrap"><span class="ai-level-badge" data-level="<?= htmlspecialchars($levelKey) ?>"><?= htmlspecialchars($analysis['level']) ?></span></td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($analysis['presentation']['concern']['label']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($analysis['presentation']['maintenance_label']) ?></span>
    </td>
    <td class="pcms-nowrap">
        <span class="pcms-cell-title">
            <?= htmlspecialchars($bookVal !== null ? formatAiCurrency((float) $bookVal) : '—') ?>
            <?php if ($purchaseCostVal !== null && (float) $purchaseCostVal > 0): ?>
            <small class="ai-purchase-cost-hint">(of <?= htmlspecialchars(formatAiCurrency((float) $purchaseCostVal)) ?>)</small>
            <?php endif; ?>
        </span>
        <?php if ($depRateVal !== null): ?>
        <div class="pcms-depr-bar" aria-hidden="true">
            <div class="pcms-depr-fill" style="width: <?= $depPercentClamped ?>%;"></div>
        </div>
        <?php endif; ?>
        <span class="pcms-cell-meta">
            <?= htmlspecialchars($depRateVal !== null ? ((int) $depRateVal) . '% Depreciated' : '—') ?>
            &middot;
            <span class="ai-depreciation-badge" data-depreciation="<?= htmlspecialchars($depStatusKey) ?>"><?= htmlspecialchars($depStatus) ?></span>
        </span>
    </td>
    <td class="pcms-nowrap"><span class="ai-coverage-badge" data-coverage="<?= htmlspecialchars($coverageKey) ?>"><?= htmlspecialchars($analysis['presentation']['coverage']['label']) ?></span></td>
    <td class="actions-cell">
        <div class="action-buttons pcms-action-bar">
            <button type="button" class="btn pcms-btn-view" data-ai-analysis title="Inspect Evidence">
                <i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i>
                <span>Inspect</span>
            </button>
            <button type="button" class="btn btn-outline" data-ai-analysis data-ai-scroll-scenario="true">
                <i class="fas fa-flask" aria-hidden="true"></i>
                <span>What-If</span>
            </button>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<tr id="aiInsightEmptyState" <?= empty($assetAnalyses) ? '' : 'hidden' ?>>
    <td colspan="9" class="ai-empty-state">No Assets match the current filters.</td>
</tr>
</tbody>
</table>
</div>

<?php include 'analysis_modals.php'; ?>

</main>
</div>

<script src="<?= BASE_URL ?>assets/js/ai_insights.js?v=<?= filemtime(__DIR__ . '/../../assets/js/ai_insights.js') ?>"></script>
<?php include '../../includes/footer.php'; ?>
