<div class="card" style="max-width: 840px;">
    <div class="card-header">
        <h2 class="card-title">
            <?= aiwise_icon('file-bar-chart', 'icon-svg icon-sm') ?>
            <span><?= $isAdmin ? 'Generate Institutional PDF Reports' : 'Generate Class PDF Reports' ?></span>
        </h2>
        <span class="badge badge-blue">PDF Format Only</span>
    </div>

    <p class="text-muted text-small">
        All PDF reports are generated directly from live database records.
        <?= $isAdmin ? 'You may generate campus-wide or filtered reports.' : 'Your access is scoped strictly to sections assigned to you.' ?>
    </p>

    <form method="GET" action="<?= e(url($generateAction)) ?>" target="_blank" data-no-loading="true">
        <div class="form-group">
            <label for="type" class="form-label">Select Report Type <span class="req-star">*</span></label>
            <select id="type" name="type" class="form-control" required>
                <?php foreach ($reportTypes as $key => $label): ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-grid">
            <?php if ($isAdmin): ?>
                <div class="form-group">
                    <label for="grade_level_id" class="form-label">Filter by Grade Level (Optional)</label>
                    <select id="grade_level_id" name="grade_level_id" class="form-control">
                        <option value="">All Grade Levels</option>
                        <?php foreach ($grades as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="section_id" class="form-label">Filter by Section (Optional)</label>
                <select id="section_id" name="section_id" class="form-control">
                    <option value=""><?= $isAdmin ? 'All Sections' : 'All My Assigned Sections' ?></option>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= (int) $sec['id'] ?>">
                            <?= e($sec['grade_name'] . ' — ' . $sec['name'] . ' (' . $sec['school_year'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="student_id" class="form-label">Filter by Specific Student (Optional)</label>
                <select id="student_id" name="student_id" class="form-control">
                    <option value="">All Authorized Students</option>
                    <?php foreach ($students as $stu): ?>
                        <option value="<?= (int) $stu['id'] ?>">
                            <?= e($stu['full_name'] . ' (@' . $stu['username'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">
            <?= aiwise_icon('download', 'icon-svg icon-sm') ?>
            <span>Download PDF Report</span>
        </button>
    </form>
</div>
