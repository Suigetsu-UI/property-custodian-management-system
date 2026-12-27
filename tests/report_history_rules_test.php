<?php

require_once __DIR__ . '/../includes/report_functions.php';

$testsRun = 0;

function assertReportHistory(bool $condition, string $message): void
{
    global $testsRun;
    $testsRun++;

    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
}

function reportFixtureIds(array $events): array
{
    return array_values(array_map(
        static fn (array $event): string => (string) $event['business_id'],
        array_filter(
            $events,
            static fn (array $event): bool => str_starts_with(
                (string) ($event['business_id'] ?? ''),
                'RPT-99'
            )
        )
    ));
}

function reportSourceSection(
    string $source,
    string $start,
    string $end
): string {
    $startAt = strpos($source, $start);
    $endAt = $startAt === false
        ? false
        : strpos($source, $end, $startAt + strlen($start));

    if ($startAt === false || $endAt === false) {
        throw new RuntimeException('Unable to isolate source section.');
    }

    return substr($source, $startAt, $endAt - $startAt);
}

$bounds = buildReportDateBounds('2026-09-09', '2026-09-09');

assertReportHistory(
    $bounds === [
        'start_date' => '2026-09-09',
        'end_date' => '2026-09-09',
        'end_exclusive' => '2026-09-10',
    ],
    'A Daily report must use a start-inclusive and next-day-exclusive boundary.'
);
assertReportHistory(
    getReportEventModules('Asset Report') === ['Asset Registry'],
    'Asset reports must permit only Asset Registry events.'
);
assertReportHistory(
    getReportEventModules('Maintenance Report') === ['Maintenance'],
    'Maintenance reports must permit only Maintenance events.'
);
assertReportHistory(
    getReportEventModules('Full System Report') === [
        'Procurement',
        'Inventory',
        'Asset Registry',
        'Maintenance',
        'Audit',
    ],
    'Full reports must permit exactly the five property-management modules.'
);

$viewSource = file_get_contents(
    __DIR__ . '/../modules/reports/view_report.php'
);
$downloadSource = file_get_contents(
    __DIR__ . '/../modules/reports/download_report.php'
);

assertReportHistory(
    !str_contains($viewSource, 'Current System Snapshot') &&
    !str_contains($downloadSource, 'CURRENT SYSTEM SNAPSHOT'),
    'Period reports must not append current-state snapshots.'
);
assertReportHistory(
    !preg_match('/generate(?:Procurement|Inventory|Asset|Maintenance|Audit|FullSystem)Summary\s*\(/', $viewSource) &&
    !preg_match('/generate(?:Procurement|Inventory|Asset|Maintenance|Audit|FullSystem)Summary\s*\(/', $downloadSource),
    'Report renderers must not query current business records for inclusion.'
);
assertReportHistory(
    str_contains($viewSource, 'buildReportSignatories') &&
    str_contains($downloadSource, 'buildReportSignatories') &&
    str_contains($viewSource, 'Report Validity') &&
    str_contains($downloadSource, 'REPORT VALIDITY & OFFICIAL SIGNATORIES'),
    'Report renderers must include official report validity and signatory sections.'
);

$signatories = buildReportSignatories([
    'report_type' => 'Asset Report',
    'start_date' => '2026-09-01',
    'end_date' => '2026-09-30',
], [
    'name' => 'Test Administrator',
    'role' => 'Administrator',
]);
assertReportHistory(
    $signatories['institution_name'] === 'ST. AGNES ACADEMY OF CALOOCAN' &&
    $signatories['prepared_by_name'] === 'Test Administrator' &&
    $signatories['prepared_by_title'] === 'Administrator' &&
    $signatories['verified_by_title'] === 'Property Custodian' &&
    $signatories['approved_by_title'] === 'School Director / Principal' &&
    str_starts_with($signatories['control_number'], 'SAAC-PCMS-RPT-'),
    'buildReportSignatories must return deterministic institutional signatory metadata.'
);

