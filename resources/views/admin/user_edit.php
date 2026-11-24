<div class="mb-2">
    <a href="<?= e(url('admin/users')) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to User Management</span>
    </a>
</div>

<div class="card" style="max-width: 680px;">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('user-round', 'icon-svg icon-sm') ?>
            <span>Edit Account: @<?= e($targetUser['username']) ?></span>
        </h2>
        <span class="badge badge-blue"><?= e(ucfirst($targetUser['role'])) ?></span>
    </div>

    <form method="POST" action="<?= e(url('admin/users/' . $targetUser['id'] . '/update')) ?>">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="full_name" class="form-label">Full Name <span class="req-star">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($targetUser['full_name']) ?>" required>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email (Optional)</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($targetUser['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="role" class="form-label">Assigned Role</label>
                <select id="role" name="role" class="form-control">
                    <option value="student" <?= $targetUser['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="teacher" <?= $targetUser['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="admin" <?= $targetUser['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>

            <div class="form-group">
                <label for="status" class="form-label">Account Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="active" <?= $targetUser['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $targetUser['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="form-group full-span">
                <label for="section_id" class="form-label">Enrolled Section (For Students)</label>
                <select id="section_id" name="section_id" class="form-control">
                    <option value="">-- No Section --</option>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= (int) $sec['id'] ?>" <?= (int) ($targetUser['active_section_id'] ?? 0) === (int) $sec['id'] ? 'selected' : '' ?>>
                            <?= e($sec['grade_name'] . ' — ' . $sec['name'] . ' (' . $sec['school_year'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full-span">
                <label class="form-label">Teacher Assigned Sections (For Teachers)</label>
                <?php foreach ($sections as $sec): ?>
                    <label class="option-label">
                        <input type="checkbox" name="teacher_section_ids[]" value="<?= (int) $sec['id'] ?>" <?= in_array((int) $sec['id'], $teacherSectionIds, true) ? 'checked' : '' ?>>
                        <span><?= e($sec['grade_name'] . ' — ' . $sec['name'] . ' (' . $sec['school_year'] . ')') ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
            <span>Save Account Changes</span>
        </button>
    </form>
</div>
