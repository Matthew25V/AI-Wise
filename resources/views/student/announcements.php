<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('megaphone', 'icon-svg icon-sm') ?>
            <span>Announcements</span>
        </h2>
        <span class="text-small text-muted">Campus-wide &amp; your assigned section</span>
    </div>

    <?php if ($announcements === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('megaphone', 'icon-svg') ?>
            <span>There are no announcements at this time.</span>
        </div>
    <?php else: ?>
        <?php foreach ($announcements as $ann): ?>
            <article style="padding: 1.05rem; border: 1px solid var(--border); border-radius: var(--radius-md); margin-bottom: 0.9rem; background: var(--surface-muted);">
                <div class="flex-between mb-1">
                    <h3 style="margin: 0;"><?= e($ann['title']) ?></h3>
                    <span class="badge <?= $ann['scope'] === 'campus' ? 'badge-blue' : 'badge-orange' ?>">
                        <?= $ann['scope'] === 'campus' ? 'Campus-Wide' : 'Section: ' . e($ann['target_sections'] ?? 'Assigned') ?>
                    </span>
                </div>
                <p style="white-space: pre-line; margin-bottom: 0.55rem;"><?= e($ann['message']) ?></p>
                <div class="text-small text-muted">
                    Posted by <strong><?= e($ann['author_name']) ?></strong> (<?= e(ucfirst($ann['author_role'])) ?>) &bull; <?= e($ann['published_at']) ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
