<?php

require_once __DIR__ . '/../../auth/check_auth.php';
require_once __DIR__ . '/../../includes/property_core_gateway.php';

$assetId = propertyCoreBusinessId($_GET['asset_id'] ?? null, 'AST');
if ($assetId === null) {
    header('Location: index.php?error=not_found');
    exit;
}

try {
    $review = getPropertyCoreServiceClient()->dispositionReview($assetId);
} catch (Throwable $error) {
    header('Location: index.php?error=' . rawurlencode(dispositionGatewayErrorKey($error)));
    exit;
}

$asset = is_array($review['asset'] ?? null) ? $review['asset'] : [];
if (($asset['archived_at'] ?? null) !== null) {
    header('Location: index.php?error=archived');
    exit;
}
$audit = is_array($review['latest_completed_audit'] ?? null)
    ? $review['latest_completed_audit']
    : null;
$disposition = is_array($review['latest_disposition'] ?? null)
    ? $review['latest_disposition']
    : null;
$requestBlockers = is_array($review['request_blockers'] ?? null)
    ? $review['request_blockers']
    : [];
$approvalBlockers = is_array($review['approval_blockers'] ?? null)
    ? $review['approval_blockers']
    : [];
$messageMap = [
    'requested' => ['success-message', 'The disposition review was created and is pending external institutional approval.'],
    'approved' => ['success-message', 'External institutional approval was recorded and the disposition is approved for sale/bidding.'],
    'sold' => ['success-message', 'The sale/bidding completion was recorded. The Asset remains preserved as Sold and Inventory was unchanged.'],
    'rejected' => ['success-message', 'The disposition review was rejected.'],
    'cancelled' => ['success-message', 'The disposition review was cancelled.'],
    'invalid_input' => ['error-message', 'Complete all required fields with valid information.'],
    'invalid_transition' => ['error-message', 'That action is no longer allowed for the current disposition status.'],
    'not_eligible' => ['error-message', 'The Asset is not currently eligible for that disposition step. Review the readiness checks below.'],
    'state_changed' => ['error-message', 'The Asset or disposition state changed. Review the latest information and try again.'],
    'save_failed' => ['error-message', 'The disposition action could not be saved. Please try again.'],
    'archived' => ['error-message', 'Action Blocked: Archived Assets cannot enter or continue Disposition Reviews until restored.'],
];
$manilaToday = pcmsToday();
$message = $messageMap[(string) ($_GET['message'] ?? '')] ?? null;
$status = (string) ($disposition['status'] ?? '');
$statusStyleMap = [
    'Pending Institutional Approval' => 'pending',
    'Approved for Sale/Bidding' => 'approved',
    'Sold' => 'sold',
    'Rejected' => 'rejected',
    'Cancelled' => 'cancelled',
];
$statusStyle = $statusStyleMap[$status] ?? 'inactive';
$isOpen = in_array($status, ['Pending Institutional Approval', 'Approved for Sale/Bidding'], true);

include __DIR__ . '/../../includes/header.php';
?>

