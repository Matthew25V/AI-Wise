<?php
$user = $currentUser ?? [];
$role = $user['role'] ?? '';
$initials = 'AW';
if (!empty($user['full_name'])) {
    $parts = preg_split('/\s+/', trim((string) $user['full_name'])) ?: [];
    $initials = strtoupper(substr($parts[0] ?? 'A', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'W'), 0, 1));
}

$navItems = [];
if ($role === 'student') {
    $navItems = [
        ['label' => 'Dashboard', 'path' => 'student/dashboard', 'match' => '/student/dashboard', 'icon' => 'layout-dashboard'],
        ['label' => 'Learning Modules', 'path' => 'student/modules', 'match' => '/student/modules', 'icon' => 'library'],
        ['label' => 'Prompt Lab', 'path' => 'student/prompt-lab', 'match' => '/student/prompt-lab', 'icon' => 'sparkles'],
        ['label' => 'My Notes', 'path' => 'student/notes', 'match' => '/student/notes', 'icon' => 'book'],
        ['label' => 'Research Survey', 'path' => 'student/survey/pre', 'match' => '/student/survey', 'icon' => 'clipboard-check'],
        ['label' => 'Announcements', 'path' => 'student/announcements', 'match' => '/student/announcements', 'icon' => 'megaphone'],
    ];
} elseif ($role === 'teacher') {
    $navItems = [
        ['label' => 'Dashboard', 'path' => 'teacher/dashboard', 'match' => '/teacher/dashboard', 'icon' => 'layout-dashboard'],
        ['label' => 'Assigned Sections', 'path' => 'teacher/sections', 'match' => '/teacher/sections', 'icon' => 'graduation-cap'],
        ['label' => 'Activity Reviews', 'path' => 'teacher/reviews', 'match' => '/teacher/reviews', 'icon' => 'clipboard-check'],
        ['label' => 'Announcements', 'path' => 'teacher/announcements', 'match' => '/teacher/announcements', 'icon' => 'megaphone'],
        ['label' => 'PDF Reports', 'path' => 'teacher/reports', 'match' => '/teacher/reports', 'icon' => 'file-bar-chart'],
    ];
} elseif ($role === 'admin') {
    $navItems = [
        ['label' => 'Dashboard', 'path' => 'admin/dashboard', 'match' => '/admin/dashboard', 'icon' => 'layout-dashboard'],
        ['label' => 'User Management', 'path' => 'admin/users', 'match' => '/admin/users', 'icon' => 'users'],
        ['label' => 'Grades & Sections', 'path' => 'admin/academics', 'match' => '/admin/academics', 'icon' => 'graduation-cap'],
        ['label' => 'Learning Content', 'path' => 'admin/content', 'match' => '/admin/content', 'icon' => 'book-open'],
        ['label' => 'Activity Reviews', 'path' => 'admin/reviews', 'match' => '/admin/reviews', 'icon' => 'clipboard-check'],
        ['label' => 'Announcements', 'path' => 'admin/announcements', 'match' => '/admin/announcements', 'icon' => 'megaphone'],
        ['label' => 'PDF Reports', 'path' => 'admin/reports', 'match' => '/admin/reports', 'icon' => 'file-bar-chart'],
        ['label' => 'Backups & Recovery', 'path' => 'admin/backups', 'match' => '/admin/backups', 'icon' => 'database'],
        ['label' => 'Audit Log', 'path' => 'admin/audit-logs', 'match' => '/admin/audit-logs', 'icon' => 'shield-check'],
        ['label' => 'Platform Settings', 'path' => 'admin/settings', 'match' => '/admin/settings', 'icon' => 'settings'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($pageTitle ?? 'Dashboard') . ' — AIWise') ?></title>
    <script>
    (function () {
        try {
            var t = localStorage.getItem('aiwise_theme');
            if (!t) {
                t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light');
            var fs = localStorage.getItem('aiwise_font_scale');
            if (fs && ['normal', 'large', 'xlarge'].indexOf(fs) !== -1) {
                document.documentElement.setAttribute('data-font-scale', fs);
            }
            if (localStorage.getItem('aiwise_sidebar_collapsed') === 'true') {
                document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
            }
        } catch (e) {}
    })();
    </script>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="alternate icon" href="<?= e(url('favicon.ico')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>
<div id="sidebarOverlay" class="sidebar-overlay" aria-hidden="true"></div>

<div class="app-shell">
    <aside id="appSidebar" class="app-sidebar" aria-label="Dashboard Navigation">
        <div class="sidebar-brand">
            <a href="<?= e(url(role_home_path($role))) ?>" class="brand-link">
                <img src="<?= e(asset('images/aiwise-logo.svg')) ?>" alt="AIWise" class="brand-logo">
                <span class="brand-text-wrap">
                    <span class="brand-title">AI<span>Wise</span></span>
                    <span class="brand-tagline">Learn. Verify. Think.</span>
                </span>
            </a>
            <button type="button" id="sidebarCloseMobile" class="btn-icon sidebar-close-mobile" aria-label="Close navigation menu">
                <?= aiwise_icon('x', 'icon-svg icon-sm') ?>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Primary Workspace">
            <div class="sidebar-section-label"><?= e(ucfirst($role)) ?> Workspace</div>
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e(url($item['path'])) ?>"
                   class="sidebar-link <?= is_active($item['match']) ? 'active' : '' ?>"
                   data-tooltip="<?= e($item['label']) ?>"
                   title="<?= e($item['label']) ?>">
                    <?= aiwise_icon($item['icon'], 'icon-svg icon-sm') ?>
                    <span class="sidebar-link-label"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="sidebar-section-label mt-2">Account</div>
            <a href="<?= e(url('profile')) ?>"
               class="sidebar-link <?= is_active('/profile') ? 'active' : '' ?>"
               data-tooltip="My Profile"
               title="My Profile">
                <?= aiwise_icon('user-round', 'icon-svg icon-sm') ?>
                <span class="sidebar-link-label">My Profile</span>
            </a>
            <a href="<?= e(url('change-password')) ?>"
               class="sidebar-link <?= is_active('/change-password') ? 'active' : '' ?>"
               data-tooltip="Change Password"
               title="Change Password">
                <?= aiwise_icon('key-round', 'icon-svg icon-sm') ?>
                <span class="sidebar-link-label">Change Password</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <strong>CMDI Bay 2 Campus</strong><br>
            TVL-ICT AI Literacy Hub
        </div>
    </aside>

    <div class="app-main-wrap">
        <header class="app-topbar">
            <div class="topbar-left">
                <button type="button" id="sidebarCollapseBtn" class="btn-icon sidebar-collapse-btn" aria-expanded="true" aria-label="Collapse navigation sidebar" title="Collapse sidebar">
                    <span class="icon-collapse"><?= aiwise_icon('panel-left-close', 'icon-svg icon-sm') ?></span>
                    <span class="icon-expand" style="display: none;"><?= aiwise_icon('panel-left-open', 'icon-svg icon-sm') ?></span>
                </button>

                <button type="button" id="sidebarToggle" class="btn-icon sidebar-toggle-btn" aria-expanded="false" aria-controls="appSidebar" aria-label="Open navigation menu">
                    <?= aiwise_icon('menu', 'icon-svg icon-sm') ?>
                </button>

                <div class="topbar-title-group">
                    <div class="topbar-breadcrumb">
                        <span>AIWise</span>
                        <?= aiwise_icon('chevron-right', 'icon-svg icon-xs') ?>
                        <span><?= e(ucfirst($role)) ?></span>
                    </div>
                    <h1 class="page-heading"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                </div>
            </div>

            <div class="topbar-actions">
                <div class="popover-wrap">
                    <button type="button" id="a11yMenuTrigger" class="btn-icon" aria-haspopup="true" aria-expanded="false" aria-label="Text size settings" title="Adjust reading text size">
                        <?= aiwise_icon('type', 'icon-svg icon-sm') ?>
                    </button>
                    <div id="a11yDropdown" class="popover-menu" role="menu" aria-label="Text size preferences">
                        <div class="dropdown-meta">
                            <strong class="text-small">Reading Text Size</strong>
                        </div>
                        <button type="button" class="dropdown-item" data-font-scale-choice="normal">Standard (100%)</button>
                        <button type="button" class="dropdown-item" data-font-scale-choice="large">Large (110%)</button>
                        <button type="button" class="dropdown-item" data-font-scale-choice="xlarge">Extra Large (120%)</button>
                    </div>
                </div>

                <button type="button" id="themeToggleBtn" class="btn-icon" aria-label="Toggle dark mode" title="Toggle light/dark theme">
                    <span class="theme-icon-moon"><?= aiwise_icon('moon', 'icon-svg icon-sm') ?></span>
                    <span class="theme-icon-sun"><?= aiwise_icon('sun', 'icon-svg icon-sm') ?></span>
                </button>

                <div class="popover-wrap">
                    <button type="button" id="accountMenuTrigger" class="account-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Account menu">
                        <span class="account-avatar"><?= e($initials) ?></span>
                        <span class="account-name-label"><?= e($user['full_name'] ?? 'User') ?></span>
                        <span class="badge badge-blue account-role-badge"><?= e(ucfirst($role)) ?></span>
                        <?= aiwise_icon('chevron-down', 'icon-svg icon-xs') ?>
                    </button>
                    <div id="accountDropdown" class="popover-menu" role="menu" aria-label="User account options">
                        <div class="dropdown-meta">
                            <div style="font-weight: 700; font-size: 0.88rem;"><?= e($user['full_name'] ?? '') ?></div>
                            <div class="text-muted text-small">@<?= e($user['username'] ?? '') ?></div>
                        </div>
                        <a href="<?= e(url('profile')) ?>" class="dropdown-item">
                            <?= aiwise_icon('user-round', 'icon-svg icon-sm') ?>
                            <span>My Profile</span>
                        </a>
                        <a href="<?= e(url('change-password')) ?>" class="dropdown-item">
                            <?= aiwise_icon('key-round', 'icon-svg icon-sm') ?>
                            <span>Change Password</span>
                        </a>
                        <form method="POST" action="<?= e(url('logout')) ?>" style="margin: 0;" data-no-loading="true">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item danger">
                                <?= aiwise_icon('log-out', 'icon-svg icon-sm') ?>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" class="app-content">
            <?php if (!empty($flashes)): ?>
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                        <div class="alert-body">
                            <?= aiwise_icon($flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'danger' ? 'x-circle' : ($flash['type'] === 'warning' ? 'alert-triangle' : 'info')), 'icon-svg icon-sm') ?>
                            <div><?= e($flash['message']) ?></div>
                        </div>
                        <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?= $content ?? '' ?>
        </main>
    </div>
</div>

<!-- Reusable Confirmation Modal -->
<div id="confirmModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="confirmModalTitle" style="margin: 0;">Confirm Action</h3>
            <button type="button" id="confirmModalClose" class="btn-icon" aria-label="Close modal">
                <?= aiwise_icon('x', 'icon-svg icon-sm') ?>
            </button>
        </div>
        <p id="confirmModalBody" class="text-muted" style="margin: 0;">Are you sure you want to continue?</p>
        <div class="modal-actions">
            <button type="button" id="confirmModalCancel" class="btn btn-secondary">Cancel</button>
            <button type="button" id="confirmModalAccept" class="btn btn-danger">Confirm</button>
        </div>
    </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
