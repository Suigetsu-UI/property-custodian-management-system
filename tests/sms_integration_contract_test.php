<?php

require_once __DIR__ . '/../includes/sms_integration_config.php';
require_once __DIR__ . '/../includes/sms_integration_client.php';
require_once __DIR__ . '/../includes/sms_integration_api.php';

$testsRun = 0;

function assertSms(bool $condition, string $message): void
{
    global $testsRun;
    $testsRun++;

    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
}

final class FakeSmsIntegrationStore implements SmsIntegrationStore
{
    public array $logs = [];
    public array $requests = [];
    public array $idempotency = [];
    public bool $allowRateLimit = true;

    public function checkRateLimit(string $scopeKey, int $maxRequests, int $windowSeconds): array
    {
        return $this->allowRateLimit
            ? ['allowed' => true, 'retry_after' => 0]
            : ['allowed' => false, 'retry_after' => $windowSeconds];
    }

    public function listAvailableAssets(array $filters): array
    {
        return [
            'assets' => [['asset_id' => 'AST-000006', 'status' => 'Available']],
            'pagination' => ['page' => 1, 'limit' => 50, 'total' => 1],
        ];
    }

    public function listEmployeeAssets(string $employeeId): array
    {
        return [
            'employee_id' => $employeeId,
            'active_asset_count' => 1,
            'clearance_eligible' => false,
            'assets' => [['asset_id' => 'AST-000002', 'employee_id' => $employeeId, 'status' => 'Assigned']],
        ];
    }

    public function getFinanceValuation(): array
    {
        return [
            'as_of_date' => '2026-12-27',
            'currency' => 'PHP',
            'active_asset_count' => 2,
            'total_original_cost' => 90000.00,
            'total_accumulated_depreciation' => 30000.00,
            'total_current_book_value' => 60000.00,
            'sold_dispositions_source' => 'property_core_service',
            'sold_dispositions' => [['disposition_id' => 'DSP-000001', 'status' => 'Sold']],
        ];
    }

    public function findIdempotencyRecord(string $idempotencyKey, string $scope): ?array
    {
        return $this->idempotency[$idempotencyKey . '|' . $scope] ?? null;
    }

    public function createExternalRequest(
        array $record,
        string $idempotencyKey,
        string $scope,
        string $responseHash,
        int $responseStatus,
        array $responseBody
    ): array {
        $id = count($this->requests) + 1;
        $this->requests[] = $record + ['id' => $id];
        $responseBody['data']['id'] = $id;
        $responseBody['data']['created_at'] = '2026-12-27T09:57:00+08:00';
        $this->idempotency[$idempotencyKey . '|' . $scope] = [
            'idempotency_key' => $idempotencyKey,
            'scope' => $scope,
            'response_hash' => $responseHash,
            'response_status' => $responseStatus,
            'response_body' => $responseBody,
            'expires_at' => '2026-12-28T09:57:00+08:00',
        ];
        return $responseBody;
    }

    public function logIntegrationEvent(array $entry): void
    {
        $this->logs[] = $entry;
    }
}

$root = dirname(__DIR__);
$token = str_repeat('s', 40);
$store = new FakeSmsIntegrationStore();
$kernel = new SmsIntegrationApiKernel(
    $store,
    $token,
    ['max_requests' => 60, 'window_seconds' => 60],
    ['academic_hr' => 'configured', 'finance' => 'offline_fallback']
);

// 1. Schema SQL assertions
$sql = file_get_contents($root . '/database/sms_integration_v1.sql') ?: '';
assertSms(str_contains($sql, 'BEGIN;') && str_contains($sql, 'COMMIT;'), 'Migration must use BEGIN/COMMIT.');
foreach ([
    'CREATE TABLE IF NOT EXISTS public.sms_integration_logs',
    'CREATE TABLE IF NOT EXISTS public.sms_external_requests',
    'CREATE TABLE IF NOT EXISTS public.api_idempotency_keys',
    "INTERVAL '24 hours'",
    'ENABLE ROW LEVEL SECURITY',
    'GRANT SELECT, INSERT ON TABLE public.sms_integration_logs TO pcms_app;',
    'GRANT SELECT, INSERT, UPDATE ON TABLE public.sms_external_requests TO pcms_app;',
    'GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.api_idempotency_keys TO pcms_app;',
] as $fragment) {
    assertSms(str_contains($sql, $fragment), "Migration must include: {$fragment}");
}

