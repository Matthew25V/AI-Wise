<div class="card mb-2">
    <form method="GET" action="<?= e(url($reviewBasePath)) ?>" class="flex-row" style="justify-content: space-between;">
        <div class="flex-row">
            <div>
                <label for="status" class="form-label" style="margin-bottom: 0.25rem;">Status Filter</label>
                <select id="status" name="status" class="form-control">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Submitted</option>
                    <option value="submitted" <?= $statusFilter === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                    <option value="under_review" <?= $statusFilter === 'under_review' ? 'selected' : '' ?>>Under Review</option>
                    <option value="revision_requested" <?= $statusFilter === 'revision_requested' ? 'selected' : '' ?>>Revision Requested</option>
                    <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </div>

            <div>
                <label for="section_id" class="form-label" style="margin-bottom: 0.25rem;">Section Filter</label>
                <select id="section_id" name="section_id" class="form-control">
                    <option value="">All Authorized Sections</option>
                    <?php foreach ($assignedSections as $sec): ?>
                        <option value="<?= (int) $sec['id'] ?>" <?= (int) ($sectionFilter ?? 0) === (int) $sec['id'] ? 'selected' : '' ?>>
                            <?= e($sec['grade_name'] . ' — ' . $sec['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="align-self: flex-end;">
            <?= aiwise_icon('search', 'icon-svg icon-sm') ?>
            <span>Apply Filters</span>
        </button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?>
            <span>Practical Activity Submissions</span>
        </h2>
        <span class="text-small text-muted"><?= count($submissions) ?> record(s)</span>
    </div>

    <?php if ($submissions === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('clipboard-check', 'icon-svg') ?>
            <span>No practical activity submissions match the selected filters.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Student</th>
                    <th>Section</th>
                    <th>Module &amp; Activity</th>
                    <th>Ver</th>
                    <th>Files</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($submissions as $sub): ?>
                    <tr>
                        <td>
                            <strong><?= e($sub['student_name']) ?></strong><br>
                            <span class="text-small text-muted">@<?= e($sub['student_username']) ?></span>
                        </td>
                        <td><?= e(trim(($sub['grade_name'] ?? '') . ' ' . ($sub['section_name'] ?? 'Unassigned'))) ?></td>
                        <td>M<?= (int) $sub['module_number'] ?>: <?= e($sub['activity_title']) ?></td>
                        <td>v<?= (int) $sub['version_number'] ?></td>
                        <td><?= (int) $sub['file_count'] ?></td>
                        <td><?= status_badge_html((string) $sub['status']) ?></td>
                        <td class="text-small"><?= e($sub['submitted_at']) ?></td>
                        <td>
                            <a href="<?= e(url($reviewBasePath . '/' . $sub['id'])) ?>" class="btn btn-primary btn-sm">
                                <?= aiwise_icon('eye', 'icon-svg icon-xs') ?>
                                <span>Inspect &amp; Review</span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
