<?php
$sub = $detail['submission'];
$items = $detail['interactive_items'];
$responses = $detail['interactive_responses'];
$files = $detail['files'];
$versions = $detail['all_versions'];
?>
<div class="flex-between mb-2">
    <a href="<?= e(url($reviewBasePath)) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to Review Queue</span>
    </a>
    <div class="flex-row">
        <?= status_badge_html((string) $sub['status']) ?>
        <span class="badge badge-blue">Version <?= (int) $sub['version_number'] ?></span>
    </div>
</div>

<div class="card mb-2">
    <h2 style="margin-bottom: 0.3rem;">
        Module <?= (int) $sub['module_number'] ?>: <?= e($sub['activity_title']) ?>
    </h2>
    <p class="text-small text-muted" style="margin: 0;">
        Student: <strong><?= e($sub['student_name']) ?></strong> (@<?= e($sub['student_username']) ?>)
        &bull; Section: <strong><?= e(trim(($sub['grade_name'] ?? '') . ' ' . ($sub['section_name'] ?? 'Unassigned'))) ?></strong>
        &bull; Submitted: <?= e($sub['submitted_at']) ?>
    </p>
</div>

<div class="dashboard-grid">
    <div style="display: flex; flex-direction: column; gap: 1.15rem;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
                    <span>Student Interactive Responses</span>
                </h3>
            </div>
            <?php foreach ($items as $item): ?>
                <?php $iid = (string) $item['id']; ?>
                <div class="question-card">
                    <p style="font-weight: 700; margin-bottom: 0.35rem;"><?= e($item['prompt']) ?></p>
                    <div>
                        <strong>Student Answer:</strong>
                        <span class="badge badge-blue"><?= e($responses[$iid] ?? '(No answer)') ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('file-text', 'icon-svg icon-sm') ?>
                    <span>Written Explanation &amp; Reflection</span>
                </h3>
            </div>
            <h4 style="font-size: 0.95rem;">Written Explanation</h4>
            <div class="edu-callout" style="white-space: pre-line;"><?= e($sub['written_explanation']) ?></div>

            <h4 style="font-size: 0.95rem; margin-top: 1rem;">Personal Reflection</h4>
            <div class="edu-callout" style="white-space: pre-line; border-left-color: var(--brand-orange); background: var(--brand-orange-soft);"><?= e($sub['reflection_response']) ?></div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('download', 'icon-svg icon-sm') ?>
                    <span>Supporting Attachments</span>
                </h3>
            </div>
            <?php if ($files === []): ?>
                <p class="text-small text-muted" style="margin: 0;">No supporting files were uploaded with this submission.</p>
            <?php else: ?>
                <?php foreach ($files as $f): ?>
                    <div class="checklist-item">
                        <div class="flex-row">
                            <?= aiwise_icon('file-text', 'icon-svg icon-sm') ?>
                            <strong><?= e($f['original_name']) ?></strong>
                            <span class="text-small text-muted">
                                (<?= e(strtoupper($f['file_extension'])) ?>, <?= e(number_format($f['file_size'] / 1024, 1)) ?> KB)
                            </span>
                        </div>
                        <a href="<?= e(url('files/submission/' . $f['id'])) ?>" class="btn btn-secondary btn-sm">
                            <?= aiwise_icon('download', 'icon-svg icon-xs') ?>
                            <span>Download Securely</span>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <aside style="display: flex; flex-direction: column; gap: 1.15rem;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('shield-check', 'icon-svg icon-sm') ?>
                    <span>Record Verification Decision</span>
                </h3>
            </div>

            <?php if (!empty($sub['rubric_notes'])): ?>
                <div class="edu-callout mb-2" style="margin-top: 0;">
                    <strong>Evaluation Rubric:</strong> <?= e($sub['rubric_notes']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url($reviewBasePath . '/' . $sub['id'])) ?>">
                <?= csrf_field() ?>

                <div class="card mb-2" style="background: var(--surface-muted); padding: 0.9rem; box-shadow: none;">
                    <div class="flex-between mb-1">
                        <strong style="font-size: 0.92rem;">4-Criterion Activity Rubric Checklist</strong>
                        <button type="button" id="insertRubricFeedbackBtn" class="btn btn-secondary btn-sm">Insert into Feedback</button>
                    </div>
                    <?php
                    $rubricCriteria = [
                        'accuracy' => 'Technical Accuracy',
                        'verification' => 'Verification Evidence',
                        'reflection' => 'Originality & Reflection',
                        'ethics' => 'Responsible AI & Privacy',
                    ];
                    $rubricLevels = ['Exemplary', 'Proficient', 'Needs Revision'];
                    ?>
                    <?php foreach ($rubricCriteria as $rKey => $rLabel): ?>
                        <div class="mb-1" style="padding-bottom: 0.5rem; border-bottom: 1px solid var(--border);">
                            <div class="text-small" style="font-weight: 700; margin-bottom: 0.25rem;"><?= e($rLabel) ?></div>
                            <div class="likert-row">
                                <?php foreach ($rubricLevels as $lvl): ?>
                                    <label class="likert-pill" style="padding: 0.22rem 0.55rem; font-size: 0.78rem;">
                                        <input type="radio" name="rubric[<?= e($rKey) ?>]" value="<?= e($lvl) ?>" <?= $lvl === 'Proficient' ? 'checked' : '' ?>>
                                        <span><?= e($lvl) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-group">
                    <label for="feedback" class="form-label">Written Feedback to Student</label>
                    <textarea id="feedback" name="feedback" class="form-control" rows="5" placeholder="Provide specific praise, verification notes, or clear revision guidance..."></textarea>
                    <span class="form-help">Written feedback is required when requesting a revision.</span>
                </div>

                <!-- Visually separated decision panels to prevent accidental clicks -->
                <div class="review-decision-box approve">
                    <div class="text-small mb-1" style="color: var(--success-text);">
                        <strong>Approve Mastery:</strong> Satisfies the module practical activity requirement.
                    </div>
                    <button type="submit" name="decision" value="approved" class="btn btn-success" style="width: 100%;">
                        <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                        <span>Approve Submission</span>
                    </button>
                </div>

                <div class="review-decision-box revision">
                    <div class="text-small mb-1" style="color: var(--warning-text);">
                        <strong>Needs Improvement:</strong> Returns work to student for a revised resubmission.
                    </div>
                    <button type="submit" name="decision" value="revision_requested" class="btn btn-orange" style="width: 100%;">
                        <?= aiwise_icon('alert-triangle', 'icon-svg icon-sm') ?>
                        <span>Request Revision</span>
                    </button>
                </div>

                <div class="review-decision-box" style="margin-bottom: 0;">
                    <div class="text-small text-muted mb-1">
                        <strong>Hold for Evaluation:</strong> Notify student that review is in progress.
                    </div>
                    <button type="submit" name="decision" value="under_review" class="btn btn-secondary" style="width: 100%;">
                        <?= aiwise_icon('eye', 'icon-svg icon-sm') ?>
                        <span>Mark Under Review</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('clock', 'icon-svg icon-sm') ?>
                    <span>Version &amp; Review History</span>
                </h3>
            </div>
            <?php foreach ($versions as $ver): ?>
                <div style="border-bottom: 1px solid var(--border); padding: 0.7rem 0;">
                    <div class="flex-between">
                        <strong>Version <?= (int) $ver['version_number'] ?></strong>
                        <?= status_badge_html((string) $ver['status']) ?>
                    </div>
                    <div class="text-small text-muted"><?= e($ver['submitted_at'] ?? $ver['updated_at']) ?></div>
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
    </aside>
</div>
