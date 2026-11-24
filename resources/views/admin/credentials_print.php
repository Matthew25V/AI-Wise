<div class="flex-between mb-2 no-print">
    <div>
        <h2 style="margin-bottom: 0.2rem;">Printable Temporary Account Credential Slips</h2>
        <p class="text-small text-muted" style="margin: 0;">
            Distribute securely in class. Temporary passwords shown below apply only to newly imported/issued accounts in this session.
        </p>
    </div>
    <div class="flex-row">
        <a href="<?= e(url('admin/users')) ?>" class="btn btn-secondary btn-sm">
            <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
            <span>Back to User Management</span>
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
            <?= aiwise_icon('download', 'icon-svg icon-xs') ?>
            <span>Print Credential Slips</span>
        </button>
    </div>
</div>

<?php if ($credentials === []): ?>
    <div class="card">
        <div class="empty-state">
            <?= aiwise_icon('key-round', 'icon-svg') ?>
            <div>
                <strong>No newly issued batch credentials in your current session.</strong><br>
                Use <em>Bulk CSV Student Import</em> on the User Management page to generate printable student slips.
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="credential-slips-grid">
        <?php foreach ($credentials as $cred): ?>
            <div class="credential-slip">
                <div class="flex-between mb-1">
                    <strong>AIWise &bull; CMDI Bay 2 Campus</strong>
                    <span class="badge badge-blue"><?= e(ucfirst($cred['role'] ?? 'student')) ?></span>
                </div>
                <div style="font-size: 0.92rem; line-height: 1.55;">
                    <div><strong>Name:</strong> <?= e($cred['full_name']) ?></div>
                    <div><strong>Section:</strong> <?= e($cred['section'] ?? 'TVL-ICT') ?></div>
                    <div><strong>Username:</strong> <code><?= e($cred['username']) ?></code></div>
                    <div><strong>Temporary Password:</strong> <code><?= e($cred['temp_password']) ?></code></div>
                </div>
                <div class="text-small text-muted mt-1" style="border-top: 1px dashed var(--border); padding-top: 0.4rem;">
                    Sign in and immediately change your temporary password on first login.
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
