<?php
$activity = $activityContext['activity'];
$items = $activityContext['interactive_items'];
$latest = $activityContext['latest_submission'];
$versions = $activityContext['versions'];

$status = $latest ? $latest['status'] : 'not_started';
$canEdit = in_array($status, ['not_started', 'draft', 'revision_requested'], true);
$interactiveVals = $latest['interactive_responses'] ?? [];
$writtenVal = $latest['written_explanation'] ?? '';
$reflectionVal = $latest['reflection_response'] ?? '';
$currentFiles = $latest['files'] ?? [];

$latestReviews = $latest['reviews'] ?? [];
$latestFeedback = $latestReviews[0] ?? null;
?>
<div class="flex-between mb-2">
    <a href="<?= e(url('student/modules/' . $module['id'])) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to Module <?= (int) $module['module_number'] ?></span>
    </a>
    <div class="flex-row">
        <?= status_badge_html((string) $status) ?>
        <?php if ($latest): ?>
            <span class="badge badge-blue">Version <?= (int) $latest['version_number'] ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-2">
    <div class="flex-row mb-1">
        <span class="module-icon-box"><?= aiwise_icon('pencil-line') ?></span>
        <h2 style="margin: 0;">Practical Activity: <?= e($activity['title']) ?></h2>
    </div>
    <div><?= format_educational_text($activity['instructions']) ?></div>
    <?php if (!empty($activity['rubric_notes'])): ?>
        <div class="edu-callout mt-2">
            <strong>Teacher Evaluation Guide:</strong> <?= e($activity['rubric_notes']) ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($status === 'revision_requested' && $latestFeedback): ?>
    <div class="alert alert-warning">
        <div class="alert-body">
            <?= aiwise_icon('alert-triangle', 'icon-svg icon-sm') ?>
            <div>
                <strong>Revision Requested by <?= e($latestFeedback['reviewer_name']) ?>:</strong><br>
                <?= e($latestFeedback['feedback']) ?><br>
                <span class="text-small">Update your responses below and submit a revised version (Version <?= (int) $latest['version_number'] + 1 ?>).</span>
            </div>
        </div>
    </div>
<?php elseif ($status === 'approved' && $latestFeedback): ?>
    <div class="alert alert-success">
        <div class="alert-body">
            <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
            <div>
                <strong>Approved by <?= e($latestFeedback['reviewer_name']) ?>:</strong><br>
                <?= e($latestFeedback['feedback']) ?>
            </div>
        </div>
    </div>
<?php elseif (in_array($status, ['submitted', 'under_review'], true)): ?>
    <div class="alert alert-info">
        <div class="alert-body">
            <?= aiwise_icon('clock', 'icon-svg icon-sm') ?>
            <div>Your practical activity (Version <?= (int) $latest['version_number'] ?>) is currently awaiting or undergoing teacher verification.</div>
        </div>
    </div>
<?php endif; ?>

