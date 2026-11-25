<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pure-PHP Supervised Logistic Regression Failure Predictor (AIML-V3.0)
|--------------------------------------------------------------------------
| Strictly read-only, deterministic pure-PHP implementation estimating the
| 90-day corrective failure probability (0%-100%) per active asset.
| Automatically trains via L2-regularized Batch Gradient Descent when >= 15
| balanced samples exist, or uses domain-calibrated cold-start weights.
*/

final class LogisticFailurePredictor
{
    public const MIN_LIVE_TRAINING_SAMPLES = 15;
    public const MIN_CLASS_EXAMPLES = 2;
    public const LEARNING_RATE = 0.25;
    public const EPOCHS = 250;
    public const L2_LAMBDA = 0.05;

    private const BASELINE_BIAS = -2.10;
    private const BASELINE_WEIGHTS = [
        'age_usage_ratio' => 1.35,
        'corrective_intensity' => 1.85,
        'recent_corrective_burst' => 1.45,
        'audit_condition_risk' => 1.75,
        'preventive_neglect' => 0.65,
    ];

    private const FEATURE_LABELS = [
        'age_usage_ratio' => 'Asset Age Ratio',
        'corrective_intensity' => 'Recurring Repairs (365d)',
        'recent_corrective_burst' => 'Recent Repair Burst (90d)',
        'audit_condition_risk' => 'Audit / Condition Risk',
        'preventive_neglect' => 'Overdue Preventive Check',
    ];

    public static function sigmoid(float $z): float
    {
        $clamped = max(-30.0, min(30.0, $z));
        return 1.0 / (1.0 + exp(-$clamped));
    }

    /**
     * @return array{
     *   predictions_by_asset_id: array<string, array<string, mixed>>,
     *   model_meta: array<string, mixed>
     * }
     */
    public function predictPortfolio(
        array $assetAnalyses,
        array $evidence,
        string $analysisDate
    ): array {
        $samples = [];
        $positiveCount = 0;

        foreach ($assetAnalyses as $analysis) {
            $internalId = (int) ($analysis['asset_internal_id'] ?? 0);
            $assetId = (string) ($analysis['asset_id'] ?? '');
            if ($assetId === '') {
                continue;
            }

            $maintenanceRows = $evidence['maintenance_by_asset'][$internalId] ?? [];
            $auditRows = $evidence['audits_by_asset'][$internalId] ?? [];
            $events = $evidence['events_by_asset'][$internalId] ?? [];

            $features = $this->extractFeatures(
                $analysis,
                $maintenanceRows,
                $auditRows,
                $events,
                $analysisDate
            );
            $label = $this->deriveTrainingLabel($analysis, $auditRows);
            if ($label === 1) {
                $positiveCount++;
            }

            $samples[] = [
                'asset_id' => $assetId,
                'features' => $features,
                'label' => $label,
            ];
        }

        $sampleCount = count($samples);
        $negativeCount = $sampleCount - $positiveCount;

        if (
            $sampleCount >= self::MIN_LIVE_TRAINING_SAMPLES &&
            $positiveCount >= self::MIN_CLASS_EXAMPLES &&
            $negativeCount >= self::MIN_CLASS_EXAMPLES
        ) {
            [$bias, $weights] = $this->trainGradientDescent($samples);
            $trainingMode = 'Live Logistic Regression (Trained)';
        } else {
            $bias = self::BASELINE_BIAS;
            $weights = self::BASELINE_WEIGHTS;
            $trainingMode = 'Hybrid Cold-Start Baseline';
        }

        $predictionsByAssetId = [];
        $highRiskCount = 0;

        foreach ($samples as $sample) {
            $assetId = $sample['asset_id'];
            $features = $sample['features'];

            $z = $bias;
            $contributions = [];
            foreach (array_keys(self::BASELINE_WEIGHTS) as $key) {
                $contrib = (float) $weights[$key] * (float) $features[$key];
                $z += $contrib;
                $contributions[$key] = $contrib;
            }

            $rawProb = self::sigmoid($z);
            $probability = max(0, min(100, (int) round($rawProb * 100.0)));
            $tier = match (true) {
                $probability >= 65 => 'High Risk',
                $probability >= 35 => 'Elevated',
                default => 'Stable',
            };

            if ($probability >= 65) {
                $highRiskCount++;
            }

            $predictionsByAssetId[$assetId] = [
                'failure_probability' => $probability,
                'failure_tier' => $tier,
                'top_drivers' => $this->explainDrivers($contributions, $probability),
                'features' => $features,
            ];
        }

        $learnedWeights = [];
        foreach (self::FEATURE_LABELS as $key => $label) {
            $learnedWeights[] = [
                'key' => $key,
                'label' => $label,
                'weight' => round((float) $weights[$key], 3),
            ];
        }

        return [
            'predictions_by_asset_id' => $predictionsByAssetId,
            'model_meta' => [
                'training_mode' => $trainingMode,
                'sample_count' => $sampleCount,
                'positive_samples' => $positiveCount,
                'negative_samples' => $negativeCount,
                'bias' => round($bias, 3),
                'learned_weights' => $learnedWeights,
                'high_risk_count' => $highRiskCount,
            ],
        ];
    }

