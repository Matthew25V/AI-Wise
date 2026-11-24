<div class="card mb-2">
    <div class="flex-between">
        <div>
            <h2 style="margin-bottom: 0.25rem;">AIWise Guided Curriculum</h2>
            <p class="text-muted text-small" style="margin: 0;">
                Complete each module in order (Module 1 &rarr; Module 5). To unlock the next module, finish all 3 lessons, earn teacher approval on the practical activity, and pass the final assessment with at least 70%.
            </p>
        </div>
        <div style="min-width: 210px;">
            <div class="flex-between text-small mb-1">
                <strong>Overall Progress</strong>
                <strong><?= e(number_format((float) $curriculum['overall_percent'], 1)) ?>%</strong>
            </div>
            <div class="progress-track">
                <div class="progress-fill <?= $curriculum['overall_percent'] >= 100 ? 'success' : '' ?>" style="width: <?= (float) $curriculum['overall_percent'] ?>%;"></div>
            </div>
        </div>
    </div>
</div>

<div style="display: flex; flex-direction: column; gap: 1rem;">
    <?php foreach ($curriculum['modules'] as $mod): ?>
        <?php $cardClass = 'card ' . ($mod['is_unlocked'] ? '' : 'is-locked'); ?>
        <article class="<?= e($cardClass) ?>">
            <div class="flex-between mb-1">
                <div class="flex-row">
                    <span class="module-icon-box">
                        <?= aiwise_icon((string) $mod['icon_key']) ?>
                    </span>
                    <div>
                        <span class="badge badge-blue">Module <?= (int) $mod['module_number'] ?></span>
                        <h3 style="margin: 0.25rem 0 0;"><?= e($mod['title']) ?></h3>
                    </div>
                </div>
                <?= status_badge_html((string) $mod['status']) ?>
            </div>

            <p class="text-muted"><?= e($mod['description']) ?></p>

            <div class="flex-between" style="border-top: 1px solid var(--border); padding-top: 0.85rem;">
                <div class="flex-row text-small">
                    <span>Lessons: <strong><?= (int) $mod['lessons_completed'] ?>/<?= (int) $mod['lessons_total'] ?></strong></span>
                    <span>&bull;</span>
                    <span>Activity: <?= status_badge_html((string) $mod['activity_status']) ?></span>
                    <span>&bull;</span>
                    <span>Assessment: <strong><?= $mod['assessment_passed'] ? 'Passed (' . number_format((float) $mod['assessment_best_score'], 1) . '%)' : 'Not yet passed' ?></strong></span>
                </div>

                <?php if ($mod['is_unlocked']): ?>
                    <a href="<?= e(url('student/modules/' . $mod['id'])) ?>" class="btn btn-primary btn-sm">
                        <?= aiwise_icon('book-open', 'icon-svg icon-xs') ?>
                        <span><?= $mod['status'] === 'completed' ? 'Review Module' : 'Open Module' ?></span>
                    </a>
                <?php else: ?>
                    <span class="badge badge-muted">
                        <?= aiwise_icon('lock', 'icon-svg icon-xs') ?>
                        <span>Locked until Module <?= (int) $mod['module_number'] - 1 ?> is completed</span>
                    </span>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