<div class="card mb-2">
    <form method="POST" action="<?= e(url('student/modules/' . $module['id'] . '/activity')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <h3 style="margin-bottom: 0.9rem;">Part 1: Interactive Scenario Analysis</h3>
        <?php if ((int) $module['module_number'] === 3): ?>
            <div class="card mb-2" style="background: var(--surface-muted); box-shadow: none;" id="hallucinationDetective">
                <div class="flex-between mb-1">
                    <strong style="font-size: 0.98rem;">Interactive Highlighter: Click to Spot Suspicious AI Claims</strong>
                    <span class="badge badge-orange">Click phrases below</span>
                </div>
                <p class="text-small text-muted mb-1">
                    Click any highlighted phrase in this sample AI-generated report that looks suspicious, fabricated, or unverified before writing your explanation below:
                </p>
                <div class="detective-passage mb-1">
                    <button type="button" class="claim-token" data-is-error="0" aria-pressed="false">CMDI Bay 2 Campus offers the TVL-ICT strand for Senior High School learners.</button>
                    <button type="button" class="claim-token" data-is-error="1" data-reason="Claim 1 is fabricated: DepEd Memorandum No. 999-AI (2025) requiring AI-only grading does not exist." aria-pressed="false">Under DepEd Memorandum No. 999-AI (2025), all Philippine SHS schools replaced human teachers with automated AI grading.</button>
                    <button type="button" class="claim-token" data-is-error="1" data-reason="Claim 2 is suspicious: 99.4% citation without an author, DOI, or primary study link." aria-pressed="false">According to a famous 2024 Laguna Journal study, 99.4% of students never check citations.</button>
                    <button type="button" class="claim-token" data-is-error="0" aria-pressed="false">Cross-checking official sources protects academic integrity.</button>
                    <button type="button" class="claim-token" data-is-error="1" data-reason="Claim 3 is false technical syntax: PHP mysqli_magic_clean() is not a real built-in PHP function." aria-pressed="false">In PHP, you can call mysqli_magic_clean() to automatically solve all SQL injection bugs.</button>
                </div>
                <div class="flex-row">
                    <button type="button" id="checkHallucinationHighlights" class="btn btn-primary btn-sm">Check Highlighted Claims</button>
                    <button type="button" id="resetHallucinationHighlights" class="btn btn-secondary btn-sm">Reset Highlights</button>
                </div>
                <div id="hallucinationFeedback" class="edu-callout mt-1" style="display: none; margin-bottom: 0;"></div>
            </div>
        <?php elseif ((int) $module['module_number'] === 2): ?>
            <div class="edu-callout mb-2">
                <strong>Tip:</strong> Test your prompt structure inside the
                <a href="<?= e(url('student/prompt-lab')) ?>"><strong>Offline Prompt Quality Lab</strong></a>
                before drafting your Part 2 answer.
            </div>
        <?php endif; ?>
        <?php foreach ($items as $item): ?>
            <?php
            $iid = (string) $item['id'];
            $selected = (string) ($interactiveVals[$iid] ?? '');
            ?>
            <div class="question-card">
                <p style="font-weight: 700; margin-bottom: 0.4rem;"><?= e($item['prompt']) ?></p>
                <?php if (!empty($item['guidance'])): ?>
                    <p class="text-small text-muted mb-1">Hint: <?= e($item['guidance']) ?></p>
                <?php endif; ?>

                <?php foreach ($item['options'] as $opt): ?>
                    <label class="option-label">
                        <input type="radio"
                               name="interactive[<?= e($iid) ?>]"
                               value="<?= e($opt) ?>"
                               <?= $selected === $opt ? 'checked' : '' ?>
                               <?= !$canEdit ? 'disabled' : '' ?>>
                        <span><?= e($opt) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <h3 style="margin: 1.3rem 0 0.7rem;">Part 2: Written Explanation &amp; Reflection</h3>
        <div class="form-group">
            <label for="written_explanation" class="form-label">Written Explanation <span class="req-star">*</span></label>
            <textarea id="written_explanation" name="written_explanation" class="form-control" rows="6" <?= !$canEdit ? 'readonly' : '' ?> placeholder="Explain your answers, verification steps, or improved prompts clearly in your own words..."><?= e($writtenVal) ?></textarea>
        </div>

        <div class="form-group">
            <label for="reflection_response" class="form-label">Personal Reflection <span class="req-star">*</span></label>
            <p class="text-small text-muted mb-1"><?= e($activity['reflection_prompt']) ?></p>
            <textarea id="reflection_response" name="reflection_response" class="form-control" rows="5" <?= !$canEdit ? 'readonly' : '' ?> placeholder="Write your personal reflection here..."><?= e($reflectionVal) ?></textarea>
        </div>

        <h3 style="margin: 1.3rem 0 0.7rem;">Part 3: Supporting Document Attachments (Optional)</h3>
        <p class="text-small text-muted">
            Allowed formats: <strong>PDF, DOC, DOCX, TXT</strong> &bull; Maximum <strong>10 MB per file</strong> &bull; Up to <strong>3 files</strong> total per submission. Files are stored in private server storage accessible only to you and authorized teachers/administrators.
        </p>

        <?php if ($currentFiles !== []): ?>
            <div class="mb-2">
                <strong class="text-small">Attached Files (Current Version):</strong>
                <?php foreach ($currentFiles as $f): ?>
                    <div class="checklist-item mt-1">
                        <div class="flex-row">
                            <?= aiwise_icon('file-text', 'icon-svg icon-sm') ?>
                            <a href="<?= e(url('files/submission/' . $f['id'])) ?>" style="font-weight: 600;">
                                <?= e($f['original_name']) ?>
                            </a>
                            <span class="text-small text-muted">
                                (<?= e(strtoupper($f['file_extension'])) ?>, <?= e(number_format($f['file_size'] / 1024, 1)) ?> KB)
                            </span>
                        </div>
                        <?php if ($canEdit): ?>
                            <label class="text-small" style="color: var(--danger); cursor: pointer;">
                                <input type="checkbox" name="remove_file_ids[]" value="<?= (int) $f['id'] ?>"> Remove on save
                            </label>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($canEdit): ?>
            <div class="form-group">
                <label for="activityFilesInput" class="form-label">Upload Supporting File(s)</label>
                <input type="file" id="activityFilesInput" name="attachments[]" class="form-control" multiple accept=".pdf,.doc,.docx,.txt">
                <span id="activityFilesPreview" class="form-help"></span>
            </div>

            <div class="flex-row mt-2">
                <button type="submit" name="submit_action" value="draft" class="btn btn-secondary">Save Draft</button>
                <button type="submit" name="submit_action" value="submit" class="btn btn-primary">
                    <?= aiwise_icon('upload', 'icon-svg icon-sm') ?>
                    <span><?= $status === 'revision_requested' ? 'Resubmit Revised Activity' : 'Submit for Teacher Review' ?></span>
                </button>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php if ($versions !== []): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('clock', 'icon-svg icon-sm') ?>
                <span>Submission &amp; Review History</span>
            </h3>
        </div>
        <?php foreach ($versions as $ver): ?>
            <div style="border-bottom: 1px solid var(--border); padding: 0.85rem 0;">
                <div class="flex-between">
                    <strong>Version <?= (int) $ver['version_number'] ?></strong>
                    <?= status_badge_html((string) $ver['status']) ?>
                </div>
                <div class="text-small text-muted">
                    <?= $ver['submitted_at'] ? 'Submitted: ' . e($ver['submitted_at']) : 'Saved as draft: ' . e($ver['updated_at']) ?>
                    &bull; Attachments: <?= count($ver['files']) ?>
                </div>
                <?php foreach ($ver['reviews'] as $rev): ?>
                    <div class="edu-callout mt-1" style="margin-bottom: 0;">
                        <strong><?= e(ucfirst(str_replace('_', ' ', $rev['decision']))) ?></strong>
                        by <?= e($rev['reviewer_name']) ?> (<?= e($rev['reviewed_at']) ?>):<br>
                        <?= e($rev['feedback']) ?>
                        <?php
                        $savedRubric = !empty($rev['rubric_json']) ? (json_decode((string) $rev['rubric_json'], true) ?: []) : [];
                        ?>
                        <?php if ($savedRubric !== []): ?>
                            <div class="flex-row mt-1" style="flex-wrap: wrap;">
                                <?php foreach ($savedRubric as $rk => $rv): ?>
                                    <span class="badge badge-blue"><?= e(ucfirst((string) $rk)) ?>: <?= e((string) $rv) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
