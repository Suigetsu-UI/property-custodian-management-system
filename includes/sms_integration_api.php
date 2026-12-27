<?php

require_once __DIR__ . '/sms_integration_config.php';
require_once __DIR__ . '/property_core_service_client.php';
require_once __DIR__ . '/../services/property_core/src/AssetLifecycleCalculator.php';

interface SmsIntegrationStore
{
    public function checkRateLimit(
        string $scopeKey,
        int $maxRequests,
        int $windowSeconds
    ): array;

    public function listAvailableAssets(array $filters): array;

    public function listEmployeeAssets(string $employeeId): array;

    public function getFinanceValuation(): array;

    public function findIdempotencyRecord(
        string $idempotencyKey,
        string $scope
    ): ?array;

    public function createExternalRequest(
        array $record,
        string $idempotencyKey,
        string $scope,
        string $responseHash,
        int $responseStatus,
        array $responseBody
    ): array;

    public function logIntegrationEvent(array $entry): void;
}

final class PdoSmsIntegrationStore implements SmsIntegrationStore
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function checkRateLimit(
        string $scopeKey,
        int $maxRequests,
        int $windowSeconds
    ): array {
        $startedTx = false;

        try {
            if (!$this->pdo->inTransaction()) {
                $this->pdo->beginTransaction();
                $startedTx = true;
            }

            $lockStmt = $this->pdo->prepare(
                'SELECT pg_advisory_xact_lock(hashtext(:lock_key))'
            );
            $lockStmt->execute(['lock_key' => 'sms_rate_limit:' . $scopeKey]);

            $countStmt = $this->pdo->prepare(
                "SELECT COUNT(*) AS request_count
                 FROM sms_integration_logs
                 WHERE direction = 'inbound'
                   AND subsystem = :subsystem
                   AND created_at >= (now() - make_interval(secs => :window_seconds))"
            );
            $countStmt->bindValue(':subsystem', substr($scopeKey, 0, 50), PDO::PARAM_STR);
            $countStmt->bindValue(':window_seconds', max(10, $windowSeconds), PDO::PARAM_INT);
            $countStmt->execute();
            $count = (int) ($countStmt->fetchColumn() ?: 0);

            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            if ($count >= $maxRequests) {
                return [
                    'allowed' => false,
                    'retry_after' => max(1, $windowSeconds),
                ];
            }

            return ['allowed' => true, 'retry_after' => 0];
        } catch (PDOException $error) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (in_array((string) $error->getCode(), ['42P01', '42501'], true)) {
                return ['allowed' => true, 'retry_after' => 0];
            }
            throw $error;
        }
    }

    public function listAvailableAssets(array $filters): array
    {
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 50)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $offset = ($page - 1) * $limit;
        $category = trim((string) ($filters['category'] ?? ''));

        $where = [
            'archived_at IS NULL',
            "status = 'Available'",
        ];
        $params = [];

        if ($category !== '') {
            $where[] = 'lower(category) = lower(:category)';
            $params['category'] = $category;
        }

        $sql = 'SELECT asset_id, asset_name, category, brand, model,
                       serial_number, location, acquisition_date,
                       purchase_cost, status
                FROM assets
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY asset_id ASC
                LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $countStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM assets WHERE ' . implode(' AND ', $where)
        );
        foreach ($params as $key => $value) {
            $countStmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int) ($countStmt->fetchColumn() ?: 0);

        return [
            'assets' => $stmt->fetchAll(),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
            ],
        ];
    }

    public function listEmployeeAssets(string $employeeId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT asset_id, asset_name, category, brand, model,
                    serial_number, custodian, employee_id, department,
                    location, date_assigned, status
             FROM assets
             WHERE archived_at IS NULL
               AND lower(employee_id) = lower(:employee_id)
               AND status IN ('Assigned', 'Under Maintenance', 'Lost')
             ORDER BY asset_id ASC"
        );
        $stmt->execute(['employee_id' => $employeeId]);
        $assets = $stmt->fetchAll();

        return [
            'employee_id' => $employeeId,
            'active_asset_count' => count($assets),
            'clearance_eligible' => count($assets) === 0,
            'assets' => $assets,
        ];
    }

    public function getFinanceValuation(): array
    {
        $stmt = $this->pdo->query(
            "SELECT a.asset_id, a.asset_name, a.category, a.acquisition_date,
                    a.purchase_cost, a.status,
                    c.useful_life_months
             FROM assets a
             LEFT JOIN asset_category_useful_life c
               ON lower(c.category) = lower(a.category)
             WHERE a.archived_at IS NULL
               AND a.status <> 'Sold'
             ORDER BY a.category ASC, a.asset_id ASC"
        );
        $rows = $stmt->fetchAll();
        $asOf = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));

        $totalOriginalCost = 0.0;
        $totalAccumulatedDep = 0.0;
        $totalBookValue = 0.0;
        $valuedCount = 0;
        $unvaluedCount = 0;
        $byCategory = [];

        foreach ($rows as $row) {
            $category = (string) ($row['category'] ?? 'Uncategorized');
            if (!isset($byCategory[$category])) {
                $byCategory[$category] = [
                    'category' => $category,
                    'asset_count' => 0,
                    'original_cost' => 0.0,
                    'accumulated_depreciation' => 0.0,
                    'current_book_value' => 0.0,
                ];
            }
            $byCategory[$category]['asset_count']++;

            $cost = $row['purchase_cost'] !== null && $row['purchase_cost'] !== ''
                ? (float) $row['purchase_cost']
                : null;
            $life = $row['useful_life_months'] !== null
                ? (int) $row['useful_life_months']
                : null;

            if ($cost !== null && $cost > 0) {
                $valuedCount++;
                $totalOriginalCost += $cost;
                $byCategory[$category]['original_cost'] += $cost;
            } else {
                $unvaluedCount++;
            }

            $dep = AssetLifecycleCalculator::calculateDepreciation(
                $cost,
                isset($row['acquisition_date']) ? (string) $row['acquisition_date'] : null,
                $life,
                $asOf
            );

            if ($dep['accumulated_depreciation'] !== null && $dep['current_book_value'] !== null) {
                $totalAccumulatedDep += (float) $dep['accumulated_depreciation'];
                $totalBookValue += (float) $dep['current_book_value'];
                $byCategory[$category]['accumulated_depreciation'] += (float) $dep['accumulated_depreciation'];
                $byCategory[$category]['current_book_value'] += (float) $dep['current_book_value'];
            }
        }

        foreach ($byCategory as &$cat) {
            $cat['original_cost'] = round($cat['original_cost'], 2);
            $cat['accumulated_depreciation'] = round($cat['accumulated_depreciation'], 2);
            $cat['current_book_value'] = round($cat['current_book_value'], 2);
        }
        unset($cat);

        // Fetch Sold disposition read-backs exclusively through Property Core service client.
        $soldDispositions = [];
        $soldSource = 'property_core_service';
        try {
            $dispResponse = getPropertyCoreServiceClient()->listDispositions([
                'status' => 'Sold',
                'per_page' => 50,
            ]);
            $soldDispositions = is_array($dispResponse['records'] ?? null)
                ? $dispResponse['records']
                : [];
        } catch (Throwable $error) {
            $soldDispositions = [];
            $soldSource = 'unavailable';
        }

        return [
            'as_of_date' => $asOf->format('Y-m-d'),
            'currency' => 'PHP',
            'active_asset_count' => count($rows),
            'valued_asset_count' => $valuedCount,
            'unvalued_asset_count' => $unvaluedCount,
            'total_original_cost' => round($totalOriginalCost, 2),
            'total_accumulated_depreciation' => round($totalAccumulatedDep, 2),
            'total_current_book_value' => round($totalBookValue, 2),
            'categories' => array_values($byCategory),
            'sold_dispositions_source' => $soldSource,
            'sold_dispositions' => $soldDispositions,
        ];
    }

    public function findIdempotencyRecord(
        string $idempotencyKey,
        string $scope
    ): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT idempotency_key, scope, response_hash, response_status, response_body, expires_at
             FROM api_idempotency_keys
             WHERE idempotency_key = :idempotency_key
               AND scope = :scope
               AND expires_at > now()
             LIMIT 1"
        );
        $stmt->execute([
            'idempotency_key' => $idempotencyKey,
            'scope' => $scope,
        ]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $body = is_string($row['response_body'])
            ? json_decode($row['response_body'], true)
            : $row['response_body'];

        return [
            'idempotency_key' => (string) $row['idempotency_key'],
            'scope' => (string) $row['scope'],
            'response_hash' => (string) $row['response_hash'],
            'response_status' => (int) $row['response_status'],
            'response_body' => is_array($body) ? $body : [],
            'expires_at' => (string) $row['expires_at'],
        ];
    }

    public function createExternalRequest(
        array $record,
        string $idempotencyKey,
        string $scope,
        string $responseHash,
        int $responseStatus,
        array $responseBody
    ): array {
        $this->pdo->beginTransaction();

        try {
            $purgeStmt = $this->pdo->prepare(
                "DELETE FROM api_idempotency_keys
                 WHERE idempotency_key = :idempotency_key
                   AND scope = :scope
                   AND expires_at <= now()"
            );
            $purgeStmt->execute([
                'idempotency_key' => $idempotencyKey,
                'scope' => $scope,
            ]);

            $insertStmt = $this->pdo->prepare(
                "INSERT INTO sms_external_requests (
                    request_id, source_system, request_type, payload_json, status
                 ) VALUES (
                    :request_id, :source_system, :request_type, :payload_json::jsonb, 'Pending Review'
                 )
                 RETURNING id, source_system, request_type, status, created_at"
            );
            $insertStmt->execute([
                'request_id' => $record['request_id'] ?? null,
                'source_system' => $record['source_system'],
                'request_type' => $record['request_type'],
                'payload_json' => json_encode(
                    $record['payload'],
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
                ),
            ]);
            $created = $insertStmt->fetch() ?: [];

            $finalResponse = $responseBody;
            $finalResponse['data']['id'] = (int) ($created['id'] ?? 0);
            $finalResponse['data']['created_at'] = (string) ($created['created_at'] ?? '');

            $idemStmt = $this->pdo->prepare(
                "INSERT INTO api_idempotency_keys (
                    idempotency_key, scope, response_hash, response_status, response_body, expires_at
                 ) VALUES (
                    :idempotency_key, :scope, :response_hash, :response_status, :response_body::jsonb, now() + INTERVAL '24 hours'
                 )"
            );
            $idemStmt->execute([
                'idempotency_key' => $idempotencyKey,
                'scope' => $scope,
                'response_hash' => $responseHash,
                'response_status' => $responseStatus,
                'response_body' => json_encode(
                    $finalResponse,
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
                ),
            ]);

            $this->pdo->commit();
            return $finalResponse;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function logIntegrationEvent(array $entry): void
    {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO sms_integration_logs (
                    request_id, direction, subsystem, endpoint, status_code, error_summary
                 ) VALUES (
                    :request_id, :direction, :subsystem, :endpoint, :status_code, :error_summary
                 )"
            );
            $stmt->execute([
                'request_id' => substr((string) ($entry['request_id'] ?? 'unknown'), 0, 100),
                'direction' => (string) ($entry['direction'] ?? 'inbound'),
                'subsystem' => substr((string) ($entry['subsystem'] ?? 'sms_api'), 0, 50),
                'endpoint' => substr((string) ($entry['endpoint'] ?? '/'), 0, 255),
                'status_code' => max(0, min(599, (int) ($entry['status_code'] ?? 0))),
                'error_summary' => isset($entry['error_summary']) && $entry['error_summary'] !== null
                    ? substr((string) $entry['error_summary'], 0, 500)
                    : null,
            ]);
        } catch (PDOException $error) {
            // Best-effort logging never breaks API responses.
        }
    }
}

