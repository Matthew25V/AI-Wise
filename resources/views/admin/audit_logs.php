<div class="flex-between mb-2">
    <div>
        <h2 style="margin-bottom: 0.2rem;">Platform Audit Log</h2>
        <p class="text-small text-muted" style="margin: 0;">
            Tracks account creation, password resets, activity verification decisions, bulk CSV imports, database backups/restores, and demo operations.
        </p>
    </div>
    <a href="<?= e(url('admin/dashboard')) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to Dashboard</span>
    </a>
</div>

<div class="card">
    <form method="GET" action="<?= e(url('admin/audit-logs')) ?>" class="flex-row mb-2">
        <input type="text" name="q" class="form-control" style="max-width: 260px;" value="<?= e($search) ?>" placeholder="Search target or actor name">
        <select name="action" class="form-control" style="max-width: 220px;" aria-label="Filter by action type">
            <option value="all" <?= $actionFilter === 'all' ? 'selected' : '' ?>>All Action Types</option>
            <?php foreach ($actionTypes as $type): ?>
                <option value="<?= e($type) ?>" <?= $actionFilter === $type ? 'selected' : '' ?>><?= e($type) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">
            <?= aiwise_icon('search', 'icon-svg icon-xs') ?>
            <span>Filter Logs</span>
        </button>
    </form>

    <?php if ($logs === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('shield-check', 'icon-svg') ?>
            <span>No audit trail entries match your filter yet.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Target Summary</th>
                    <th>IP</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="text-small text-muted"><?= e($log['created_at']) ?></td>
                        <td class="text-small">
                            <?php if (!empty($log['actor_name'])): ?>
                                <strong><?= e($log['actor_name']) ?></strong>
                                <span class="text-muted">(@<?= e($log['actor_username']) ?>)</span>
                            <?php else: ?>
                                <span class="text-muted">System</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-blue"><?= e($log['action_type']) ?></span></td>
                        <td><?= e($log['target_summary']) ?></td>
                        <td class="text-small text-muted"><?= e($log['ip_address'] ?? 'CLI/Local') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
