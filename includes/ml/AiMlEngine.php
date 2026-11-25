<?php

declare(strict_types=1);

require_once __DIR__ . '/LogisticFailurePredictor.php';
require_once __DIR__ . '/PeerAnomalyDetector.php';
require_once __DIR__ . '/BudgetForecaster.php';

/*
|--------------------------------------------------------------------------
| Smart AssetTrack Hybrid Machine Learning Engine Orchestrator (AIML-V3.0)
|--------------------------------------------------------------------------
| Additive, strictly read-only enrichment layer that preserves all existing
| AIAA-V1.0 and AIDSV2.0 outputs untouched while attaching ML predictions,
| peer anomaly Z-scores, replacement budget horizons, and Model Card info.
*/

const AI_ML_VERSION = 'AIML-V3.0';

/**
 * @param list<array<string, mixed>> $assetAnalyses
 * @param array<string, mixed> $evidence
 * @return array{
 *   analyses: list<array<string, mixed>>,
 *   budget_forecast: array<string, mixed>,
 *   model_card: array<string, mixed>
 * }
 */
function enrichAiPortfolioWithMl(
    array $assetAnalyses,
    array $evidence,
    string $analysisDate
): array {
    $predictor = new LogisticFailurePredictor();
    $anomalyDetector = new PeerAnomalyDetector();
    $forecaster = new BudgetForecaster();

    $predictionOutput = $predictor->predictPortfolio(
        $assetAnalyses,
        $evidence,
        $analysisDate
    );
    $predictionsByAssetId = $predictionOutput['predictions_by_asset_id'];
    $modelMeta = $predictionOutput['model_meta'];

    $anomalyOutput = $anomalyDetector->analyzePortfolio(
        $assetAnalyses,
        $analysisDate
    );
    $anomaliesByAssetId = $anomalyOutput['anomalies_by_asset_id'];
    $outlierCount = (int) $anomalyOutput['outlier_count'];

    $budgetForecast = $forecaster->forecastPortfolio(
        $assetAnalyses,
        $predictionsByAssetId
    );
    $windowsByAssetId = $budgetForecast['windows_by_asset_id'];

    $enrichedAnalyses = [];
    foreach ($assetAnalyses as $analysis) {
        $assetId = (string) ($analysis['asset_id'] ?? '');
        $pred = $predictionsByAssetId[$assetId] ?? [
            'failure_probability' => 0,
            'failure_tier' => 'Stable',
            'top_drivers' => ['No Elevated Risk Factors'],
            'features' => [],
        ];
        $anomaly = $anomaliesByAssetId[$assetId] ?? [
            'status' => 'Insufficient Peer Group',
            'z_score' => 0.0,
            'category_mean' => 0.0,
            'peer_count' => 0,
            'explanation' => 'Not enough peer assets for comparison.',
        ];
        $replacementWindow = (string) ($windowsByAssetId[$assetId] ?? BudgetForecaster::WINDOW_HEALTHY);

        $analysis['ml'] = [
            'version' => AI_ML_VERSION,
            'failure_probability' => (int) $pred['failure_probability'],
            'failure_tier' => (string) $pred['failure_tier'],
            'top_drivers' => $pred['top_drivers'],
            'anomaly' => [
                'status' => (string) $anomaly['status'],
                'z_score' => (float) $anomaly['z_score'],
                'category_mean' => (float) $anomaly['category_mean'],
                'peer_count' => (int) $anomaly['peer_count'],
                'explanation' => (string) $anomaly['explanation'],
            ],
            'replacement_window' => $replacementWindow,
        ];

        $enrichedAnalyses[] = $analysis;
    }

    $modelCard = [
        'version' => AI_ML_VERSION,
        'algorithms' => 'Logistic Regression + Peer Z-Score + Lifecycle Projection',
        'training_mode' => (string) $modelMeta['training_mode'],
        'sample_count' => (int) $modelMeta['sample_count'],
        'positive_samples' => (int) $modelMeta['positive_samples'],
        'learned_weights' => $modelMeta['learned_weights'],
        'bias' => (float) $modelMeta['bias'],
        'outlier_count' => $outlierCount,
        'high_risk_count' => (int) $modelMeta['high_risk_count'],
        'analysis_date' => $analysisDate,
    ];

    return [
        'analyses' => $enrichedAnalyses,
        'budget_forecast' => [
            'horizon_6m' => $budgetForecast['horizon_6m'],
            'horizon_12m' => $budgetForecast['horizon_12m'],
            'horizon_24m' => $budgetForecast['horizon_24m'],
            'total_24m_budget' => $budgetForecast['total_24m_budget'],
            'unvalued_risk_count' => $budgetForecast['unvalued_risk_count'],
        ],
        'model_card' => $modelCard,
    ];
}
