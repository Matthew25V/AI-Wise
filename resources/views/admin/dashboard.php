<div class="welcome-banner">
    <div>
        <h2 style="margin-bottom: 0.25rem;">
            Administrator Control Center
        </h2>
        <p class="text-muted" style="margin: 0;">
            <?= e(get_setting('institution_name', 'CARD MRI Development Institute (CMDI), Bay 2 Campus')) ?> &bull; Live platform overview from database records.
        </p>
    </div>
    <div class="flex-row">
        <a href="<?= e(url('admin/users')) ?>" class="btn btn-primary">
            <?= aiwise_icon('users', 'icon-svg icon-sm') ?>
            <span>Manage Users</span>
        </a>
        <a href="<?= e(url('admin/reports')) ?>" class="btn btn-secondary">
            <?= aiwise_icon('file-bar-chart', 'icon-svg icon-sm') ?>
            <span>PDF Reports</span>
        </a>
        <a href="<?= e(url('admin/backups')) ?>" class="btn btn-orange">
            <?= aiwise_icon('database', 'icon-svg icon-sm') ?>
            <span>Backup Database</span>
        </a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Total Students</span>
            <span class="kpi-icon"><?= aiwise_icon('users', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= (int) $stats['total_students'] ?></div>
        <div class="kpi-sub">Grade 11: <?= (int) $stats['grade_11'] ?> &bull; Grade 12: <?= (int) $stats['grade_12'] ?></div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Total Teachers</span>
            <span class="kpi-icon"><?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= (int) $stats['total_teachers'] ?></div>
        <div class="kpi-sub">Active sections: <?= (int) $stats['active_sections'] ?></div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Completed Modules</span>
            <span class="kpi-icon"><?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value" style="color: var(--success);"><?= (int) $stats['completed_modules'] ?></div>
        <div class="kpi-sub">Across all student accounts</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Pending Activity Reviews</span>
            <span class="kpi-icon orange"><?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value" style="color: <?= $stats['pending_reviews'] > 0 ? 'var(--brand-orange-dark)' : 'var(--text-primary)' ?>;">
            <?= (int) $stats['pending_reviews'] ?>
        </div>
        <div class="kpi-sub"><a href="<?= e(url('admin/reviews')) ?>">Open review queue &rarr;</a></div>
    </div>
</div>

<?php if (!empty($analytics)): ?>
    <?php require __DIR__ . '/../components/analytics_charts.php'; ?>
<?php endif; ?>

<section class="card mb-2" style="border-color: var(--brand-blue);">
    <div class="flex-between">
        <div>
            <h3 class="card-title" style="margin-bottom: 0.25rem;">
                <?= aiwise_icon('sparkles', 'icon-svg icon-sm') ?>
                <span>CMDI Research &amp; Defense Presentation Controls</span>
            </h3>
            <p class="text-small text-muted" style="margin: 0;">
                Quickly populate 10 realistic Grade 11/12 TVL-ICT sample students (<code>demo_stu_01</code>–<code>demo_stu_10</code>) with Pre/Post surveys, submissions, and assessments, or reset demo records anytime without affecting real accounts.
                <?php if (!empty($stats['at_risk'])): ?>
                    &bull; <strong><?= (int) $stats['at_risk'] ?></strong> active student(s) currently flagged as needing teacher attention.
                <?php endif; ?>
            </p>
        </div>
        <div class="flex-row">
            <form method="POST" action="<?= e(url('admin/demo-data/populate')) ?>" data-confirm="Populate 10 sample defense students (demo_stu_01..10) with progress, surveys, and pending teacher reviews?" style="margin: 0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm">Populate Sample Defense Data</button>
            </form>
            <form method="POST" action="<?= e(url('admin/demo-data/reset')) ?>" data-confirm="Remove all demo_stu_* sample student accounts? Real campus accounts will remain untouched." style="margin: 0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary btn-sm">Reset Demo Data</button>
            </form>
            <a href="<?= e(url('admin/audit-logs')) ?>" class="btn btn-secondary btn-sm">View Audit Log</a>
        </div>
    </div>
</section>

<section class="mb-3">
    <h3 class="mb-1">Management Shortcuts</h3>
    <div class="shortcut-grid">
        <div class="card">
            <div class="flex-row mb-1">
                <span class="module-icon-box" style="width: 36px; height: 36px;"><?= aiwise_icon('users', 'icon-svg icon-sm') ?></span>
                <h4 style="margin: 0; font-size: 1.02rem;">User Management</h4>
            </div>
            <p class="text-small text-muted">Create student, teacher, and admin accounts, issue temporary passwords, and reset credentials.</p>
            <a href="<?= e(url('admin/users')) ?>" class="btn btn-primary btn-sm">Open User Management</a>
        </div>

        <div class="card">
            <div class="flex-row mb-1">
                <span class="module-icon-box" style="width: 36px; height: 36px;"><?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?></span>
                <h4 style="margin: 0; font-size: 1.02rem;">Academic Management</h4>
            </div>
            <p class="text-small text-muted">Manage Grade 11 and 12 TVL-ICT sections, enroll or transfer students, and assign teachers.</p>
            <a href="<?= e(url('admin/academics')) ?>" class="btn btn-primary btn-sm">Open Grades &amp; Sections</a>
        </div>

        <div class="card">
            <div class="flex-row mb-1">
                <span class="module-icon-box" style="width: 36px; height: 36px;"><?= aiwise_icon('book-open', 'icon-svg icon-sm') ?></span>
                <h4 style="margin: 0; font-size: 1.02rem;">Learning Content &amp; Assessments</h4>
            </div>
            <p class="text-small text-muted">Update all 5 modules, 15 lessons, practical activities, resources, and assessment banks.</p>
            <a href="<?= e(url('admin/content')) ?>" class="btn btn-primary btn-sm">Manage Content &amp; Banks</a>
        </div>

        <div class="card">
            <div class="flex-row mb-1">
                <span class="module-icon-box" style="width: 36px; height: 36px; background: var(--brand-orange-soft); color: var(--brand-orange-dark);"><?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?></span>
                <h4 style="margin: 0; font-size: 1.02rem;">Activity Reviews</h4>
            </div>
            <p class="text-small text-muted">Inspect student practical activity submissions across all sections and resolve pending reviews.</p>
            <a href="<?= e(url('admin/reviews')) ?>" class="btn btn-secondary btn-sm">View Review Queue</a>
        </div>

        <div class="card">
            <div class="flex-row mb-1">
                <span class="module-icon-box" style="width: 36px; height: 36px;"><?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?></span>
                <h4 style="margin: 0; font-size: 1.02rem;">Announcements</h4>
            </div>
            <p class="text-small text-muted">Publish campus-wide notices or section-targeted updates for students and teachers.</p>
            <a href="<?= e(url('admin/announcements')) ?>" class="btn btn-secondary btn-sm">Manage Announcements</a>
        </div>

        <div class="card">
            <div class="flex-row mb-1">
                <span class="module-icon-box" style="width: 36px; height: 36px; background: var(--brand-orange-soft); color: var(--brand-orange-dark);"><?= aiwise_icon('database', 'icon-svg icon-sm') ?></span>
                <h4 style="margin: 0; font-size: 1.02rem;">Reports, Backups &amp; Settings</h4>
            </div>
            <p class="text-small text-muted">Export printable PDF reports, manage SQL backups &amp; recovery, and configure platform settings.</p>
            <div class="flex-row">
                <a href="<?= e(url('admin/reports')) ?>" class="btn btn-secondary btn-sm">PDF Reports</a>
                <a href="<?= e(url('admin/backups')) ?>" class="btn btn-orange btn-sm">Backups</a>
                <a href="<?= e(url('admin/settings')) ?>" class="btn btn-secondary btn-sm">Settings</a>
            </div>
        </div>
    </div>
</section>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('clock', 'icon-svg icon-sm') ?>
            <span>Recent Platform Activity</span>
        </h3>
        <span class="text-small text-muted">Derived from live database records</span>
    </div>

    <?php if (empty($recentActivity)): ?>
        <div class="empty-state">
            <?= aiwise_icon('info', 'icon-svg') ?>
            <span>No recent student, teacher, or backup activity recorded yet.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Event Type</th>
                    <th>Details</th>
                    <th>Status</th>
                    <th>Timestamp</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentActivity as $ev): ?>
                    <tr>
                        <td><strong><?= e($ev['event_type']) ?></strong></td>
                        <td><?= e($ev['summary']) ?></td>
                        <td><?= status_badge_html((string) $ev['status_key']) ?></td>
                        <td class="text-small text-muted"><?= e($ev['event_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
