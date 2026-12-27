<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Local Development Web Router (PHP built-in server)
|--------------------------------------------------------------------------
| Usage (from the project root):
|   php -S localhost:8000 deploy/local_web_router.php
|
| Mirrors deploy/hostforge_web_router.php for local use: the app is served
| from the project root at PCMS_BASE_URL (default "/") and internal source
| paths and dotfiles (such as .env) are never served to the browser.
| deploy/hostforge_web_router.php remains the HostForge container router.
*/

$projectRoot = dirname(__DIR__);

$pcmsLocalBasePath = '/';
$pcmsLocalEnvFile = $projectRoot . '/.env';

if (is_file($pcmsLocalEnvFile)) {
    foreach (file($pcmsLocalEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $pcmsLocalLine) {
        if (preg_match('/^\s*PCMS_BASE_URL\s*=\s*(.*)$/', $pcmsLocalLine, $pcmsLocalMatch) === 1) {
            $pcmsLocalValue = trim($pcmsLocalMatch[1], " \t\"'");
            $pcmsLocalBasePath = '/' . trim($pcmsLocalValue, '/');
        }
    }
}

$basePath = rtrim($pcmsLocalBasePath, '/');
$requestPath = parse_url(
    (string) ($_SERVER['REQUEST_URI'] ?? '/'),
    PHP_URL_PATH
);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';

if ($requestPath === '/healthz') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'service' => 'pcms-web-local',
        'status' => 'healthy',
    ], JSON_THROW_ON_ERROR);
    return true;
}

if ($requestPath === '/' || $requestPath === $basePath || $requestPath === $basePath . '/') {
    header('Location: ' . $basePath . '/auth/login.php', true, 302);
    return true;
}

if ($basePath !== '' && !str_starts_with($requestPath, $basePath . '/')) {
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

$hasHiddenSegment = false;
foreach ($segments as $segment) {
    if ($segment === '..' || str_starts_with($segment, '.')) {
        $hasHiddenSegment = true;
        break;
    }
}

if (in_array($firstSegment, $blockedSegments, true) || $hasHiddenSegment) {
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

$publicPath = $projectRoot . '/' . $relativePath;

if (is_file($publicPath) || is_dir($publicPath)) {
    if ($basePath === '') {
        return false;
    }

    // Non-root base path: map the URL onto the project root manually.
    if (is_dir($publicPath)) {
        $publicPath = rtrim($publicPath, '/') . '/index.php';
        if (!is_file($publicPath)) {
            http_response_code(404);
            echo 'Not Found';
            return true;
        }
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
        'css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'woff' => 'font/woff',
        'woff2' => 'font/woff2', 'json' => 'application/json',
    ];
    $extension = strtolower(pathinfo($publicPath, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
    readfile($publicPath);
    return true;
}

http_response_code(404);
echo 'Not Found';
return true;
