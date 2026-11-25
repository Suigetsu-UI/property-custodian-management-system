<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/ai_v2_recommendations.php';
require_once __DIR__ . '/../includes/ml/AiMlEngine.php';

$testsRun = 0;

function assertAiMl(bool $condition, string $message): void
{
    global $testsRun;
    $testsRun++;
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
}

$analysisDate = '2026-11-25';

// 1. Sigmoid range & monotonicity checks
$sigLow = LogisticFailurePredictor::sigmoid(-10.0);
$sigZero = LogisticFailurePredictor::sigmoid(0.0);
$sigHigh = LogisticFailurePredictor::sigmoid(10.0);
assertAiMl($sigLow > 0.0 && $sigLow < 0.01, 'Sigmoid(-10) must be near 0.');
assertAiMl(abs($sigZero - 0.5) < 0.0001, 'Sigmoid(0) must equal 0.5.');
assertAiMl($sigHigh > 0.99 && $sigHigh < 1.0, 'Sigmoid(10) must be near 1.');

// 2. Cold-start hybrid mode (< 15 samples): High-risk vs Healthy asset + Budget Forecaster
$smallEvidence = [
    'category_useful_life' => ['computer' => 60, 'ict equipment' => 60],
    'assets' => [
        [
            'id' => 1, 'asset_id' => 'AST-ML-RISK', 'asset_name' => 'Old Lab PC',
            'category' => 'Computer', 'acquisition_date' => '2020-01-15',
            'purchase_cost' => 50000.00, 'status' => 'Under Maintenance',
        ],
        [
            'id' => 2, 'asset_id' => 'AST-ML-HEALTHY', 'asset_name' => 'New Admin Laptop',
            'category' => 'Computer', 'acquisition_date' => '2026-08-01',
            'purchase_cost' => 40000.00, 'status' => 'Assigned',
        ],
        [
            'id' => 3, 'asset_id' => 'AST-ML-AGING', 'asset_name' => 'AVR Projector',
            'category' => 'ICT Equipment', 'acquisition_date' => '2022-05-01',
            'purchase_cost' => 30000.00, 'status' => 'Assigned',
        ],
        [
            'id' => 4, 'asset_id' => 'AST-ML-MID', 'asset_name' => 'Faculty PC',
            'category' => 'Computer', 'acquisition_date' => '2023-05-01',
            'purchase_cost' => 25000.00, 'status' => 'Available',
        ],
        [
            'id' => 5, 'asset_id' => 'AST-ML-UNVALUED', 'asset_name' => 'Lost Mic',
            'category' => 'ICT Equipment', 'acquisition_date' => '2022-01-01',
            'purchase_cost' => null, 'status' => 'Lost',
        ],
    ],
    'maintenance_by_asset' => [
        1 => [
            ['maintenance_id' => 'MNT-1', 'maintenance_type' => 'Corrective', 'status' => 'Completed', 'scheduled_date' => '2026-10-01'],
            ['maintenance_id' => 'MNT-2', 'maintenance_type' => 'Corrective', 'status' => 'Completed', 'scheduled_date' => '2026-11-01'],
            ['maintenance_id' => 'MNT-3', 'maintenance_type' => 'Corrective', 'status' => 'In Progress', 'scheduled_date' => '2026-11-20'],
        ],
        2 => [
            ['maintenance_id' => 'MNT-P1', 'maintenance_type' => 'Preventive', 'status' => 'Completed', 'scheduled_date' => '2026-10-15'],
        ],
        3 => [],
        4 => [],
        5 => [],
    ],
    'audits_by_asset' => [
        1 => [['id' => 1, 'audit_id' => 'AUD-1', 'asset_id' => 1, 'audit_date' => '2026-11-10', 'result' => 'Damaged', 'status' => 'Completed']],
        2 => [['id' => 2, 'audit_id' => 'AUD-2', 'asset_id' => 2, 'audit_date' => '2026-11-10', 'result' => 'Verified', 'status' => 'Completed']],
        3 => [],
        4 => [],
        5 => [],
    ],
    'events_by_asset' => [
        1 => [
            ['id' => 1, 'module' => 'Maintenance', 'event_type' => 'Completed', 'business_id' => 'MNT-1', 'event_date' => '2026-10-01', 'outcome' => 'Corrective'],
            ['id' => 2, 'module' => 'Maintenance', 'event_type' => 'Completed', 'business_id' => 'MNT-2', 'event_date' => '2026-11-01', 'outcome' => 'Corrective'],
            ['id' => 3, 'module' => 'Maintenance', 'event_type' => 'Started', 'business_id' => 'MNT-3', 'event_date' => '2026-11-20', 'outcome' => 'Corrective'],
        ],
        2 => [],
        3 => [],
        4 => [],
        5 => [],
    ],
];