final class SmsIntegrationApiKernel
{
    public const ALLOWED_SOURCE_SYSTEMS = [
        'academic_hr',
        'finance',
        'school_events',
        'clinic',
        'osas',
    ];

    public function __construct(
        private readonly SmsIntegrationStore $store,
        private readonly string $expectedToken,
        private readonly array $rateLimitConfig = ['max_requests' => 60, 'window_seconds' => 60],
        private readonly array $subsystemReadiness = []
    ) {
    }

    public function dispatch(
        string $method,
        string $path,
        array $headers = [],
        array $query = [],
        array $body = []
    ): array {
        $method = strtoupper(trim($method));
        $normalizedHeaders = [];
        foreach ($headers as $k => $v) {
            $normalizedHeaders[strtolower(trim((string) $k))] = trim((string) $v);
        }

        $requestId = $this->resolveRequestId($normalizedHeaders['x-request-id'] ?? '');
        $responseHeaders = ['X-Request-Id' => $requestId];
        $route = $this->normalizeRoute($path);

        // 1. Bearer authentication (constant-time)
        if (strlen($this->expectedToken) < 32) {
            return $this->finish(503, false, null, [
                'code' => 'SERVICE_NOT_CONFIGURED',
                'message' => 'SMS integration authentication is not configured.',
            ], $responseHeaders, $requestId, $route, 'sms_api', 'Inbound token not configured.');
        }

        $authHeader = $normalizedHeaders['authorization'] ?? '';
        $provided = str_starts_with($authHeader, 'Bearer ')
            ? trim(substr($authHeader, 7))
            : '';

        if ($provided === '' || !hash_equals($this->expectedToken, $provided)) {
            return $this->finish(401, false, null, [
                'code' => 'AUTHENTICATION_REQUIRED',
                'message' => 'Valid Bearer token authentication is required.',
            ], $responseHeaders, $requestId, $route, 'sms_api', 'Missing or invalid Bearer token.');
        }

        // 2. Advisory-lock rate limiting
        $maxRequests = max(1, (int) ($this->rateLimitConfig['max_requests'] ?? 60));
        $windowSeconds = max(10, (int) ($this->rateLimitConfig['window_seconds'] ?? 60));
        $rateResult = $this->store->checkRateLimit('sms_api', $maxRequests, $windowSeconds);
        if (!($rateResult['allowed'] ?? true)) {
            $responseHeaders['Retry-After'] = (string) max(1, (int) ($rateResult['retry_after'] ?? $windowSeconds));
            return $this->finish(429, false, null, [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Too many SMS integration requests. Retry after the indicated delay.',
            ], $responseHeaders, $requestId, $route, 'sms_api', 'Rate limit exceeded.');
        }

        // 3. Route dispatch
        if ($method === 'GET' && $route === '/health') {
            return $this->finish(200, true, [
                'service' => 'pcms-sms-integration',
                'api_version' => 'v1',
                'status' => 'healthy',
                'request_id' => $requestId,
                'timezone' => 'Asia/Manila',
                'subsystems' => $this->subsystemReadiness,
            ], null, $responseHeaders, $requestId, $route, 'sms_api', null);
        }

        if ($method === 'GET' && $route === '/assets/available') {
            $data = $this->store->listAvailableAssets($query);
            return $this->finish(200, true, $data, null, $responseHeaders, $requestId, $route, 'sms_api', null);
        }

        if (preg_match('#^/assets/employee/([A-Za-z0-9._-]+)$#', $route, $matches) === 1 && $method === 'GET') {
            $data = $this->store->listEmployeeAssets($matches[1]);
            return $this->finish(200, true, $data, null, $responseHeaders, $requestId, $route, 'academic_hr', null);
        }

        if ($method === 'GET' && $route === '/finance/valuation') {
            $data = $this->store->getFinanceValuation();
            return $this->finish(200, true, $data, null, $responseHeaders, $requestId, $route, 'finance', null);
        }

        if ($method === 'POST' && $route === '/requests') {
            return $this->handleExternalRequest($normalizedHeaders, $body, $responseHeaders, $requestId, $route);
        }

        if (in_array($route, ['/health', '/assets/available', '/finance/valuation', '/requests'], true)
            || preg_match('#^/assets/employee/[A-Za-z0-9._-]+$#', $route) === 1
        ) {
            return $this->finish(405, false, null, [
                'code' => 'METHOD_NOT_ALLOWED',
                'message' => 'HTTP method is not allowed for this endpoint.',
            ], $responseHeaders, $requestId, $route, 'sms_api', 'Method not allowed.');
        }

        return $this->finish(404, false, null, [
            'code' => 'ROUTE_NOT_FOUND',
            'message' => 'The requested SMS integration endpoint was not found.',
        ], $responseHeaders, $requestId, $route, 'sms_api', 'Route not found.');
    }

