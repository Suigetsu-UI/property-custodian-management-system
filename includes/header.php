<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/access_control.php';

$headerUser = $_SESSION['user'] ?? [];
$headerRole = userRoleLabel($headerUser['role'] ?? '');
$headerName = trim((string) ($headerUser['name'] ?? ''));
if ($headerName === '') {
    $headerName = $headerRole !== '' ? $headerRole : 'User';
}
$headerWorkspaceLabel = isAdministrator() ? 'Admin' : 'Custodian';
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

    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#3a0a2e" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f1520" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" id="pcmsThemeColorMeta" content="#3a0a2e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="AssetTrack">
    <link rel="manifest" href="<?= BASE_URL ?>assets/manifest.json">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/images/logo.png">
        <script>
        (function() {
            try {
                var saved = localStorage.getItem('pcms_theme');
                var theme = saved === 'dark' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', theme);
                var themeMeta = document.getElementById('pcmsThemeColorMeta');
                if (themeMeta) {
                    themeMeta.setAttribute('content', theme === 'dark' ? '#0f1520' : '#3a0a2e');
                }
            } catch (e) {}
        })();
    </script>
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
<script>
(function() {
    try {
        if (localStorage.getItem('pcmsSidebarOpenV4') !== 'true') {
            document.body.classList.add('sidebar-collapsed');
        }
    } catch (e) {
        document.body.classList.add('sidebar-collapsed');
    }
})();
</script>

<div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

<header class="top-header">

    <div class="top-header-left">
        <button
            type="button"
            class="menu-toggle"
            id="menuToggle"
            aria-label="Open Menu"
            aria-controls="sidebar"
            aria-expanded="false"
            title="Open Menu"
        >
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>

        <span class="pcms-service-pill" title="Web Core, Procurement, and Property Core services active">
            <span class="pcms-live-dot" aria-hidden="true"></span>
            <span class="pcms-service-pill-label">Online</span>
        </span>

        <span class="pcms-mobile-header-title">AssetTrack</span>
    </div>

    <div class="top-header-right">
        <button type="button" class="pcms-cmd-trigger" id="pcmsCmdTrigger" title="Quick navigation (Ctrl+K)">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <span>Quick Jump...</span>
            <kbd>Ctrl K</kbd>
        </button>

        <button type="button" class="pcms-theme-toggle" id="pcmsThemeToggle" aria-label="Switch Light / Dark Mode" title="Switch Light / Dark Mode">
            <i class="fas fa-moon" id="pcmsThemeIcon" aria-hidden="true"></i>
        </button>
        <script>
        (function() {
            if (document.documentElement.getAttribute('data-theme') === 'dark') {
                var icon = document.getElementById('pcmsThemeIcon');
                var btn = document.getElementById('pcmsThemeToggle');
                if (icon) icon.className = 'fas fa-sun';
                if (btn) {
                    btn.setAttribute('aria-pressed', 'true');
                    btn.setAttribute('title', 'Switch to Light Mode');
                }
            }
        })();
        </script>

        <div class="header-profile-pill">
            <div class="header-avatar" aria-hidden="true"><?= htmlspecialchars($headerInitials) ?></div>
            <div class="user-info">
                <span class="user-info-name"><?= htmlspecialchars($headerName) ?></span>
                <?php if ($headerRole !== '' && strcasecmp($headerName, $headerRole) !== 0): ?>
                <span class="user-info-role"><?= htmlspecialchars($headerRole) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

</header>
