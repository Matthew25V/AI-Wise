<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= aiwise_icon('settings', 'icon-svg icon-sm') ?>
                <span>Platform Settings</span>
            </h2>
        </div>

        <form method="POST" action="<?= e(url('admin/settings')) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="platform_name" class="form-label">Platform Name <span class="req-star">*</span></label>
                <input type="text" id="platform_name" name="platform_name" class="form-control" value="<?= e($settings['platform_name']['setting_value'] ?? 'AIWise') ?>" required>
            </div>

            <div class="form-group">
                <label for="platform_tagline" class="form-label">Tagline <span class="req-star">*</span></label>
                <input type="text" id="platform_tagline" name="platform_tagline" class="form-control" value="<?= e($settings['platform_tagline']['setting_value'] ?? 'Learn. Verify. Think.') ?>" required>
            </div>

            <div class="form-group">
                <label for="institution_name" class="form-label">Institution Name <span class="req-star">*</span></label>
                <input type="text" id="institution_name" name="institution_name" class="form-control" value="<?= e($settings['institution_name']['setting_value'] ?? 'CARD MRI Development Institute (CMDI), Bay 2 Campus') ?>" required>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="current_school_year" class="form-label">Default School Year <span class="req-star">*</span></label>
                    <input type="text" id="current_school_year" name="current_school_year" class="form-control" value="<?= e($settings['current_school_year']['setting_value'] ?? '2026-2027') ?>" required>
                </div>
                <div class="form-group">
                    <label for="passing_score_percent" class="form-label">Default Passing Score (%) <span class="req-star">*</span></label>
                    <input type="number" id="passing_score_percent" name="passing_score_percent" class="form-control" value="<?= e($settings['passing_score_percent']['setting_value'] ?? '70') ?>" min="50" max="100" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <?= aiwise_icon('check-circle', 'icon-svg icon-sm') ?>
                <span>Save Settings</span>
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('cpu', 'icon-svg icon-sm') ?>
                <span>AI Provider Integration Boundary</span>
            </h3>
            <?= status_badge_html($aiConfigured ? 'active' : 'available', $aiConfigured ? 'Configured' : 'Offline Mode') ?>
        </div>
        <p class="text-small text-muted">
            <strong>Current Mode:</strong> <?= e($aiProviderName) ?>
        </p>
        <p class="text-small text-muted">
            AIWise uses a provider-independent backend boundary (<code>App\Services\AI\AIProviderInterface</code> &amp; <code>AIProviderFactory</code>). All 5 modules, 15 lessons, practice checks, practical activities, and final assessments run locally without requiring any external AI vendor or API key.
        </p>
        <p class="text-small text-muted" style="margin: 0;">
            To connect a live provider in a future phase, implement <code>AIProviderInterface</code> inside <code>app/Services/AI/</code> and configure <code>AI_PROVIDER</code>, <code>AI_API_KEY</code>, and <code>AI_MODEL</code> in <code>.env</code>.
        </p>
    </div>
</div>