$basePortfolio = buildAiV2Portfolio($smallEvidence, $analysisDate);
$enriched = enrichAiPortfolioWithMl($basePortfolio, $smallEvidence, $analysisDate);

assertAiMl($enriched['model_card']['version'] === 'AIML-V3.0', 'Model card version must be AIML-V3.0.');
assertAiMl(
    $enriched['model_card']['training_mode'] === 'Hybrid Cold-Start Baseline',
    'Small portfolios (< 15 assets) must use Hybrid Cold-Start Baseline mode.'
);

$byId = [];
foreach ($enriched['analyses'] as $row) {
    $byId[$row['asset_id']] = $row;
}

// Verify existing AIAA-V1.0 / AIDSV2.0 keys were untouched
foreach ($basePortfolio as $orig) {
    $after = $byId[$orig['asset_id']];
    assertAiMl($after['score'] === $orig['score'], 'Additive ML must never alter v1 score.');
    assertAiMl($after['level'] === $orig['level'], 'Additive ML must never alter v1 level.');
    assertAiMl($after['components'] === $orig['components'], 'Additive ML must never alter v1 components.');
}

$riskProb = $byId['AST-ML-RISK']['ml']['failure_probability'];
$healthyProb = $byId['AST-ML-HEALTHY']['ml']['failure_probability'];
assertAiMl($riskProb >= 0 && $riskProb <= 100, 'Failure probability must remain within [0, 100].');
assertAiMl($healthyProb >= 0 && $healthyProb <= 100, 'Healthy probability must remain within [0, 100].');
assertAiMl($riskProb > $healthyProb + 40, 'High-risk asset must score substantially higher failure probability than a healthy new asset.');
assertAiMl($byId['AST-ML-RISK']['ml']['failure_tier'] === 'High Risk', 'High-risk asset must be classified as High Risk.');
assertAiMl(count($byId['AST-ML-RISK']['ml']['top_drivers']) >= 1, 'XAI feature drivers must be populated.');

// Verify Budget Forecaster math
$bf = $enriched['budget_forecast'];
assertAiMl($bf['horizon_6m']['estimated_budget'] === 50000.00, '0-6m budget must equal 50,000.00 for AST-ML-RISK.');
assertAiMl($bf['horizon_12m']['estimated_budget'] === 30000.00, '6-12m budget must equal 30,000.00 for aging AST-ML-AGING.');
assertAiMl($bf['horizon_24m']['estimated_budget'] === 25000.00, '12-24m budget must equal 25,000.00 for AST-ML-MID (remaining 18 mos).');
assertAiMl($bf['total_24m_budget'] === 105000.00, 'Total 24m budget must sum cleanly to 105,000.00.');
assertAiMl($bf['unvalued_risk_count'] === 1, 'Lost unvalued asset must increment unvalued_risk_count.');