    /**
     * @return array<string, float>
     */
    public function extractFeatures(
        array $analysis,
        array $maintenanceRows,
        array $auditRows,
        array $events,
        string $analysisDate
    ): array {
        $dep = is_array($analysis['depreciation'] ?? null)
            ? $analysis['depreciation']
            : [];

        $ageMonths = isset($dep['age_months']) && $dep['age_months'] !== null
            ? max(0, (int) $dep['age_months'])
            : $this->computeAgeMonths($analysis['acquisition_date'] ?? null, $analysisDate);

        $usefulLifeMonths = isset($dep['useful_life_months']) && $dep['useful_life_months'] !== null
            ? (int) $dep['useful_life_months']
            : (isset($analysis['useful_life_months']) && $analysis['useful_life_months'] !== null
                ? (int) $analysis['useful_life_months']
                : null);

        if ($ageMonths === null) {
            $ageUsageRatio = 0.0;
        } elseif ($usefulLifeMonths !== null && $usefulLifeMonths > 0) {
            $ageUsageRatio = min(1.0, max(0.0, $ageMonths / (float) $usefulLifeMonths));
        } else {
            $ageUsageRatio = min(1.0, max(0.0, $ageMonths / 60.0));
        }

        $pattern = is_array($analysis['maintenance_pattern'] ?? null)
            ? $analysis['maintenance_pattern']
            : [];
        $corrective365 = max(0, (int) ($pattern['within_365_days'] ?? 0));
        $corrective90 = max(0, (int) ($pattern['within_90_days'] ?? 0));

        $correctiveIntensity = min(1.0, $corrective365 / 4.0);
        $recentCorrectiveBurst = min(1.0, $corrective90 / 2.0);

        $latestAuditResult = $this->resolveLatestAuditResult($analysis, $auditRows, $analysisDate);
        $auditConditionRisk = match ($latestAuditResult) {
            'Missing', 'Damaged' => 1.0,
            'For Investigation' => 0.5,
            default => 0.0,
        };

        $preventiveNeglect = 0.0;
        if ($ageMonths !== null && $ageMonths > 6) {
            $hasRecentPreventive = $this->hasCompletedPreventiveWithin365Days(
                $maintenanceRows,
                $events,
                $analysisDate
            );
            $preventiveNeglect = $hasRecentPreventive ? 0.0 : 1.0;
        }

        return [
            'age_usage_ratio' => round($ageUsageRatio, 4),
            'corrective_intensity' => round($correctiveIntensity, 4),
            'recent_corrective_burst' => round($recentCorrectiveBurst, 4),
            'audit_condition_risk' => round($auditConditionRisk, 4),
            'preventive_neglect' => round($preventiveNeglect, 4),
        ];
    }

    private function deriveTrainingLabel(array $analysis, array $auditRows): int
    {
        $within90 = (int) ($analysis['maintenance_pattern']['within_90_days'] ?? 0);
        $status = (string) ($analysis['current_status'] ?? '');
        $latestAudit = $this->resolveLatestAuditResult($analysis, $auditRows, (string) ($analysis['analysis_date'] ?? ''));

        if (
            $within90 >= 1 ||
            $latestAudit === 'Damaged' ||
            $status === 'Under Maintenance'
        ) {
            return 1;
        }

        return 0;
    }

