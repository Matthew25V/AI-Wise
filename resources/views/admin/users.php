<?php if (!empty($issuedCredential)): ?>
    <div class="alert alert-success" style="border-width: 2px;">
        <div class="alert-body">
            <?= aiwise_icon('key-round', 'icon-svg icon-sm') ?>
            <div>
                <strong><?= e($issuedCredential['label']) ?></strong><br>
                Username: <code><?= e($issuedCredential['username']) ?></code> &bull;
                Temporary Password: <code id="issuedTempPw"><?= e($issuedCredential['temp_password']) ?></code>
                <button type="button" class="btn btn-secondary btn-sm" data-copy-target="issuedTempPw" style="margin-left: 0.4rem;">
                    <?= aiwise_icon('copy', 'icon-svg icon-xs') ?>
                    <span>Copy Password</span>
                </button>
                <div class="text-small mt-1">Provide these credentials securely to the user. They will be forced to set a new password upon first login.</div>
            </div>
        </div>
        <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
    </div>
<?php endif; ?>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= aiwise_icon('users', 'icon-svg icon-sm') ?>
                <span>User Accounts (<?= count($users) ?>)</span>
            </h2>
            <a href="<?= e(url('admin/users/credentials-print')) ?>" class="btn btn-secondary btn-sm">
                <?= aiwise_icon('key-round', 'icon-svg icon-xs') ?>
                <span>Printable Credential Slips</span>
            </a>
        </div>

        <form method="GET" action="<?= e(url('admin/users')) ?>" class="flex-row mb-2">
            <input type="text" name="q" class="form-control" style="max-width: 220px;" value="<?= e($search) ?>" placeholder="Search name or username">
            <select name="role" class="form-control" style="max-width: 150px;" aria-label="Filter by role">
                <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>All Roles</option>
                <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <select name="status" class="form-control" style="max-width: 140px;" aria-label="Filter by status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="btn btn-secondary">
                <?= aiwise_icon('search', 'icon-svg icon-xs') ?>
                <span>Search</span>
            </button>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Section / Assignment</th>
                    <th>Status</th>
                    <th>Temp PW</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <strong><?= e($u['full_name']) ?></strong><br>
                            <span class="text-small text-muted">@<?= e($u['username']) ?></span>
                        </td>
                        <td><span class="badge badge-blue"><?= e(ucfirst($u['role'])) ?></span></td>
                        <td class="text-small">
                            <?php if ($u['role'] === 'student'): ?>
                                <?= e($u['section_name'] ? ($u['grade_name'] . ' ' . $u['section_name']) : 'Unassigned') ?>
                            <?php elseif ($u['role'] === 'teacher'): ?>
                                <?= e($u['teacher_sections'] ?: 'No sections') ?>
                            <?php else: ?>
                                Platform-wide
                            <?php endif; ?>
                        </td>
                        <td><?= status_badge_html((string) $u['status']) ?></td>
                        <td class="text-small">
                            <?= (int) $u['must_change_password'] === 1 ? status_badge_html('pending', 'Pending Change') : 'Updated' ?>
                        </td>
                        <td>
                            <div class="flex-row">
                                <a href="<?= e(url('admin/users/' . $u['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm">Edit</a>

                                <form method="POST" action="<?= e(url('admin/users/' . $u['id'] . '/reset-password')) ?>" data-confirm="Generate a new temporary password for <?= e($u['full_name']) ?>?" style="margin: 0;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-orange btn-sm">Reset PW</button>
                                </form>

                                <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                                    <form method="POST" action="<?= e(url('admin/users/' . $u['id'] . '/toggle')) ?>" data-confirm="Change account active status for <?= e($u['full_name']) ?>?" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-success' ?> btn-sm">
                                            <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('plus', 'icon-svg icon-sm') ?>
                <span>Create User Account</span>
            </h3>
        </div>
        <form method="POST" action="<?= e(url('admin/users')) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="full_name" class="form-label">Full Name <span class="req-star">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e(old('full_name')) ?>" required placeholder="e.g., Maria Clara Santos">
            </div>

            <div class="form-group">
                <label for="username" class="form-label">Username <span class="req-star">*</span></label>
                <input type="text" id="username" name="username" class="form-control" value="<?= e(old('username')) ?>" required pattern="[A-Za-z0-9._-]{4,50}" placeholder="e.g., m.santos">
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email (Optional)</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e(old('email')) ?>" placeholder="user@cmdi.edu.ph">
            </div>

            <div class="form-group">
                <label for="role" class="form-label">Role <span class="req-star">*</span></label>
                <select id="role" name="role" class="form-control" required>
                    <option value="student" <?= old('role', 'student') === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="teacher" <?= old('role') === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="admin" <?= old('role') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>

            <div class="form-group">
                <label for="section_id" class="form-label">Student Section (If Role = Student)</label>
                <select id="section_id" name="section_id" class="form-control">
                    <option value="">-- Select Section --</option>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= (int) $sec['id'] ?>" <?= (int) old('section_id') === (int) $sec['id'] ? 'selected' : '' ?>>
                            <?= e($sec['grade_name'] . ' — ' . $sec['name'] . ' (' . $sec['school_year'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Teacher Assigned Sections (If Role = Teacher)</label>
                <?php foreach ($sections as $sec): ?>
                    <label class="option-label">
                        <input type="checkbox" name="teacher_section_ids[]" value="<?= (int) $sec['id'] ?>">
                        <span><?= e($sec['grade_name'] . ' — ' . $sec['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Initial Temporary Password (Optional)</label>
                <input type="text" id="password" name="password" class="form-control" placeholder="Leave blank to auto-generate securely">
                <span class="form-help">If blank, AIWise generates a random 12-character temporary password.</span>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <?= aiwise_icon('plus', 'icon-svg icon-sm') ?>
                <span>Create Account</span>
            </button>
        </form>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('upload', 'icon-svg icon-sm') ?>
            <span>Bulk CSV Student Import + Printable Slips</span>
        </h3>
        <span class="badge badge-blue">Format: full_name,username,section_name</span>
    </div>
    <p class="text-small text-muted mb-2">
        Upload a <code>.csv</code> file or paste CSV lines below to batch-create Grade 11/12 student accounts with auto-generated temporary passwords ready for classroom printing.
    </p>
    <form method="POST" action="<?= e(url('admin/users/bulk-import')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="dashboard-grid">
            <div>
                <div class="form-group">
                    <label for="csv_file" class="form-label">Upload CSV File (Optional)</label>
                    <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv,.txt">
                </div>
                <div class="form-group">
                    <label for="default_section_id" class="form-label">Fallback Section (If omitted in CSV)</label>
                    <select id="default_section_id" name="default_section_id" class="form-control">
                        <option value="">-- Unassigned if not in CSV --</option>
                        <?php foreach ($sections as $sec): ?>
                            <option value="<?= (int) $sec['id'] ?>">
                                <?= e($sec['grade_name'] . ' — ' . $sec['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="csv_text" class="form-label">Or Paste CSV Lines</label>
                <textarea id="csv_text" name="csv_text" class="form-control" rows="5" placeholder="full_name,username,section_name&#10;Juan Dela Cruz,j.delacruz,ICT-11A&#10;Ana Reyes,a.reyes,ICT-12A"></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-orange">
            <?= aiwise_icon('upload', 'icon-svg icon-sm') ?>
            <span>Import Students &amp; Generate Credential Slips</span>
        </button>
    </form>
</div>
