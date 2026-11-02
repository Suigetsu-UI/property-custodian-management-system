<?php

$root = dirname(__DIR__);
$assertions = 0;

function assertHelioHostContract(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;

    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
}

$config = file_get_contents($root . '/config/config.php');
$entry = file_get_contents($root . '/index.php');
$rootRules = file_get_contents($root . '/.htaccess');
$procurementRules = file_get_contents(
    $root . '/services/procurement/public/.htaccess'
);
$propertyCoreRules = file_get_contents(
    $root . '/services/property_core/public/.htaccess'
);
$packageBuilder = file_get_contents(
    $root . '/deploy/heliohost/build_packages.ps1'
);

assertHelioHostContract(
    str_contains($config, "getenv('PCMS_BASE_URL')"),
    'The public application path must be environment-configurable.'
);
assertHelioHostContract(
    str_contains($entry, "BASE_URL . 'auth/login.php'"),
    'The hosted domain root must redirect to the PCMS login page.'
);
assertHelioHostContract(
    str_contains($rootRules, 'Require all denied') &&
    str_contains($rootRules, 'config|database|deploy|docs|includes|services|tests'),
    'The main Apache rules must block secrets and internal directories.'
);

foreach (
    [
        'Procurement' => $procurementRules,
        'Property Core' => $propertyCoreRules,
    ] as $service => $rules
) {
    assertHelioHostContract(
        str_contains($rules, 'HTTP_AUTHORIZATION') &&
        str_contains($rules, 'RewriteRule ^ index.php [QSA,L]'),
        "{$service} must preserve bearer authentication and front-controller routing."
    );
}

assertHelioHostContract(
    str_contains($packageBuilder, "-match '(^|/)\\.env$'") &&
    str_contains($packageBuilder, 'pcms-property-core.zip'),
    'The package builder must exclude private environments and build all sites.'
);

fwrite(STDOUT, "HelioHost deployment contract: {$assertions} assertions passed." . PHP_EOL);
