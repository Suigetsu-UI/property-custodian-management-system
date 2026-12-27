<?php

require_once __DIR__ . '/sms_integration_config.php';

final class SmsIntegrationClient
{
    private readonly int $connectTimeoutMs;
    private readonly int $requestTimeoutMs;
    private readonly int $hrCacheTtlSeconds;

    /** @var null|callable(string, string, array, ?string, int, int): array */
    private $transport;

    public function __construct(
        private readonly array $hrConfig = [],
        private readonly array $financeConfig = [],
        int $connectTimeoutMs = 1500,
        int $requestTimeoutMs = 5000,
        int $hrCacheTtlSeconds = 900,
        private readonly ?PDO $pdo = null,
        ?callable $transport = null
    ) {
        $this->connectTimeoutMs = max(250, min(1500, $connectTimeoutMs));
        $this->requestTimeoutMs = max(500, min(5000, $requestTimeoutMs));
        $this->hrCacheTtlSeconds = max(60, min(86400, $hrCacheTtlSeconds));
        $this->transport = $transport;
    }

    public static function fromEnvironment(?PDO $pdo = null): self
    {
        return new self(
            getSmsSubsystemConfig('academic_hr'),
            getSmsSubsystemConfig('finance'),
            getSmsConnectTimeoutMs(),
            getSmsRequestTimeoutMs(),
            getSmsHrCacheTtlSeconds(),
            $pdo
        );
    }

    public function getConnectTimeoutMs(): int
    {
        return $this->connectTimeoutMs;
    }

    public function getRequestTimeoutMs(): int
    {
        return $this->requestTimeoutMs;
    }

    public function fetchHrEmployees(
        bool $forceRefresh = false,
        ?array &$sessionCache = null
    ): array {
        $cacheTarget = null;
        if ($sessionCache !== null) {
            $cacheTarget = &$sessionCache;
        } elseif (session_status() === PHP_SESSION_ACTIVE) {
            $cacheTarget = &$_SESSION;
        }

        if (
            !$forceRefresh &&
            is_array($cacheTarget) &&
            isset($cacheTarget['sms_hr_employees']) &&
            is_array($cacheTarget['sms_hr_employees'])
        ) {
            $cached = $cacheTarget['sms_hr_employees'];
            $cachedAt = (int) ($cached['cached_at'] ?? 0);
            if ($cachedAt > 0 && (time() - $cachedAt) < $this->hrCacheTtlSeconds) {
                return [
                    'ok' => true,
                    'offline' => false,
                    'source' => 'session_cache',
                    'employees' => is_array($cached['employees'] ?? null)
                        ? $cached['employees']
                        : [],
                    'request_id' => (string) ($cached['request_id'] ?? ''),
                ];
            }
        }

        $requestId = $this->generateRequestId();
        if (!($this->hrConfig['configured'] ?? false)) {
            $this->logOutbound('academic_hr', '/api/v1/employees', 0, $requestId, 'HR integration not configured.');
            return $this->hrOfflineFallback($requestId, 'Academic HR integration is not configured.');
        }

        $url = rtrim((string) $this->hrConfig['base_url'], '/') . '/api/v1/employees';
        $response = $this->performRequest(
            'GET',
            $url,
            (string) $this->hrConfig['token'],
            $requestId,
            null,
            null
        );

        $status = (int) ($response['status'] ?? 0);
        if (!$response['ok'] || $status < 200 || $status >= 300) {
            $this->logOutbound(
                'academic_hr',
                '/api/v1/employees',
                $status,
                $requestId,
                (string) ($response['error'] ?? 'HR directory unreachable.')
            );
            return $this->hrOfflineFallback(
                $requestId,
                'Academic HR directory is temporarily unreachable; manual custodian entry remains available.'
            );
        }

        $decoded = $response['json'] ?? null;
        $rawList = [];
        if (is_array($decoded)) {
            if (is_array($decoded['data']['employees'] ?? null)) {
                $rawList = $decoded['data']['employees'];
            } elseif (is_array($decoded['employees'] ?? null)) {
                $rawList = $decoded['employees'];
            } elseif (is_array($decoded['data'] ?? null) && array_is_list($decoded['data'])) {
                $rawList = $decoded['data'];
            }
        }

        $employees = $this->normalizeEmployees($rawList);
        $this->logOutbound('academic_hr', '/api/v1/employees', $status, $requestId, null);
        $this->upsertEmployeesCache($employees);

        if (is_array($cacheTarget)) {
            $cacheTarget['sms_hr_employees'] = [
                'cached_at' => time(),
                'request_id' => $requestId,
                'employees' => $employees,
            ];
        }

        return [
            'ok' => true,
            'offline' => false,
            'source' => 'academic_hr_live',
            'employees' => $employees,
            'request_id' => $requestId,
        ];
    }

