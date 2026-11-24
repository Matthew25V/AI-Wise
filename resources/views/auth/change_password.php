<div class="card" style="max-width: 580px; margin: 0 auto;">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('key-round', 'icon-svg icon-sm') ?>
            <span><?= !empty($mustChange) ? 'Set Your Personal Password' : 'Change Password' ?></span>
        </h2>
        <?php if (!empty($mustChange)): ?>
            <?= status_badge_html('pending', 'Action Required') ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($mustChange)): ?>
        <div class="alert alert-warning">
            <div class="alert-body">
                <?= aiwise_icon('alert-triangle', 'icon-svg icon-sm') ?>
                <div>You logged in using a temporary password. You must choose a new personal password before accessing your AIWise dashboard.</div>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('change-password')) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="current_password" class="form-label">Current / Temporary Password <span class="req-star">*</span></label>
            <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
        </div>

        <div class="form-group">
            <label for="new_password" class="form-label">New Password <span class="req-star">*</span></label>
            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
            <span class="form-help">Minimum 8 characters, including at least one letter and one number.</span>
        </div>

        <div class="form-group">
            <label for="confirm_password" class="form-label">Confirm New Password <span class="req-star">*</span></label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8" autocomplete="new-password">
        </div>

        <div class="flex-row">
            <button type="submit" class="btn btn-primary">
                <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                <span>Update Password</span>
            </button>
            <?php if (empty($mustChange)): ?>
                <a href="<?= e(url(role_home_path($currentUser['role']))) ?>" class="btn btn-secondary">Back to Dashboard</a>
            <?php endif; ?>
        </div>
    </form>
</div>
