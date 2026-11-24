<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?>
                <span><?= $isAdmin ? 'Published Announcements' : 'Class & Campus Announcements' ?></span>
            </h2>
        </div>

        <?php if ($announcements === []): ?>
            <div class="empty-state">
                <?= aiwise_icon('megaphone', 'icon-svg') ?>
                <span>No announcements published yet.</span>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $ann): ?>
                <article style="padding: 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); margin-bottom: 0.9rem; background: var(--surface-muted);">
                    <div class="flex-between mb-1">
                        <h3 style="margin: 0;"><?= e($ann['title']) ?></h3>
                        <span class="badge <?= $ann['scope'] === 'campus' ? 'badge-blue' : 'badge-orange' ?>">
                            <?= $ann['scope'] === 'campus'
                                ? 'Campus (' . e(ucfirst($ann['target_audience'])) . ')'
                                : 'Section: ' . e($ann['target_sections'] ?? 'Assigned') ?>
                        </span>
                    </div>
                    <p style="white-space: pre-line; margin-bottom: 0.6rem;"><?= e($ann['message']) ?></p>
                    <div class="flex-between text-small text-muted">
                        <span>By <strong><?= e($ann['author_name']) ?></strong> &bull; <?= e($ann['published_at']) ?></span>
                        <?php if ($isAdmin || (int) $ann['author_id'] === (int) $currentUser['id']): ?>
                            <form method="POST" action="<?= e(url($basePath . '/' . $ann['id'] . '/delete')) ?>" data-confirm="Delete this announcement permanently?" style="margin: 0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('plus', 'icon-svg icon-sm') ?>
                <span>Publish Announcement</span>
            </h3>
        </div>

        <form method="POST" action="<?= e(url($basePath)) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="title" class="form-label">Announcement Title <span class="req-star">*</span></label>
                <input type="text" id="title" name="title" class="form-control" required maxlength="200" placeholder="e.g., Module 3 Practical Activity Reminder">
            </div>

            <?php if ($isAdmin): ?>
                <div class="form-group">
                    <label for="scope" class="form-label">Scope</label>
                    <select id="scope" name="scope" class="form-control">
                        <option value="campus">Campus-Wide Announcement</option>
                        <option value="section">Specific Section(s) Only</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="target_audience" class="form-label">Target Audience (For Campus-Wide)</label>
                    <select id="target_audience" name="target_audience" class="form-control">
                        <option value="all">All Students &amp; Teachers</option>
                        <option value="students">All Students Only</option>
                        <option value="teachers">All Teachers Only</option>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="scope" value="section">
                <input type="hidden" name="target_audience" value="students">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">
                    <?= $isAdmin ? 'Target Sections (Required if Scope = Specific Sections)' : 'Select Assigned Section(s)' ?>
                </label>
                <?php if ($sections === []): ?>
                    <p class="text-small text-muted">No sections available.</p>
                <?php else: ?>
                    <?php foreach ($sections as $sec): ?>
                        <label class="option-label">
                            <input type="checkbox" name="section_ids[]" value="<?= (int) $sec['id'] ?>">
                            <span><?= e($sec['grade_name'] . ' — ' . $sec['name'] . ' (' . $sec['school_year'] . ')') ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="message" class="form-label">Message <span class="req-star">*</span></label>
                <textarea id="message" name="message" class="form-control" rows="5" required placeholder="Write clear instructions or updates for your students..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?>
                <span>Publish Announcement</span>
            </button>
        </form>
    </div>
</div>
