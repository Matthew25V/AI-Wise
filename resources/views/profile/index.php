<div class="card" style="max-width: 720px;">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('user-round', 'icon-svg icon-sm') ?>
            <span>My Profile</span>
        </h2>
        <span class="badge badge-blue"><?= e(ucfirst($currentUser['role'] ?? 'User')) ?></span>
    </div>

    <div class="form-grid mb-2">
        <div>
            <div class="text-small text-muted">Full Name</div>
            <div style="font-weight: 700;"><?= e($currentUser['full_name'] ?? '') ?></div>
        </div>
        <div>
            <div class="text-small text-muted">Username</div>
            <div style="font-weight: 700;">@<?= e($currentUser['username'] ?? '') ?></div>
        </div>
        <div>
            <div class="text-small text-muted">Account Status</div>
            <div><?= status_badge_html((string) ($currentUser['status'] ?? 'active')) ?></div>
        </div>
        <div>
            <div class="text-small text-muted">Last Login</div>
            <div><?= e($currentUser['last_login_at'] ?? 'Current session') ?></div>
        </div>

        <?php if (($currentUser['role'] ?? '') === 'student'): ?>
            <div>
                <div class="text-small text-muted">Grade Level</div>
                <div style="font-weight: 700;"><?= e($currentUser['grade_level_name'] ?? 'Not assigned') ?></div>
            </div>
            <div>
                <div class="text-small text-muted">Assigned Section</div>
                <div style="font-weight: 700;"><?= e($currentUser['section_name'] ?? 'Not assigned') ?></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($assignedSections)): ?>
        <div class="mb-2">
            <div class="text-small text-muted mb-1">Assigned Sections</div>
            <div class="flex-row">
                <?php foreach ($assignedSections as $sec): ?>
                    <span class="badge badge-orange"><?= e($sec['grade_name'] . ' — ' . $sec['section_name'] . ' (' . $sec['school_year'] . ')') ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('profile')) ?>" style="border-top: 1px solid var(--border); padding-top: 1.1rem;">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email" class="form-label">Contact Email (Optional)</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= e($currentUser['email'] ?? '') ?>" placeholder="you@example.com">
        </div>
        <div class="flex-row">
            <button type="submit" class="btn btn-primary">
                <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                <span>Save Profile</span>
            </button>
            <a href="<?= e(url('change-password')) ?>" class="btn btn-secondary">
                <?= aiwise_icon('key-round', 'icon-svg icon-sm') ?>
                <span>Change Password</span>
            </a>
        </div>
    </form>
</div>
