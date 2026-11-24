<div class="mb-2">
    <a href="<?= e(url('admin/content')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Content Management</a>
</div>

<div class="card" style="max-width: 820px;">
    <div class="card-header">
        <h2 class="card-title">Edit Module <?= (int) $activity['module_number'] ?> Practical Activity</h2>
    </div>

    <form method="POST" action="<?= e(url('admin/content/activities/' . $activity['id'])) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title" class="form-label">Activity Title</label>
            <input type="text" id="title" name="title" class="form-control" value="<?= e($activity['title']) ?>" required>
        </div>

        <div class="form-group">
            <label for="instructions" class="form-label">Instructions</label>
            <textarea id="instructions" name="instructions" class="form-control" rows="7" required><?= e($activity['instructions']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="reflection_prompt" class="form-label">Reflection Prompt</label>
            <textarea id="reflection_prompt" name="reflection_prompt" class="form-control" rows="4" required><?= e($activity['reflection_prompt']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="rubric_notes" class="form-label">Teacher Rubric Notes</label>
            <textarea id="rubric_notes" name="rubric_notes" class="form-control" rows="3"><?= e($activity['rubric_notes'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Save Activity Instructions</button>
    </form>
</div>
