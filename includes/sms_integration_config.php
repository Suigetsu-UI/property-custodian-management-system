<?php

require_once __DIR__ . '/../config/config.php';

function smsBoundedIntEnv(
    string $envKey,
    int $default,
    int $minimum,
    int $maximum
): int {
    $raw = getenv($envKey);
    $validated = filter_var($raw, FILTER_VALIDATE_INT);

    if ($validated === false) {
        return $default;
    }

    return max($minimum, min($maximum, (int) $validated));
}

function getSmsInboundIntegrationToken(): string
{
    $token = trim((string) (getenv('SMS_INTEGRATION_TOKEN') ?: ''));

    if (strlen($token) < 32) {
        throw new RuntimeException(
            'SMS inbound integration token is missing or too short.'
        );
    }

    return $token;
}

function getSmsConnectTimeoutMs(): int
{
    return smsBoundedIntEnv('SMS_CONNECT_TIMEOUT_MS', 1500, 250, 1500);
}

function getSmsRequestTimeoutMs(): int
{
    return smsBoundedIntEnv('SMS_REQUEST_TIMEOUT_MS', 5000, 500, 5000);
}

function getSmsHrCacheTtlSeconds(): int
{
    return smsBoundedIntEnv('SMS_HR_CACHE_TTL_SECONDS', 900, 60, 86400);
}

function getSmsRateLimitConfig(): array
{
    return [
        'max_requests' => smsBoundedIntEnv('SMS_RATE_LIMIT_MAX', 60, 1, 1000),
        'window_seconds' => smsBoundedIntEnv('SMS_RATE_LIMIT_WINDOW_SECONDS', 60, 10, 3600),
    ];
}

function getSmsSubsystemConfig(string $subsystem): array
{
    $map = [
        'academic_hr' => [
            'url_env' => 'SMS_HR_BASE_URL',
            'token_env' => 'SMS_HR_API_TOKEN',
        ],
        'finance' => [
            'url_env' => 'SMS_FINANCE_BASE_URL',
            'token_env' => 'SMS_FINANCE_API_TOKEN',
        ],
    ];

    if (!isset($map[$subsystem])) {
        throw new InvalidArgumentException("Unsupported SMS subsystem: {$subsystem}");
    }

    $baseUrl = rtrim(trim((string) (getenv($map[$subsystem]['url_env']) ?: '')), '/');
    $token = trim((string) (getenv($map[$subsystem]['token_env']) ?: ''));
    $validScheme = $baseUrl !== '' && in_array(
        strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME)),
        ['http', 'https'],
        true
    );

    return [
        'subsystem' => $subsystem,
        'configured' => $validScheme && strlen($token) >= 16,
        'base_url' => $validScheme ? $baseUrl : '',
        'token' => $token,
    ];
}
