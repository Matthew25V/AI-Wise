<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?>
            <span>My Assigned Sections</span>
        </h2>
        <a href="<?= e(url('teacher/reports')) ?>" class="btn btn-secondary btn-sm">
            <?= aiwise_icon('file-bar-chart', 'icon-svg icon-xs') ?>
            <span>Generate Class PDF Reports</span>
        </a>
    </div>

    <?php if ($sections === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('graduation-cap', 'icon-svg') ?>
            <span>You have no assigned sections yet. Please ask an administrator to assign your sections.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Grade Level</th>
                    <th>Section Name</th>
                    <th>School Year</th>
                    <th>Description</th>
                    <th>Enrolled Students</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sections as $sec): ?>
                    <tr>
                        <td><?= e($sec['grade_name']) ?></td>
                        <td><strong><?= e($sec['section_name']) ?></strong></td>
                        <td><?= e($sec['school_year']) ?></td>
                        <td class="text-small text-muted"><?= e($sec['description'] ?? '—') ?></td>
                        <td><?= (int) $sec['student_count'] ?></td>
                        <td>
                            <div class="flex-row">
                                <a href="<?= e(url('teacher/sections/' . $sec['id'])) ?>" class="btn btn-primary btn-sm">View Students</a>
                                <a href="<?= e(url('teacher/reports/generate?type=section_progress&section_id=' . $sec['id'])) ?>" class="btn btn-secondary btn-sm">
                                    <?= aiwise_icon('download', 'icon-svg icon-xs') ?>
                                    <span>PDF</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