// CSV formula-injection neutralization & UTF-8 BOM checks
foreach (['=SUM(A1:A2)', '+1+1', '-2+3', '@cmd|calc', "\tlead", "\rlead"] as $dangerous) {
    $sanitized = sanitizeReportCsvCell($dangerous);
    assertReportHistory(
        str_starts_with($sanitized, "'"),
        'sanitizeReportCsvCell must prefix dangerous formula/control starters with a single quote.'
    );
    $row = formatReportCsvRow([$dangerous]);
    assertReportHistory(
        str_starts_with($row, '"\'') && str_ends_with($row, "\"\r\n"),
        'formatReportCsvRow must quote formula-escaped CSV cells.'
    );
}
assertReportHistory(
    sanitizeReportCsvCell('₱52,000.00 — Señorita Niño') === '₱52,000.00 — Señorita Niño' &&
    formatReportCsvRow(['₱52,000.00', 'Quoted "Item"']) === "\"₱52,000.00\",\"Quoted \"\"Item\"\"\"\r\n",
    'CSV formatting must preserve peso signs and Filipino characters while RFC-4180 quoting commas and quotes.'
);
$sampleCsv = buildHistoricalReportCsv(
    'Asset Report',
    'Monthly',
    ['start_date' => '2026-12-01', 'end_date' => '2026-12-31'],
    [
        'total_events' => 1,
        'period_metrics' => ['Assets transferred' => 1],
        'events' => [[
            'event_date' => '2026-12-15',
            'module' => 'Asset Registry',
            'event_type' => 'Transferred',
            'business_id' => 'AST-000001',
            'record_name_snap' => '=HYPERLINK("http://evil")',
            'category_snap' => 'Computer',
            'related_business_id' => 'EMP-1002',
            'quantity_delta' => null,
            'from_status' => 'Assigned',
            'to_status' => 'Assigned',
            'outcome' => '',
            'performed_by' => 'custodian',
            'description' => 'Dell OptiPlex — ₱52,000.00',
        ]],
    ],
    $signatories
);
assertReportHistory(
    str_starts_with($sampleCsv, "\xEF\xBB\xBF") &&
    str_contains($sampleCsv, '₱52,000.00') &&
    str_contains($sampleCsv, 'Assets transferred,1') &&
    str_contains($sampleCsv, 'REPORT VALIDITY & OFFICIAL SIGNATORIES') &&
    str_contains($sampleCsv, '"\'=HYPERLINK(""http://evil"")"'),
    'buildHistoricalReportCsv must emit UTF-8 BOM, preserve peso symbols, escape formula cells, and include signatories.'
);
assertReportHistory(
    str_contains($downloadSource, "format'] ?? 'txt'") &&
    str_contains($downloadSource, "text/csv; charset=UTF-8") &&
    str_contains($downloadSource, 'buildHistoricalReportCsv('),
    'download_report.php must default to txt and support csv export with text/csv UTF-8 headers.'
);

$propertyCoreSource = file_get_contents(
    __DIR__ . '/../services/property_core/src/PropertyCoreRepository.php'
);
$procurementSource = file_get_contents(
    __DIR__ . '/../services/procurement/src/ProcurementRepository.php'
);
$inventoryUpdateSource = reportSourceSection(
    $propertyCoreSource,
    'public function updateInventory(',
    'public function deleteInventory('
);
$assetUpdateSource = reportSourceSection(
    $propertyCoreSource,
    'public function updateAsset(',
    'public function assignAsset('
);
$procurementUpdateSource = reportSourceSection(
    $procurementSource,
    'public function update(',
    'public function delete('
);

assertReportHistory(
    str_contains($inventoryUpdateSource, "'event_type' => \$delta !== 0") &&
    str_contains($inventoryUpdateSource, "'Updated'"),
    'Inventory detail-only updates must create a dated Inventory event.'
);
assertReportHistory(
    str_contains($assetUpdateSource, "'event_type' => 'Updated'") &&
    str_contains($assetUpdateSource, "'module' => 'Asset Registry'"),
    'Asset detail updates must create a dated Asset Registry event.'
);
assertReportHistory(
    str_contains($procurementUpdateSource, "'event_type' => 'Updated'") &&
    str_contains($procurementUpdateSource, "'module' => 'Procurement'"),
    'Procurement detail updates must create a dated Procurement event.'
);

$pdo = getDbConnection();
$pdo->beginTransaction();

try {
    $insert = $pdo->prepare(
        "INSERT INTO property_events (
            module, event_type, business_id, event_date, performed_by
         ) VALUES (
            :module, :event_type, :business_id, :event_date, 'REPORT-TEST'
         )"
    );
    $fixtures = [
        ['Asset Registry', 'Assigned', 'RPT-990001', '2026-09-08'],
        ['Asset Registry', 'Registered', 'RPT-990002', '2026-09-09'],
        ['Maintenance', 'Completed', 'RPT-990003', '2026-09-09'],
        ['Inventory', 'Stock Increased', 'RPT-990004', '2026-09-09'],
        ['Asset Registry', 'Returned', 'RPT-990005', '2026-09-10'],
    ];

    foreach ($fixtures as [$module, $eventType, $businessId, $eventDate]) {
        $insert->execute([
            'module' => $module,
            'event_type' => $eventType,
            'business_id' => $businessId,
            'event_date' => $eventDate,
        ]);
    }

    $assetReport = generateHistoricalActivityReport(
        'Asset Report',
        '2026-09-09',
        '2026-09-09',
        $pdo
    );
    $maintenanceReport = generateHistoricalActivityReport(
        'Maintenance Report',
        '2026-09-09',
        '2026-09-09',
        $pdo
    );
    $fullReport = generateHistoricalActivityReport(
        'Full System Report',
        '2026-09-09',
        '2026-09-09',
        $pdo
    );

    assertReportHistory(
        reportFixtureIds($assetReport['events']) === ['RPT-990002'],
        'A September 9 Asset report must exclude September 8, September 10, and non-Asset events.'
    );
    assertReportHistory(
        reportFixtureIds($maintenanceReport['events']) === ['RPT-990003'],
        'A September 9 Maintenance report must include only the Maintenance event.'
    );
    assertReportHistory(
        reportFixtureIds($fullReport['events']) === [
            'RPT-990004',
            'RPT-990003',
            'RPT-990002',
        ],
        'A September 9 Full report must combine supported modules without leaking adjacent dates.'
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "Historical report rules passed: {$testsRun}" . PHP_EOL;