    public function fetchFinanceBudgetStatus(string $budgetCode): array
    {
        $budgetCode = trim($budgetCode);
        $requestId = $this->generateRequestId();

        if ($budgetCode === '') {
            return [
                'ok' => false,
                'offline' => false,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'A budget code is required.',
            ];
        }

        $endpoint = '/api/v1/budgets/' . rawurlencode($budgetCode);
        if (!($this->financeConfig['configured'] ?? false)) {
            $this->logOutbound('finance', $endpoint, 0, $requestId, 'Finance integration not configured.');
            return [
                'ok' => false,
                'offline' => true,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'Finance integration is unavailable; proceed with manual budget entry.',
            ];
        }

        $url = rtrim((string) $this->financeConfig['base_url'], '/') . $endpoint;
        $response = $this->performRequest(
            'GET',
            $url,
            (string) $this->financeConfig['token'],
            $requestId,
            null,
            null
        );

        $status = (int) ($response['status'] ?? 0);
        if (!$response['ok'] || $status < 200 || $status >= 300) {
            $this->logOutbound(
                'finance',
                $endpoint,
                $status,
                $requestId,
                (string) ($response['error'] ?? 'Finance service unreachable.')
            );
            return [
                'ok' => false,
                'offline' => true,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'Finance service is temporarily unreachable; manual entry remains available.',
            ];
        }

        $this->logOutbound('finance', $endpoint, $status, $requestId, null);

        return [
            'ok' => true,
            'offline' => false,
            'source' => 'finance_live',
            'data' => is_array($response['json'] ?? null) ? $response['json'] : [],
            'request_id' => $requestId,
        ];
    }

    public function pushFinanceValuationSummary(
        array $payload,
        string $idempotencyKey
    ): array {
        $requestId = $this->generateRequestId();
        $idempotencyKey = trim($idempotencyKey);
        $endpoint = '/api/v1/assets/valuation-sync';

        if ($idempotencyKey === '') {
            return [
                'ok' => false,
                'offline' => false,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'Idempotency key is required for valuation sync.',
            ];
        }

        if (!($this->financeConfig['configured'] ?? false)) {
            $this->logOutbound('finance', $endpoint, 0, $requestId, 'Finance integration not configured.');
            return [
                'ok' => false,
                'offline' => true,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'Finance service is not configured; valuation export remains available via CSV.',
            ];
        }

        $encoded = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($encoded === false) {
            return [
                'ok' => false,
                'offline' => false,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'Valuation payload could not be encoded.',
            ];
        }

        $url = rtrim((string) $this->financeConfig['base_url'], '/') . $endpoint;
        $response = $this->performRequest(
            'POST',
            $url,
            (string) $this->financeConfig['token'],
            $requestId,
            $idempotencyKey,
            $encoded
        );

        $status = (int) ($response['status'] ?? 0);
        if (!$response['ok'] || $status < 200 || $status >= 300) {
            $this->logOutbound(
                'finance',
                $endpoint,
                $status,
                $requestId,
                (string) ($response['error'] ?? 'Finance valuation sync failed.')
            );
            return [
                'ok' => false,
                'offline' => true,
                'source' => 'manual_fallback',
                'data' => null,
                'request_id' => $requestId,
                'message' => 'Finance service is temporarily unreachable; download CSV export as fallback.',
            ];
        }

        $this->logOutbound('finance', $endpoint, $status, $requestId, null);

        return [
            'ok' => true,
            'offline' => false,
            'source' => 'finance_live',
            'data' => is_array($response['json'] ?? null) ? $response['json'] : [],
            'request_id' => $requestId,
        ];
    }

