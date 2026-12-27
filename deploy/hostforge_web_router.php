<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$configuredBase = trim((string) (getenv('PCMS_BASE_URL') ?: ''));
if ($configuredBase === '') {
    $basePath = '/property-custodian-management-system';
} else {
    $parsedBase = parse_url($configuredBase, PHP_URL_PATH);
    $trimmedBase = is_string($parsedBase) ? trim($parsedBase, '/') : '';
    $basePath = $trimmedBase === '' ? '' : '/' . $trimmedBase;
}

$requestPath = parse_url(
    (string) ($_SERVER['REQUEST_URI'] ?? '/'),
    PHP_URL_PATH
);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';

if ($requestPath === '/healthz') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'service' => 'pcms-web',
        'status' => 'healthy',
    ], JSON_THROW_ON_ERROR);
    return true;
}

if (
    $requestPath === '/' ||
    ($basePath !== '' && ($requestPath === $basePath || $requestPath === $basePath . '/'))
) {
    header('Location: ' . $basePath . '/auth/login.php', true, 302);
    return true;
}

if (
    $basePath !== '' &&
    $requestPath !== $basePath &&
    !str_starts_with($requestPath, $basePath . '/')
) {
    http_response_code(404);
    echo 'Not Found';
    return true;
}

$relativePath = ltrim(substr($requestPath, strlen($basePath)), '/');
$segments = $relativePath === '' ? [] : explode('/', $relativePath);
$firstSegment = $segments[0] ?? '';
$blockedSegments = [
    'config',
    'database',
    'deploy',
    'docs',
    'includes',
    'services',
    'tests',
];

$hasHiddenOrTraversal = false;
foreach ($segments as $segment) {
    if ($segment === '..' || str_starts_with($segment, '.')) {
        $hasHiddenOrTraversal = true;
        break;
    }
}

if (
    in_array($firstSegment, $blockedSegments, true) ||
    $hasHiddenOrTraversal ||
    str_starts_with(basename($relativePath), '.')
) {
    http_response_code(404);
    echo 'Not Found';
    return true;
}

if ($relativePath === 'api/sms/v1' || str_starts_with($relativePath, 'api/sms/v1/')) {
    $smsFrontController = $projectRoot . '/api/sms/v1/index.php';
    if (is_file($smsFrontController)) {
        $_SERVER['SCRIPT_FILENAME'] = $smsFrontController;
        $_SERVER['SCRIPT_NAME'] = $requestPath;
        $_SERVER['PHP_SELF'] = $requestPath;
        chdir(dirname($smsFrontController));
        require $smsFrontController;
        return true;
    }
    http_response_code(404);
    echo 'Not Found';
    return true;
}

if ($basePath === '/property-custodian-management-system') {
    $publicPath = '/srv' . $requestPath;

    if (is_file($publicPath) || is_dir($publicPath)) {
        return false;
    }

    http_response_code(404);
    echo 'Not Found';
    return true;
}

$publicPath = $projectRoot . '/' . $relativePath;

if (is_dir($publicPath)) {
    $publicPath = rtrim($publicPath, '/') . '/index.php';
}

if (!is_file($publicPath)) {
    http_response_code(404);
    echo 'Not Found';
    return true;
}

if (str_ends_with($publicPath, '.php')) {
    $_SERVER['SCRIPT_FILENAME'] = $publicPath;
    $_SERVER['SCRIPT_NAME'] = $requestPath;
    $_SERVER['PHP_SELF'] = $requestPath;
    chdir(dirname($publicPath));
    require $publicPath;
    return true;
}

$mimeTypes = [
    'css' => 'text/css; charset=UTF-8',
    'js' => 'application/javascript; charset=UTF-8',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'json' => 'application/json; charset=UTF-8',
];
$extension = strtolower(pathinfo($publicPath, PATHINFO_EXTENSION));
header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
readfile($publicPath);
return true;
