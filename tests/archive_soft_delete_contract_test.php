<?php

require_once __DIR__ . '/../includes/procurement_gateway.php';
require_once __DIR__ . '/../includes/property_core_gateway.php';
require_once __DIR__ . '/../includes/report_functions.php';
require_once __DIR__ . '/../services/property_core/src/PropertyCoreLifecycleRules.php';

$testsRun = 0;

function assertArchiveContract(bool $condition, string $message): void
{
    global $testsRun;
    $testsRun++;

    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
}

$root = dirname(__DIR__);

// 1. Database migration contract
$migration = file_get_contents($root . '/database/archive_soft_delete_v1.sql');
assertArchiveContract($migration !== false, 'Archive migration SQL file must exist.');
assertArchiveContract(
    str_contains($migration, 'BEGIN;') && str_contains($migration, 'COMMIT;'),
    'Archive migration must run inside a transaction.'
);
foreach (['public.assets', 'public.inventory', 'public.procurement', 'public.maintenance', 'public.audits'] as $table) {
    assertArchiveContract(
        preg_match('/ALTER TABLE ' . preg_quote($table, '/') . '\s+ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ/s', $migration) === 1 &&
        str_contains($migration, 'ADD COLUMN IF NOT EXISTS archived_by VARCHAR(50)') &&
        str_contains($migration, 'ADD COLUMN IF NOT EXISTS archive_reason TEXT'),
        "Migration must idempotently add archived_at, archived_by, and archive_reason to {$table}."
    );
}
assertArchiveContract(
    str_contains($migration, 'DROP INDEX IF EXISTS public.inventory_name_category_uidx;') &&
    preg_match('/CREATE UNIQUE INDEX IF NOT EXISTS inventory_name_category_uidx[\s\S]*?WHERE archived_at IS NULL;/i', $migration) === 1,
    'Inventory uniqueness must be converted to a partial unique index WHERE archived_at IS NULL.'
);
assertArchiveContract(
    substr_count($migration, 'WHERE archived_at IS NULL') >= 6 &&
    substr_count($migration, 'WHERE archived_at IS NOT NULL') >= 5,
    'Migration must define active and archive partial indexes across all five tables.'
);

// 2. Role gating: Admin-only permanent delete vs both-roles archive & restore
$deleteRoutes = [
    'modules/inventory/delete_inventory.php',
    'modules/asset_registry/delete_asset.php',
    'modules/procurement/delete_procurement.php',
    'modules/maintenance/delete_maintenance.php',
    'modules/audit/delete_audit.php',
];
foreach ($deleteRoutes as $route) {
    $src = file_get_contents($root . '/' . $route) ?: '';
    assertArchiveContract(
        str_contains($src, 'requireAdministrator();') &&
        str_contains($src, 'requireValidAccessCsrfPost();'),
        "{$route} must strictly enforce requireAdministrator() and CSRF POST validation."
    );
}

$archiveRestoreRoutes = [
    'modules/inventory/archive_inventory.php',
    'modules/inventory/restore_inventory.php',
    'modules/asset_registry/archive_asset.php',
    'modules/asset_registry/restore_asset.php',
    'modules/procurement/archive_procurement.php',
    'modules/procurement/restore_procurement.php',
    'modules/maintenance/archive_maintenance.php',
    'modules/maintenance/restore_maintenance.php',
    'modules/audit/archive_audit.php',
    'modules/audit/restore_audit.php',
];
foreach ($archiveRestoreRoutes as $route) {
    $src = file_get_contents($root . '/' . $route) ?: '';
    assertArchiveContract(
        str_contains($src, 'requireValidAccessCsrfPost();') &&
        !str_contains($src, 'requireAdministrator('),
        "{$route} must allow both roles (no requireAdministrator) behind CSRF POST validation."
    );
}

// 3. Gateway domain error code mappings (must never collapse to save_failed)
foreach ([
    'RECORD_ARCHIVED' => 'archived',
    'RECORD_ALREADY_ARCHIVED' => 'already_archived',
    'RECORD_NOT_ARCHIVED' => 'not_archived',
] as $code => $expectedKey) {
    assertArchiveContract(
        procurementGatewayErrorKey(new ProcurementServiceException($code, 'msg', 409)) === $expectedKey,
        "Procurement gateway must map {$code} to {$expectedKey}."
    );
    assertArchiveContract(
        inventoryGatewayErrorKey(new PropertyCoreServiceException($code, 'msg', 409)) === $expectedKey,
        "Inventory gateway must map {$code} to {$expectedKey}."
    );
    assertArchiveContract(
        assetGatewayErrorKey(new PropertyCoreServiceException($code, 'msg', 409)) === $expectedKey,
        "Asset gateway must map {$code} to {$expectedKey}."
    );
    assertArchiveContract(
        dispositionGatewayErrorKey(new PropertyCoreServiceException($code, 'msg', 409)) === $expectedKey,
        "Disposition gateway must map {$code} to {$expectedKey}."
    );
}

