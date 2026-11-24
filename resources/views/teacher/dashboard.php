<div class="welcome-banner">
    <div>
        <h2 style="margin-bottom: 0.25rem;">
            Welcome, <?= e($currentUser['full_name']) ?>
        </h2>
        <p class="text-muted" style="margin: 0;">
            CMDI Bay 2 Campus &bull; Teacher Workspace &mdash; Monitor assigned classes, verify student activities, and guide independent learning.
        </p>
    </div>
    <div class="flex-row">
        <a href="<?= e(url('teacher/reviews')) ?>" class="btn btn-primary">
            <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
            <span>Review Pending Activities</span>
        </a>
        <a href="<?= e(url('teacher/reports')) ?>" class="btn btn-secondary">
            <?= aiwise_icon('file-bar-chart', 'icon-svg icon-sm') ?>
            <span>Generate PDF Report</span>
        </a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Assigned Sections</span>
            <span class="kpi-icon"><?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= count($assignedSections) ?></div>
        <div class="kpi-sub">TVL-ICT classes under your oversight</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Enrolled Students</span>
            <span class="kpi-icon"><?= aiwise_icon('users', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= (int) $totalStudents ?></div>
        <div class="kpi-sub">Active across assigned sections</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Pending Submissions</span>
            <span class="kpi-icon orange"><?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value" style="color: <?= $pendingReviewsCount > 0 ? 'var(--brand-orange-dark)' : 'var(--success)' ?>;">
            <?= (int) $pendingReviewsCount ?>
        </div>
        <div class="kpi-sub">Submitted or under review</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Recent Announcements</span>
            <span class="kpi-icon"><?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= count($announcements) ?></div>
        <div class="kpi-sub"><a href="<?= e(url('teacher/announcements')) ?>">Manage notices &rarr;</a></div>
    </div>
</div>

<?php if (!empty($analytics)): ?>
    <?php require __DIR__ . '/../components/analytics_charts.php'; ?>
<?php endif; ?>

<?php if (!empty($atRiskStudents)): ?>
    <div class="card mb-2" style="border-color: var(--warning);">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('alert-triangle', 'icon-svg icon-sm') ?>
                <span>Students Needing Attention (<?= count($atRiskStudents) ?>)</span>
            </h3>
            <span class="badge badge-orange">Revision Requested / Repeated Assessment Attempts / 0% Progress</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Student</th>
                    <th>Section</th>
                    <th>Progress</th>
                    <th>Support Indicator</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($atRiskStudents, 0, 8) as $risk): ?>
                    <?php $rs = $risk['student']; ?>
                    <tr>
                        <td><strong><?= e($rs['full_name']) ?></strong> <span class="text-small text-muted">(@<?= e($rs['username']) ?>)</span></td>
                        <td class="text-small"><?= e($rs['grade_name'] . ' ' . $rs['section_name']) ?></td>
                        <td class="text-small"><strong><?= e(number_format((float) $risk['overall_percent'], 1)) ?>%</strong></td>
                        <td class="text-small"><?= e(implode(' • ', $risk['reasons'])) ?></td>
                        <td><a href="<?= e(url('teacher/students/' . $rs['id'])) ?>" class="btn btn-secondary btn-sm">Inspect</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="dashboard-grid">
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?>
                    <span>Assigned Sections</span>
                </h3>
                <a href="<?= e(url('teacher/sections')) ?>" class="text-small">View all</a>
            </div>
            <?php if ($assignedSections === []): ?>
                <div class="empty-state">
                    <?= aiwise_icon('graduation-cap', 'icon-svg') ?>
                    <span>No sections are currently assigned to your account. Contact an administrator.</span>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Grade &amp; Section</th>
                            <th>School Year</th>
                            <th>Students</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($assignedSections as $sec): ?>
                            <tr>
                                <td><strong><?= e($sec['grade_name'] . ' — ' . $sec['section_name']) ?></strong></td>
                                <td><?= e($sec['school_year']) ?></td>
                                <td><?= (int) $sec['student_count'] ?></td>
                                <td class="flex-row">
                                    <a href="<?= e(url('teacher/sections/' . $sec['id'])) ?>" class="btn btn-primary btn-sm">Monitor Students</a>
                                    <a href="<?= e(url('teacher/reports/generate?type=section_progress&section_id=' . $sec['id'])) ?>" class="btn btn-secondary btn-sm">PDF</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
                    <span>Pending Activity Reviews</span>
                </h3>
                <a href="<?= e(url('teacher/reviews')) ?>" class="text-small">Full queue</a>
            </div>
            <?php if ($recentPending === []): ?>
                <div class="empty-state">
                    <?= aiwise_icon('check-circle', 'icon-svg') ?>
                    <span>All caught up! No practical activities are waiting for review.</span>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Student</th>
                            <th>Module Activity</th>
                            <th>Ver</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentPending as $sub): ?>
                            <tr>
                                <td>
                                    <strong><?= e($sub['student_name']) ?></strong><br>
                                    <span class="text-small text-muted"><?= e(($sub['grade_name'] ?? '') . ' ' . ($sub['section_name'] ?? '')) ?></span>
                                </td>
                                <td>M<?= (int) $sub['module_number'] ?>: <?= e($sub['activity_title']) ?></td>
                                <td>v<?= (int) $sub['version_number'] ?></td>
                                <td><?= status_badge_html((string) $sub['status']) ?></td>
                                <td><a href="<?= e(url('teacher/reviews/' . $sub['id'])) ?>" class="btn btn-orange btn-sm">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?>
                <span>Recent Announcements</span>
            </h3>
            <a href="<?= e(url('teacher/announcements')) ?>" class="text-small">Publish / Manage</a>
        </div>
        <?php if ($announcements === []): ?>
            <div class="empty-state">
                <?= aiwise_icon('megaphone', 'icon-svg') ?>
                <span>No announcements published yet.</span>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $ann): ?>
                <div style="padding-bottom: 0.75rem; margin-bottom: 0.75rem; border-bottom: 1px solid var(--border);">
                    <div class="flex-between">
                        <strong style="font-size: 0.92rem;"><?= e($ann['title']) ?></strong>
                        <span class="badge <?= $ann['scope'] === 'campus' ? 'badge-blue' : 'badge-orange' ?>"><?= e(ucfirst($ann['scope'])) ?></span>
                    </div>
                    <p class="text-small text-muted" style="margin: 0.25rem 0;"><?= e(mb_strimwidth((string) $ann['message'], 0, 130, '...')) ?></p>
                    <div class="text-small" style="color: var(--text-muted);"><?= e($ann['published_at']) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
