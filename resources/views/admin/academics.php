<div class="dashboard-grid mb-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?>
                <span>Sections Overview</span>
            </h2>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Section &amp; Details</th>
                    <th>Students</th>
                    <th>Assigned Teacher(s)</th>
                    <th>Update Section</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sections as $sec): ?>
                    <tr>
                        <td>
                            <span class="badge badge-blue"><?= e($sec['grade_name']) ?></span>
                            <strong><?= e($sec['name']) ?></strong> (<?= e($sec['school_year']) ?>)<br>
                            <span class="text-small text-muted"><?= e($sec['description'] ?? '—') ?></span><br>
                            <?= status_badge_html((int) $sec['is_active'] === 1 ? 'active' : 'inactive') ?>
                        </td>
                        <td><?= (int) $sec['student_count'] ?></td>
                        <td class="text-small"><?= e($sec['teacher_names'] ?: 'Unassigned') ?></td>
                        <td>
                            <form method="POST" action="<?= e(url('admin/sections/' . $sec['id'] . '/update')) ?>" class="flex-row" style="gap: 0.4rem;">
                                <?= csrf_field() ?>
                                <input type="text" name="name" class="form-control" style="max-width: 110px;" value="<?= e($sec['name']) ?>" required aria-label="Section name">
                                <input type="text" name="school_year" class="form-control" style="max-width: 105px;" value="<?= e($sec['school_year']) ?>" required aria-label="School year">
                                <input type="hidden" name="description" value="<?= e($sec['description'] ?? '') ?>">
                                <label class="text-small">
                                    <input type="checkbox" name="is_active" value="1" <?= (int) $sec['is_active'] === 1 ? 'checked' : '' ?>> Active
                                </label>
                                <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <?= aiwise_icon('plus', 'icon-svg icon-sm') ?>
                    <span>Create New Section</span>
                </h3>
            </div>
            <form method="POST" action="<?= e(url('admin/sections')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="grade_level_id" class="form-label">Grade Level <span class="req-star">*</span></label>
                    <select id="grade_level_id" name="grade_level_id" class="form-control" required>
                        <?php foreach ($grades as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"><?= e($g['name'] . ' (' . $g['strand'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="sec_name" class="form-label">Section Name <span class="req-star">*</span></label>
                    <input type="text" id="sec_name" name="name" class="form-control" required placeholder="e.g., ICT-11C">
                </div>
                <div class="form-group">
                    <label for="school_year" class="form-label">School Year <span class="req-star">*</span></label>
                    <input type="text" id="school_year" name="school_year" class="form-control" value="<?= e(get_setting('current_school_year', '2026-2027')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <input type="text" id="description" name="description" class="form-control" placeholder="Section details">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Create Section</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Add Grade Level</h3>
            </div>
            <form method="POST" action="<?= e(url('admin/grades')) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="gl_name" class="form-label">Grade Name <span class="req-star">*</span></label>
                        <input type="text" id="gl_name" name="name" class="form-control" required placeholder="e.g., Grade 11">
                    </div>
                    <div class="form-group">
                        <label for="gl_strand" class="form-label">Strand <span class="req-star">*</span></label>
                        <input type="text" id="gl_strand" name="strand" class="form-control" value="TVL-ICT" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Add Grade Level</button>
            </form>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('users', 'icon-svg icon-sm') ?>
                <span>Assign or Transfer Student Section</span>
            </h3>
        </div>
        <form method="POST" action="<?= e(url('admin/enrollments')) ?>" class="form-grid mb-2">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="student_id" class="form-label">Student <span class="req-star">*</span></label>
                <select id="student_id" name="student_id" class="form-control" required>
                    <option value="">-- Select Active Student --</option>
                    <?php foreach ($students as $stu): ?>
                        <option value="<?= (int) $stu['id'] ?>">
                            <?= e($stu['full_name'] . ' (@' . $stu['username'] . ') — ' . ($stu['current_section'] ? ($stu['current_grade'] . ' ' . $stu['current_section']) : 'Unassigned')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="enroll_section_id" class="form-label">Target Section <span class="req-star">*</span></label>
                <select id="enroll_section_id" name="section_id" class="form-control" required>
                    <option value="">-- Select Target Section --</option>
                    <?php foreach ($sections as $sec): ?>
                        <?php if ((int) $sec['is_active'] === 1): ?>
                            <option value="<?= (int) $sec['id'] ?>"><?= e($sec['grade_name'] . ' — ' . $sec['name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full-span" style="margin: 0;">
                <button type="submit" class="btn btn-primary">Assign / Transfer Student</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Student</th>
                    <th>Current Grade &amp; Section</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $stu): ?>
                    <tr>
                        <td><strong><?= e($stu['full_name']) ?></strong> (@<?= e($stu['username']) ?>)</td>
                        <td><?= e($stu['current_section'] ? ($stu['current_grade'] . ' — ' . $stu['current_section']) : 'Unassigned') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Assign Teacher to Section</h3>
        </div>
        <form method="POST" action="<?= e(url('admin/teacher-assignments')) ?>" class="form-grid mb-2">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="teacher_id" class="form-label">Teacher <span class="req-star">*</span></label>
                <select id="teacher_id" name="teacher_id" class="form-control" required>
                    <option value="">-- Select Teacher --</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"><?= e($t['full_name'] . ' (@' . $t['username'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="assign_section_id" class="form-label">Section <span class="req-star">*</span></label>
                <select id="assign_section_id" name="section_id" class="form-control" required>
                    <option value="">-- Select Section --</option>
                    <?php foreach ($sections as $sec): ?>
                        <?php if ((int) $sec['is_active'] === 1): ?>
                            <option value="<?= (int) $sec['id'] ?>"><?= e($sec['grade_name'] . ' — ' . $sec['name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full-span" style="margin: 0;">
                <button type="submit" class="btn btn-orange">Assign Teacher</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Assigned Section</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($teacherAssignments as $ta): ?>
                    <tr>
                        <td><strong><?= e($ta['teacher_name']) ?></strong></td>
                        <td><?= e($ta['grade_name'] . ' — ' . $ta['section_name']) ?></td>
                        <td>
                            <form method="POST" action="<?= e(url('admin/teacher-assignments/remove')) ?>" style="margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="assignment_id" value="<?= (int) $ta['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