    private function handleExternalRequest(
        array $headers,
        array $body,
        array $responseHeaders,
        string $requestId,
        string $route
    ): array {
        $idempotencyKey = trim((string) ($headers['idempotency-key'] ?? ''));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 128) {
            return $this->finish(400, false, null, [
                'code' => 'IDEMPOTENCY_KEY_REQUIRED',
                'message' => 'A valid Idempotency-Key header (1-128 characters) is required.',
            ], $responseHeaders, $requestId, $route, 'sms_api', 'Missing or invalid Idempotency-Key.');
        }

        $sourceSystem = strtolower(trim((string) ($body['source_system'] ?? '')));
        $requestType = trim((string) ($body['request_type'] ?? ''));
        $payload = $body['payload'] ?? $body['payload_json'] ?? null;

        if (
            !in_array($sourceSystem, self::ALLOWED_SOURCE_SYSTEMS, true) ||
            $requestType === '' ||
            strlen($requestType) > 80 ||
            !is_array($payload)
        ) {
            return $this->finish(422, false, null, [
                'code' => 'INVALID_REQUEST_PAYLOAD',
                'message' => 'source_system, request_type, and a JSON object payload are required.',
            ], $responseHeaders, $requestId, $route, $sourceSystem ?: 'sms_api', 'Validation failed.');
        }