// 4. Lifecycle rules for archive reason & archive state assertions
assertArchiveContract(
    PropertyCoreLifecycleRules::archiveReason('   ') === null &&
    PropertyCoreLifecycleRules::archiveReason('  Duplicate entry  ') === 'Duplicate entry',
    'archiveReason() must normalize blank strings to null and trim non-empty reasons.'
);
PropertyCoreLifecycleRules::assertNotArchived(['archived_at' => null], 'Asset');
PropertyCoreLifecycleRules::assertArchived(['archived_at' => '2026-12-17T00:00:00Z'], 'Asset');
try {
    PropertyCoreLifecycleRules::assertNotArchived(['archived_at' => '2026-12-17T00:00:00Z'], 'Asset');
    assertArchiveContract(false, 'assertNotArchived must reject archived records.');
} catch (PropertyCoreDomainException $e) {
    assertArchiveContract($e->getDomainCode() === 'RECORD_ARCHIVED', 'assertNotArchived must throw RECORD_ARCHIVED.');
}
try {
    PropertyCoreLifecycleRules::assertArchived(['archived_at' => null], 'Asset');
    assertArchiveContract(false, 'assertArchived must reject active records.');
} catch (PropertyCoreDomainException $e) {
    assertArchiveContract($e->getDomainCode() === 'RECORD_NOT_ARCHIVED', 'assertArchived must throw RECORD_NOT_ARCHIVED.');
}

// 5. Historical report period metrics include Archived, Restored, Permanently Deleted alongside Deleted
$events = [
    ['module' => 'Asset Registry', 'event_type' => 'Archived', 'quantity_delta' => null, 'outcome' => null],
    ['module' => 'Asset Registry', 'event_type' => 'Restored', 'quantity_delta' => null, 'outcome' => null],
    ['module' => 'Asset Registry', 'event_type' => 'Deleted', 'quantity_delta' => null, 'outcome' => null],
    ['module' => 'Asset Registry', 'event_type' => 'Permanently Deleted', 'quantity_delta' => null, 'outcome' => null],
    ['module' => 'Procurement', 'event_type' => 'Archived', 'quantity_delta' => null, 'outcome' => null],
    ['module' => 'Maintenance', 'event_type' => 'Restored', 'quantity_delta' => null, 'outcome' => null],
    ['module' => 'Audit', 'event_type' => 'Permanently Deleted', 'quantity_delta' => null, 'outcome' => null],
];
$assetMetrics = buildPeriodReportMetrics('Asset Report', $events);
assertArchiveContract(
    $assetMetrics['Assets archived'] === 1 &&
    $assetMetrics['Assets restored'] === 1 &&
    $assetMetrics['Assets deleted'] === 1 &&
    $assetMetrics['Assets permanently deleted'] === 1,
    'Asset Report metrics must count Archived, Restored, Deleted, and Permanently Deleted.'
);
$fullMetrics = buildPeriodReportMetrics('Full System Report', $events);
assertArchiveContract(
    $fullMetrics['Records archived'] === 2 &&
    $fullMetrics['Records restored'] === 2 &&
    $fullMetrics['Records permanently deleted'] === 2,
    'Full System Report metrics must aggregate Archived, Restored, and Permanently Deleted events.'
);

// 6. Active query exclusion audits across Procurement, AI, Dashboard, Maintenance, and Audit
$procRepo = file_get_contents($root . '/services/procurement/src/ProcurementRepository.php') ?: '';
assertArchiveContract(
    substr_count($procRepo, 'AND archived_at IS NULL') >= 3 &&
    substr_count($procRepo, 'archived_at IS NULL') >= 10,
    'ProcurementRepository must exclude archived Inventory rows in all three stock/event lookup methods.'
);

$ai1 = file_get_contents($root . '/includes/ai_insight_functions.php') ?: '';
$ai2 = file_get_contents($root . '/includes/ai_v2_evidence.php') ?: '';
$dash = file_get_contents($root . '/includes/dashboard_functions.php') ?: '';
assertArchiveContract(
    substr_count($ai1, 'archived_at IS NULL') >= 3 &&
    substr_count($ai2, 'archived_at IS NULL') >= 3 &&
    substr_count($dash, 'archived_at IS NULL') >= 8,
    'AI evidence loaders and Dashboard functions must exclude archived records.'
);

