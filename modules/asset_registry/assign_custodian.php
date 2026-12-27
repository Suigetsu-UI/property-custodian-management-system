<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$assetId = propertyCoreBusinessId($_GET['asset_id'] ?? null, 'AST');
if ($assetId === null) {
    header('Location: index.php?error=not_found');
    exit;
}

try {
    $asset = getPropertyCoreServiceClient()->findAsset($assetId);
} catch (Throwable $error) {
    header('Location: index.php?error=' . rawurlencode(assetGatewayErrorKey($error)));
    exit;
}

if (($asset['archived_at'] ?? null) !== null) {
    header('Location: index.php?error=archived');
    exit;
}

$status = (string) ($asset['status'] ?? '');
if ($status === 'Sold') {
    header('Location: index.php?error=sold');
    exit;
}
if ($status === 'Under Maintenance') {
    header('Location: index.php?error=maintenance');
    exit;
}
if ($status === 'Lost') {
    header('Location: index.php?error=lost');
    exit;
}
if ($status !== 'Available') {
    header('Location: index.php?error=state_changed');
    exit;
}

$cachedEmployees = [];
$employeeDirectorySource = 'manual_fallback';
try {
    $employeeResponse = getPropertyCoreServiceClient()->employeeOptions(['limit' => 50]);
    if (
        ($employeeResponse['source'] ?? '') === 'employees_cache' &&
        is_array($employeeResponse['options'] ?? null)
    ) {
        $cachedEmployees = array_values(array_filter(
            $employeeResponse['options'],
            static fn (mixed $row): bool => is_array($row) &&
                trim((string) ($row['hr_employee_id'] ?? '')) !== '' &&
                trim((string) ($row['full_name'] ?? '')) !== ''
        ));
        if ($cachedEmployees !== []) {
            $employeeDirectorySource = 'employees_cache';
        }
    }
} catch (Throwable $error) {
    $cachedEmployees = [];
    $employeeDirectorySource = 'manual_fallback';
}

$departments = [
    'ICT Office',
    'Science Laboratory',
    'Registrar',
    'Accounting',
    'Library',
    'Guidance Office',
];
foreach ($cachedEmployees as $emp) {
    $empDept = trim((string) ($emp['department'] ?? ''));
    if ($empDept !== '' && !in_array($empDept, $departments, true)) {
        $departments[] = $empDept;
    }
}

$fallbackStaffPresets = [
    ['key' => 'yuna', 'emp_id' => 'EMP-1001', 'name' => 'Ms. Yuna Reyes', 'dept' => 'ICT Office', 'label' => 'Ms. Yuna Reyes - ICT'],
    ['key' => 'marco', 'emp_id' => 'EMP-1002', 'name' => 'Mr. Marco Santos', 'dept' => 'Science Laboratory', 'label' => 'Mr. Marco Santos - Science Lab'],
    ['key' => 'clara', 'emp_id' => 'EMP-1003', 'name' => 'Ms. Clara Mendoza', 'dept' => 'Registrar', 'label' => 'Ms. Clara Mendoza - Registrar'],
    ['key' => 'david', 'emp_id' => 'EMP-1004', 'name' => 'Mr. David Villanueva', 'dept' => 'Library', 'label' => 'Mr. David Villanueva - Library'],
    ['key' => 'elena', 'emp_id' => 'EMP-1005', 'name' => 'Ms. Elena Cruz', 'dept' => 'Accounting', 'label' => 'Ms. Elena Cruz - Accounting'],
];

