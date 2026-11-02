<?php
require_once __DIR__ . '/access_control.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '';

$userSession = $_SESSION['user'] ?? [];
$userRole = userRoleLabel($userSession['role'] ?? '');
$userName = $userSession['name'] ?? 'User';
$userInitial = strtoupper(substr($userName ?: $userRole, 0, 1));

$navItems = [
    ['section' => 'OVERVIEW', 'label' => 'Dashboard', 'href' => BASE_URL . 'dashboard.php', 'icon' => 'fa-table-cells-large', 'match' => 'dashboard.php'],
    ['section' => 'PROPERTY LIFECYCLE', 'label' => 'Inventory', 'href' => BASE_URL . 'modules/inventory/index.php', 'icon' => 'fa-warehouse', 'match' => '/inventory/'],
    ['label' => 'Asset Registry', 'href' => BASE_URL . 'modules/asset_registry/index.php', 'icon' => 'fa-boxes-stacked', 'match' => '/asset_registry/'],
    ['label' => 'Disposition Reviews', 'href' => BASE_URL . 'modules/dispositions/index.php', 'icon' => 'fa-scale-balanced', 'match' => '/dispositions/'],
    ['section' => 'OPERATIONS & COMPLIANCE', 'label' => 'Procurement', 'href' => BASE_URL . 'modules/procurement/index.php', 'icon' => 'fa-cart-shopping', 'match' => '/procurement/'],
    ['label' => 'Maintenance', 'href' => BASE_URL . 'modules/maintenance/index.php', 'icon' => 'fa-wrench', 'match' => '/maintenance/'],
    ['label' => 'Audit', 'href' => BASE_URL . 'modules/audit/index.php', 'icon' => 'fa-clipboard-check', 'match' => '/audit/'],
    ['section' => 'INTELLIGENCE & REPORTS', 'label' => 'AI Insights', 'href' => BASE_URL . 'modules/ai_insights/index.php', 'icon' => 'fa-brain', 'match' => '/ai_insights/'],
    ['label' => 'Reports', 'href' => BASE_URL . 'modules/reports/index.php', 'icon' => 'fa-chart-bar', 'match' => '/reports/'],
    ['section' => 'ADMINISTRATION', 'label' => 'Account Security', 'href' => BASE_URL . 'modules/account/security.php', 'icon' => 'fa-user-shield', 'match' => '/account/'],
];

if (isAdministrator()) {
    $navItems[] = [
        'label' => 'Lifecycle Settings',
        'href' => BASE_URL . 'modules/lifecycle/index.php',
        'icon' => 'fa-hourglass-half',
        'match' => '/lifecycle/',
    ];
    $navItems[] = [
        'label' => 'User Management',
        'href' => BASE_URL . 'modules/users/index.php',
        'icon' => 'fa-users-gear',
        'match' => '/users/',
    ];
}

function pcmsNavIsActive(string $requestUri, string $match): bool
{
    return strpos($requestUri, $match) !== false;
}
?>

<aside class="sidebar" id="sidebar" aria-label="Sidebar navigation">

    <div class="sidebar-inner">

        <div class="sidebar-brand">
            <img src="<?= BASE_URL ?>assets/images/logo.png" alt="SAAC Logo" class="sidebar-logo">
            <div class="sidebar-brand-text">
                <h2>Smart AssetTrack</h2>
                <span class="sidebar-brand-sub">St. Agnes Academy PCMS</span>
            </div>
            <button
                type="button"
                class="sidebar-close"
                id="sidebarClose"
                aria-label="Close navigation"
                title="Close navigation"
            >
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <nav id="primaryNavigation" aria-label="Primary navigation">
            <ul>
                <?php foreach ($navItems as $item): ?>
                    <?php if (!empty($item['section'])): ?>
                        <li class="sidebar-nav-section" role="presentation"><?= htmlspecialchars($item['section']) ?></li>
                    <?php endif; ?>
                    <?php $isActive = pcmsNavIsActive($requestUri, $item['match']); ?>
                    <li>
                        <a href="<?= htmlspecialchars($item['href']) ?>" class="<?= $isActive ? 'active' : '' ?>">
                            <i class="fas <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                            <span><?= htmlspecialchars($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="sidebar-account-footer">
            <div class="sidebar-account-user">
                <div class="sidebar-user-avatar" aria-hidden="true"><?= htmlspecialchars($userInitial) ?></div>
                <div class="sidebar-user-info">
                    <span class="sidebar-user-name"><?= htmlspecialchars($userName) ?></span>
                    <span class="sidebar-user-role"><?= htmlspecialchars($userRole) ?></span>
                </div>
            </div>
            <form method="POST" action="<?= BASE_URL ?>auth/logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getAccessCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="sidebar-logout-btn">
                <i class="fas fa-right-from-bracket"></i>
                Logout
            </button>
            </form>
        </div>

    </div>

</aside>
