<section class="auth-page">
    <div class="auth-card" style="max-width: 510px;">
        <div style="text-align: center;" class="mb-2">
            <img src="<?= e(asset('images/aiwise-logo.svg')) ?>" alt="AIWise Logo" style="width: 52px; height: 52px; margin-bottom: 0.5rem;">
            <div class="mb-1">
                <span class="badge badge-orange">
                    <?= aiwise_icon('shield-check', 'icon-svg icon-xs') ?>
                    <span>First-Time Installation</span>
                </span>
            </div>
            <h1 style="font-size: 1.5rem;">Initial Administrator Setup</h1>
            <p class="text-muted text-small" style="margin: 0;">
                No administrator exists yet. Create the first administrator account securely. This page will lock permanently once created.
            </p>
        </div>

        <form method="POST" action="<?= e(url('setup')) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="full_name" class="form-label">Administrator Full Name <span class="req-star">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e(old('full_name')) ?>" required placeholder="e.g., Juan Dela Cruz">
            </div>

            <div class="form-group">
                <label for="username" class="form-label">Username <span class="req-star">*</span></label>
                <input type="text" id="username" name="username" class="form-control" value="<?= e(old('username')) ?>" required pattern="[A-Za-z0-9._-]{4,50}" placeholder="4-50 characters (letters, numbers, ., _, -)">
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email (Optional)</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e(old('email')) ?>" placeholder="admin@cmdi.edu.ph">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password <span class="req-star">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required minlength="8" placeholder="At least 8 characters with letters and numbers">
            </div>

            <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm Password <span class="req-star">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8" placeholder="Re-enter password">
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                <span>Create Administrator Account</span>
            </button>
        </form>
    </div>
</section>
