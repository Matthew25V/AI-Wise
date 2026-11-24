<div class="mb-2">
    <a href="<?= e(url('admin/content')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Content Management</a>
</div>

<div class="card mb-2" style="max-width: 780px;">
    <div class="card-header">
        <h2 class="card-title">Edit Module <?= (int) $module['module_number'] ?> &amp; Add Learning Resource</h2>
    </div>

    <form method="POST" action="<?= e(url('admin/content/modules/' . $module['id'])) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title" class="form-label">Module Title</label>
            <input type="text" id="title" name="title" class="form-control" value="<?= e($module['title']) ?>" required>
        </div>
        <div class="form-group">
            <label for="subtitle" class="form-label">Subtitle</label>
            <input type="text" id="subtitle" name="subtitle" class="form-control" value="<?= e($module['subtitle']) ?>" required>
        </div>
        <div class="form-group">
            <label for="description" class="form-label">Public &amp; Dashboard Description</label>
            <textarea id="description" name="description" class="form-control" rows="4" required><?= e($module['description']) ?></textarea>
        </div>

        <h3 style="font-size: 1.05rem; margin-top: 1.2rem;">Optional: Add New Learning Resource</h3>
        <div class="form-grid">
            <div class="form-group">
                <label for="new_resource_title" class="form-label">Resource Title</label>
                <input type="text" id="new_resource_title" name="new_resource_title" class="form-control" placeholder="Leave blank if not adding">
            </div>
            <div class="form-group">
                <label for="new_resource_type" class="form-label">Resource Type</label>
                <input type="text" id="new_resource_type" name="new_resource_type" class="form-control" value="Study Guide">
            </div>
            <div class="form-group full-span">
                <label for="new_resource_content" class="form-label">Resource Content</label>
                <textarea id="new_resource_content" name="new_resource_content" class="form-control" rows="3"></textarea>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Module Updates</button>
    </form>
</div>

<?php if ($resources !== []): ?>
    <div class="card" style="max-width: 780px;">
        <div class="card-header">
            <h3 class="card-title">Existing Module Resources</h3>
        </div>
        <?php foreach ($resources as $res): ?>
            <div style="margin-bottom: 0.9rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.65rem;">
                <span class="badge badge-orange"><?= e($res['resource_type']) ?></span>
                <strong><?= e($res['title']) ?></strong>
                <div class="text-small text-muted mt-1"><?= format_educational_text($res['content']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
