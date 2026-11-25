<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pure-PHP Predictive Replacement Budget Forecaster (AIML-V3.0)
|--------------------------------------------------------------------------
| Strictly read-only horizon planner that combines depreciation progress,
| remaining useful life, asset status, and ML failure probability to project
| 0-6, 6-12, and 12-24 month replacement capital requirements in PHP Pesos.
*/

final class BudgetForecaster
{
    public const WINDOW_6M = '0–6 Months';
    public const WINDOW_12M = '6–12 Months';
    public const WINDOW_24M = '12–24 Months';
    public const WINDOW_HEALTHY = '24+ Months';

    /**
     * @param list<array<string, mixed>> $assetAnalyses
     * @param array<string, array<string, mixed>> $predictionsByAssetId
     * @return array<string, mixed>
     */
    public function forecastPortfolio(
        array $assetAnalyses,
        array $predictionsByAssetId
    ): array {
        $horizon6m = ['count' => 0, 'estimated_budget' => 0.0, 'assets' => []];
        $horizon12m = ['count' => 0, 'estimated_budget' => 0.0, 'assets' => []];
        $horizon24m = ['count' => 0, 'estimated_budget' => 0.0, 'assets' => []];
        $windowsByAssetId = [];
        $unvaluedRiskCount = 0;

        foreach ($assetAnalyses as $analysis) {
            $assetId = (string) ($analysis['asset_id'] ?? '');
            if ($assetId === '') {
                continue;
            }

            $dep = is_array($analysis['depreciation'] ?? null)
                ? $analysis['depreciation']
                : [];
            $purchaseCostRaw = $dep['purchase_cost'] ?? $analysis['purchase_cost'] ?? null;
            $purchaseCost = ($purchaseCostRaw !== null && is_numeric($purchaseCostRaw))
                ? (float) $purchaseCostRaw
                : 0.0;

            $depRate = (isset($dep['depreciation_rate_percent']) && $dep['depreciation_rate_percent'] !== null)
                ? (float) $dep['depreciation_rate_percent']
                : null;
            $ageMonths = (isset($dep['age_months']) && $dep['age_months'] !== null)
                ? max(0, (int) $dep['age_months'])
                : null;
            $usefulLifeMonths = (isset($dep['useful_life_months']) && $dep['useful_life_months'] !== null)
                ? (int) $dep['useful_life_months']
                : (isset($analysis['useful_life_months']) && $analysis['useful_life_months'] !== null
                    ? (int) $analysis['useful_life_months']
                    : null);
            $remainingMonths = ($ageMonths !== null && $usefulLifeMonths !== null && $usefulLifeMonths > 0)
                ? max(0, $usefulLifeMonths - $ageMonths)
                : null;

            $failureProb = (int) ($predictionsByAssetId[$assetId]['failure_probability'] ?? 0);
            $status = (string) ($analysis['current_status'] ?? '');

            $window = $this->classifyWindow(
                $depRate,
                $remainingMonths,
                $failureProb,
                $status
            );
            $windowsByAssetId[$assetId] = $window;

            if ($purchaseCost <= 0.0) {
                if ($window !== self::WINDOW_HEALTHY) {
                    $unvaluedRiskCount++;
                }
                continue;
            }

            $entry = [
                'asset_id' => $assetId,
                'asset_name' => (string) ($analysis['asset_name'] ?? ''),
                'estimated_cost' => round($purchaseCost, 2),
                'failure_probability' => $failureProb,
            ];

            if ($window === self::WINDOW_6M) {
                $horizon6m['count']++;
                $horizon6m['estimated_budget'] = round($horizon6m['estimated_budget'] + $purchaseCost, 2);
                $horizon6m['assets'][] = $entry;
            } elseif ($window === self::WINDOW_12M) {
                $horizon12m['count']++;
                $horizon12m['estimated_budget'] = round($horizon12m['estimated_budget'] + $purchaseCost, 2);
                $horizon12m['assets'][] = $entry;
            } elseif ($window === self::WINDOW_24M) {
                $horizon24m['count']++;
                $horizon24m['estimated_budget'] = round($horizon24m['estimated_budget'] + $purchaseCost, 2);
                $horizon24m['assets'][] = $entry;
            }
        }

        $total24mBudget = round(
            $horizon6m['estimated_budget'] +
            $horizon12m['estimated_budget'] +
            $horizon24m['estimated_budget'],
            2
        );

        return [
            'horizon_6m' => $horizon6m,
            'horizon_12m' => $horizon12m,
            'horizon_24m' => $horizon24m,
            'total_24m_budget' => $total24mBudget,
            'unvalued_risk_count' => $unvaluedRiskCount,
            'windows_by_asset_id' => $windowsByAssetId,
        ];
    }

    private function classifyWindow(
        ?float $depRate,
        ?int $remainingMonths,
        int $failureProb,
        string $status
    ): string {
        if (
            ($depRate !== null && $depRate >= 100.0) ||
            $failureProb >= 75 ||
            $status === 'Lost'
        ) {
            return self::WINDOW_6M;
        }

        if (
            ($depRate !== null && $depRate >= 80.0) ||
            $failureProb >= 55 ||
            ($remainingMonths !== null && $remainingMonths <= 12)
        ) {
            return self::WINDOW_12M;
        }

        if (
            ($remainingMonths !== null && $remainingMonths >= 13 && $remainingMonths <= 24) ||
            $failureProb >= 35
        ) {
            return self::WINDOW_24M;
        }

        return self::WINDOW_HEALTHY;
    }
}