// 3. Peer-Group Z-Score Anomaly Detection (5 healthy laptops + 1 lemon laptop with 5 repairs)
$peerEvidence = [
    'category_useful_life' => ['computer' => 60, 'furniture' => 120],
    'assets' => [],
    'maintenance_by_asset' => [],
    'audits_by_asset' => [],
    'events_by_asset' => [],
];
for ($i = 1; $i <= 5; $i++) {
    $peerEvidence['assets'][] = [
        'id' => $i, 'asset_id' => 'AST-PEER-' . $i, 'asset_name' => 'Laptop #' . $i,
        'category' => 'Computer', 'acquisition_date' => '2024-01-01',
        'purchase_cost' => 35000.0, 'status' => 'Assigned',
    ];
    $peerEvidence['maintenance_by_asset'][$i] = [];
    $peerEvidence['audits_by_asset'][$i] = [];
    $peerEvidence['events_by_asset'][$i] = [];
}
// Lemon laptop #6 with 5 corrective repairs
$peerEvidence['assets'][] = [
    'id' => 6, 'asset_id' => 'AST-LEMON', 'asset_name' => 'Faulty Laptop',
    'category' => 'Computer', 'acquisition_date' => '2024-01-01',
    'purchase_cost' => 35000.0, 'status' => 'Assigned',
];
$lemonMaint = [];
$lemonEvents = [];
for ($m = 1; $m <= 5; $m++) {
    $dateStr = sprintf('2026-0%d-10', $m);
    $lemonMaint[] = ['maintenance_id' => 'MNT-LEM-' . $m, 'maintenance_type' => 'Corrective', 'status' => 'Completed', 'scheduled_date' => $dateStr];
    $lemonEvents[] = ['id' => 100 + $m, 'module' => 'Maintenance', 'event_type' => 'Completed', 'business_id' => 'MNT-LEM-' . $m, 'event_date' => $dateStr, 'outcome' => 'Corrective'];
}
$peerEvidence['maintenance_by_asset'][6] = $lemonMaint;
$peerEvidence['audits_by_asset'][6] = [];
$peerEvidence['events_by_asset'][6] = $lemonEvents;

// Small peer group category (< 3 assets)
$peerEvidence['assets'][] = [
    'id' => 7, 'asset_id' => 'AST-SOLO-DESK', 'asset_name' => 'Faculty Desk',
    'category' => 'Furniture', 'acquisition_date' => '2024-01-01',
    'purchase_cost' => 8000.0, 'status' => 'Available',
];
$peerEvidence['maintenance_by_asset'][7] = [];
$peerEvidence['audits_by_asset'][7] = [];
$peerEvidence['events_by_asset'][7] = [];

$peerPortfolio = buildAiV2Portfolio($peerEvidence, $analysisDate);
$peerEnriched = enrichAiPortfolioWithMl($peerPortfolio, $peerEvidence, $analysisDate);
$peerById = [];
foreach ($peerEnriched['analyses'] as $row) {
    $peerById[$row['asset_id']] = $row;
}

assertAiMl(
    $peerById['AST-LEMON']['ml']['anomaly']['status'] === 'Statistical Outlier (Lemon Asset)',
    'Laptop with 5 corrective repairs among 5 healthy peers must be flagged as Statistical Outlier.'
);
assertAiMl(
    $peerById['AST-LEMON']['ml']['anomaly']['z_score'] >= 1.5,
    'Outlier Z-score must be >= 1.5.'
);
assertAiMl(
    $peerById['AST-PEER-1']['ml']['anomaly']['status'] === 'Normal Peer Range',
    'Healthy peer laptops must be marked Normal Peer Range.'
);
assertAiMl(
    $peerById['AST-SOLO-DESK']['ml']['anomaly']['status'] === 'Insufficient Peer Group',
    'Category with fewer than 3 assets must report Insufficient Peer Group.'
);
assertAiMl(
    $peerEnriched['model_card']['outlier_count'] === 1,
    'Outlier count in model card must equal 1.'
);

