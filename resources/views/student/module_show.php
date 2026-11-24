<div class="mb-2">
    <a href="<?= e(url('student/modules')) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to All Modules</span>
    </a>
</div>

<div class="card mb-2">
    <div class="flex-between mb-1">
        <span class="badge badge-blue">Module <?= (int) $module['module_number'] ?></span>
        <?= status_badge_html($module['is_completed'] ? 'completed' : 'in_progress') ?>
    </div>
    <div class="flex-row mb-1">
        <span class="module-icon-box"><?= aiwise_icon((string) $module['icon_key']) ?></span>
        <h2 style="margin: 0;"><?= e($module['title']) ?></h2>
    </div>
    <p class="text-muted" style="margin: 0;"><?= e($module['subtitle']) ?></p>
</div>

<div class="dashboard-grid">
    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('file-text', 'icon-svg icon-sm') ?>
                    <span>Module Lessons (Sequential)</span>
                </h3>
                <span class="text-small text-muted"><?= (int) $module['lessons_completed'] ?> / <?= (int) $module['lessons_total'] ?> completed</span>
            </div>
            <?php foreach ($module['lessons'] as $les): ?>
                <div class="checklist-item">
                    <div>
                        <div style="font-weight: 700;">Lesson <?= (int) $les['lesson_number'] ?>: <?= e($les['title']) ?></div>
                        <div class="text-small text-muted">Estimated reading: <?= (int) $les['estimated_minutes'] ?> mins</div>
                    </div>
                    <div class="flex-row">
                        <?= status_badge_html((string) $les['status']) ?>
                        <?php if ($les['is_accessible']): ?>
                            <a href="<?= e(url('student/lessons/' . $les['id'])) ?>" class="btn btn-primary btn-sm">
                                <?= $les['status'] === 'completed' ? 'Review' : 'Open Lesson' ?>
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary btn-sm" disabled>
                                <?= aiwise_icon('lock', 'icon-svg icon-xs') ?>
                                <span>Locked</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($module['activity'])): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <?= aiwise_icon('pencil-line', 'icon-svg icon-sm') ?>
                        <span>Practical Activity: <?= e($module['activity']['title']) ?></span>
                    </h3>
                    <?= status_badge_html((string) $module['activity_status']) ?>
                </div>
                <p class="text-small text-muted">Complete interactive scenario checks, submit your written explanation and reflection, and optionally upload supporting documents (PDF/DOC/DOCX/TXT) for teacher verification.</p>
                <a href="<?= e(url('student/modules/' . $module['id'] . '/activity')) ?>" class="btn btn-orange btn-sm">
                    <span>Open Practical Activity</span>
                    <?= aiwise_icon('arrow-right', 'icon-svg icon-xs') ?>
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($module['assessment'])): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
                        <span><?= e($module['assessment']['title']) ?></span>
                    </h3>
                    <?= status_badge_html($module['assessment_passed'] ? 'passed' : 'pending', $module['assessment_passed'] ? 'Passed (' . number_format((float) $module['assessment_best_score'], 1) . '%)' : '70% Required') ?>
                </div>
                <p class="text-small text-muted"><?= e($module['assessment']['instructions']) ?></p>
                <a href="<?= e(url('student/modules/' . $module['id'] . '/assessment')) ?>" class="btn btn-primary btn-sm">
                    <span>Open Final Assessment</span>
                    <?= aiwise_icon('arrow-right', 'icon-svg icon-xs') ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <aside style="display: flex; flex-direction: column; gap: 1rem;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                    <span>Completion Requirements</span>
                </h3>
            </div>
            <div class="checklist-item">
                <span>1. Complete all 3 lessons</span>
                <?= status_badge_html($module['all_lessons_completed'] ? 'completed' : 'pending', $module['all_lessons_completed'] ? 'Met' : 'Pending') ?>
            </div>
            <div class="checklist-item">
                <span>2. Activity approved by teacher</span>
                <?= status_badge_html($module['activity_approved'] ? 'approved' : (string) $module['activity_status'], $module['activity_approved'] ? 'Met' : null) ?>
            </div>
            <div class="checklist-item">
                <span>3. Final Assessment (&ge; 70%)</span>
                <?= status_badge_html($module['assessment_passed'] ? 'passed' : 'pending', $module['assessment_passed'] ? 'Met' : 'Pending') ?>
            </div>
        </div>

        <?php if (!empty($resources)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <?= aiwise_icon('book-open', 'icon-svg icon-sm') ?>
                        <span>Learning Resources</span>
                    </h3>
                </div>
                <?php foreach ($resources as $res): ?>
                    <div style="margin-bottom: 0.9rem;">
                        <span class="badge badge-orange mb-1"><?= e($res['resource_type']) ?></span>
                        <div style="font-weight: 700; font-size: 0.94rem; margin-bottom: 0.25rem;"><?= e($res['title']) ?></div>
                        <div class="text-small text-muted"><?= format_educational_text($res['content']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </aside>
</div>
