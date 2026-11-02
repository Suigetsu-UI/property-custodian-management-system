<?php

require_once "../../auth/check_auth.php";
require_once __DIR__ . "/../../includes/access_control.php";
require_once __DIR__ . "/../../includes/database.php";

requireAdministrator();

$pdo = getDbConnection();
$stmt = $pdo->query(
    "SELECT id, employee_id, full_name, role, is_active, created_at,
            session_version, mfa_enabled, mfa_secret_enc,
            mfa_enrolled_at
     FROM users
     ORDER BY lower(full_name), lower(employee_id)"
);
$users = $stmt->fetchAll();
$currentUserID = (int) ($_SESSION['user']['id'] ?? 0);
$csrfToken = getAccessCsrfToken();

$activeCount = 0;
$adminCount = 0;
$mfaEnabledCount = 0;
foreach ($users as $u) {
    if (isUserAccountActive($u['is_active'])) {
        $activeCount++;
    }
    if (strtolower(trim((string) ($u['role'] ?? ''))) === 'administrator') {
        $adminCount++;
    }
    if (isUserAccountActive($u['mfa_enabled'])) {
        $mfaEnabledCount++;
    }
}

$messages = [
    'created' => ['success', 'The user account was created successfully.'],
    'updated' => ['success', 'The user account and access settings were updated.'],
    'duplicate' => ['error', 'That Employee ID is already assigned to another account.'],
    'invalid' => ['error', 'Please check the entered account details and try again.'],
    'self_access' => ['error', 'You cannot demote or deactivate your own administrator account.'],
    'last_admin' => ['error', 'At least one active System Administrator must remain.'],
    'save_failed' => ['error', 'The user account could not be saved. Please try again.'],
    'mfa_reset' => ['success', 'MFA was reset and the user\'s existing sessions were revoked.'],
    'mfa_verification' => ['error', 'The security verification could not be completed.'],
    'mfa_blocked' => ['error', 'Too many verification attempts. Please wait 15 minutes and sign in again.'],
    'mfa_self' => ['error', 'You cannot reset MFA for your own Administrator account.'],
    'mfa_unavailable' => ['error', 'MFA reset is unavailable because the user account state changed.'],
    'mfa_reset_failed' => ['error', 'MFA could not be reset. Please try again.'],
];
$messageKey = (string) ($_GET['message'] ?? $_GET['error'] ?? '');
$message = $messages[$messageKey] ?? null;

include "../../includes/header.php";

?>

<div class="layout">

<?php include "../../includes/sidebar.php"; ?>

<main class="main-content">

<section class="pcms-module-hero">
    <div class="pcms-module-hero-main">
        <span class="pcms-module-hero-icon" aria-hidden="true">
            <i class="fas fa-users-gear"></i>
        </span>
        <div class="pcms-module-hero-copy">
            <span class="pcms-module-eyebrow">
                <i class="fas fa-user-shield"></i> System Administrator Access Control • RBAC &amp; MFA
            </span>
            <h2>User Management</h2>
            <p>Manage institutional accounts, enforce role-based access control, and perform step-up verified MFA resets with automatic session revocation.</p>
        </div>
    </div>
    <div class="pcms-module-hero-actions">
        <button type="button" id="openAddUserModal" class="btn btn-primary">
            <i class="fas fa-user-plus" aria-hidden="true"></i>
            <span>Add User</span>
        </button>
    </div>
</section>

<section class="pcms-module-kpis" aria-label="User account summary metrics">
    <article class="pcms-module-kpi" data-tone="plum">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Total Accounts</span>
            <strong class="pcms-module-kpi-value"><?= count($users) ?></strong>
            <span class="pcms-module-kpi-sub">Registered PCMS personnel</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-id-card"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="emerald">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Active Accounts</span>
            <strong class="pcms-module-kpi-value"><?= $activeCount ?></strong>
            <span class="pcms-module-kpi-sub">Authorized for system sign-in</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-user-check"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="blue">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">Administrators</span>
            <strong class="pcms-module-kpi-value"><?= $adminCount ?></strong>
            <span class="pcms-module-kpi-sub">System governance privileges</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-user-tie"></i></span>
    </article>
    <article class="pcms-module-kpi" data-tone="amber">
        <div class="pcms-module-kpi-copy">
            <span class="pcms-module-kpi-label">TOTP MFA Enrolled</span>
            <strong class="pcms-module-kpi-value"><?= $mfaEnabledCount ?></strong>
            <span class="pcms-module-kpi-sub">Protected by 2-step verification</span>
        </div>
        <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-shield-halved"></i></span>
    </article>
</section>

<?php if ($message): ?>

<div class="<?= $message[0] === 'success' ? 'success-message' : 'error-message' ?>" role="alert">
    <?= htmlspecialchars($message[1]) ?>
</div>

<br>

<?php endif; ?>

