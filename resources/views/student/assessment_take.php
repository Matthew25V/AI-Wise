<div class="card mb-2">
    <div class="flex-between mb-1">
        <div>
            <span class="badge badge-blue">Module <?= (int) $attempt['module_number'] ?> &bull; Attempt #<?= (int) $attempt['attempt_number'] ?></span>
            <h2 style="margin-top: 0.35rem; margin-bottom: 0.2rem;"><?= e($attempt['assessment_title']) ?></h2>
        </div>
        <span class="badge badge-orange">Passing Score: <?= (int) $attempt['passing_score'] ?>%</span>
    </div>
    <p class="text-small text-muted mb-2"><?= e($attempt['instructions']) ?></p>

    <!-- Live Question Progress Bar & Number Pills -->
    <div style="border-top: 1px solid var(--border); padding-top: 0.9rem;">
        <div class="flex-between text-small mb-1">
            <strong id="assessmentCurrentLabel">Question 1 of <?= count($questions) ?></strong>
            <span class="flex-row">
                <span id="assessmentAnsweredLabel" class="text-muted">0 of <?= count($questions) ?> answered</span>
                <button type="button" id="assessmentViewAllBtn" class="btn btn-secondary btn-sm">View All Questions</button>
            </span>
        </div>
        <div class="progress-track">
            <div id="assessmentProgressFill" class="progress-fill" style="width: 0%;"></div>
        </div>
        <div class="assessment-pills" aria-label="Jump to question">
            <?php foreach ($questions as $q): ?>
                <button type="button" class="assessment-pill" aria-label="Question <?= (int) $q['index'] ?>">
                    <?= (int) $q['index'] ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<form id="assessmentForm" method="POST" action="<?= e(url('student/assessments/attempt/' . $attempt['id'] . '/submit')) ?>" data-confirm="Submit your final assessment answers now for grading?" data-confirm-title="Submit Assessment">
    <?= csrf_field() ?>

    <?php foreach ($questions as $q): ?>
        <?php $qid = (int) $q['question_id']; ?>
        <div class="card mb-2 assessment-question-card">
            <div class="flex-between mb-1">
                <strong>Question <?= (int) $q['index'] ?> of <?= count($questions) ?></strong>
                <span class="badge badge-muted">
                    <?= e(ucfirst(str_replace('_', ' ', $q['question_type']))) ?> &bull; <?= e($q['topic_label']) ?>
                </span>
            </div>
            <p style="font-weight: 600; font-size: 1.04rem; margin-bottom: 0.9rem;"><?= e($q['question_text']) ?></p>

            <?php if ($q['question_type'] === 'identification'): ?>
                <label for="ans_<?= $qid ?>" class="form-label">Your Short Answer</label>
                <input id="ans_<?= $qid ?>"
                       type="text"
                       name="answers[<?= $qid ?>]"
                       class="form-control"
                       placeholder="Type your exact short answer here"
                       autocomplete="off">
            <?php else: ?>
                <?php foreach ($q['options'] as $opt): ?>
                    <label class="option-label">
                        <input type="radio" name="answers[<?= $qid ?>]" value="<?= e($opt) ?>">
                        <span><?= e($opt) ?></span>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="card flex-between">
        <div class="flex-row">
            <button type="button" id="assessmentPrevBtn" class="btn btn-secondary">
                <?= aiwise_icon('arrow-left', 'icon-svg icon-sm') ?>
                <span>Previous</span>
            </button>
            <button type="button" id="assessmentNextBtn" class="btn btn-secondary">
                <span>Next</span>
                <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
            </button>
        </div>

        <div class="flex-row">
            <a href="<?= e(url('student/modules/' . $attempt['module_id'] . '/assessment')) ?>" class="btn btn-ghost">Save &amp; Exit</a>
            <button type="submit" class="btn btn-primary btn-lg">
                <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                <span>Submit Assessment</span>
            </button>
        </div>
    </div>
</form>
