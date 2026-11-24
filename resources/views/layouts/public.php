<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'AIWise — AI Literacy and Responsible Use Learning Hub') ?></title>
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
        } catch (e) {}
    })();
    </script>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="alternate icon" href="<?= e(url('favicon.ico')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/landing.css')) ?>">
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>

<header class="public-header">
    <div class="container public-nav-inner">
        <a href="<?= e(url('')) ?>" class="brand-link">
            <img src="<?= e(asset('images/aiwise-logo.svg')) ?>" alt="AIWise Logo" class="brand-logo">
            <span class="brand-text-wrap">
                <span class="brand-title">AI<span>Wise</span></span>
                <span class="brand-tagline">Learn. Verify. Think.</span>
            </span>
        </a>

        <div class="public-nav-right">
            <nav id="publicNavLinks" class="public-nav-links" aria-label="Main navigation">
                <a href="<?= e(url('')) ?>" class="nav-item">Home</a>
                <a href="<?= e(url('')) ?>#about" class="nav-item">About AIWise</a>
                <a href="<?= e(url('')) ?>#modules" class="nav-item">Learning Modules</a>
                <a href="<?= e(url('')) ?>#features" class="nav-item">Features</a>
                <?php if (!empty($currentUser)): ?>
                    <a href="<?= e(url(role_home_path($currentUser['role']))) ?>" class="btn btn-primary btn-sm">
                        <?= aiwise_icon('layout-dashboard', 'icon-svg icon-sm') ?>
                        <span>Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('login')) ?>" class="btn btn-primary btn-sm">
                        <?= aiwise_icon('user-round', 'icon-svg icon-sm') ?>
                        <span>Login</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="popover-wrap">
                <button type="button" id="a11yMenuTrigger" class="btn-icon" aria-haspopup="true" aria-expanded="false" aria-label="Text size settings" title="Text size">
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

            <button type="button" id="publicNavToggle" class="btn-icon nav-toggle-btn" aria-expanded="false" aria-controls="publicNavLinks" aria-label="Toggle navigation menu">
                <?= aiwise_icon('menu', 'icon-svg') ?>
            </button>
        </div>
    </div>
</header>

<main id="main-content">
    <?php if (!empty($flashes)): ?>
        <div class="container mt-2">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <div class="alert-body">
                        <?= aiwise_icon($flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'danger' ? 'x-circle' : ($flash['type'] === 'warning' ? 'alert-triangle' : 'info')), 'icon-svg icon-sm') ?>
                        <div><?= e($flash['message']) ?></div>
                    </div>
                    <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?? '' ?>
</main>

<footer class="public-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand-link mb-1" style="color: #FFFFFF;">
                    <img src="<?= e(asset('images/aiwise-logo.svg')) ?>" alt="AIWise" class="brand-logo">
                    <span class="brand-text-wrap">
                        <span class="brand-title" style="color: #FFFFFF;">AI<span style="color: #60A5FA;">Wise</span></span>
                        <span class="brand-tagline" style="color: #FDBA74;">Learn. Verify. Think.</span>
                    </span>
                </div>
                <p class="text-small" style="color: #CBD5E1; max-width: 360px;">
                    AIWise: AI Literacy and Responsible Use Learning Hub — empowering Grade 11 and Grade 12 TVL-ICT students to use Generative AI thoughtfully, ethically, and independently.
                </p>
                <p class="text-small" style="color: #94A3B8; margin: 0;">
                    <?= e(get_setting('institution_name', 'CARD MRI Development Institute (CMDI), Bay 2 Campus')) ?>
                </p>
            </div>
            <div>
                <h4 class="footer-title">Navigation</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url('')) ?>">Home</a></li>
                    <li><a href="<?= e(url('')) ?>#about">About AIWise</a></li>
                    <li><a href="<?= e(url('')) ?>#modules">Learning Modules</a></li>
                    <li><a href="<?= e(url('')) ?>#features">Platform Features</a></li>
                    <li><a href="<?= e(url('login')) ?>">Platform Login</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-title">Core Curriculum</h4>
                <ul class="footer-links">
                    <li><span class="text-small">Module 1: Understanding Generative AI</span></li>
                    <li><span class="text-small">Module 2: Effective AI Prompting</span></li>
                    <li><span class="text-small">Module 3: AI Response Verification</span></li>
                    <li><span class="text-small">Module 4: Responsible AI &amp; Integrity</span></li>
                    <li><span class="text-small">Module 5: Independent Learning with AI</span></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> AIWise — CARD MRI Development Institute (CMDI), Bay 2 Campus.</span>
            <span>TVL-ICT Educational Research &amp; Learning Hub</span>
        </div>
    </div>
</footer>

<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