        $scope = 'POST:/api/sms/v1/requests';
        $canonicalPayload = json_encode([
            'source_system' => $sourceSystem,
            'request_type' => $requestType,
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $requestHash = hash('sha256', (string) $canonicalPayload);

        $existing = $this->store->findIdempotencyRecord($idempotencyKey, $scope);
        if ($existing !== null) {
            if (!hash_equals((string) $existing['response_hash'], $requestHash)) {
                return $this->finish(409, false, null, [
                    'code' => 'IDEMPOTENCY_KEY_CONFLICT',
                    'message' => 'This Idempotency-Key was already used with a different request payload.',
                ], $responseHeaders, $requestId, $route, $sourceSystem, 'Idempotency key payload mismatch.');
            }

            $responseHeaders['X-Idempotent-Replay'] = 'true';
            $replayBody = $existing['response_body'];
            $replayData = is_array($replayBody['data'] ?? null) ? $replayBody['data'] : [];
            $replayData['idempotent_replay'] = true;

            return $this->finish(
                (int) ($existing['response_status'] ?? 201),
                true,
                $replayData,
                null,
                $responseHeaders,
                $requestId,
                $route,
                $sourceSystem,
                null
            );
        }

        $envelope = [
            'success' => true,
            'data' => [
                'request_id' => $requestId,
                'source_system' => $sourceSystem,
                'request_type' => $requestType,
                'status' => 'Pending Review',
                'idempotency_key' => $idempotencyKey,
                'idempotent_replay' => false,
            ],
            'error' => null,
        ];

        $stored = $this->store->createExternalRequest(
            [
                'request_id' => $requestId,
                'source_system' => $sourceSystem,
                'request_type' => $requestType,
                'payload' => $payload,
            ],
            $idempotencyKey,
            $scope,
            $requestHash,
            201,
            $envelope
        );

        $responseData = is_array($stored['data'] ?? null) ? $stored['data'] : $envelope['data'];

        return $this->finish(201, true, $responseData, null, $responseHeaders, $requestId, $route, $sourceSystem, null);
    }

    private function finish(
        int $status,
        bool $success,
        ?array $data,
        ?array $error,
        array $headers,
        string $requestId,
        string $route,
        string $subsystem,
        ?string $errorSummary
    ): array {
        $this->store->logIntegrationEvent([
            'request_id' => $requestId,
            'direction' => 'inbound',
            'subsystem' => $subsystem,
            'endpoint' => '/api/sms/v1' . $route,
            'status_code' => $status,
            'error_summary' => $errorSummary,
        ]);

        return [
            'status' => $status,
            'headers' => $headers,
            'body' => [
                'success' => $success,
                'data' => $data,
                'error' => $error,
                'request_id' => $requestId,
            ],
        ];
    }

    private function resolveRequestId(string $incoming): string
    {
        $incoming = trim($incoming);
        if (
            $incoming !== '' &&
            strlen($incoming) <= 100 &&
            preg_match('/^[A-Za-z0-9._-]+$/', $incoming) === 1
        ) {
            return $incoming;
        }

        try {
            return 'sms-' . bin2hex(random_bytes(12));
        } catch (Throwable $error) {
            return 'sms-' . uniqid('', true);
        }
    }

    private function normalizeRoute(string $path): string
    {
        $clean = (string) parse_url($path, PHP_URL_PATH);
        $clean = '/' . trim($clean, '/');

        $marker = '/api/sms/v1';
        $pos = strpos($clean, $marker);
        if ($pos !== false) {
            $clean = substr($clean, $pos + strlen($marker));
        }

        $clean = '/' . trim($clean, '/');
        return $clean === '/' ? '/' : $clean;
    }
}
