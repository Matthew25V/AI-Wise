<?php
$att = $review['attempt'];
$items = $review['items'];
$topics = $review['topics_to_review'];
$passed = (int) $att['passed'] === 1;
$incorrectCount = (int) $att['total_questions'] - (int) $att['correct_count'];
?>
<div class="flex-between mb-2">
    <a href="<?= e(url('student/modules/' . $att['module_id'])) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Return to Module <?= (int) $att['module_number'] ?></span>
    </a>
    <form method="POST" action="<?= e(url('student/modules/' . $att['module_id'] . '/assessment/start')) ?>" style="margin: 0;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-orange btn-sm">
            <?= aiwise_icon('rotate-ccw', 'icon-svg icon-xs') ?>
            <span>Retake Assessment</span>
        </button>
    </form>
</div>

<div class="card mb-2" style="border-left: 5px solid <?= $passed ? 'var(--success)' : 'var(--warning)' ?>;">
    <div class="flex-between mb-1">
        <div>
            <?= status_badge_html($passed ? 'passed' : 'failed', $passed ? 'PASSED' : 'NOT YET PASSED') ?>
            <h2 style="margin-top: 0.4rem;">
                <?= e($att['assessment_title']) ?> (Attempt #<?= (int) $att['attempt_number'] ?>)
            </h2>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 2rem; font-weight: 800; color: <?= $passed ? 'var(--success)' : 'var(--danger)' ?>;">
                <?= e(number_format((float) $att['score_percent'], 1)) ?>%
            </div>
            <div class="text-small text-muted">Passing score: <?= (int) $att['passing_score'] ?>%</div>
        </div>
    </div>

    <div class="kpi-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 1rem;">
        <div class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label">Correct Answers</span>
                <span class="kpi-icon"><?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?></span>
            </div>
            <div class="kpi-value" style="color: var(--success);"><?= (int) $att['correct_count'] ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label">Incorrect Answers</span>
                <span class="kpi-icon orange"><?= aiwise_icon('x-circle', 'icon-svg icon-sm') ?></span>
            </div>
            <div class="kpi-value" style="color: var(--danger);"><?= $incorrectCount ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label">Module Eligibility</span>
                <span class="kpi-icon"><?= aiwise_icon('award', 'icon-svg icon-sm') ?></span>
            </div>
            <div class="kpi-value" style="font-size: 1.05rem; margin-top: 0.25rem;">
                <?php if ($module && $module['is_completed']): ?>
                    Module Complete (Next Module Unlocked!)
                <?php elseif ($passed): ?>
                    Assessment Requirement Met
                <?php else: ?>
                    Retake Needed (&ge;70%)
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($topics !== []): ?>
        <div class="alert alert-warning" style="margin-bottom: 0;">
            <div class="alert-body">
                <?= aiwise_icon('alert-triangle', 'icon-svg icon-sm') ?>
                <div>
                    <strong>Topics Requiring Additional Review:</strong>
                    <?= e(implode(', ', $topics)) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('file-text', 'icon-svg icon-sm') ?>
            <span>Question-by-Question Review &amp; Explanations</span>
        </h3>
    </div>

    <?php foreach ($items as $item): ?>
        <div class="question-card <?= $item['is_correct'] ? 'correct' : 'incorrect' ?>">
            <div class="flex-between mb-1">
                <strong>Question <?= (int) $item['index'] ?> &bull; <?= e($item['topic_label']) ?></strong>
                <?= status_badge_html($item['is_correct'] ? 'passed' : 'failed', $item['is_correct'] ? 'Correct' : 'Incorrect') ?>
            </div>
            <p style="font-weight: 600; margin-bottom: 0.6rem;"><?= e($item['question_text']) ?></p>

            <div class="text-small">
                <div><strong>Your Answer:</strong> <?= e($item['selected_answer'] !== '' ? $item['selected_answer'] : '(No answer provided)') ?></div>
                <div><strong>Correct Answer:</strong> <span style="color: var(--success-text); font-weight: 700;"><?= e($item['correct_answer']) ?></span></div>
                <div class="text-muted mt-1"><strong>Explanation:</strong> <?= e($item['explanation']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
