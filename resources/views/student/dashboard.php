<?php
$curMod = $curriculum['current_module'];
?>
<div class="welcome-banner">
    <div>
        <h2 style="margin-bottom: 0.25rem;">
            Welcome back, <?= e($currentUser['full_name']) ?>!
        </h2>
        <p class="text-muted" style="margin: 0;">
            <?= e($currentUser['grade_level_name'] ?? 'TVL-ICT') ?>
            <?php if (!empty($currentUser['section_name'])): ?>
                &bull; Section <strong><?= e($currentUser['section_name']) ?></strong>
            <?php else: ?>
                &bull; <span style="color: var(--warning);">Section assignment pending</span>
            <?php endif; ?>
            &bull; Remember: <strong>Learn. Verify. Think.</strong>
        </p>
    </div>
    <?php if ($curMod): ?>
        <a href="<?= e(url('student/modules/' . $curMod['id'])) ?>" class="btn btn-primary">
            <?= aiwise_icon('book-open', 'icon-svg icon-sm') ?>
            <span><?= $curMod['status'] === 'available' ? 'Start Module ' . $curMod['module_number'] : 'Continue Learning' ?></span>
        </a>
    <?php endif; ?>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Overall Progress</span>
            <span class="kpi-icon"><?= aiwise_icon('award', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= e(number_format((float) $curriculum['overall_percent'], 1)) ?>%</div>
        <div class="progress-track mt-1">
            <div class="progress-fill <?= $curriculum['overall_percent'] >= 100 ? 'success' : '' ?>" style="width: <?= (float) $curriculum['overall_percent'] ?>%;"></div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Completed Lessons</span>
            <span class="kpi-icon"><?= aiwise_icon('file-text', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= (int) $curriculum['completed_lessons'] ?> / <?= (int) $curriculum['total_lessons'] ?></div>
        <div class="kpi-sub">Three structured lessons per module</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Completed Modules</span>
            <span class="kpi-icon orange"><?= aiwise_icon('library', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value"><?= (int) $curriculum['completed_modules'] ?> / <?= (int) $curriculum['total_modules'] ?></div>
        <div class="kpi-sub">Lessons + Activity + Assessment</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Current Stage</span>
            <span class="kpi-icon"><?= aiwise_icon('compass', 'icon-svg icon-sm') ?></span>
        </div>
        <div class="kpi-value" style="font-size: 1.05rem; margin-top: 0.15rem;">
            <?= $curMod ? e('Module ' . $curMod['module_number'] . ': ' . $curMod['title']) : 'All Modules Complete' ?>
        </div>
        <div class="kpi-sub">Sequential guided learning</div>
    </div>
</div>

<?php if ($curMod): ?>
    <section class="continue-spotlight" aria-label="Continue Learning">
        <div style="flex: 1; min-width: 240px;">
            <span class="badge badge-orange mb-1">
                <?= aiwise_icon('sparkles', 'icon-svg icon-xs') ?>
                <span>Continue Learning &bull; Module <?= (int) $curMod['module_number'] ?></span>
            </span>
            <h3 style="font-size: 1.2rem; margin-bottom: 0.3rem;"><?= e($curMod['title']) ?></h3>
            <p class="text-small text-muted mb-1"><?= e($curMod['subtitle']) ?></p>
            <div class="flex-row text-small">
                <span>Lessons: <strong><?= (int) $curMod['lessons_completed'] ?>/<?= (int) $curMod['lessons_total'] ?></strong></span>
                <span>&bull;</span>
                <span>Activity: <?= status_badge_html((string) $curMod['activity_status']) ?></span>
                <span>&bull;</span>
                <span>Assessment: <?= status_badge_html($curMod['assessment_passed'] ? 'passed' : 'pending', $curMod['assessment_passed'] ? 'Passed' : 'Pending') ?></span>
            </div>
        </div>
        <div class="flex-row">
            <a href="<?= e(url('student/modules/' . $curMod['id'])) ?>" class="btn btn-orange">
                <span><?= $curMod['status'] === 'available' ? 'Start Module ' . $curMod['module_number'] : 'Continue Module ' . $curMod['module_number'] ?></span>
                <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
            </a>
        </div>
    </section>
<?php endif; ?>

<div class="dashboard-grid">
    <section>
        <div class="flex-between mb-2">
            <h2 style="margin: 0;">My Learning Modules</h2>
            <a href="<?= e(url('student/modules')) ?>" class="btn btn-secondary btn-sm">View Full Curriculum</a>
        </div>

        <div class="modules-grid">
            <?php foreach ($curriculum['modules'] as $mod): ?>
                <?php $cardClass = 'module-card is-' . str_replace('_', '-', $mod['status']); ?>
                <article class="<?= e($cardClass) ?>">
                    <div>
                        <div class="flex-between mb-1">
                            <span class="badge badge-blue">Module <?= (int) $mod['module_number'] ?></span>
                            <?= status_badge_html((string) $mod['status']) ?>
                        </div>
                        <div class="flex-row mb-1">
                            <span class="module-icon-box">
                                <?= aiwise_icon((string) $mod['icon_key']) ?>
                            </span>
                            <h3 style="font-size: 1.02rem; margin: 0;"><?= e($mod['title']) ?></h3>
                        </div>
                        <p class="text-small text-muted" style="margin: 0;"><?= e($mod['description']) ?></p>
                    </div>

                    <div>
                        <div class="text-small text-muted mb-1">
                            Lessons: <strong><?= (int) $mod['lessons_completed'] ?>/<?= (int) $mod['lessons_total'] ?></strong>
                            &bull; Assessment: <strong><?= $mod['assessment_passed'] ? 'Passed' : 'Pending' ?></strong>
                        </div>
                        <?php if ($mod['is_unlocked']): ?>
                            <a href="<?= e(url('student/modules/' . $mod['id'])) ?>" class="btn <?= $mod['status'] === 'completed' ? 'btn-secondary' : 'btn-primary' ?> btn-sm" style="width: 100%;">
                                <?= $mod['status'] === 'available' ? 'Start Learning' : ($mod['status'] === 'completed' ? 'Review Module' : 'Continue Learning') ?>
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary btn-sm" disabled style="width: 100%;">
                                <?= aiwise_icon('lock', 'icon-svg icon-xs') ?>
                                <span>Complete Module <?= (int) $mod['module_number'] - 1 ?> First</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <aside style="display: flex; flex-direction: column; gap: 1.15rem;">
        <?php
        $preSurveyDone = !empty($surveys['pre']);
        $postSurveyDone = !empty($surveys['post']);
        $allModsDone = (int) $curriculum['completed_modules'] >= (int) $curriculum['total_modules'];
        ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
                    <span>CMDI Research Surveys</span>
                </h3>
            </div>
            <div class="checklist-item">
                <div>
                    <div style="font-weight: 700; font-size: 0.9rem;">Pre-Test Engagement Survey</div>
                    <a href="<?= e(url('student/survey/pre')) ?>" class="text-small">
                        <?= $preSurveyDone ? 'View / update response &rarr;' : 'Complete Pre-Test now &rarr;' ?>
                    </a>
                </div>
                <?= status_badge_html($preSurveyDone ? 'completed' : 'pending', $preSurveyDone ? 'Done' : 'Open') ?>
            </div>
            <div class="checklist-item">
                <div>
                    <div style="font-weight: 700; font-size: 0.9rem;">Post-Test Engagement Survey</div>
                    <a href="<?= e(url('student/survey/post')) ?>" class="text-small">
                        <?= $postSurveyDone ? 'View / update response &rarr;' : ($allModsDone ? 'Modules finished — complete Post-Test &rarr;' : 'Recommended after Module 5 &rarr;') ?>
                    </a>
                </div>
                <?= status_badge_html($postSurveyDone ? 'completed' : ($allModsDone ? 'available' : 'pending'), $postSurveyDone ? 'Done' : ($allModsDone ? 'Ready' : 'Open')) ?>
            </div>
            <div class="mt-1 flex-between">
                <a href="<?= e(url('student/prompt-lab')) ?>" class="btn btn-secondary btn-sm">
                    <?= aiwise_icon('sparkles', 'icon-svg icon-xs') ?>
                    <span>Prompt Lab</span>
                </a>
                <a href="<?= e(url('student/notes')) ?>" class="btn btn-secondary btn-sm">
                    <?= aiwise_icon('book', 'icon-svg icon-xs') ?>
                    <span>My Notes</span>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('pencil-line', 'icon-svg icon-sm') ?>
                    <span>Practical Activities</span>
                </h3>
            </div>
            <?php foreach ($curriculum['modules'] as $mod): ?>
                <div class="checklist-item">
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem;">
                            M<?= (int) $mod['module_number'] ?>: <?= e($mod['activity']['title'] ?? 'Practical Activity') ?>
                        </div>
                        <?php if ($mod['is_unlocked']): ?>
                            <a href="<?= e(url('student/modules/' . $mod['id'] . '/activity')) ?>" class="text-small">Open activity &rarr;</a>
                        <?php else: ?>
                            <span class="text-small text-muted">Locked</span>
                        <?php endif; ?>
                    </div>
                    <?= status_badge_html((string) $mod['activity_status']) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?>
                    <span>Announcements</span>
                </h3>
                <a href="<?= e(url('student/announcements')) ?>" class="text-small">View all</a>
            </div>
            <?php if ($announcements === []): ?>
                <div class="empty-state" style="padding: 1.25rem;">
                    <?= aiwise_icon('megaphone', 'icon-svg') ?>
                    <span>No announcements posted for your section or campus yet.</span>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                    <div style="padding-bottom: 0.8rem; margin-bottom: 0.8rem; border-bottom: 1px solid var(--border);">
                        <div class="flex-between">
                            <strong style="font-size: 0.92rem;"><?= e($ann['title']) ?></strong>
                            <span class="badge <?= $ann['scope'] === 'campus' ? 'badge-blue' : 'badge-orange' ?>">
                                <?= $ann['scope'] === 'campus' ? 'Campus' : 'Section' ?>
                            </span>
                        </div>
                        <p class="text-small text-muted" style="margin: 0.3rem 0;"><?= e(mb_strimwidth((string) $ann['message'], 0, 140, '...')) ?></p>
                        <div class="text-small" style="color: var(--text-muted);">
                            By <?= e($ann['author_name']) ?> &bull; <?= e($ann['published_at']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>
</div>