<div class="layout">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<main class="main-content disposition-page">
    <section class="pcms-module-hero">
        <div class="pcms-module-hero-main">
            <span class="pcms-module-hero-icon" aria-hidden="true">
                <i class="fas fa-scale-balanced"></i>
            </span>
            <div class="pcms-module-hero-copy">
                <span class="pcms-module-eyebrow">
                    <i class="fas fa-gavel"></i> Asset Retirement Review
                </span>
                <h2><?= htmlspecialchars($assetId) ?> &bull; <?= htmlspecialchars((string) ($asset['asset_name'] ?? 'Asset')) ?></h2>
                <p>Record externally approved sale or bidding dispositions.</p>
            </div>
        </div>
        <div class="pcms-module-hero-actions">
            <a class="btn btn-outline" href="index.php">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span>Back to Reviews</span>
            </a>
        </div>
    </section>

    <?php if ($message !== null): ?><div class="<?= htmlspecialchars($message[0]) ?>" role="status"><?= htmlspecialchars($message[1]) ?></div><?php endif; ?>
    <?php if (!isPropertyCustodian()): ?><div class="pcms-form-notice" role="note">Read-only System Administrator view. Only the Property Custodian may record disposition transactions.</div><?php endif; ?>

    <section class="pcms-module-kpis" style="grid-template-columns: repeat(3, minmax(0, 1fr));" aria-label="Asset disposition evidence">
        <article class="pcms-module-kpi" data-tone="plum">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Current Status</span>
                <strong class="pcms-module-kpi-value" style="font-size:18px;"><?= htmlspecialchars((string) ($asset['status'] ?? '')) ?></strong>
                <span class="pcms-module-kpi-sub"><?= htmlspecialchars((string) ($asset['lifecycle'] ?? 'Lifecycle')) ?></span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-tag"></i></span>
        </article>
        <article class="pcms-module-kpi" data-tone="amber">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Asset Age &amp; Lifespan</span>
                <strong class="pcms-module-kpi-value" style="font-size:18px;"><?= htmlspecialchars((string) ($asset['asset_age'] ?? '—')) ?></strong>
                <span class="pcms-module-kpi-sub">Expected: <?= htmlspecialchars((string) ($asset['useful_life'] ?? 'Not configured')) ?></span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-hourglass-half"></i></span>
        </article>
        <article class="pcms-module-kpi" data-tone="emerald">
            <div class="pcms-module-kpi-copy">
                <span class="pcms-module-kpi-label">Latest Audit Finding</span>
                <strong class="pcms-module-kpi-value" style="font-size:18px;"><?= $audit === null ? 'None' : htmlspecialchars((string) ($audit['result'] ?? 'Completed')) ?></strong>
                <span class="pcms-module-kpi-sub"><?= $audit === null ? 'No completed audit' : htmlspecialchars((string) ($audit['audit_id'] ?? '')) ?></span>
            </div>
            <span class="pcms-module-kpi-icon" aria-hidden="true"><i class="fas fa-clipboard-check"></i></span>
        </article>
    </section>

    <section class="lifecycle-settings-card">
        <div class="lifecycle-settings-card-header"><div><p class="section-heading">Readiness</p><h2>Approval and Sale Checks</h2></div></div>
        <?php if ($approvalBlockers === []): ?>
        <div class="success-message">Current eligibility checks pass. “Verified” means only that the latest completed Audit has no listed disqualifying result; it does not grant sale authority.</div>
        <?php else: ?>
        <div class="pcms-form-notice pcms-form-notice--warning"><strong>Not ready for approval or final sale:</strong><ul><?php foreach ($approvalBlockers as $blocker): ?><li><?= htmlspecialchars((string) $blocker) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
    </section>

    <?php if ($disposition !== null): ?>
    <section class="lifecycle-settings-card">
        <div class="lifecycle-settings-card-header"><div><p class="section-heading">Disposition Record</p><h2><?= htmlspecialchars((string) ($disposition['disposition_id'] ?? '')) ?></h2></div><span class="pcms-status-badge" data-status="<?= htmlspecialchars($statusStyle) ?>"><?= htmlspecialchars($status) ?></span></div>
        <dl class="disposition-details">
            <div><dt>Proposed method</dt><dd><?= htmlspecialchars((string) ($disposition['proposed_method'] ?? '')) ?></dd></div>
            <div><dt>Reason</dt><dd><?= nl2br(htmlspecialchars((string) ($disposition['reason'] ?? ''))) ?></dd></div>
            <div><dt>Requested by / at</dt><dd><?= htmlspecialchars((string) ($disposition['requested_by'] ?? '')) ?> · <?= htmlspecialchars((string) ($disposition['requested_at'] ?? '')) ?></dd></div>
            <div><dt>External approval</dt><dd><?= htmlspecialchars((string) ($disposition['institutional_approval_reference'] ?? 'Not yet recorded')) ?></dd></div>
            <div><dt>External approver</dt><dd><?= htmlspecialchars(trim((string) (($disposition['institutional_approver_name'] ?? '') . ' — ' . ($disposition['institutional_approver_position'] ?? '')), " —")) ?: 'Not yet recorded' ?></dd></div>
            <div><dt>Approval date</dt><dd><?= htmlspecialchars((string) ($disposition['institutional_approval_date'] ?? 'Not yet recorded')) ?></dd></div>
            <div><dt>Completion reference</dt><dd><?= htmlspecialchars((string) ($disposition['completion_reference'] ?? 'Not yet recorded')) ?></dd></div>
            <div><dt>Status note</dt><dd><?= nl2br(htmlspecialchars((string) ($disposition['status_note'] ?? '—'))) ?></dd></div>
        </dl>
    </section>
    <?php endif; ?>

    <?php if (isPropertyCustodian() && !$isOpen && ($asset['status'] ?? '') !== 'Sold' && $requestBlockers === []): ?>
    <section class="lifecycle-settings-card">
        <div class="lifecycle-settings-card-header"><div><p class="section-heading">Step 1</p><h2>Start Disposition Review</h2></div></div>
        <div class="pcms-preset-bar" style="margin-bottom:12px;">
            <span class="pcms-preset-label">⚡ 1-Click Retirement Reasons:</span>
            <button type="button" class="pcms-preset-chip" data-disp-reason-preset="Beyond Economic Repair (5+ yrs, recurring defects)">Beyond Economic Repair</button>
            <button type="button" class="pcms-preset-chip" data-disp-reason-preset="Technical Obsolescence (cannot support current curriculum)">Technical Obsolescence</button>
            <button type="button" class="pcms-preset-chip" data-disp-reason-preset="Total Physical Damage / Unserviceable component failure">Total Physical Damage</button>
            <button type="button" class="pcms-preset-chip" data-disp-reason-preset="Routine End-of-Lifecycle Replacement per School Policy">Routine Replacement</button>
        </div>
        <form method="POST" action="request.php" class="pcms-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>">
            <div class="form-row"><label for="method">Proposed method</label><select id="method" name="proposed_method" required><option value="Sale">Sale</option><option value="Bidding">Bidding</option></select></div>
            <div class="form-row pcms-form-span-2"><label for="reason">Reason for review</label><textarea id="reason" name="reason" minlength="3" maxlength="2000" required></textarea></div>
            <div class="form-row pcms-form-span-2"><label for="requestRemarks">Request remarks (optional)</label><textarea id="requestRemarks" name="request_remarks" maxlength="2000"></textarea></div>
            <div class="pcms-form-span-2"><button class="btn btn-primary" type="submit">Create Disposition Review</button></div>
        </form>
    </section>
    <?php endif; ?>

    <?php if (isPropertyCustodian() && $status === 'Pending Institutional Approval'): ?>
    <section class="lifecycle-settings-card">
        <div class="lifecycle-settings-card-header"><div><p class="section-heading">Step 2</p><h2>Record External Institutional Approval</h2></div></div>
        <div class="pcms-preset-bar" style="margin-bottom:12px;">
            <button type="button" class="pcms-preset-chip" id="autoFillApprovalBtn" data-today="<?= htmlspecialchars($manilaToday, ENT_QUOTES, 'UTF-8') ?>">⚡ Auto-Fill Board Approval Details</button>
        </div>
        <form method="POST" action="approve.php" class="pcms-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>">
            <input type="hidden" name="disposition_id" value="<?= htmlspecialchars((string) ($disposition['disposition_id'] ?? '')) ?>">
            <div class="form-row"><label>Approval reference</label><input name="institutional_approval_reference" maxlength="150" required></div>
            <div class="form-row"><label>Approval date</label><input type="date" name="institutional_approval_date" max="<?= htmlspecialchars($manilaToday, ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="form-row"><label>External approver name</label><input name="institutional_approver_name" maxlength="150" required></div>
            <div class="form-row"><label>External approver position</label><input name="institutional_approver_position" maxlength="150" required></div>
            <div class="form-row pcms-form-span-2"><label>Approval remarks (optional)</label><textarea name="approval_remarks" maxlength="2000"></textarea></div>
            <div class="pcms-form-span-2"><button class="btn btn-success" type="submit" <?= $approvalBlockers !== [] ? 'disabled' : '' ?>>Record Approval and Approve for Sale/Bidding</button></div>
        </form>
    </section>
    <?php endif; ?>

    <?php if (isPropertyCustodian() && $status === 'Approved for Sale/Bidding'): ?>
    <section class="lifecycle-settings-card">
        <div class="lifecycle-settings-card-header"><div><p class="section-heading">Step 3</p><h2>Record Sale/Bidding Completion</h2></div></div>
        <div class="pcms-preset-bar" style="margin-bottom:12px;">
            <button type="button" class="pcms-preset-chip" id="autoFillSaleBtn">⚡ Auto-Fill Sale Completion</button>
        </div>
        <form method="POST" action="complete.php" class="pcms-form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>">
            <input type="hidden" name="disposition_id" value="<?= htmlspecialchars((string) ($disposition['disposition_id'] ?? '')) ?>">
            <div class="form-row"><label>Completion reference</label><input name="completion_reference" maxlength="150" required></div>
            <div class="form-row pcms-form-span-2"><label>Completion remarks (optional)</label><textarea name="completion_remarks" maxlength="2000"></textarea></div>
            <div class="pcms-form-span-2"><button class="btn btn-danger" type="submit" <?= $approvalBlockers !== [] ? 'disabled' : '' ?> onclick="return confirm('Record this Asset as Sold? This is a terminal state and Inventory will not be restored.');">Mark Asset Sold</button></div>
        </form>
    </section>
    <?php endif; ?>

    <?php if (isPropertyCustodian() && $isOpen): ?>
    <section class="disposition-decision-grid">
        <?php if ($status === 'Pending Institutional Approval'): ?>
        <form method="POST" action="reject.php" class="lifecycle-settings-card disposition-decision-card">
            <div class="lifecycle-settings-card-header"><div><p class="section-heading">Decision</p><h2>Reject Review</h2></div></div>
            <div class="disposition-decision-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>"><input type="hidden" name="disposition_id" value="<?= htmlspecialchars((string) ($disposition['disposition_id'] ?? '')) ?>">
                <div class="form-row"><label for="rejectReason">Reason</label><textarea id="rejectReason" name="status_note" minlength="3" maxlength="2000" required></textarea></div>
                <button class="btn btn-danger" type="submit">Reject Review</button>
            </div>
        </form>
        <?php endif; ?>
        <form method="POST" action="cancel.php" class="lifecycle-settings-card disposition-decision-card">
            <div class="lifecycle-settings-card-header"><div><p class="section-heading">Decision</p><h2>Cancel Review</h2></div></div>
            <div class="disposition-decision-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="asset_id" value="<?= htmlspecialchars($assetId) ?>"><input type="hidden" name="disposition_id" value="<?= htmlspecialchars((string) ($disposition['disposition_id'] ?? '')) ?>">
                <div class="form-row"><label for="cancelReason">Reason</label><textarea id="cancelReason" name="status_note" minlength="3" maxlength="2000" required></textarea></div>
                <button class="btn btn-outline" type="submit">Cancel Review</button>
            </div>
        </form>
    </section>
    <?php endif; ?>
