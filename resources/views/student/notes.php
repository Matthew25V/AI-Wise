<div class="flex-between mb-2">
    <div>
        <h2 style="margin-bottom: 0.2rem;">My Study Notes &amp; Bookmarks</h2>
        <p class="text-small text-muted" style="margin: 0;">
            Quickly revisit lessons you bookmarked and personal verification reminders saved during study sessions.
        </p>
    </div>
    <a href="<?= e(url('student/modules')) ?>" class="btn btn-primary btn-sm">
        <?= aiwise_icon('library', 'icon-svg icon-xs') ?>
        <span>Browse All Modules</span>
    </a>
</div>

<?php if ($entries === []): ?>
    <div class="card">
        <div class="empty-state">
            <?= aiwise_icon('book', 'icon-svg') ?>
            <div>
                <strong>No study notes or bookmarks saved yet.</strong><br>
                Open any unlocked lesson and use the <em>Study Notes &amp; Bookmark</em> panel at the bottom of the page.
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="modules-grid">
        <?php foreach ($entries as $item): ?>
            <article class="card">
                <div class="flex-between mb-1">
                    <span class="badge badge-blue">Module <?= (int) $item['module_number'] ?> &bull; Lesson <?= (int) $item['lesson_number'] ?></span>
                    <?php if ((int) $item['is_bookmarked'] === 1): ?>
                        <span class="badge badge-orange">Bookmarked</span>
                    <?php endif; ?>
                </div>
                <h3 style="font-size: 1.05rem; margin-bottom: 0.35rem;"><?= e($item['lesson_title']) ?></h3>
                <div class="text-small text-muted mb-1"><?= e($item['module_title']) ?></div>

                <?php if (!empty($item['note_text'])): ?>
                    <div class="edu-callout" style="margin: 0.6rem 0; white-space: pre-line;"><?= e($item['note_text']) ?></div>
                <?php else: ?>
                    <p class="text-small text-muted" style="font-style: italic;">Bookmarked lesson (no written note added yet).</p>
                <?php endif; ?>

                <div class="flex-between mt-1">
                    <span class="text-small text-muted">Updated <?= e($item['updated_at']) ?></span>
                    <a href="<?= e(url('student/lessons/' . $item['lesson_id'])) ?>" class="btn btn-secondary btn-sm">
                        <span>Open Lesson</span>
                        <?= aiwise_icon('arrow-right', 'icon-svg icon-xs') ?>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