    private function performRequest(
        string $method,
        string $url,
        string $token,
        string $requestId,
        ?string $idempotencyKey,
        ?string $payload
    ): array {
        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
            'X-Request-Id: ' . $requestId,
        ];
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        if ($this->transport !== null) {
            try {
                $rawResponse = ($this->transport)(
                    $method,
                    $url,
                    $headers,
                    $payload,
                    $this->connectTimeoutMs,
                    $this->requestTimeoutMs
                );
                $status = (int) ($rawResponse['status'] ?? 0);
                $body = (string) ($rawResponse['body'] ?? '');
                $decoded = $body !== '' ? json_decode($body, true) : null;

                return [
                    'ok' => $status > 0,
                    'status' => $status,
                    'json' => is_array($decoded) ? $decoded : null,
                    'error' => isset($rawResponse['error']) ? (string) $rawResponse['error'] : null,
                ];
            } catch (Throwable $error) {
                return [
                    'ok' => false,
                    'status' => 0,
                    'json' => null,
                    'error' => 'Outbound transport failed.',
                ];
            }
        }

        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT_MS => $this->connectTimeoutMs,
                CURLOPT_TIMEOUT_MS => $this->requestTimeoutMs,
                CURLOPT_NOSIGNAL => true,
            ]);
            if ($payload !== null) {
                curl_setopt($handle, CURLOPT_POSTFIELDS, $payload);
            }

            $raw = curl_exec($handle);
            $curlError = curl_error($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            curl_close($handle);

            if ($raw === false || $curlError !== '') {
                return [
                    'ok' => false,
                    'status' => $status,
                    'json' => null,
                    'error' => 'Network timeout or connection error.',
                ];
            }

            $decoded = json_decode((string) $raw, true);
            return [
                'ok' => true,
                'status' => $status,
                'json' => is_array($decoded) ? $decoded : null,
                'error' => null,
            ];
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $payload ?? '',
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'timeout' => $this->requestTimeoutMs / 1000,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $headerLine) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }

        if ($raw === false || $status === 0) {
            return [
                'ok' => false,
                'status' => 0,
                'json' => null,
                'error' => 'Network timeout or connection error.',
            ];
        }

        $decoded = json_decode($raw, true);
        return [
            'ok' => true,
            'status' => $status,
            'json' => is_array($decoded) ? $decoded : null,
            'error' => null,
        ];
    }

    private function normalizeEmployees(array $rawList): array
    {
        $normalized = [];

        foreach ($rawList as $row) {
            if (!is_array($row)) {
                continue;
            }
            $empId = substr(trim((string) ($row['hr_employee_id'] ?? $row['employee_id'] ?? '')), 0, 50);
            $name = substr(trim((string) ($row['full_name'] ?? $row['name'] ?? '')), 0, 150);
            $dept = substr(trim((string) ($row['department'] ?? 'Unassigned')), 0, 150) ?: 'Unassigned';
            $status = substr(trim((string) ($row['employment_status'] ?? $row['status'] ?? 'Active')), 0, 40) ?: 'Active';

            if ($empId === '' || $name === '') {
                continue;
            }

            $normalized[] = [
                'hr_employee_id' => $empId,
                'full_name' => $name,
                'department' => $dept,
                'employment_status' => $status,
            ];
        }

        return $normalized;
    }

    private function upsertEmployeesCache(array $employees): void
    {
        if (!$this->pdo instanceof PDO || $employees === []) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO employees_cache (
                    hr_employee_id, full_name, department, employment_status, last_synced_at, updated_at
                 ) VALUES (
                    :hr_employee_id, :full_name, :department, :employment_status, now(), now()
                 )
                 ON CONFLICT (hr_employee_id) DO UPDATE SET
                    full_name = EXCLUDED.full_name,
                    department = EXCLUDED.department,
                    employment_status = EXCLUDED.employment_status,
                    last_synced_at = now(),
                    updated_at = now()"
            );

            foreach ($employees as $emp) {
                $stmt->execute($emp);
            }
        } catch (PDOException $error) {
            // Best-effort sync cache write; swallow unmigrated/permission errors.
        }
    }

    private function hrOfflineFallback(string $requestId, string $message): array
    {
        if ($this->pdo instanceof PDO) {
            try {
                $stmt = $this->pdo->query(
                    "SELECT hr_employee_id, full_name, department, employment_status, last_synced_at
                     FROM employees_cache
                     WHERE lower(employment_status) = 'active'
                     ORDER BY lower(full_name), hr_employee_id
                     LIMIT 200"
                );
                $cached = $stmt->fetchAll();
                if ($cached !== []) {
                    return [
                        'ok' => true,
                        'offline' => true,
                        'source' => 'db_cache_fallback',
                        'employees' => $cached,
                        'request_id' => $requestId,
                        'message' => $message,
                    ];
                }
            } catch (PDOException $error) {
                // Fall through cleanly to manual entry fallback.
            }
        }

        return [
            'ok' => false,
            'offline' => true,
            'source' => 'manual_fallback',
            'employees' => [],
            'request_id' => $requestId,
            'message' => $message,
        ];
    }

    private function logOutbound(
        string $subsystem,
        string $endpoint,
        int $statusCode,
        string $requestId,
        ?string $errorSummary
    ): void {
        if (!$this->pdo instanceof PDO) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO sms_integration_logs (
                    request_id, direction, subsystem, endpoint, status_code, error_summary
                 ) VALUES (
                    :request_id, 'outbound', :subsystem, :endpoint, :status_code, :error_summary
                 )"
            );
            $stmt->execute([
                'request_id' => substr($requestId, 0, 100),
                'subsystem' => substr($subsystem, 0, 50),
                'endpoint' => substr($endpoint, 0, 255),
                'status_code' => max(0, min(599, $statusCode)),
                'error_summary' => $errorSummary !== null ? substr($errorSummary, 0, 500) : null,
            ]);
        } catch (PDOException $error) {
            // Best-effort logging never breaks callers.
        }
    }

    private function generateRequestId(): string
    {
        try {
            return 'sms-' . bin2hex(random_bytes(12));
        } catch (Throwable $error) {
            return 'sms-' . uniqid('', true);
        }
    }
}
