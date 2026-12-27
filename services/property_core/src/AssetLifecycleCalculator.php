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

    public static function resolveDepreciationStartDate(
        ?string $inServiceDate,
        ?string $acquisitionDate
    ): ?string {
        $trimmedInService = trim((string) $inServiceDate);

        if (
            $trimmedInService !== '' &&
            self::ageInMonths($trimmedInService) !== null
        ) {
            return $trimmedInService;
        }

        $trimmedAcquisition = trim((string) $acquisitionDate);

        return $trimmedAcquisition !== '' ? $trimmedAcquisition : null;
    }

    public static function calculateDepreciation(
        ?float $purchaseCost,
        ?string $acquisitionDate,
        ?int $usefulLifeMonths,
        ?DateTimeImmutable $asOf = null,
        ?float $salvageValue = 0.0,
        ?string $inServiceDate = null
    ): array {
        $startDate = self::resolveDepreciationStartDate(
            $inServiceDate,
            $acquisitionDate
        );
        $ageMonths = self::ageInMonths($startDate, $asOf);
        $normalizedSalvage = round(max(0.0, (float) ($salvageValue ?? 0.0)), 2);

        if ($purchaseCost === null || $purchaseCost <= 0) {
            return [
                'status' => 'Cost Not Recorded',
                'purchase_cost' => $purchaseCost,
                'salvage_value' => $normalizedSalvage,
                'depreciable_base' => null,
                'depreciation_start_date' => $startDate,
                'age_months' => $ageMonths,
                'useful_life_months' => $usefulLifeMonths,
                'monthly_depreciation' => null,
                'accumulated_depreciation' => null,
                'current_book_value' => null,
                'depreciation_rate_percent' => null,
                'retention_rate_percent' => null,
            ];
        }

        $roundedCost = round($purchaseCost, 2);
        $effectiveSalvage = min($roundedCost, $normalizedSalvage);
        $depreciableBase = round(max(0.0, $roundedCost - $effectiveSalvage), 2);

        if ($ageMonths === null) {
            return [
                'status' => 'Age Not Recorded',
                'purchase_cost' => $roundedCost,
                'salvage_value' => $effectiveSalvage,
                'depreciable_base' => $depreciableBase,
                'depreciation_start_date' => null,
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
                'purchase_cost' => $roundedCost,
                'salvage_value' => $effectiveSalvage,
                'depreciable_base' => $depreciableBase,
                'depreciation_start_date' => $startDate,
                'age_months' => $ageMonths,
                'useful_life_months' => $usefulLifeMonths,
                'monthly_depreciation' => null,
                'accumulated_depreciation' => null,
                'current_book_value' => null,
                'depreciation_rate_percent' => null,
                'retention_rate_percent' => null,
            ];
        }

        $monthlyDepreciation = round($depreciableBase / $usefulLifeMonths, 2);
        $rawAccumulated = ($depreciableBase / $usefulLifeMonths) * $ageMonths;
        $accumulatedDepreciation = round(
            min($depreciableBase, max(0.0, $rawAccumulated)),
            2
        );
        $currentBookValue = round(
            max($effectiveSalvage, $roundedCost - $accumulatedDepreciation),
            2
        );
        $depreciationRatePercent = $depreciableBase > 0.0
            ? (int) min(
                100,
                max(0, round(($accumulatedDepreciation / $depreciableBase) * 100))
            )
            : 0;
        $retentionRatePercent = 100 - $depreciationRatePercent;

        $status = match (true) {
            $depreciationRatePercent >= 100 => 'Fully Depreciated',
            $depreciationRatePercent >= 80 => 'Near Full Depreciation',
            $depreciationRatePercent >= 50 => 'Moderate Depreciation',
            default => 'High Value Retention',
        };

        return [
            'status' => $status,
            'purchase_cost' => $roundedCost,
            'salvage_value' => $effectiveSalvage,
            'depreciable_base' => $depreciableBase,
            'depreciation_start_date' => $startDate,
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
