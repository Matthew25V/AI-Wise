<div class="card mb-2">
    <h2 class="card-title">
        <?= aiwise_icon('book-open', 'icon-svg icon-sm') ?>
        <span>Curriculum &amp; Assessment Management</span>
    </h2>
    <p class="text-small text-muted" style="margin: 0.35rem 0 0;">
        Manage all 5 learning modules, 15 structured lessons, practical activity rubrics, learning resources, and final assessment question banks.
    </p>
</div>

<?php foreach ($modules as $mod): ?>
    <?php
    $mid = (int) $mod['id'];
    $modLessons = $lessonsByMod[$mid] ?? [];
    $act = $actByMod[$mid] ?? null;
    $ass = $assByMod[$mid] ?? null;
    ?>
    <div class="card mb-2">
        <div class="flex-between mb-1">
            <div class="flex-row">
                <span class="module-icon-box" style="width: 36px; height: 36px;"><?= aiwise_icon((string) $mod['icon_key'], 'icon-svg icon-sm') ?></span>
                <div>
                    <span class="badge badge-blue">Module <?= (int) $mod['module_number'] ?></span>
                    <h3 style="display: inline-block; margin: 0 0 0 0.4rem;"><?= e($mod['title']) ?></h3>
                </div>
            </div>
            <a href="<?= e(url('admin/content/modules/' . $mid)) ?>" class="btn btn-secondary btn-sm">Edit Module &amp; Resources</a>
        </div>
        <p class="text-small text-muted"><?= e($mod['subtitle']) ?></p>

        <div class="table-wrap mb-1">
            <table>
                <thead>
                <tr>
                    <th>Lesson</th>
                    <th>Duration</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($modLessons as $les): ?>
                    <tr>
                        <td>Lesson <?= (int) $les['lesson_number'] ?>: <strong><?= e($les['title']) ?></strong></td>
                        <td><?= (int) $les['estimated_minutes'] ?> mins</td>
                        <td><a href="<?= e(url('admin/content/lessons/' . $les['id'])) ?>" class="btn btn-primary btn-sm">Edit Lesson Content</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="flex-row mt-1">
            <?php if ($act): ?>
                <a href="<?= e(url('admin/content/activities/' . $act['id'])) ?>" class="btn btn-orange btn-sm">
                    <?= aiwise_icon('pencil-line', 'icon-svg icon-xs') ?>
                    <span>Edit Activity: <?= e($act['title']) ?></span>
                </a>
            <?php endif; ?>
            <?php if ($ass): ?>
                <a href="<?= e(url('admin/content/assessments/' . $ass['id'])) ?>" class="btn btn-secondary btn-sm">
                    <?= aiwise_icon('clipboard-check', 'icon-svg icon-xs') ?>
                    <span>Manage Assessment Bank (<?= (int) $ass['active_questions'] ?> active questions)</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
