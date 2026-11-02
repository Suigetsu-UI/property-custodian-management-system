<?php

final class AssetLifecycleCalculator
{
    public const LIFECYCLES = [
        'Active',
        'Aging',
        'Retirement Review',
        'Useful Life Not Configured',
        'Age Not Recorded',
    ];

    public static function ageInMonths(
        ?string $acquisitionDate,
        ?DateTimeImmutable $asOf = null
    ): ?int {
        $acquisitionDate = trim((string) $acquisitionDate);

        if ($acquisitionDate === '') {
            return null;
        }

        $acquired = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $acquisitionDate,
            new DateTimeZone('Asia/Manila')
        );
        $errors = DateTimeImmutable::getLastErrors();

        if (
            !$acquired ||
            (is_array($errors) && (
                $errors['warning_count'] > 0 ||
                $errors['error_count'] > 0
            ))
        ) {
            return null;
        }

        $asOf ??= new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));

        if ($acquired > $asOf) {
            return 0;
        }

        $difference = $acquired->diff($asOf);
        return ($difference->y * 12) + $difference->m;
    }

    public static function classify(
        ?int $ageMonths,
        ?int $usefulLifeMonths,
        int $agingThresholdPercent
    ): string {
        if ($ageMonths === null) {
            return 'Age Not Recorded';
        }

        if ($usefulLifeMonths === null || $usefulLifeMonths < 1) {
            return 'Useful Life Not Configured';
        }

        $agingThresholdPercent = max(1, min(99, $agingThresholdPercent));

        if ($ageMonths >= $usefulLifeMonths) {
            return 'Retirement Review';
        }

        return ($ageMonths * 100) >=
            ($usefulLifeMonths * $agingThresholdPercent)
                ? 'Aging'
                : 'Active';
    }

    public static function durationLabel(?int $months): string
    {
        if ($months === null) {
            return 'Not recorded';
        }

        $years = intdiv(max(0, $months), 12);
        $remainingMonths = max(0, $months) % 12;

        if ($years === 0) {
            return $remainingMonths . 'm';
        }

        if ($remainingMonths === 0) {
            return $years . 'y';
        }

        return $years . 'y ' . $remainingMonths . 'm';
    }

    public static function calculateDepreciation(
        ?float $purchaseCost,
        ?string $acquisitionDate,
        ?int $usefulLifeMonths,
        ?DateTimeImmutable $asOf = null
    ): array {
        $ageMonths = self::ageInMonths($acquisitionDate, $asOf);

        if ($purchaseCost === null || $purchaseCost <= 0) {
            return [
                'status' => 'Cost Not Recorded',
                'purchase_cost' => $purchaseCost,
                'age_months' => $ageMonths,
                'useful_life_months' => $usefulLifeMonths,
                'monthly_depreciation' => null,
                'accumulated_depreciation' => null,
                'current_book_value' => null,
                'depreciation_rate_percent' => null,
                'retention_rate_percent' => null,
            ];
        }

        if ($ageMonths === null) {
            return [
                'status' => 'Age Not Recorded',
                'purchase_cost' => round($purchaseCost, 2),
                'age_months' => null,
                'useful_life_months' => $usefulLifeMonths,
                'monthly_depreciation' => null,
                'accumulated_depreciation' => null,
                'current_book_value' => null,
                'depreciation_rate_percent' => null,
                'retention_rate_percent' => null,
            ];
        }

        if ($usefulLifeMonths === null || $usefulLifeMonths < 1) {
            return [
                'status' => 'Useful Life Not Configured',
                'purchase_cost' => round($purchaseCost, 2),
                'age_months' => $ageMonths,
                'useful_life_months' => $usefulLifeMonths,
                'monthly_depreciation' => null,
                'accumulated_depreciation' => null,
                'current_book_value' => null,
                'depreciation_rate_percent' => null,
                'retention_rate_percent' => null,
            ];
        }

        $monthlyDepreciation = round($purchaseCost / $usefulLifeMonths, 2);
        $rawAccumulated = ($purchaseCost / $usefulLifeMonths) * $ageMonths;
        $accumulatedDepreciation = round(
            min($purchaseCost, max(0.0, $rawAccumulated)),
            2
        );
        $currentBookValue = round(
            max(0.0, $purchaseCost - $accumulatedDepreciation),
            2
        );
        $depreciationRatePercent = (int) min(
            100,
            max(0, round(($accumulatedDepreciation / $purchaseCost) * 100))
        );
        $retentionRatePercent = 100 - $depreciationRatePercent;

        $status = match (true) {
            $depreciationRatePercent >= 100 => 'Fully Depreciated',
            $depreciationRatePercent >= 80 => 'Near Full Depreciation',
            $depreciationRatePercent >= 50 => 'Moderate Depreciation',
            default => 'High Value Retention',
        };

        return [
            'status' => $status,
            'purchase_cost' => round($purchaseCost, 2),
            'age_months' => $ageMonths,
            'useful_life_months' => $usefulLifeMonths,
            'monthly_depreciation' => $monthlyDepreciation,
            'accumulated_depreciation' => $accumulatedDepreciation,
            'current_book_value' => $currentBookValue,
            'depreciation_rate_percent' => $depreciationRatePercent,
            'retention_rate_percent' => $retentionRatePercent,
        ];
    }
}
