<div class="mb-2">
    <a href="<?= e(url('admin/content')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Content Management</a>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Edit Module <?= (int) $lesson['module_number'] ?> &bull; Lesson <?= (int) $lesson['lesson_number'] ?></h2>
    </div>

    <form method="POST" action="<?= e(url('admin/content/lessons/' . $lesson['id'])) ?>">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="title" class="form-label">Lesson Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?= e($lesson['title']) ?>" required>
            </div>
            <div class="form-group">
                <label for="estimated_minutes" class="form-label">Estimated Minutes</label>
                <input type="number" id="estimated_minutes" name="estimated_minutes" class="form-control" value="<?= (int) $lesson['estimated_minutes'] ?>" min="5" max="120" required>
            </div>
        </div>

        <?php
        $fields = [
            ['introduction', '1. Lesson Introduction', 4],
            ['learning_objectives', '2. Learning Objectives', 4],
            ['main_discussion', '3. Main Educational Discussion', 9],
            ['key_concepts', '4. Key Concepts and Definitions', 5],
            ['examples', '5. Examples', 4],
            ['academic_applications', '6. Academic Applications', 4],
            ['practical_demonstration', '7. Practical Demonstration', 5],
            ['important_takeaways', '8. Important Takeaways', 4],
        ];
        foreach ($fields as [$key, $label, $rows]):
        ?>
            <div class="form-group">
                <label for="<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
                <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" class="form-control" rows="<?= (int) $rows ?>" required><?= e($lesson[$key]) ?></textarea>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary">Save Lesson Changes</button>
    </form>
</div>
