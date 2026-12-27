<?php

$root = dirname(__DIR__);
$testsRun = 0;

function assertHrFinancePrep(bool $condition, string $message): void
{
    global $testsRun;
    $testsRun++;

    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
}

// 1. Migration SQL structure & least-privilege checks
$sql = file_get_contents($root . '/database/hr_finance_integration_prep_v1.sql');
assertHrFinancePrep($sql !== false, 'hr_finance_integration_prep_v1.sql must exist.');
assertHrFinancePrep(
    str_contains($sql, 'BEGIN;') && str_contains($sql, 'COMMIT;'),
    'Migration must run inside a BEGIN/COMMIT transaction.'
);

foreach ([
    'estimated_unit_cost NUMERIC(12,2)',
    'total_estimated_cost NUMERIC(12,2)',
    'actual_unit_cost NUMERIC(12,2)',
    'po_number VARCHAR(100)',
    'invoice_or_number VARCHAR(100)',
    'budget_code VARCHAR(100)',
    'payment_status VARCHAR(40)',
    'requested_by_employee_id VARCHAR(50)',
] as $col) {
    assertHrFinancePrep(
        str_contains($sql, $col),
        "Migration must add procurement column {$col}."
    );
}

assertHrFinancePrep(
    str_contains($sql, 'ALTER TABLE public.inventory') &&
    str_contains($sql, 'ALTER TABLE public.assets') &&
    str_contains($sql, 'inventory_procurement_id_fkey') &&
    str_contains($sql, 'assets_procurement_id_fkey') &&
    str_contains($sql, 'REFERENCES public.procurement(id)') &&
    str_contains($sql, 'ON DELETE SET NULL'),
    'Migration must add nullable procurement_id FK columns on inventory and assets.'
);

foreach ([
    'salvage_value NUMERIC(12,2) NOT NULL DEFAULT 0.00',
    'in_service_date DATE NULL',
    'gl_account_code VARCHAR(60) NULL',
    'appraised_value NUMERIC(12,2)',
    'sale_proceeds NUMERIC(12,2)',
    'buyer_name VARCHAR(150)',
    'official_receipt_no VARCHAR(100)',
    'gain_loss_on_disposal NUMERIC(12,2)',
    'repair_cost NUMERIC(12,2)',
    'parts_cost NUMERIC(12,2)',
    'vendor_invoice_no VARCHAR(100)',
] as $col) {
    assertHrFinancePrep(
        str_contains($sql, $col),
        "Migration must add column {$col}."
    );
}

assertHrFinancePrep(
    preg_match('/CREATE UNIQUE INDEX IF NOT EXISTS assets_serial_number_active_uidx[\s\S]*?WHERE serial_number IS NOT NULL[\s\S]*?trim\(serial_number\) <> \'\'[\s\S]*?archived_at IS NULL;/i', $sql) === 1,
    'Migration must add partial unique index on active non-blank assets.serial_number.'
);

assertHrFinancePrep(
    str_contains($sql, 'CREATE TABLE IF NOT EXISTS public.employees_cache') &&
    str_contains($sql, 'hr_employee_id VARCHAR(50) PRIMARY KEY') &&
    str_contains($sql, 'full_name VARCHAR(150) NOT NULL') &&
    str_contains($sql, 'department VARCHAR(150) NOT NULL') &&
    str_contains($sql, 'employment_status VARCHAR(40) NOT NULL') &&
    str_contains($sql, 'last_synced_at TIMESTAMPTZ NOT NULL'),
    'Migration must define public.employees_cache table with required columns.'
);

assertHrFinancePrep(
    str_contains($sql, 'ALTER TABLE public.employees_cache ENABLE ROW LEVEL SECURITY;') &&
    str_contains($sql, 'REVOKE ALL ON TABLE public.employees_cache FROM PUBLIC, anon, authenticated;') &&
    str_contains($sql, 'REVOKE ALL ON TABLE public.employees_cache FROM pcms_procurement_service;') &&
    str_contains($sql, 'GRANT SELECT ON TABLE public.employees_cache TO pcms_property_core_service;') &&
    str_contains($sql, 'GRANT SELECT, INSERT, UPDATE ON TABLE public.employees_cache TO pcms_app;'),
    'Migration must apply RLS and least-privilege grants to public.employees_cache.'
);

// 2. Custodian preset alignment & employees_cache read-path hook
$assignPage = file_get_contents($root . '/modules/asset_registry/assign_custodian.php') ?: '';
$actionModals = file_get_contents($root . '/modules/asset_registry/asset_action_modals.php') ?: '';

assertHrFinancePrep(
    str_contains($assignPage, 'employeeOptions(') &&
    !str_contains($assignPage, 'getDbConnection') &&
    !str_contains($assignPage, 'includes/database.php'),
    'assign_custodian.php must read employees_cache through Property Core service client with no direct DB access.'
);

foreach (['EMP-1001', 'EMP-1002', 'EMP-1003', 'EMP-1004', 'EMP-1005'] as $empId) {
    assertHrFinancePrep(
        str_contains($assignPage, $empId) && str_contains($actionModals, $empId),
        "Both assign_custodian.php and asset_action_modals.php must align presets to {$empId}."
    );
}

assertHrFinancePrep(
    !str_contains($assignPage, 'EMP-2024-') && !str_contains($actionModals, 'EMP-2024-'),
    'Legacy EMP-2024-* hardcoded IDs must be removed.'
);

assertHrFinancePrep(
    str_contains($assignPage, "'Mr. Marco Santos', 'dept' => 'Science Laboratory'") &&
    str_contains($actionModals, 'data-staff-name="Mr. Marco Santos" data-dept="Science Laboratory"') &&
    !preg_match('/Marco Santos[^\n]*ICT Office/', $assignPage) &&
    !preg_match('/Marco Santos[^\n]*ICT Office/', $actionModals),
    'Mr. Marco Santos preset must map to Science Laboratory, not ICT Office.'
);

assertHrFinancePrep(
    str_contains($assignPage, "'Science Laboratory'") &&
    str_contains($actionModals, '<option value="Science Laboratory">Science Laboratory</option>'),
    'Department <select> options must include Science Laboratory.'
);

echo "HR & Finance integration prep tests passed: {$testsRun}" . PHP_EOL;
