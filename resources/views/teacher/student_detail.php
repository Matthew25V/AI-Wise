<div class="flex-between mb-2">
    <a href="<?= e(url('teacher/sections/' . $student['section_id'])) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to <?= e($student['section_name']) ?></span>
    </a>
    <a href="<?= e(url('teacher/reports/generate?type=student_progress&student_id=' . $student['id'])) ?>" class="btn btn-primary btn-sm">
        <?= aiwise_icon('download', 'icon-svg icon-xs') ?>
        <span>Download Student PDF Report</span>
    </a>
</div>

<div class="card mb-2">
    <div class="flex-between">
        <div>
            <h2 style="margin-bottom: 0.25rem;"><?= e($student['full_name']) ?></h2>
            <p class="text-small text-muted" style="margin: 0;">
                @<?= e($student['username']) ?> &bull; <?= e($student['grade_name'] . ' — ' . $student['section_name']) ?> (<?= e($student['school_year']) ?>)
            </p>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 1.7rem; font-weight: 800; color: var(--brand-blue);">
                <?= e(number_format((float) $curriculum['overall_percent'], 1)) ?>%
            </div>
            <div class="text-small text-muted">Overall Progress</div>
        </div>
    </div>
</div>

<div class="card mb-2">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('library', 'icon-svg icon-sm') ?>
            <span>Module-by-Module Progress</span>
        </h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Module</th>
                <th>Module Status</th>
                <th>Lessons Completed</th>
                <th>Practical Activity</th>
                <th>Final Assessment</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($curriculum['modules'] as $mod): ?>
                <tr>
                    <td><strong>Module <?= (int) $mod['module_number'] ?>: <?= e($mod['title']) ?></strong></td>
                    <td><?= status_badge_html((string) $mod['status']) ?></td>
                    <td><?= (int) $mod['lessons_completed'] ?> / <?= (int) $mod['lessons_total'] ?></td>
                    <td>
                        <?= status_badge_html((string) $mod['activity_status']) ?>
                        <?php if (!empty($mod['activity_submission']['id']) && $mod['activity_submission']['status'] !== 'draft'): ?>
                            <a href="<?= e(url('teacher/reviews/' . $mod['activity_submission']['id'])) ?>" class="text-small" style="margin-left: 0.4rem;">View</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($mod['assessment_best_score'] !== null): ?>
                            Best: <strong><?= e(number_format((float) $mod['assessment_best_score'], 1)) ?>%</strong>
                            (<?= $mod['assessment_passed'] ? 'Passed' : 'Not Passed' ?> &bull; <?= (int) $mod['assessment_attempts'] ?> attempt(s))
                        <?php else: ?>
                            No attempts yet
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
            <span>Assessment Attempt History</span>
        </h3>
    </div>
    <?php if ($attempts === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('clipboard-check', 'icon-svg') ?>
            <span>No submitted final module assessments yet.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Module</th>
                    <th>Attempt</th>
                    <th>Score</th>
                    <th>Outcome</th>
                    <th>Submitted</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($attempts as $att): ?>
                    <tr>
                        <td>Module <?= (int) $att['module_number'] ?>: <?= e($att['module_title']) ?></td>
                        <td>#<?= (int) $att['attempt_number'] ?></td>
                        <td><?= (int) $att['correct_count'] ?> / <?= (int) $att['total_questions'] ?> (<?= e(number_format((float) $att['score_percent'], 1)) ?>%)</td>
                        <td><?= status_badge_html((int) $att['passed'] === 1 ? 'passed' : 'failed') ?></td>
                        <td><?= e($att['submitted_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