include __DIR__ . '/../../includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <section class="pcms-module-hero">
            <div class="pcms-module-hero-main">
                <span class="pcms-module-hero-icon" aria-hidden="true">
                    <i class="fas fa-user-plus"></i>
                </span>
                <div class="pcms-module-hero-copy">
                    <span class="pcms-module-eyebrow">
                        <i class="fas fa-shield-halved"></i> Property Custody Transfer
                    </span>
                    <h2>Assign Custodian &bull; <?= htmlspecialchars($assetId) ?></h2>
                    <p>Issue registered school property to an accountable staff custodian.</p>
                </div>
            </div>
            <div class="pcms-module-hero-actions">
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    <span>Back to Asset Registry</span>
                </a>
            </div>
        </section>

        <div class="pcms-fallback-card">
            <?php if ($employeeDirectorySource === 'employees_cache' && $cachedEmployees !== []): ?>
                <div class="form-row" style="margin-bottom:12px;">
                    <label for="cachedEmployeeSelect">HR Employee Directory (Synced)</label>
                    <select id="cachedEmployeeSelect">
                        <option value="">— Select synced employee or enter manually below —</option>
                        <?php foreach ($cachedEmployees as $emp): ?>
                            <?php
                            $empId = trim((string) ($emp['hr_employee_id'] ?? ''));
                            $empName = trim((string) ($emp['full_name'] ?? ''));
                            $empDept = trim((string) ($emp['department'] ?? ''));
                            ?>
                            <option
                                value="<?= htmlspecialchars($empId, ENT_QUOTES, 'UTF-8') ?>"
                                data-emp-id="<?= htmlspecialchars($empId, ENT_QUOTES, 'UTF-8') ?>"
                                data-staff-name="<?= htmlspecialchars($empName, ENT_QUOTES, 'UTF-8') ?>"
                                data-dept="<?= htmlspecialchars($empDept, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($empId . ' — ' . $empName . ($empDept !== '' ? ' (' . $empDept . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pcms-preset-bar" style="margin-bottom:14px;">
                    <span class="pcms-preset-label">⚡ Quick-Pick Synced Staff:</span>
                    <?php foreach (array_slice($cachedEmployees, 0, 5) as $idx => $emp): ?>
                        <?php
                        $empId = trim((string) ($emp['hr_employee_id'] ?? ''));
                        $empName = trim((string) ($emp['full_name'] ?? ''));
                        $empDept = trim((string) ($emp['department'] ?? ''));
                        ?>
                        <button
                            type="button"
                            class="pcms-preset-chip"
                            data-staff-preset="cached-<?= (int) $idx ?>"
                            data-emp-id="<?= htmlspecialchars($empId, ENT_QUOTES, 'UTF-8') ?>"
                            data-staff-name="<?= htmlspecialchars($empName, ENT_QUOTES, 'UTF-8') ?>"
                            data-dept="<?= htmlspecialchars($empDept, ENT_QUOTES, 'UTF-8') ?>"
                        ><?= htmlspecialchars($empName . ($empDept !== '' ? ' - ' . $empDept : ''), ENT_QUOTES, 'UTF-8') ?></button>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="pcms-preset-bar" style="margin-bottom:14px;">
                    <span class="pcms-preset-label">⚡ 1-Click Custodian:</span>
                    <?php foreach ($fallbackStaffPresets as $preset): ?>
                        <button
                            type="button"
                            class="pcms-preset-chip"
                            data-staff-preset="<?= htmlspecialchars($preset['key'], ENT_QUOTES, 'UTF-8') ?>"
                            data-emp-id="<?= htmlspecialchars($preset['emp_id'], ENT_QUOTES, 'UTF-8') ?>"
                            data-staff-name="<?= htmlspecialchars($preset['name'], ENT_QUOTES, 'UTF-8') ?>"
                            data-dept="<?= htmlspecialchars($preset['dept'], ENT_QUOTES, 'UTF-8') ?>"
                        ><?= htmlspecialchars($preset['label'], ENT_QUOTES, 'UTF-8') ?></button>
                    <?php endforeach; ?>
                </div>
                <p class="pcms-cell-meta" style="margin:-6px 0 14px;">HR directory cache is not yet synced; using local custodian presets and manual entry.</p>
            <?php endif; ?>

            <form id="assignCustodianForm" method="POST" action="save_assignment.php" class="pcms-form-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>">
                <div class="form-row"><label>Asset ID</label><input type="text" value="<?= htmlspecialchars($assetId) ?>" readonly></div>
                <div class="form-row"><label>Asset Name</label><input type="text" value="<?= htmlspecialchars($asset['asset_name'] ?? '') ?>" readonly></div>
                <div class="form-row"><label>Employee ID</label><input type="text" name="employee_id" required></div>
                <div class="form-row"><label>Custodian Name</label><input type="text" name="custodian" required></div>
                <div class="form-row"><label>Department</label><select name="department" required><?php foreach ($departments as $deptOption): ?><option value="<?= htmlspecialchars($deptOption, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($deptOption, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                <div class="form-row"><label>Date Assigned</label><input type="date" name="date_assigned" value="<?= htmlspecialchars(pcmsToday(), ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div class="pcms-fallback-actions pcms-form-span-2">
                    <button class="btn btn-success" type="submit">
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Assign Asset</span>
                    </button>
                    <a href="index.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var form = document.getElementById('assignCustodianForm');
    if (!form) return;

    function applyCustodian(empId, staffName, dept) {
        var empField = form.querySelector('[name="employee_id"]');
        var nameField = form.querySelector('[name="custodian"]');
        var deptField = form.querySelector('[name="department"]');

        if (empField) empField.value = empId || '';
        if (nameField) nameField.value = staffName || '';
        if (deptField && dept) {
            var hasOption = Array.prototype.some.call(deptField.options, function (opt) {
                return opt.value === dept;
            });
            if (!hasOption) {
                var opt = document.createElement('option');
                opt.value = dept;
                opt.textContent = dept;
                deptField.appendChild(opt);
            }
            deptField.value = dept;
        }
    }

    var directorySelect = document.getElementById('cachedEmployeeSelect');
    if (directorySelect) {
        directorySelect.addEventListener('change', function () {
            var selected = directorySelect.options[directorySelect.selectedIndex];
            if (!selected || !selected.value) return;
            applyCustodian(
                selected.dataset.empId || selected.value,
                selected.dataset.staffName || '',
                selected.dataset.dept || ''
            );
        });
    }

    document.querySelectorAll('[data-staff-preset]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            applyCustodian(
                chip.dataset.empId || '',
                chip.dataset.staffName || '',
                chip.dataset.dept || ''
            );
        });
    });
})();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
