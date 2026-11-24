<div class="mb-2">
    <a href="<?= e(url('student/modules/' . $module['id'])) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to Module <?= (int) $module['module_number'] ?></span>
    </a>
</div>

<div class="card mb-2">
    <div class="flex-between mb-1">
        <span class="badge badge-blue">Module <?= (int) $module['module_number'] ?> Assessment</span>
        <?= status_badge_html($module['assessment_passed'] ? 'passed' : 'available', $module['assessment_passed'] ? 'Passed' : 'Passing Score: ' . (int) $assessment['passing_score'] . '%') ?>
    </div>
    <h2 style="margin-bottom: 0.4rem;"><?= e($assessment['title']) ?></h2>
    <p class="text-muted"><?= e($assessment['instructions']) ?></p>

    <div class="kpi-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 1rem;">
        <div class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label">Questions Per Attempt</span>
                <span class="kpi-icon"><?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?></span>
            </div>
            <div class="kpi-value"><?= (int) $assessment['question_count'] ?></div>
            <div class="kpi-sub">Selected randomly from bank</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label">Passing Threshold</span>
                <span class="kpi-icon orange"><?= aiwise_icon('award', 'icon-svg icon-sm') ?></span>
            </div>
            <div class="kpi-value"><?= (int) $assessment['passing_score'] ?>%</div>
            <div class="kpi-sub">Minimum 7 / 10 correct</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label">Attempts Allowed</span>
                <span class="kpi-icon"><?= aiwise_icon('rotate-ccw', 'icon-svg icon-sm') ?></span>
            </div>
            <div class="kpi-value">Unlimited</div>
            <div class="kpi-sub">Review feedback before retaking</div>
        </div>
    </div>

    <?php if ($inProgressAttempt): ?>
        <a href="<?= e(url('student/assessments/attempt/' . $inProgressAttempt['id'])) ?>" class="btn btn-orange btn-lg">
            <span>Resume Attempt #<?= (int) $inProgressAttempt['attempt_number'] ?></span>
            <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
        </a>
    <?php else: ?>
        <form method="POST" action="<?= e(url('student/modules/' . $module['id'] . '/assessment/start')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary btn-lg">
                <span><?= $attempts === [] ? 'Start Final Assessment' : 'Retake Final Assessment' ?></span>
                <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('clock', 'icon-svg icon-sm') ?>
            <span>My Attempt History</span>
        </h3>
    </div>
    <?php if ($attempts === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('clipboard-check', 'icon-svg') ?>
            <span>You have not attempted this final assessment yet.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Attempt #</th>
                    <th>Status</th>
                    <th>Score</th>
                    <th>Result</th>
                    <th>Timestamp</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($attempts as $att): ?>
                    <tr>
                        <td><strong>#<?= (int) $att['attempt_number'] ?></strong></td>
                        <td><?= e(ucfirst(str_replace('_', ' ', $att['status']))) ?></td>
                        <td>
                            <?= $att['status'] === 'submitted'
                                ? ((int) $att['correct_count'] . '/' . (int) $att['total_questions'] . ' (' . number_format((float) $att['score_percent'], 1) . '%)')
                                : 'In Progress' ?>
                        </td>
                        <td>
                            <?php if ($att['status'] === 'submitted'): ?>
                                <?= status_badge_html((int) $att['passed'] === 1 ? 'passed' : 'failed') ?>
                            <?php else: ?>
                                <?= status_badge_html('pending', 'Pending Submission') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($att['submitted_at'] ?: $att['started_at']) ?></td>
                        <td>
                            <?php if ($att['status'] === 'submitted'): ?>
                                <a href="<?= e(url('student/assessments/attempt/' . $att['id'] . '/review')) ?>" class="btn btn-secondary btn-sm">Review Answers</a>
                            <?php else: ?>
                                <a href="<?= e(url('student/assessments/attempt/' . $att['id'])) ?>" class="btn btn-orange btn-sm">Resume</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