<div class="pcms-filter-card">
    <div class="pcms-filter-field pcms-filter-field--search">
        <label for="userSearchInput">Search Personnel</label>
        <input type="text" id="userSearchInput" placeholder="Search Employee ID or Full Name..." aria-label="Search users">
    </div>
    <div class="pcms-filter-field">
        <label for="userRoleFilter">System Role</label>
        <select id="userRoleFilter" aria-label="Filter users by role">
            <option value="">All Roles</option>
            <?php foreach (getAllowedUserRoles() as $role): ?>
            <option value="<?= htmlspecialchars($role) ?>"><?= htmlspecialchars(userRoleLabel($role)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="pcms-filter-field">
        <label for="userStatusFilter">Account Status</label>
        <select id="userStatusFilter" aria-label="Filter users by status">
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
    </div>
</div>

<div class="asset-filter-summary">
    <span id="userResultCount" aria-live="polite">Showing <?= count($users) ?> <?= count($users) === 1 ? 'User' : 'Users' ?></span>
</div>

<div class="pcms-table-scroll pcms-card-table-shell" role="region" aria-label="User accounts" tabindex="0">
<table class="asset-table pcms-mobile-card-table" id="userTable">

<thead>
<tr>
    <th>Employee ID</th>
    <th>Full Name</th>
    <th>Role</th>
    <th>Status</th>
    <th>MFA Status</th>
    <th>Created</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php foreach ($users as $user): ?>

<?php
$mfaEnabled = isUserAccountActive($user['mfa_enabled']);
$mfaHasState = $mfaEnabled ||
    trim((string) ($user['mfa_secret_enc'] ?? '')) !== '';
$mfaStatus = $mfaEnabled
    ? 'Enabled'
    : ($mfaHasState ? 'Pending' : 'Not Enrolled');
$isSelf = (int) $user['id'] === $currentUserID;
$userRecord = [
    'id' => (int) $user['id'],
    'employee_id' => $user['employee_id'],
    'full_name' => $user['full_name'],
    'role' => $user['role'],
    'is_active' => isUserAccountActive($user['is_active']),
    'is_self' => $isSelf,
    'session_version' => (int) $user['session_version'],
    'mfa_enabled' => $mfaEnabled,
    'mfa_has_state' => $mfaHasState,
    'mfa_status' => $mfaStatus,
];
$userPayload = htmlspecialchars(
    json_encode(
        $userRecord,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    ),
    ENT_QUOTES,
    'UTF-8'
);
$status = isUserAccountActive($user['is_active']) ? 'Active' : 'Inactive';
?>

<tr class="user-row" data-record="<?= $userPayload ?>">
    <td class="pcms-nowrap">
        <span class="pcms-id-pill"><?= htmlspecialchars($user['employee_id']) ?></span>
    </td>
    <td>
        <span class="pcms-cell-title"><?= htmlspecialchars($user['full_name']) ?></span>
        <?php if ($isSelf): ?>
        <span class="pcms-cell-meta">Current account</span>
        <?php endif; ?>
    </td>
    <td class="pcms-nowrap"><?= htmlspecialchars(userRoleLabel($user['role'])) ?></td>
    <td class="pcms-nowrap"><span class="pcms-status-badge" data-status="<?= strtolower($status) ?>"><?= $status ?></span></td>
    <td class="pcms-nowrap">
        <span
            class="pcms-status-badge"
            data-status="<?= $mfaEnabled ? 'active' : ($mfaHasState ? 'pending' : 'inactive') ?>"
        >
            <?= htmlspecialchars($mfaStatus) ?>
        </span>
    </td>
    <td class="pcms-nowrap"><?= htmlspecialchars((new DateTimeImmutable($user['created_at']))->format('M j, Y')) ?></td>
    <td class="actions-cell">
        <div class="action-buttons pcms-action-bar">
            <button type="button" class="btn btn-warning" data-user-action="edit">
                <i class="fas fa-user-pen" aria-hidden="true"></i>
                <span>Edit Access</span>
            </button>
            <?php if ($mfaHasState && !$isSelf): ?>
            <button type="button" class="btn btn-danger" data-user-action="reset-mfa">
                <i class="fas fa-key" aria-hidden="true"></i>
                <span>Reset MFA</span>
            </button>
            <?php elseif ($mfaHasState && $isSelf): ?>
            <small class="user-mfa-self-notice">Self-reset is not permitted.</small>
            <?php endif; ?>
        </div>
    </td>
</tr>

<?php endforeach; ?>

<tr id="userFilterEmptyState" <?= empty($users) ? '' : 'hidden' ?>>
    <td colspan="7" style="text-align:center;padding:40px;">
        No user accounts match the current filters.
    </td>
</tr>

</tbody>

</table>
</div>

<?php include "user_modals.php"; ?>

</main>

</div>

<script src="<?= BASE_URL ?>assets/js/users.js?v=<?= filemtime(__DIR__ . '/../../assets/js/users.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