</main>
</div>

<script>
document.querySelectorAll('[data-disp-reason-preset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var reasonField = document.getElementById('reason');
        if (reasonField) {
            reasonField.value = btn.getAttribute('data-disp-reason-preset');
            reasonField.focus();
        }
    });
});

var autoApprovalBtn = document.getElementById('autoFillApprovalBtn');
if (autoApprovalBtn) {
    autoApprovalBtn.addEventListener('click', function () {
        var ref = document.querySelector('[name="institutional_approval_reference"]');
        var dt = document.querySelector('[name="institutional_approval_date"]');
        var name = document.querySelector('[name="institutional_approver_name"]');
        var pos = document.querySelector('[name="institutional_approver_position"]');
        var rem = document.querySelector('[name="approval_remarks"]');
        var randNum = Math.floor(100 + Math.random() * 900);
        if (ref) ref.value = 'BOT-RES-2026-' + randNum + ' (Board of Trustees Resolution)';
        if (dt) dt.value = autoApprovalBtn.getAttribute('data-today') || dt.getAttribute('max') || '';
        if (name) name.value = 'Sr. Maria Teresa Gomez, OP';
        if (pos) pos.value = 'Chairperson, St. Agnes Academy Board of Trustees';
        if (rem) rem.value = 'Approved for public auction / bidding in compliance with institutional property disposition guidelines.';
    });
}

var autoSaleBtn = document.getElementById('autoFillSaleBtn');
if (autoSaleBtn) {
    autoSaleBtn.addEventListener('click', function () {
        var compRef = document.querySelector('[name="completion_reference"]');
        var compRem = document.querySelector('[name="completion_remarks"]');
        var randNum = Math.floor(1000 + Math.random() * 9000);
        if (compRef) compRef.value = 'OR-SAAC-2026-' + randNum + ' (Official Receipt / Bid Award Notice)';
        if (compRem) compRem.value = 'Asset sale finalized with highest qualifying bidder; proceeds remitted to the School Accounting Office.';
    });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