// 4. Live Gradient Descent Training Mode (>= 15 labeled samples)
$liveEvidence = [
    'category_useful_life' => ['computer' => 60],
    'assets' => [],
    'maintenance_by_asset' => [],
    'audits_by_asset' => [],
    'events_by_asset' => [],
];
for ($i = 1; $i <= 18; $i++) {
    $isRisk = $i <= 6;
    $liveEvidence['assets'][] = [
        'id' => $i,
        'asset_id' => sprintf('AST-TRAIN-%02d', $i),
        'asset_name' => $isRisk ? 'Failing PC ' . $i : 'Healthy PC ' . $i,
        'category' => 'Computer',
        'acquisition_date' => $isRisk ? '2020-01-01' : '2026-09-01',
        'purchase_cost' => 40000.0,
        'status' => $isRisk ? 'Under Maintenance' : 'Assigned',
    ];
    $liveEvidence['maintenance_by_asset'][$i] = $isRisk
        ? [
            ['maintenance_id' => 'MNT-TR-' . $i . 'A', 'maintenance_type' => 'Corrective', 'status' => 'Completed', 'scheduled_date' => '2026-10-05'],
            ['maintenance_id' => 'MNT-TR-' . $i . 'B', 'maintenance_type' => 'Corrective', 'status' => 'In Progress', 'scheduled_date' => '2026-11-15'],
        ]
        : [
            ['maintenance_id' => 'MNT-TR-P' . $i, 'maintenance_type' => 'Preventive', 'status' => 'Completed', 'scheduled_date' => '2026-10-10'],
        ];
    $liveEvidence['audits_by_asset'][$i] = $isRisk
        ? [['id' => $i, 'audit_id' => 'AUD-TR-' . $i, 'asset_id' => $i, 'audit_date' => '2026-11-01', 'result' => 'Damaged', 'status' => 'Completed']]
        : [['id' => $i, 'audit_id' => 'AUD-TR-' . $i, 'asset_id' => $i, 'audit_date' => '2026-11-01', 'result' => 'Verified', 'status' => 'Completed']];
    $liveEvidence['events_by_asset'][$i] = $isRisk
        ? [
            ['id' => 200 + $i, 'module' => 'Maintenance', 'event_type' => 'Completed', 'business_id' => 'MNT-TR-' . $i . 'A', 'event_date' => '2026-10-05', 'outcome' => 'Corrective'],
            ['id' => 300 + $i, 'module' => 'Maintenance', 'event_type' => 'Started', 'business_id' => 'MNT-TR-' . $i . 'B', 'event_date' => '2026-11-15', 'outcome' => 'Corrective'],
        ]
        : [];
}

$livePortfolio = buildAiV2Portfolio($liveEvidence, $analysisDate);
$liveEnriched = enrichAiPortfolioWithMl($livePortfolio, $liveEvidence, $analysisDate);
assertAiMl(
    $liveEnriched['model_card']['training_mode'] === 'Live Logistic Regression (Trained)',
    'Portfolios with >= 15 balanced samples must activate Live Logistic Regression training.'
);
assertAiMl($liveEnriched['model_card']['sample_count'] === 18, 'Model card must report all 18 samples.');

$liveById = [];
foreach ($liveEnriched['analyses'] as $row) {
    $liveById[$row['asset_id']] = $row;
}
assertAiMl(
    $liveById['AST-TRAIN-01']['ml']['failure_probability'] > $liveById['AST-TRAIN-15']['ml']['failure_probability'] + 50,
    'Live-trained Logistic Regression must clearly separate failing assets from healthy assets.'
);

// 5. Static Security Check: ZERO write SQL statements inside includes/ml/*.php
$mlFiles = glob(__DIR__ . '/../includes/ml/*.php') ?: [];
assertAiMl(count($mlFiles) === 4, 'Expected exactly 4 ML files in includes/ml/.');
foreach ($mlFiles as $mlFile) {
    $source = file_get_contents($mlFile) ?: '';
    assertAiMl(
        !preg_match('/\b(INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM|ALTER\s+TABLE)\b/i', $source),
        basename($mlFile) . ' must not contain mutating SQL statements.'
    );
    assertAiMl(
        !str_contains($source, 'getDbConnection'),
        basename($mlFile) . ' must remain pure read-only array computation with no DB writes.'
    );
}

echo "AIML-V3.0 hybrid ML tests passed: {$testsRun}\n";
