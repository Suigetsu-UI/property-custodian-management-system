<?php

require_once '../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/ai_v2_recommendations.php';

$analysisDate = getAiInsightToday();
$evidence = loadAiV2Evidence(getDbConnection(), $analysisDate);
$assetAnalyses = buildAiV2Portfolio($evidence, $analysisDate);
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

<div class="ai-page-heading">
    <div>
        <p class="section-heading">Explainable Decision Support</p>
        <h1>AI-Assisted Asset Insights</h1>
        <p class="ai-analysis-date">
            Analysis Date: <?= htmlspecialchars($analysisDateLabel) ?>
            <span aria-hidden="true">&bull;</span>
            Score: <?= htmlspecialchars(AI_INSIGHT_RULE_VERSION) ?>
            <span aria-hidden="true">&bull;</span>
            Interpretation: <?= htmlspecialchars(AI_V2_INTERPRETATION_VERSION) ?>
        </p>
    </div>
</div>

<div class="ai-advisory-notice" role="note">
    <i class="fas fa-circle-info" aria-hidden="true"></i>
    <p>
        Based on the available records, PCMS highlights Assets that may need
        attention and explains why. These suggestions do not change system
        records; every final decision remains with an authorized person.
    </p>
</div>

<section class="ai-summary-grid ai-summary-grid--portfolio" aria-label="AI portfolio summary">
<?php
$summaryCards = [
    ['total', 'Assets Analyzed', $portfolio['total'], 'fa-boxes-stacked'],
    ['critical', 'Critical', $portfolio['levels']['Critical'], 'fa-triangle-exclamation'],
    ['high', 'High', $portfolio['levels']['High'], 'fa-circle-exclamation'],
    ['moderate', 'Moderate', $portfolio['levels']['Moderate'], 'fa-magnifying-glass'],
    ['low', 'Low', $portfolio['levels']['Low'], 'fa-circle-check'],
    ['strong', 'Complete History', $portfolio['coverage']['Strong'], 'fa-layer-group'],
    ['limited', 'Limited History', $portfolio['coverage']['Limited'], 'fa-file-circle-question'],
    ['recurring', 'Repeated Maintenance', $portfolio['recurring'], 'fa-rotate'],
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

<section class="ai-valuation-summary" aria-label="Portfolio Valuation &amp; Depreciation Summary">
    <div class="ai-valuation-header">
        <div>
            <span class="pcms-modal-eyebrow">Straight-Line Valuation Model</span>
            <h2>Portfolio Valuation &amp; Depreciation Summary</h2>
        </div>
        <small>Deterministic straight-line calculation from recorded purchase cost, acquisition date, and category useful life</small>
    </div>
    <div class="ai-summary-grid ai-summary-grid--portfolio">
        <article class="ai-summary-card" data-level="total">
            <div class="ai-summary-icon" aria-hidden="true"><i class="fas fa-coins"></i></div>
            <div>
                <strong><?= htmlspecialchars(formatAiCurrency((float) ($depreciationSummary['total_original_value'] ?? 0.0))) ?></strong>
                <span>Total Original Asset Value</span>
            </div>
        </article>
        <article class="ai-summary-card" data-level="moderate">
            <div class="ai-summary-icon" aria-hidden="true"><i class="fas fa-arrow-trend-down"></i></div>
            <div>
                <strong><?= htmlspecialchars(formatAiCurrency((float) ($depreciationSummary['total_accumulated_depreciation'] ?? 0.0))) ?></strong>
                <span>Total Accumulated Depreciation</span>
            </div>
        </article>
        <article class="ai-summary-card" data-level="low">
            <div class="ai-summary-icon" aria-hidden="true"><i class="fas fa-scale-balanced"></i></div>
            <div>
                <strong><?= htmlspecialchars(formatAiCurrency((float) ($depreciationSummary['current_portfolio_book_value'] ?? 0.0))) ?></strong>
                <span>Current Portfolio Book Value</span>
            </div>
        </article>
        <article class="ai-summary-card" data-level="high">
            <div class="ai-summary-icon" aria-hidden="true"><i class="fas fa-hourglass-end"></i></div>
            <div>
                <strong><?= (int) ($depreciationSummary['near_or_full_depreciation_count'] ?? 0) ?></strong>
                <span>Assets Near/At Full Depreciation (&ge;80%)</span>
            </div>
        </article>
    </div>
</section>

<div class="search-toolbar ai-insight-toolbar">
    <input type="search" id="aiInsightSearch"
        placeholder="Search Asset, custodian, status, or reason..."
        aria-label="Search analyzed Assets" autocomplete="off">
    <select id="aiInsightLevelFilter" aria-label="Filter by attention level">
        <option value="">All Attention Levels</option>
        <option value="critical">Critical</option><option value="high">High</option>
        <option value="moderate">Moderate</option><option value="low">Low</option>
    </select>
    <select id="aiInsightStatusFilter" aria-label="Filter by current Asset status">
        <option value="">All Asset Statuses</option>
        <?php foreach (['Available', 'Assigned', 'Under Maintenance', 'Lost'] as $status): ?>
        <option value="<?= htmlspecialchars(strtolower(str_replace(' ', '-', $status))) ?>"><?= htmlspecialchars($status) ?></option>
        <?php endforeach; ?>
    </select>
    <select id="aiInsightConcernFilter" aria-label="Filter by main reason for attention">
        <option value="">All Reasons for Attention</option>
        <?php foreach (['Audit / Condition', 'Maintenance', 'Recurring Maintenance', 'Asset Status', 'Asset Age', 'Multiple Concerns', 'No Significant Concern'] as $concern): ?>
        <?php $concernPresentation = getAiConcernPresentation($concern, ['evidence_summary' => ['condition_code' => 'normal']]); ?>
        <option value="<?= htmlspecialchars(strtolower(str_replace([' ', '/'], ['-', ''], $concern))) ?>"><?= htmlspecialchars($concernPresentation['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <select id="aiInsightCoverageFilter" aria-label="Filter by available Asset history">
        <option value="">All Available History</option>
        <option value="strong">Good amount of information</option>
        <option value="moderate">Some useful information</option>
        <option value="limited">Only a small amount of history</option>
    </select>
    <select id="aiInsightSort" aria-label="Sort analyzed Assets">
        <option value="score">Highest Attention</option>
        <option value="recent">Most Recent Evidence</option>
        <option value="asset">Asset ID</option>
    </select>
</div>

<div class="asset-filter-summary ai-filter-summary">
    <span id="aiInsightResultCount">Showing <?= count($assetAnalyses) ?> <?= count($assetAnalyses) === 1 ? 'Asset' : 'Assets' ?></span>
    <button type="button" class="btn btn-outline" id="clearAiInsightFilters">Clear Filters</button>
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
        <span class="pcms-cell-title"><?= htmlspecialchars($analysis['asset_id']) ?> — <?= htmlspecialchars($analysis['asset_name']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($assetLabel !== '' ? $assetLabel : ($analysis['custodian'] ?: 'Not assigned')) ?></span>
    </td>
    <td class="pcms-nowrap"><span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusKey) ?>"><?= htmlspecialchars($analysis['current_status']) ?></span></td>
    <td class="pcms-nowrap"><strong class="ai-score-value"><?= (int) $analysis['score'] ?> / 100</strong></td>
    <td class="pcms-nowrap"><span class="ai-level-badge" data-level="<?= htmlspecialchars($levelKey) ?>"><?= htmlspecialchars($analysis['level']) ?></span></td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($analysis['presentation']['concern']['label']) ?></span>
        <span class="pcms-cell-meta"><?= htmlspecialchars($analysis['presentation']['maintenance_label']) ?></span>
    </td>
    <td class="pcms-nowrap">
        <span class="pcms-cell-title">
            <?= htmlspecialchars($bookVal !== null ? formatAiCurrency((float) $bookVal) : '—') ?>
            <?php if ($purchaseCostVal !== null && (float) $purchaseCostVal > 0): ?>
            <small style="font-weight:400;color:#6b7280;">(of <?= htmlspecialchars(formatAiCurrency((float) $purchaseCostVal)) ?>)</small>
            <?php endif; ?>
        </span>
        <span class="pcms-cell-meta">
            <?= htmlspecialchars($depRateVal !== null ? ((int) $depRateVal) . '% Depreciated' : '—') ?>
            &middot;
            <span class="ai-depreciation-badge" data-depreciation="<?= htmlspecialchars($depStatusKey) ?>"><?= htmlspecialchars($depStatus) ?></span>
        </span>
    </td>
    <td class="pcms-nowrap"><span class="ai-coverage-badge" data-coverage="<?= htmlspecialchars($coverageKey) ?>"><?= htmlspecialchars($analysis['presentation']['coverage']['label']) ?></span></td>
    <td class="actions-cell">
        <div class="action-buttons">
            <button type="button" class="btn btn-primary" data-ai-analysis>View</button>
            <button type="button" class="btn btn-outline" data-ai-analysis data-ai-scroll-scenario="true">What-If</button>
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
