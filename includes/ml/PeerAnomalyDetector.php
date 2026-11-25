<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pure-PHP Statistical Peer-Group Anomaly Detector (AIML-V3.0)
|--------------------------------------------------------------------------
| Strictly read-only category-level Mean, Standard Deviation, and Z-Score
| detector for identifying statistical outlier ("lemon") assets whose
| corrective repair rate significantly exceeds same-category peers.
*/

final class PeerAnomalyDetector
{
    public const MIN_PEER_GROUP = 3;
    public const OUTLIER_Z_THRESHOLD = 1.5;
    public const ELEVATED_Z_THRESHOLD = 0.8;

    /**
     * @return array{
     *   anomalies_by_asset_id: array<string, array<string, mixed>>,
     *   outlier_count: int
     * }
     */
    public function analyzePortfolio(
        array $assetAnalyses,
        string $analysisDate
    ): array {
        $groups = [];
        $analysisDt = $this->parseDate($analysisDate);

        foreach ($assetAnalyses as $analysis) {
            $assetId = (string) ($analysis['asset_id'] ?? '');
            if ($assetId === '') {
                continue;
            }

            $category = trim((string) ($analysis['category'] ?? ''));
            if ($category === '') {
                $category = 'Uncategorized';
            }

            $correctiveAllTime = max(
                0,
                (int) ($analysis['maintenance_pattern']['unique_corrective_cases'] ?? 0)
            );
            $ageYears = $this->computeAgeYears($analysis, $analysisDt);
            $strainIndex = $correctiveAllTime / max(0.5, $ageYears);

            $groups[$category][] = [
                'asset_id' => $assetId,
                'category' => $category,
                'corrective_count' => $correctiveAllTime,
                'strain_index' => $strainIndex,
            ];
        }

        $anomaliesByAssetId = [];
        $outlierCount = 0;

        foreach ($groups as $category => $peers) {
            $peerCount = count($peers);
            $sum = 0.0;
            foreach ($peers as $peer) {
                $sum += $peer['strain_index'];
            }
            $mean = $peerCount > 0 ? ($sum / (float) $peerCount) : 0.0;

            $varianceSum = 0.0;
            foreach ($peers as $peer) {
                $delta = $peer['strain_index'] - $mean;
                $varianceSum += $delta * $delta;
            }
            $stdDev = $peerCount > 0 ? sqrt($varianceSum / (float) $peerCount) : 0.0;

            foreach ($peers as $peer) {
                $assetId = $peer['asset_id'];
                $corrective = $peer['corrective_count'];
                $strain = $peer['strain_index'];

                if ($peerCount < self::MIN_PEER_GROUP) {
                    $anomaliesByAssetId[$assetId] = [
                        'status' => 'Insufficient Peer Group',
                        'z_score' => 0.0,
                        'category_mean' => round($mean, 2),
                        'peer_count' => $peerCount,
                        'explanation' => sprintf(
                            'Fewer than %d peer assets in %s for statistical comparison.',
                            self::MIN_PEER_GROUP,
                            $category
                        ),
                    ];
                    continue;
                }

                if ($stdDev <= 1e-6) {
                    $anomaliesByAssetId[$assetId] = [
                        'status' => 'Normal Peer Range',
                        'z_score' => 0.0,
                        'category_mean' => round($mean, 2),
                        'peer_count' => $peerCount,
                        'explanation' => sprintf(
                            'Repair rate matches all %d %s peer assets in this school.',
                            $peerCount,
                            $category
                        ),
                    ];
                    continue;
                }

                $zScore = round(($strain - $mean) / $stdDev, 2);

                if ($zScore >= self::OUTLIER_Z_THRESHOLD && $corrective >= 2) {
                    $outlierCount++;
                    $ratio = $mean > 0.0 ? round($strain / $mean, 1) : null;
                    $explanation = ($ratio !== null && $ratio >= 1.1)
                        ? sprintf(
                            'Breaks down %.1fx more frequently than the average %s asset in this school.',
                            $ratio,
                            $category
                        )
                        : sprintf(
                            'Corrective repair rate is significantly higher than %s peers (Z = %.2f).',
                            $category,
                            $zScore
                        );

                    $anomaliesByAssetId[$assetId] = [
                        'status' => 'Statistical Outlier (Lemon Asset)',
                        'z_score' => $zScore,
                        'category_mean' => round($mean, 2),
                        'peer_count' => $peerCount,
                        'explanation' => $explanation,
                    ];
                } elseif ($zScore >= self::ELEVATED_Z_THRESHOLD && $corrective >= 1) {
                    $anomaliesByAssetId[$assetId] = [
                        'status' => 'Above-Average Wear',
                        'z_score' => $zScore,
                        'category_mean' => round($mean, 2),
                        'peer_count' => $peerCount,
                        'explanation' => sprintf(
                            'Corrective repair rate is moderately above the %s peer average (Z = %.2f).',
                            $category,
                            $zScore
                        ),
                    ];
                } else {
                    $anomaliesByAssetId[$assetId] = [
                        'status' => 'Normal Peer Range',
                        'z_score' => $zScore,
                        'category_mean' => round($mean, 2),
                        'peer_count' => $peerCount,
                        'explanation' => sprintf(
                            'Within normal maintenance range compared to %d %s peer assets.',
                            $peerCount,
                            $category
                        ),
                    ];
                }
            }
        }

        return [
            'anomalies_by_asset_id' => $anomaliesByAssetId,
            'outlier_count' => $outlierCount,
        ];
    }

    private function computeAgeYears(array $analysis, ?DateTimeImmutable $analysisDt): float
    {
        $depAgeMonths = $analysis['depreciation']['age_months'] ?? null;
        if ($depAgeMonths !== null && is_numeric($depAgeMonths)) {
            return max(0.5, ((float) $depAgeMonths) / 12.0);
        }

        $acquired = $this->parseDate($analysis['acquisition_date'] ?? null);
        if ($acquired !== null && $analysisDt !== null && $acquired <= $analysisDt) {
            $days = (int) $acquired->diff($analysisDt)->format('%a');
            return max(0.5, $days / 365.25);
        }

        return 1.0;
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