// 2. Auth rejection & unconfigured service token
$missingAuth = $kernel->dispatch('GET', '/api/sms/v1/health', ['X-Request-Id' => 'req-unauth-1']);
assertSms(
    $missingAuth['status'] === 401 &&
    $missingAuth['body']['error']['code'] === 'AUTHENTICATION_REQUIRED' &&
    $missingAuth['headers']['X-Request-Id'] === 'req-unauth-1',
    'Missing Bearer token must return 401 and echo X-Request-Id.'
);
$wrongAuth = $kernel->dispatch('GET', '/api/sms/v1/health', ['Authorization' => 'Bearer wrong-token']);
assertSms(
    $wrongAuth['status'] === 401 &&
    str_starts_with($wrongAuth['headers']['X-Request-Id'], 'sms-'),
    'Wrong Bearer token must return 401 and auto-generate X-Request-Id.'
);
$unconfiguredKernel = new SmsIntegrationApiKernel($store, 'short');
$unconfiguredResp = $unconfiguredKernel->dispatch('GET', '/api/sms/v1/health', ['Authorization' => 'Bearer ' . $token]);
assertSms(
    $unconfiguredResp['status'] === 503 &&
    $unconfiguredResp['body']['error']['code'] === 'SERVICE_NOT_CONFIGURED',
    'Short/unconfigured server token must fail closed with 503.'
);

// 3. Authenticated read endpoints
$authHeaders = ['Authorization' => 'Bearer ' . $token, 'X-Request-Id' => 'req-ok-1'];
$health = $kernel->dispatch('GET', '/api/sms/v1/health', $authHeaders);
assertSms($health['status'] === 200 && $health['body']['data']['status'] === 'healthy', 'Health endpoint must return 200.');
$avail = $kernel->dispatch('GET', '/api/sms/v1/assets/available', $authHeaders);
assertSms($avail['status'] === 200 && $avail['body']['data']['assets'][0]['status'] === 'Available', 'Available assets endpoint must return 200.');
$emp = $kernel->dispatch('GET', '/api/sms/v1/assets/employee/EMP-1001', $authHeaders);
assertSms($emp['status'] === 200 && $emp['body']['data']['employee_id'] === 'EMP-1001', 'Employee assets endpoint must return 200.');
$val = $kernel->dispatch('GET', '/api/sms/v1/finance/valuation', $authHeaders);
assertSms($val['status'] === 200 && $val['body']['data']['sold_dispositions_source'] === 'property_core_service', 'Finance valuation endpoint must return totals and Sold read-backs.');

// 4. POST /api/sms/v1/requests idempotency & conflict
$missingIdem = $kernel->dispatch('POST', '/api/sms/v1/requests', $authHeaders, [], [
    'source_system' => 'school_events',
    'request_type' => 'equipment_reservation',
    'payload' => ['item' => 'Projector', 'qty' => 2],
]);
assertSms(
    $missingIdem['status'] === 400 &&
    $missingIdem['body']['error']['code'] === 'IDEMPOTENCY_KEY_REQUIRED',
    'POST /requests without Idempotency-Key must return 400.'
);

$idemHeaders = $authHeaders + ['Idempotency-Key' => 'evt-2026-12-27-001'];
$payload = [
    'source_system' => 'school_events',
    'request_type' => 'equipment_reservation',
    'payload' => ['item' => 'Projector', 'qty' => 2],
];
$firstPost = $kernel->dispatch('POST', '/api/sms/v1/requests', $idemHeaders, [], $payload);
$replayPost = $kernel->dispatch('POST', '/api/sms/v1/requests', $idemHeaders, [], $payload);
assertSms(
    $firstPost['status'] === 201 &&
    $replayPost['status'] === 201 &&
    ($replayPost['headers']['X-Idempotent-Replay'] ?? '') === 'true' &&
    $replayPost['body']['data']['idempotent_replay'] === true &&
    count($store->requests) === 1,
    'Replaying the same Idempotency-Key and payload must return cached 201 without duplicating rows.'
);
$conflictPost = $kernel->dispatch('POST', '/api/sms/v1/requests', $idemHeaders, [], [
    'source_system' => 'clinic',
    'request_type' => 'supply_request',
    'payload' => ['item' => 'First Aid Kit', 'qty' => 1],
]);
assertSms(
    $conflictPost['status'] === 409 &&
    $conflictPost['body']['error']['code'] === 'IDEMPOTENCY_KEY_CONFLICT',
    'Reusing an Idempotency-Key with a different payload must return 409.'
);

// 5. Rate limiting
$store->allowRateLimit = false;
$rateLimited = $kernel->dispatch('GET', '/api/sms/v1/health', $authHeaders);
assertSms(
    $rateLimited['status'] === 429 &&
    $rateLimited['body']['error']['code'] === 'RATE_LIMIT_EXCEEDED' &&
    isset($rateLimited['headers']['Retry-After']),
    'Exceeded rate limit must return 429 with Retry-After.'
);
$store->allowRateLimit = true;

