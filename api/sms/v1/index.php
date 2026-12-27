<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/database.php';
require_once __DIR__ . '/../../../includes/sms_integration_config.php';
require_once __DIR__ . '/../../../includes/sms_integration_api.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

function smsApiCollectHeaders(): array
{
    $headers = [];

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            $headers[strtolower((string) $name)] = (string) $value;
        }
    }

    foreach (
        [
            'HTTP_AUTHORIZATION' => 'authorization',
            'REDIRECT_HTTP_AUTHORIZATION' => 'authorization',
            'HTTP_X_REQUEST_ID' => 'x-request-id',
            'HTTP_IDEMPOTENCY_KEY' => 'idempotency-key',
        ] as $serverKey => $headerName
    ) {
        if (!isset($headers[$headerName]) && isset($_SERVER[$serverKey])) {
            $headers[$headerName] = (string) $_SERVER[$serverKey];
        }
    }

    return $headers;
}

function smsApiReadJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    try {
        $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'data' => null,
            'error' => [
                'code' => 'INVALID_JSON',
                'message' => 'The request body must contain valid JSON.',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'data' => null,
            'error' => [
                'code' => 'INVALID_JSON',
                'message' => 'The request body must contain a JSON object.',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    return $decoded;
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/api/sms/v1/health');
$headers = smsApiCollectHeaders();

try {
    $expectedToken = getSmsInboundIntegrationToken();
} catch (Throwable $error) {
    $expectedToken = '';
}

try {
    $store = new PdoSmsIntegrationStore(getDbConnection());
    $kernel = new SmsIntegrationApiKernel(
        $store,
        $expectedToken,
        getSmsRateLimitConfig(),
        [
            'academic_hr' => getSmsSubsystemConfig('academic_hr')['configured'] ? 'configured' : 'offline_fallback',
            'finance' => getSmsSubsystemConfig('finance')['configured'] ? 'configured' : 'offline_fallback',
        ]
    );
    $response = $kernel->dispatch(
        $method,
        $requestUri,
        $headers,
        $_GET,
        $method === 'POST' ? smsApiReadJsonBody() : []
    );

    foreach (($response['headers'] ?? []) as $name => $value) {
        header($name . ': ' . $value);
    }

    http_response_code((int) ($response['status'] ?? 500));
    echo json_encode(
        $response['body'],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (Throwable $error) {
    error_log('SMS integration API request failed.');
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'data' => null,
        'error' => [
            'code' => 'SMS_INTEGRATION_UNAVAILABLE',
            'message' => 'SMS integration API is temporarily unavailable.',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
