<div class="flex-between mb-2">
    <div class="flex-row">
        <a href="<?= e(url('student/modules/' . $lesson['module_id'])) ?>" class="btn btn-secondary btn-sm">
            <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
            <span>Back to Module <?= (int) $lesson['module_number'] ?></span>
        </a>
        <button type="button" id="lessonOutlineToggle" class="btn btn-secondary btn-sm lesson-outline-toggle" aria-expanded="false" aria-controls="lessonSidebar">
            <?= aiwise_icon('layers', 'icon-svg icon-xs') ?>
            <span>Module Lessons</span>
        </button>
    </div>

    <div class="flex-row">
        <span class="badge badge-blue">Module <?= (int) $lesson['module_number'] ?> &bull; Lesson <?= (int) $lesson['lesson_number'] ?></span>
        <?php if ($isCompleted): ?>
            <?= status_badge_html('completed') ?>
        <?php endif; ?>
    </div>
</div>

<div class="lesson-workspace">
    <!-- Learning Navigation Sidebar -->
    <aside id="lessonSidebar" class="lesson-sidebar" aria-label="Module Curriculum Navigation">
        <div class="mb-2" style="padding-bottom: 0.75rem; border-bottom: 1px solid var(--border);">
            <span class="badge badge-orange mb-1">Module <?= (int) $lesson['module_number'] ?></span>
            <h2 style="font-size: 1rem; margin: 0;"><?= e($lesson['module_title']) ?></h2>
            <?php if ($moduleState): ?>
                <div class="text-small text-muted mt-1">
                    <?= (int) $moduleState['lessons_completed'] ?> of <?= (int) $moduleState['lessons_total'] ?> lessons completed
                </div>
            <?php endif; ?>
        </div>

        <nav class="lesson-nav-list" aria-label="Module Lessons">
            <?php if ($moduleState && !empty($moduleState['lessons'])): ?>
                <?php foreach ($moduleState['lessons'] as $item): ?>
                    <?php
                    $isCurrent = (int) $item['id'] === (int) $lesson['id'];
                    $itemCls = 'lesson-nav-item';
                    if ($isCurrent) $itemCls .= ' is-current';
                    if (!$item['is_accessible']) $itemCls .= ' is-locked';
                    $itemIcon = $item['status'] === 'completed' ? 'check-circle' : ($item['is_accessible'] ? 'file-text' : 'lock');
                    ?>
                    <?php if ($item['is_accessible']): ?>
                        <a href="<?= e(url('student/lessons/' . $item['id'])) ?>" class="<?= e($itemCls) ?>">
                            <span style="display: flex; align-items: center; gap: 0.45rem;">
                                <?= aiwise_icon($itemIcon, 'icon-svg icon-xs') ?>
                                <span>L<?= (int) $item['lesson_number'] ?>: <?= e($item['title']) ?></span>
                            </span>
                        </a>
                    <?php else: ?>
                        <span class="<?= e($itemCls) ?>" aria-disabled="true">
                            <span style="display: flex; align-items: center; gap: 0.45rem;">
                                <?= aiwise_icon('lock', 'icon-svg icon-xs') ?>
                                <span>L<?= (int) $item['lesson_number'] ?>: <?= e($item['title']) ?></span>
                            </span>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="mt-2" style="border-top: 1px solid var(--border); padding-top: 0.75rem; display: flex; flex-direction: column; gap: 0.4rem;">
                <a href="<?= e(url('student/modules/' . $lesson['module_id'] . '/activity')) ?>" class="lesson-nav-item">
                    <span style="display: flex; align-items: center; gap: 0.45rem;">
                        <?= aiwise_icon('pencil-line', 'icon-svg icon-xs') ?>
                        <span>Practical Activity</span>
                    </span>
                </a>
                <a href="<?= e(url('student/modules/' . $lesson['module_id'] . '/assessment')) ?>" class="lesson-nav-item">
                    <span style="display: flex; align-items: center; gap: 0.45rem;">
                        <?= aiwise_icon('clipboard-check', 'icon-svg icon-xs') ?>
                        <span>Final Assessment</span>
                    </span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main Distraction-Free Reading Column -->
    <div class="lesson-reader-main">
        <div class="card mb-2">
            <h2 style="font-size: 1.55rem; margin-bottom: 0.3rem;"><?= e($lesson['title']) ?></h2>
            <p class="text-small text-muted flex-row" style="margin: 0;">
                <?= aiwise_icon('clock', 'icon-svg icon-xs') ?>
                <span><?= e($lesson['module_title']) ?> &bull; Estimated reading time: <?= (int) $lesson['estimated_minutes'] ?> minutes</span>
            </p>
        </div>

        <?php
        $sections = [
            ['1. Lesson Introduction', $lesson['introduction'], 'book-open'],
            ['2. Learning Objectives', $lesson['learning_objectives'], 'compass'],
            ['3. Main Educational Discussion', $lesson['main_discussion'], 'file-text'],
            ['4. Key Concepts and Definitions', $lesson['key_concepts'], 'sparkles'],
            ['5. Examples', $lesson['examples'], 'layers'],
            ['6. Academic Applications', $lesson['academic_applications'], 'graduation-cap'],
            ['7. Practical Demonstration', $lesson['practical_demonstration'], 'cpu'],
            ['8. Important Takeaways', $lesson['important_takeaways'], 'check-circle'],
        ];
        ?>

        <?php foreach ($sections as [$label, $body, $secIcon]): ?>
            <section class="lesson-section-block">
                <span class="lesson-section-tag">
                    <?= aiwise_icon($secIcon, 'icon-svg icon-xs') ?>
                    <span><?= e($label) ?></span>
                </span>
                <div><?= format_educational_text($body) ?></div>
            </section>
        <?php endforeach; ?>

        <?php if ($quiz): ?>
            <section id="quiz-section" class="lesson-section-block" style="border-left: 4px solid var(--brand-orange);">
                <span class="lesson-section-tag">
                    <?= aiwise_icon('clipboard-check', 'icon-svg icon-xs') ?>
                    <span>9. Lesson Knowledge Check (Practice)</span>
                </span>
                <h3 style="font-size: 1.18rem;"><?= e($quiz['title']) ?></h3>
                <p class="text-small text-muted"><?= e($quiz['instructions']) ?></p>

                <?php if ($latestQuizAttempt): ?>
                    <div class="alert alert-info">
                        <div class="alert-body">
                            <?= aiwise_icon('info', 'icon-svg icon-sm') ?>
                            <div>
                                <strong>Latest Practice Score:</strong>
                                <?= (int) $latestQuizAttempt['correct_count'] ?> / <?= (int) $latestQuizAttempt['total_questions'] ?>
                                (<?= e(number_format((float) $latestQuizAttempt['score'], 1)) ?>%)
                                &mdash; Practice quizzes help you verify understanding and do not block moving to the next lesson.
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('student/lessons/' . $lesson['id'] . '/quiz')) ?>">
                    <?= csrf_field() ?>

                    <?php foreach ($quizQuestions as $idx => $qq): ?>
                        <?php
                        $qid = (int) $qq['id'];
                        $prevRes = $latestGradedMap[$qid] ?? null;
                        $qClass = 'question-card';
                        if ($prevRes !== null) {
                            $qClass .= !empty($prevRes['is_correct']) ? ' correct' : ' incorrect';
                        }
                        $opts = json_decode((string) ($qq['options_json'] ?? '[]'), true) ?: [];
                        $prevSelected = (string) ($prevRes['selected_answer'] ?? '');
                        ?>
                        <div class="<?= e($qClass) ?>">
                            <div class="flex-between mb-1">
                                <strong>Question <?= $idx + 1 ?></strong>
                                <span class="badge badge-muted"><?= e(ucfirst(str_replace('_', ' ', $qq['question_type']))) ?></span>
                            </div>
                            <p style="font-weight: 600; margin-bottom: 0.7rem;"><?= e($qq['question_text']) ?></p>

                            <?php if ($qq['question_type'] === 'identification'): ?>
                                <input type="text"
                                       name="answers[<?= $qid ?>]"
                                       class="form-control"
                                       value="<?= e($prevSelected) ?>"
                                       placeholder="Type your short answer here">
                            <?php else: ?>
                                <?php foreach ($opts as $opt): ?>
                                    <label class="option-label">
                                        <input type="radio"
                                               name="answers[<?= $qid ?>]"
                                               value="<?= e($opt) ?>"
                                               <?= $prevSelected === $opt ? 'checked' : '' ?>>
                                        <span><?= e($opt) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if ($prevRes !== null): ?>
                                <div class="mt-1 text-small" style="border-top: 1px solid var(--border); padding-top: 0.6rem;">
                                    <?php if (!empty($prevRes['is_correct'])): ?>
                                        <strong style="color: var(--success-text);">Correct!</strong>
                                    <?php else: ?>
                                        <strong style="color: var(--danger-text);">Incorrect.</strong>
                                        Expected answer: <strong><?= e($qq['correct_answer']) ?></strong>.
                                    <?php endif; ?>
                                    <div class="text-muted mt-1"><?= e($qq['explanation']) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-orange">
                        <?= aiwise_icon($latestQuizAttempt ? 'rotate-ccw' : 'check-circle', 'icon-svg icon-sm') ?>
                        <span><?= $latestQuizAttempt ? 'Retry Practice Quiz' : 'Check Practice Answers' ?></span>
                    </button>
                </form>
            </section>
        <?php endif; ?>

        <div class="card mb-2" id="study-notes-card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('book', 'icon-svg icon-sm') ?>
                    <span>Personal Study Notes &amp; Bookmark</span>
                </h3>
                <?php if (!empty($lessonNote['is_bookmarked'])): ?>
                    <span class="badge badge-orange">Bookmarked</span>
                <?php endif; ?>
            </div>
            <form method="POST" action="<?= e(url('student/lessons/' . $lesson['id'] . '/note')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="option-label" style="margin-bottom: 0.6rem;">
                        <input type="checkbox" name="is_bookmarked" value="1" <?= !empty($lessonNote['is_bookmarked']) ? 'checked' : '' ?>>
                        <span>Bookmark this lesson in <strong>My Notes &amp; Bookmarks</strong> for quick exam review</span>
                    </label>
                    <label for="lesson_note_text" class="form-label">Personal Verification &amp; Study Notes</label>
                    <textarea id="lesson_note_text" name="note_text" class="form-control" rows="3" placeholder="Jot down key takeaways, terms to remember, or verification reminders..."><?= e((string) ($lessonNote['note_text'] ?? '')) ?></textarea>
                </div>
                <div class="flex-between">
                    <a href="<?= e(url('student/notes')) ?>" class="text-small">View all saved notes &rarr;</a>
                    <button type="submit" class="btn btn-secondary btn-sm">
                        <?= aiwise_icon('check-circle', 'icon-svg icon-xs') ?>
                        <span>Save Bookmark &amp; Note</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="card flex-between">
            <div>
                <?php if ($prevLesson): ?>
                    <a href="<?= e(url('student/lessons/' . $prevLesson['id'])) ?>" class="btn btn-secondary">
                        <?= aiwise_icon('arrow-left', 'icon-svg icon-sm') ?>
                        <span>Previous Lesson</span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="flex-row">
                <?php if (!$isCompleted): ?>
                    <form method="POST" action="<?= e(url('student/lessons/' . $lesson['id'] . '/complete')) ?>" style="margin: 0;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success">
                            <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                            <span>Mark Lesson as Complete &amp; Continue</span>
                        </button>
                    </form>
                <?php else: ?>
                    <?php if ($nextLesson && $nextLesson['is_accessible']): ?>
                        <a href="<?= e(url('student/lessons/' . $nextLesson['id'])) ?>" class="btn btn-primary">
                            <span>Next Lesson</span>
                            <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url('student/modules/' . $lesson['module_id'])) ?>" class="btn btn-primary">
                            <span>Proceed to Activity &amp; Assessment</span>
                            <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
