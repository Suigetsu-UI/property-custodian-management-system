<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/access_control.php';

$headerUser = $_SESSION['user'] ?? [];
$headerRole = userRoleLabel($headerUser['role'] ?? '');
$headerName = trim((string) ($headerUser['name'] ?? ''));
if ($headerName === '') {
    $headerName = $headerRole !== '' ? $headerRole : 'User';
}
$headerWorkspaceLabel = isAdministrator()
    ? 'ADMINISTRATOR WORKSPACE'
    : 'CUSTODIAN WORKSPACE';
$headerTodayFormatted = (new DateTimeImmutable(
    'now',
    new DateTimeZone('Asia/Manila')
))->format('M j, Y');

$nameParts = preg_split('/\s+/', $headerName) ?: [];
$headerInitials = '';
foreach ($nameParts as $part) {
    if ($part !== '' && strlen($headerInitials) < 2) {
        $headerInitials .= strtoupper(substr($part, 0, 1));
    }
}
if ($headerInitials === '') {
    $headerInitials = strtoupper(substr($headerRole ?: 'U', 0, 1));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <title>Smart AssetTrack | Property Custodian Management System</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/theme.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/theme.css') ?>">
    <?php foreach (($pageStyles ?? []) as $pageStyle): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($pageStyle, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <script src="<?= BASE_URL ?>assets/js/pcms_modal.js"></script>

</head>

<body>

<div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

<header class="top-header">

    <div class="top-header-left">
        <button
            type="button"
            class="menu-toggle"
            id="menuToggle"
            aria-label="Hide navigation"
            aria-controls="sidebar"
            aria-expanded="true"
            title="Toggle navigation"
        >
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>

        <span class="workspace-badge">
            <i class="fas fa-shield-halved" aria-hidden="true"></i>
            <?= htmlspecialchars($headerWorkspaceLabel) ?>
        </span>

        <span class="pcms-service-pill" title="Web Core, Procurement, and Property Core services active">
            <span class="pcms-live-dot" aria-hidden="true"></span>
            Microservices Online
        </span>

        <div class="system-title">
            Smart AssetTrack PCMS
        </div>
    </div>

    <div class="top-header-right">
        <div class="header-date">
            <span class="header-date-label">Today:</span>
            <span class="header-date-value" id="headerDate"><?= htmlspecialchars($headerTodayFormatted) ?></span>
        </div>

        <a href="<?= BASE_URL ?>modules/ai_insights/index.php" class="header-ai-shortcut" title="Open Explainable AI Asset Insights">
            <i class="fas fa-brain" aria-hidden="true"></i>
            <span>AI Insights</span>
        </a>

        <div class="header-profile-pill">
            <div class="header-avatar" aria-hidden="true"><?= htmlspecialchars($headerInitials) ?></div>
            <div class="user-info">
                <span class="user-info-name"><?= htmlspecialchars($headerName) ?></span>
                <span class="user-info-role"><?= htmlspecialchars($headerRole) ?></span>
            </div>
        </div>
    </div>

</header>