    /**
     * @param list<array{asset_id: string, features: array<string, float>, label: int}> $samples
     * @return array{0: float, 1: array<string, float>}
     */
    private function trainGradientDescent(array $samples): array
    {
        $bias = 0.0;
        $weights = [];
        foreach (array_keys(self::BASELINE_WEIGHTS) as $key) {
            $weights[$key] = 0.0;
        }

        $n = (float) count($samples);
        $featureKeys = array_keys(self::BASELINE_WEIGHTS);

        for ($epoch = 0; $epoch < self::EPOCHS; $epoch++) {
            $gradBias = 0.0;
            $gradWeights = array_fill_keys($featureKeys, 0.0);

            foreach ($samples as $sample) {
                $z = $bias;
                foreach ($featureKeys as $key) {
                    $z += $weights[$key] * $sample['features'][$key];
                }
                $pred = self::sigmoid($z);
                $error = $pred - (float) $sample['label'];

                $gradBias += $error;
                foreach ($featureKeys as $key) {
                    $gradWeights[$key] += $error * $sample['features'][$key];
                }
            }

            $bias -= self::LEARNING_RATE * ($gradBias / $n);
            foreach ($featureKeys as $key) {
                $regularizedGrad = ($gradWeights[$key] / $n) + (self::L2_LAMBDA * $weights[$key]);
                $weights[$key] -= self::LEARNING_RATE * $regularizedGrad;
            }
        }

        return [$bias, $weights];
    }

    /**
     * @param array<string, float> $contributions
     * @return list<string>
     */
    private function explainDrivers(array $contributions, int $probability): array
    {
        $positive = [];
        $positiveSum = 0.0;

        foreach ($contributions as $key => $value) {
            if ($value > 0.001) {
                $positive[$key] = $value;
                $positiveSum += $value;
            }
        }

        if ($positive === [] || $positiveSum <= 0.0) {
            return ['No Elevated Risk Factors'];
        }

        arsort($positive);
        $top = array_slice($positive, 0, 3, true);
        $scaleBase = max(1, $probability);
        $drivers = [];

        foreach ($top as $key => $value) {
            $sharePct = max(1, (int) round(($value / $positiveSum) * $scaleBase));
            $label = self::FEATURE_LABELS[$key] ?? $key;
            $drivers[] = sprintf('%s (+%d%%)', $label, $sharePct);
        }

        return $drivers;
    }

    private function resolveLatestAuditResult(
        array $analysis,
        array $auditRows,
        string $analysisDate
    ): string {
        $history = $analysis['audit_trend']['history'] ?? [];
        if (is_array($history) && $history !== []) {
            $last = end($history);
            if (is_array($last) && !empty($last['result'])) {
                return (string) $last['result'];
            }
        }

        $analysisDt = $this->parseDate($analysisDate);
        $latestDate = null;
        $latestResult = '';

        foreach ($auditRows as $row) {
            if (($row['status'] ?? '') !== 'Completed') {
                continue;
            }
            $rowDate = $this->parseDate($row['audit_date'] ?? null);
            if ($rowDate === null || ($analysisDt !== null && $rowDate > $analysisDt)) {
                continue;
            }
            if ($latestDate === null || $rowDate >= $latestDate) {
                $latestDate = $rowDate;
                $latestResult = (string) ($row['result'] ?? '');
            }
        }

        return $latestResult;
    }

    private function hasCompletedPreventiveWithin365Days(
        array $maintenanceRows,
        array $events,
        string $analysisDate
    ): bool {
        $analysisDt = $this->parseDate($analysisDate);
        if ($analysisDt === null) {
            return false;
        }
        $windowStart = $analysisDt->modify('-365 days');

        foreach ($maintenanceRows as $row) {
            if (
                ($row['maintenance_type'] ?? '') === 'Preventive' &&
                ($row['status'] ?? '') === 'Completed'
            ) {
                $rowDate = $this->parseDate($row['scheduled_date'] ?? null);
                if ($rowDate !== null && $rowDate <= $analysisDt && $rowDate >= $windowStart) {
                    return true;
                }
            }
        }

        foreach ($events as $event) {
            if (
                ($event['module'] ?? '') === 'Maintenance' &&
                ($event['outcome'] ?? '') === 'Preventive' &&
                ($event['event_type'] ?? '') === 'Completed'
            ) {
                $eventDate = $this->parseDate($event['event_date'] ?? null);
                if ($eventDate !== null && $eventDate <= $analysisDt && $eventDate >= $windowStart) {
                    return true;
                }
            }
        }

        return false;
    }

    private function computeAgeMonths(mixed $acquisitionDate, string $analysisDate): ?int
    {
        $acquired = $this->parseDate($acquisitionDate);
        $analysis = $this->parseDate($analysisDate);
        if ($acquired === null || $analysis === null || $acquired > $analysis) {
            return null;
        }
        $diff = $acquired->diff($analysis);
        return ($diff->y * 12) + $diff->m;
    }

    private function parseDate(mixed $value): ?DateTimeImmutable
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, new DateTimeZone('Asia/Manila'));
        return ($date instanceof DateTimeImmutable && $date->format('Y-m-d') === $raw)
            ? $date
            : null;
    }
}
