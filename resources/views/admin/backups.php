<div class="dashboard-grid mb-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= aiwise_icon('database', 'icon-svg icon-sm') ?>
                <span>Create Manual SQL Backup</span>
            </h2>
            <span class="badge badge-blue">Private Storage</span>
        </div>
        <p class="text-small text-muted">
            Backups are stored securely outside the public web directory at:
            <code><?= e($backupsRoot) ?></code>
        </p>

        <form method="POST" action="<?= e(url('admin/backups/create')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="notes" class="form-label">Backup Notes (Optional)</label>
                <input type="text" id="notes" name="notes" class="form-control" placeholder="e.g., Before end-of-quarter grading">
            </div>
            <button type="submit" class="btn btn-primary">
                <?= aiwise_icon('database', 'icon-svg icon-sm') ?>
                <span>Create Database Backup Now</span>
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Optional Scheduled Backups (Windows Task Scheduler)</h3>
            <?= status_badge_html('pending', 'Manual Configuration Required') ?>
        </div>
        <p class="text-small text-muted">
            Automatic backups are <strong>not active</strong> until you schedule them in Windows Task Scheduler. To enable automated backups on Windows 11 + XAMPP, run this command as a scheduled task:
        </p>
        <div class="edu-callout" style="font-size: 0.82rem; word-break: break-all;">
            <code>C:\xampp\php\php.exe "<?= e($projectRoot . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'auto_backup.php') ?>"</code>
        </div>
        <p class="text-small text-muted" style="margin: 0;">
            Configure the trigger schedule (daily or weekly) inside Windows Task Scheduler and verify a <code>scheduled</code> entry appears in the history table below.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <?= aiwise_icon('clock', 'icon-svg icon-sm') ?>
            <span>Backup History &amp; Database Recovery</span>
        </h3>
    </div>

    <div class="alert alert-warning">
        <div class="alert-body">
            <?= aiwise_icon('alert-triangle', 'icon-svg icon-sm') ?>
            <div>
                <strong>Recovery Warning:</strong> Restoring a backup overwrites current tables and records in the active <code>aiwise_db</code> database. AIWise automatically creates a safety <code>pre_restore</code> backup before overwriting.
            </div>
        </div>
    </div>

    <?php if ($backups === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('database', 'icon-svg') ?>
            <span>No backups have been created yet.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Backup File</th>
                    <th>Type</th>
                    <th>Size &amp; Checksum</th>
                    <th>Created</th>
                    <th>Restored</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($backups as $b): ?>
                    <tr>
                        <td>
                            <strong><?= e($b['filename']) ?></strong><br>
                            <span class="text-small text-muted"><?= e($b['notes'] ?? '—') ?></span>
                        </td>
                        <td><span class="badge badge-blue"><?= e(ucfirst(str_replace('_', ' ', $b['backup_type']))) ?></span></td>
                        <td class="text-small">
                            <?= e(number_format($b['file_size'] / 1024, 1)) ?> KB<br>
                            <code title="<?= e($b['checksum_sha256']) ?>"><?= e(substr($b['checksum_sha256'], 0, 12)) ?>...</code>
                        </td>
                        <td class="text-small">
                            <?= e($b['created_at']) ?><br>
                            <span class="text-muted"><?= e($b['created_by_name'] ?? 'System CLI') ?></span>
                        </td>
                        <td class="text-small">
                            <?= $b['restored_at'] ? e($b['restored_at'] . ' by ' . ($b['restored_by_name'] ?? 'Admin')) : 'Never' ?>
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                                <a href="<?= e(url('admin/backups/' . $b['id'] . '/download')) ?>" class="btn btn-secondary btn-sm">
                                    <?= aiwise_icon('download', 'icon-svg icon-xs') ?>
                                    <span>Download SQL</span>
                                </a>
                                <form method="POST" action="<?= e(url('admin/backups/' . $b['id'] . '/restore')) ?>" data-confirm="This will overwrite the active database with <?= e($b['filename']) ?> after creating a safety backup. Continue?" data-confirm-title="Confirm Database Restore" style="display: flex; gap: 0.35rem; margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="text" name="confirm_phrase" class="form-control" style="max-width: 110px; min-height: 34px; padding: 0.3rem 0.5rem; font-size: 0.8rem;" placeholder="Type RESTORE" required aria-label="Type RESTORE to confirm">
                                    <button type="submit" class="btn btn-danger btn-sm">Restore</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
