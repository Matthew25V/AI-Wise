<section class="auth-page">
    <div class="card" style="max-width: 560px; width: 100%; text-align: center; padding: 2.2rem;">
        <span class="badge badge-danger mb-1">HTTP <?= (int) ($statusCode ?? 500) ?></span>
        <h1 style="font-size: 1.6rem; margin-bottom: 0.65rem;"><?= e($errorTitle ?? 'Error') ?></h1>
        <p class="text-muted mb-2"><?= e($errorMessage ?? 'An unexpected error occurred.') ?></p>
        <div class="flex-row" style="justify-content: center;">
            <?php if (!empty($currentUser)): ?>
                <a href="<?= e(url(role_home_path($currentUser['role']))) ?>" class="btn btn-primary">Back to Dashboard</a>
            <?php else: ?>
                <a href="<?= e(url('')) ?>" class="btn btn-primary">Return to Homepage</a>
            <?php endif; ?>
        </div>
    </div>
</section>