// 6. Archive exclusion, advisory lock, constant-time auth & boundary checks
$apiSrc = file_get_contents($root . '/includes/sms_integration_api.php') ?: '';
assertSms(
    substr_count($apiSrc, 'archived_at IS NULL') >= 3 &&
    str_contains($apiSrc, 'pg_advisory_xact_lock') &&
    str_contains($apiSrc, 'hash_equals(') &&
    str_contains($apiSrc, 'getPropertyCoreServiceClient()->listDispositions(') &&
    !preg_match('/FROM\s+asset_dispositions/i', $apiSrc) &&
    !preg_match('/FROM\s+procurement/i', $apiSrc),
    'API store must exclude archived rows, use advisory-lock throttling, constant-time auth, and service client for dispositions.'
);

// 7. Outbound client: bounded timeouts, session cache, graceful offline fallback
$calls = 0;
$sessionBag = [];
$clientLive = new SmsIntegrationClient(
    ['configured' => true, 'base_url' => 'https://hr.example.test', 'token' => 'hr-token-1234567890'],
    ['configured' => false, 'base_url' => '', 'token' => ''],
    9999,
    99999,
    900,
    null,
    static function (string $m, string $u, array $h, ?string $p, int $ct, int $rt) use (&$calls): array {
        $calls++;
        assertSms($ct <= 1500 && $rt <= 5000, 'Outbound client must clamp timeouts to <= 1500ms / 5000ms.');
        return [
            'status' => 200,
            'body' => json_encode(['data' => ['employees' => [
                ['hr_employee_id' => 'EMP-1001', 'full_name' => 'Ms. Yuna Reyes', 'department' => 'ICT Office'],
            ]]]),
        ];
    }
);
$hr1 = $clientLive->fetchHrEmployees(false, $sessionBag);
$hr2 = $clientLive->fetchHrEmployees(false, $sessionBag);
assertSms(
    $hr1['ok'] === true && $hr1['source'] === 'academic_hr_live' &&
    $hr2['ok'] === true && $hr2['source'] === 'session_cache' &&
    $calls === 1,
    'HR directory fetch must cache in session and avoid repeat outbound calls within TTL.'
);

$offlineClient = new SmsIntegrationClient(
    ['configured' => true, 'base_url' => 'https://hr-down.example.test', 'token' => 'hr-token-1234567890'],
    ['configured' => true, 'base_url' => 'https://fin-down.example.test', 'token' => 'fin-token-1234567890'],
    1500,
    5000,
    900,
    null,
    static fn (): array => ['status' => 0, 'body' => '', 'error' => 'timeout']
);
$hrFallback = $offlineClient->fetchHrEmployees(true);
$finFallback = $offlineClient->fetchFinanceBudgetStatus('ICT-2026');
$pushFallback = $offlineClient->pushFinanceValuationSummary(['total' => 100], 'val-sync-1');
assertSms(
    $hrFallback['ok'] === false && $hrFallback['offline'] === true && $hrFallback['source'] === 'manual_fallback' &&
    $finFallback['ok'] === false && $finFallback['offline'] === true && $finFallback['source'] === 'manual_fallback' &&
    $pushFallback['ok'] === false && $pushFallback['offline'] === true && $pushFallback['source'] === 'manual_fallback',
    'Unreachable HR/Finance subsystems must fall back gracefully without throwing.'
);

// 8. Secret hygiene & .env.example placeholders
$envExample = file_get_contents($root . '/.env.example') ?: '';
foreach (['SMS_INTEGRATION_TOKEN', 'SMS_HR_API_TOKEN', 'SMS_FINANCE_API_TOKEN'] as $envKey) {
    assertSms(
        preg_match('/^' . $envKey . '=\s*$/m', $envExample) === 1,
        ".env.example must keep {$envKey} placeholder empty."
    );
}
foreach (array_merge(glob($root . '/assets/js/*.js') ?: [], glob($root . '/modules/*/*.php') ?: []) as $browserFile) {
    $src = file_get_contents($browserFile) ?: '';
    assertSms(
        !str_contains($src, 'SMS_INTEGRATION_TOKEN') &&
        !str_contains($src, 'SMS_HR_API_TOKEN') &&
        !str_contains($src, 'SMS_FINANCE_API_TOKEN'),
        basename($browserFile) . ' must never expose SMS tokens to browser code.'
    );
}

// 9. OpenAPI spec check
$openapi = file_get_contents($root . '/docs/sms-integration-openapi.yaml') ?: '';
foreach ([
    'openapi: 3.0.3',
    '/health:',
    '/assets/available:',
    '/assets/employee/{employee_id}:',
    '/finance/valuation:',
    '/requests:',
    'X-Request-Id',
    'Idempotency-Key',
    'RATE_LIMIT_EXCEEDED',
    'IDEMPOTENCY_KEY_CONFLICT',
    'AUTHENTICATION_REQUIRED',
] as $specLine) {
    assertSms(str_contains($openapi, $specLine), "OpenAPI spec must document: {$specLine}");
}

echo "SMS integration contract tests passed: {$testsRun}" . PHP_EOL;