$maintAuditFiles = [
    'modules/maintenance/save_maintenance.php',
    'modules/maintenance/edit_maintenance.php',
    'modules/maintenance/delete_maintenance.php',
    'modules/maintenance/archive_maintenance.php',
    'modules/maintenance/restore_maintenance.php',
    'modules/audit/schedule_audit.php',
    'modules/audit/edit_audit.php',
    'modules/audit/delete_audit.php',
    'modules/audit/archive_audit.php',
    'modules/audit/restore_audit.php',
];
foreach ($maintAuditFiles as $file) {
    $src = file_get_contents($root . '/' . $file) ?: '';
    assertArchiveContract(
        str_contains($src, 'archived_at'),
        "{$file} must enforce archived_at checks and exclusions."
    );
}

// 7. UI view tabs and Custodian note checks
foreach ([
    'modules/inventory/inventory_table.php',
    'modules/asset_registry/asset_table.php',
    'modules/procurement/procurement_table.php',
    'modules/maintenance/maintenance_table.php',
    'modules/audit/audit_table.php',
] as $tableFile) {
    $src = file_get_contents($root . '/' . $tableFile) ?: '';
    assertArchiveContract(
        str_contains($src, 'isAdministrator()') &&
        str_contains($src, 'Delete Permanently') &&
        str_contains($src, 'Permanent deletion requires a System Administrator') &&
        str_contains($src, 'Restore'),
        "{$tableFile} must render Restore for both roles and role-gated Permanent Delete for Administrators."
    );
}

// 8. GET-load archive guards & disposition error rendering
foreach ([
    'modules/asset_registry/edit_asset.php',
    'modules/asset_registry/assign_custodian.php',
    'modules/inventory/edit_inventory.php',
    'modules/procurement/edit_procurement.php',
    'modules/dispositions/review.php',
] as $guardFile) {
    $src = file_get_contents($root . '/' . $guardFile) ?: '';
    assertArchiveContract(
        str_contains($src, "['archived_at'] ?? null) !== null") &&
        str_contains($src, 'error=archived'),
        "{$guardFile} must redirect cleanly with error=archived when loading an archived record."
    );
}
$dispIndex = file_get_contents($root . '/modules/dispositions/index.php') ?: '';
assertArchiveContract(
    str_contains($dispIndex, "'archived' =>") &&
    str_contains($dispIndex, '$errorMessages[$errorKey]') &&
    str_contains($dispIndex, 'role="alert"'),
    'modules/dispositions/index.php must handle and render archived error notices.'
);

// 9. Maintenance archive/delete status recalculation preserves Completed audit outcomes
foreach ([
    'modules/maintenance/archive_maintenance.php',
    'modules/maintenance/delete_maintenance.php',
] as $maintFile) {
    $src = file_get_contents($root . '/' . $maintFile) ?: '';
    assertArchiveContract(
        str_contains($src, 'FROM audits') &&
        str_contains($src, "AND archived_at IS NULL") &&
        str_contains($src, "AND status = 'Completed'") &&
        str_contains($src, "=== 'Missing'") &&
        str_contains($src, "'Lost'") &&
        str_contains($src, "=== 'Damaged'"),
        "{$maintFile} must check the latest Completed non-archived audit before defaulting to Assigned/Available."
    );
}

// 10. Audit archive/restore/delete filter remaining audits to Completed + non-archived and respect active maintenance
foreach ([
    'modules/audit/archive_audit.php',
    'modules/audit/restore_audit.php',
    'modules/audit/delete_audit.php',
] as $auditFile) {
    $src = file_get_contents($root . '/' . $auditFile) ?: '';
    assertArchiveContract(
        str_contains($src, 'FROM maintenance') &&
        str_contains($src, "AND archived_at IS NULL") &&
        str_contains($src, "AND status <> 'Completed'") &&
        str_contains($src, "AND status = 'Completed'") &&
        str_contains($src, 'ORDER BY audit_date DESC NULLS LAST, id DESC'),
        "{$auditFile} must respect active non-archived maintenance and filter remaining audits by status = 'Completed' and archived_at IS NULL."
    );
}

// 11. Asia/Manila timezone consistency
require_once $root . '/config/config.php';
assertArchiveContract(
    date_default_timezone_get() === 'Asia/Manila',
    'config/config.php must set default timezone to Asia/Manila.'
);
assertArchiveContract(
    function_exists('pcmsToday') &&
    pcmsToday() === (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d'),
    'pcmsToday() must return the current date in Asia/Manila.'
);
foreach ([
    'modules/asset_registry/assign_custodian.php',
    'modules/audit/audit_form.php',
    'modules/dispositions/review.php',
    'modules/procurement/procurement_form.php',
    'modules/procurement/procurement_modals.php',
] as $dateFile) {
    $src = file_get_contents($root . '/' . $dateFile) ?: '';
    assertArchiveContract(
        str_contains($src, 'pcmsToday()') && !str_contains($src, "date('Y-m-d')"),
        "{$dateFile} must use pcmsToday() instead of date('Y-m-d')."
    );
}

echo "Archive soft-delete contract tests passed: {$testsRun}" . PHP_EOL;
