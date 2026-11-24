<?php
$isPost = ($surveyType === 'post');
$existingAnswers = [];
if (!empty($existing['responses_json'])) {
    $existingAnswers = json_decode((string) $existing['responses_json'], true) ?: [];
}
$prevLikert = $existingAnswers['likert'] ?? [];
$prevLit = $existingAnswers['literacy'] ?? [];
$prevTools = !empty($existing['common_tools_json']) ? (json_decode((string) $existing['common_tools_json'], true) ?: []) : [];
$prevPurposes = !empty($existing['academic_purposes_json']) ? (json_decode((string) $existing['academic_purposes_json'], true) ?: []) : [];
?>
<div class="flex-between mb-2">
    <a href="<?= e(url('student/dashboard')) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to Dashboard</span>
    </a>
    <div class="flex-row">
        <a href="<?= e(url('student/survey/pre')) ?>" class="btn btn-sm <?= !$isPost ? 'btn-primary' : 'btn-secondary' ?>">
            Pre-Test Survey <?= !empty($surveys['pre']) ? '✓' : '' ?>
        </a>
        <a href="<?= e(url('student/survey/post')) ?>" class="btn btn-sm <?= $isPost ? 'btn-orange' : 'btn-secondary' ?>">
            Post-Test Survey <?= !empty($surveys['post']) ? '✓' : '' ?>
        </a>
    </div>
</div>

<div class="card mb-2">
    <div class="flex-between">
        <div>
            <span class="badge <?= $isPost ? 'badge-orange' : 'badge-blue' ?> mb-1">
                CMDI Bay 2 Research Instrument &bull; <?= $isPost ? 'Post-Test' : 'Pre-Test' ?>
            </span>
            <h2 style="margin-bottom: 0.25rem;">
                <?= $isPost ? 'Post-Test Generative AI Usage &amp; Learning Engagement Survey' : 'Pre-Test Generative AI Usage &amp; Learning Engagement Survey' ?>
            </h2>
            <p class="text-small text-muted" style="margin: 0;">
                Measures Generative AI usage habits, Behavioral, Cognitive, and Emotional learning engagement, and core AI Literacy skills. You may complete or review this anytime without blocking your lessons.
            </p>
        </div>
        <?php if ($existing): ?>
            <div style="text-align: right;">
                <?= status_badge_html('completed', 'Submitted') ?>
                <div class="text-small text-muted mt-1">
                    Literacy: <strong><?= e(number_format((float) $existing['literacy_score'], 0)) ?>%</strong>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($existing): ?>
    <div class="alert alert-info mb-2">
        <div class="alert-body">
            <?= aiwise_icon('info', 'icon-svg icon-sm') ?>
            <div>
                <strong>Previously Submitted (<?= e($existing['submitted_at']) ?>):</strong>
                Behavioral <strong><?= e(number_format((float) $existing['behavioral_score'], 2)) ?>/5</strong> &bull;
                Cognitive <strong><?= e(number_format((float) $existing['cognitive_score'], 2)) ?>/5</strong> &bull;
                Emotional <strong><?= e(number_format((float) $existing['emotional_score'], 2)) ?>/5</strong> &bull;
                Literacy Diagnostic <strong><?= e(number_format((float) $existing['literacy_score'], 1)) ?>%</strong>. Submitting again updates your response.
            </div>
        </div>
    </div>
<?php endif; ?>

