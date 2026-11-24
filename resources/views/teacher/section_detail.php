<div class="flex-between mb-2">
    <a href="<?= e(url('teacher/sections')) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('arrow-left', 'icon-svg icon-xs') ?>
        <span>Back to Assigned Sections</span>
    </a>
    <a href="<?= e(url('teacher/reports/generate?type=student_progress&section_id=' . $section['id'])) ?>" class="btn btn-primary btn-sm">
        <?= aiwise_icon('download', 'icon-svg icon-xs') ?>
        <span>Export Section Progress PDF</span>
    </a>
</div>

<div class="card mb-2">
    <h2 style="margin-bottom: 0.25rem;"><?= e($section['grade_name'] . ' — ' . $section['name']) ?></h2>
    <p class="text-small text-muted" style="margin: 0;">
        Strand: <?= e($section['strand']) ?> &bull; School Year: <?= e($section['school_year']) ?> &bull; Enrolled Students: <?= count($studentsProgress) ?>
    </p>
</div>

<?php if (!empty($analytics)): ?>
    <?php require __DIR__ . '/../components/analytics_charts.php'; ?>
<?php endif; ?>

<?php
$riskByStudentId = [];
foreach ($atRiskStudents ?? [] as $risk) {
    $riskByStudentId[(int) $risk['student']['id']] = $risk['reasons'];
}
?>

<div class="card">
    <?php if ($studentsProgress === []): ?>
        <div class="empty-state">
            <?= aiwise_icon('users', 'icon-svg') ?>
            <span>No students are actively enrolled in this section yet.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Student</th>
                    <th>Account</th>
                    <th>Lessons</th>
                    <th>Modules</th>
                    <th>Current Module</th>
                    <th>Overall Progress</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($studentsProgress as $row): ?>
                    <?php
                    $stu = $row['student'];
                    $prog = $row['progress'];
                    $cur = $prog['current_module'];
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($stu['full_name']) ?></strong><br>
                            <span class="text-small text-muted">@<?= e($stu['username']) ?></span>
                            <?php if (!empty($riskByStudentId[(int) $stu['id']])): ?>
                                <div class="mt-1">
                                    <span class="badge badge-orange" title="<?= e(implode(' | ', $riskByStudentId[(int) $stu['id']])) ?>">
                                        Needs Attention
                                    </span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= status_badge_html((string) $stu['status']) ?></td>
                        <td><?= (int) $prog['completed_lessons'] ?> / <?= (int) $prog['total_lessons'] ?></td>
                        <td><?= (int) $prog['completed_modules'] ?> / <?= (int) $prog['total_modules'] ?></td>
                        <td class="text-small"><?= $cur ? e('M' . $cur['module_number'] . ': ' . $cur['title']) : 'Complete' ?></td>
                        <td>
                            <strong><?= e(number_format((float) $prog['overall_percent'], 1)) ?>%</strong>
                            <div class="progress-track mt-1" style="min-width: 90px;">
                                <div class="progress-fill <?= $prog['overall_percent'] >= 100 ? 'success' : '' ?>" style="width: <?= (float) $prog['overall_percent'] ?>%;"></div>
                            </div>
                        </td>
                        <td>
                            <a href="<?= e(url('teacher/students/' . $stu['id'])) ?>" class="btn btn-secondary btn-sm">
                                <?= aiwise_icon('eye', 'icon-svg icon-xs') ?>
                                <span>Inspect</span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
