<?php

require_once __DIR__ . '/../services/property_core/src/AssetLifecycleCalculator.php';

$testsRun = 0;

function assertAssetLifecycle(bool $condition, string $message): void
{
    global $testsRun;
    $testsRun++;

    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
}

$asOf = new DateTimeImmutable('2026-09-08', new DateTimeZone('Asia/Manila'));

assertAssetLifecycle(
    AssetLifecycleCalculator::ageInMonths('2022-02-08', $asOf) === 55,
    'Asset age must use complete calendar months.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::ageInMonths(null, $asOf) === null,
    'Missing acquisition dates must remain unknown.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::classify(47, 60, 80) === 'Active',
    'Assets below the configured threshold must remain Active.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::classify(48, 60, 80) === 'Aging',
    'Assets at the configured threshold must enter Aging.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::classify(60, 60, 80) === 'Retirement Review',
    'Assets at useful life must enter Retirement Review.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::classify(48, null, 80) === 'Useful Life Not Configured',
    'Unconfigured categories must never receive an assumed classification.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::classify(null, 60, 80) === 'Age Not Recorded',
    'Assets without an acquisition date must be identified explicitly.'
);
assertAssetLifecycle(
    AssetLifecycleCalculator::durationLabel(55) === '4y 7m',
    'Duration labels must remain compact and factual.'
);

$missingCost = AssetLifecycleCalculator::calculateDepreciation(null, '2022-02-08', 60, $asOf);
assertAssetLifecycle(
    $missingCost['status'] === 'Cost Not Recorded' &&
    $missingCost['monthly_depreciation'] === null &&
    $missingCost['current_book_value'] === null,
    'Missing purchase cost must report Cost Not Recorded.'
);

$missingAge = AssetLifecycleCalculator::calculateDepreciation(60000.0, null, 60, $asOf);
assertAssetLifecycle(
    $missingAge['status'] === 'Age Not Recorded' &&
    $missingAge['accumulated_depreciation'] === null,
    'Missing acquisition date must report Age Not Recorded.'
);

$missingUsefulLife = AssetLifecycleCalculator::calculateDepreciation(60000.0, '2022-02-08', null, $asOf);
assertAssetLifecycle(
    $missingUsefulLife['status'] === 'Useful Life Not Configured' &&
    $missingUsefulLife['depreciation_rate_percent'] === null,
    'Missing useful life must report Useful Life Not Configured.'
);

$nearFull = AssetLifecycleCalculator::calculateDepreciation(60000.0, '2022-02-08', 60, $asOf);
assertAssetLifecycle(
    $nearFull['monthly_depreciation'] === 1000.00 &&
    $nearFull['accumulated_depreciation'] === 55000.00 &&
    $nearFull['current_book_value'] === 5000.00 &&
    $nearFull['depreciation_rate_percent'] === 92 &&
    $nearFull['retention_rate_percent'] === 8 &&
    $nearFull['status'] === 'Near Full Depreciation',
    'Straight-line depreciation must compute monthly, accumulated, book value, and Near Full Depreciation status.'
);

$fullyDepreciated = AssetLifecycleCalculator::calculateDepreciation(60000.0, '2020-01-01', 60, $asOf);
assertAssetLifecycle(
    $fullyDepreciated['accumulated_depreciation'] === 60000.00 &&
    $fullyDepreciated['current_book_value'] === 0.00 &&
    $fullyDepreciated['depreciation_rate_percent'] === 100 &&
    $fullyDepreciated['status'] === 'Fully Depreciated',
    'Assets beyond useful life must cap accumulated depreciation at purchase cost.'
);

echo "Asset lifecycle calculator tests passed: {$testsRun}" . PHP_EOL;
