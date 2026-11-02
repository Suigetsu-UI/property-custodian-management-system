<?php

require_once "../../auth/check_auth.php";

include "../../includes/header.php";

?>

<div class="layout">

<?php include "../../includes/sidebar.php"; ?>

<div class="main-content">

<h1>Audit Management</h1>
<p class="section-heading" style="margin-top:4px;color:#4b5563;">Specific Physical Inventory &amp; Property Verification Checklist</p>

<hr>

<br>

<?php if (($_GET['error'] ?? '') === 'invalid_id'): ?>
<div class="error-message" role="alert">
The Audit ID is invalid or was not issued for this session. Please reopen Add Audit and try again.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset'): ?>
<div class="error-message" role="alert">
Please select a valid registered Asset.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'asset_sold'): ?>
<div class="error-message" role="alert">
Sold Assets are terminal historical records and cannot be changed through Audit.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'delete_forbidden'): ?>
<div class="error-message" role="alert">
Delete Validation Failed: Ongoing or Completed audit records cannot be deleted because they serve as official physical verification evidence.
</div>
<br>
<?php endif; ?>

<?php if (($_GET['error'] ?? '') === 'save_failed'): ?>
<div class="error-message" role="alert">
The Audit record could not be saved. Please check the entered values and try again.
</div>
<br>
<?php endif; ?>

<div class="search-toolbar">

<form
    method="GET"
    action="search_audit.php"
    style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;"
>

<input
    type="text"
    id="searchInput"
    name="search"
    placeholder="Search Audit ID, Asset, Location, Auditor..."
    value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
>

<select
    id="statusFilter"
    name="status"
>
<option value="">All Status</option>
<option value="Scheduled" <?= (($_GET['status'] ?? '') === 'Scheduled') ? 'selected' : '' ?>>Scheduled</option>
<option value="Ongoing" <?= (($_GET['status'] ?? '') === 'Ongoing') ? 'selected' : '' ?>>Ongoing</option>
<option value="Completed" <?= (($_GET['status'] ?? '') === 'Completed') ? 'selected' : '' ?>>Completed</option>
</select>

<select
    id="resultFilter"
    name="result"
>
<option value="">All Results</option>
<option value="Verified" <?= (($_GET['result'] ?? '') === 'Verified') ? 'selected' : '' ?>>Verified</option>
<option value="Missing" <?= (($_GET['result'] ?? '') === 'Missing') ? 'selected' : '' ?>>Missing</option>
<option value="Damaged" <?= (($_GET['result'] ?? '') === 'Damaged') ? 'selected' : '' ?>>Damaged</option>
<option value="For Investigation" <?= (($_GET['result'] ?? '') === 'For Investigation') ? 'selected' : '' ?>>For Investigation</option>
</select>

<button
    type="submit"
    class="btn btn-outline"
>
Search
</button>
<a href="index.php" class="btn btn-outline">Clear Filters</a>

</form>

<button
    type="button"
    id="openAuditModal"
    class="btn btn-primary"
>
Add Audit
</button>

</div>

<br>

<?php include "audit_table.php"; ?>

<?php include "audit_modals.php"; ?>

</div>

</div>

<script src="<?= BASE_URL ?>assets/js/audit.js?v=<?= filemtime(__DIR__ . '/../../assets/js/audit.js') ?>"></script>

<?php include "../../includes/footer.php"; ?>