<form method="POST" action="<?= e(url('student/survey/' . $surveyType)) ?>">
    <?= csrf_field() ?>

    <div class="card mb-2">
        <h3 class="mb-2">Part 1: Generative AI Usage Profile &amp; Academic Standing</h3>

        <div class="dashboard-grid">
            <div class="form-group">
                <label for="usage_frequency" class="form-label">1. How frequently do you use Generative AI tools for schoolwork? <span class="req-star">*</span></label>
                <select id="usage_frequency" name="usage_frequency" class="form-control" required>
                    <option value="">-- Select Frequency --</option>
                    <?php foreach (\App\Services\SurveyService::USAGE_FREQUENCIES as $freq): ?>
                        <option value="<?= e($freq) ?>" <?= ($existing['usage_frequency'] ?? '') === $freq ? 'selected' : '' ?>><?= e($freq) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="general_average_range" class="form-label">2. Latest General Average Range <span class="req-star">*</span></label>
                <select id="general_average_range" name="general_average_range" class="form-control" required>
                    <option value="">-- Select General Average --</option>
                    <?php foreach (\App\Services\SurveyService::AVERAGE_RANGES as $avg): ?>
                        <option value="<?= e($avg) ?>" <?= ($existing['general_average_range'] ?? '') === $avg ? 'selected' : '' ?>><?= e($avg) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="form-group">
                <label class="form-label">3. Which Generative AI applications do you commonly use? <span class="req-star">*</span></label>
                <?php foreach (\App\Services\SurveyService::COMMON_TOOLS as $tool): ?>
                    <label class="option-label">
                        <input type="checkbox" name="common_tools[]" value="<?= e($tool) ?>" <?= in_array($tool, $prevTools, true) ? 'checked' : '' ?>>
                        <span><?= e($tool) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="form-group">
                <label class="form-label">4. What are your primary academic purposes for using AI? <span class="req-star">*</span></label>
                <?php foreach (\App\Services\SurveyService::ACADEMIC_PURPOSES as $purpose): ?>
                    <label class="option-label">
                        <input type="checkbox" name="academic_purposes[]" value="<?= e($purpose) ?>" <?= in_array($purpose, $prevPurposes, true) ? 'checked' : '' ?>>
                        <span><?= e($purpose) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card mb-2">
        <h3 class="mb-1">Part 2: Learning Engagement Scale (1 = Strongly Disagree to 5 = Strongly Agree)</h3>
        <p class="text-small text-muted mb-2">Rate honestly how each statement reflects your current study habits in TVL-ICT.</p>

        <?php
        $dimensions = [
            'behavioral' => ['title' => 'Behavioral Learning Engagement', 'badge' => 'badge-blue'],
            'cognitive' => ['title' => 'Cognitive Learning Engagement', 'badge' => 'badge-orange'],
            'emotional' => ['title' => 'Emotional Learning Engagement', 'badge' => 'badge-green'],
        ];
        ?>
        <?php foreach ($dimensions as $dimKey => $dimMeta): ?>
            <div class="mb-2" style="padding-bottom: 0.75rem; border-bottom: 1px solid var(--border);">
                <span class="badge <?= e($dimMeta['badge']) ?> mb-1"><?= e($dimMeta['title']) ?></span>
                <?php foreach ($instrument[$dimKey] as $qKey => $prompt): ?>
                    <div class="question-card" style="padding: 0.85rem;">
                        <p style="font-weight: 600; margin-bottom: 0.5rem;"><?= e($prompt) ?></p>
                        <div class="likert-row">
                            <?php foreach ($instrument['likert_scale'] as $val => $label): ?>
                                <label class="likert-pill">
                                    <input type="radio" name="likert[<?= e($qKey) ?>]" value="<?= (int) $val ?>" <?= (int) ($prevLikert[$qKey] ?? 0) === (int) $val ? 'checked' : '' ?> required>
                                    <span><?= (int) $val ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card mb-2">
        <h3 class="mb-1">Part 3: 5-Item AI Literacy Diagnostic</h3>
        <p class="text-small text-muted mb-2">Used to measure actual Pre-Test vs. Post-Test literacy growth in the CMDI study.</p>

        <?php foreach ($instrument['literacy_items'] as $idx => $item): ?>
            <div class="question-card">
                <p style="font-weight: 700; margin-bottom: 0.5rem;">
                    <?= ($idx + 1) ?>. <?= e($item['question']) ?>
                </p>
                <?php foreach ($item['options'] as $opt): ?>
                    <label class="option-label">
                        <input type="radio" name="literacy[<?= e($item['id']) ?>]" value="<?= e($opt) ?>" <?= ($prevLit[$item['id']] ?? '') === $opt ? 'checked' : '' ?> required>
                        <span><?= e($opt) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <div class="flex-between mt-2">
            <a href="<?= e(url('student/dashboard')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                <span><?= $existing ? 'Update ' : 'Submit ' ?><?= $isPost ? 'Post-Test' : 'Pre-Test' ?> Survey</span>
            </button>
        </div>
    </div>
</form>
