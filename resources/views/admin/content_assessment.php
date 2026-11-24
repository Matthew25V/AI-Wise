<div class="mb-2">
    <a href="<?= e(url('admin/content')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Content Management</a>
</div>

<div class="dashboard-grid mb-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Assessment Settings — Module <?= (int) $assessment['module_number'] ?></h2>
        </div>

        <form method="POST" action="<?= e(url('admin/content/assessments/' . $assessment['id'] . '/update')) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="title" class="form-label">Assessment Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?= e($assessment['title']) ?>" required>
            </div>

            <div class="form-group">
                <label for="instructions" class="form-label">Instructions</label>
                <textarea id="instructions" name="instructions" class="form-control" rows="4" required><?= e($assessment['instructions']) ?></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="question_count" class="form-label">Questions Per Attempt</label>
                    <input type="number" id="question_count" name="question_count" class="form-control" value="<?= (int) $assessment['question_count'] ?>" min="1" max="20" required>
                </div>
                <div class="form-group">
                    <label for="passing_score" class="form-label">Passing Score (%)</label>
                    <input type="number" id="passing_score" name="passing_score" class="form-control" value="<?= (float) $assessment['passing_score'] ?>" min="50" max="100" step="1" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Assessment Configuration</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Add Question to Bank</h3>
        </div>
        <form method="POST" action="<?= e(url('admin/content/assessments/' . $assessment['id'] . '/questions')) ?>">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="question_type" class="form-label">Question Type</label>
                    <select id="question_type" name="question_type" class="form-control">
                        <option value="multiple_choice">Multiple Choice</option>
                        <option value="scenario">Scenario-Based</option>
                        <option value="true_false">True or False</option>
                        <option value="identification">Identification</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="topic_label" class="form-label">Topic Label</label>
                    <input type="text" id="topic_label" name="topic_label" class="form-control" required placeholder="e.g., AI Hallucinations">
                </div>
            </div>

            <div class="form-group">
                <label for="question_text" class="form-label">Question Text</label>
                <textarea id="question_text" name="question_text" class="form-control" rows="3" required></textarea>
            </div>

            <div class="form-group">
                <label for="options_text" class="form-label">Answer Options (One per line, for Multiple Choice / Scenario)</label>
                <textarea id="options_text" name="options_text" class="form-control" rows="4" placeholder="Option A&#10;Option B&#10;Option C&#10;Option D"></textarea>
            </div>

            <div class="form-group">
                <label for="correct_answer" class="form-label">Correct Answer (Exact text, or "True"/"False")</label>
                <input type="text" id="correct_answer" name="correct_answer" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="accepted_variants" class="form-label">Accepted Identification Variants (Comma-separated, optional)</label>
                <input type="text" id="accepted_variants" name="accepted_variants" class="form-control" placeholder="e.g., genai, generative ai">
            </div>

            <div class="form-group">
                <label for="explanation" class="form-label">Explanation Shown After Submission</label>
                <textarea id="explanation" name="explanation" class="form-control" rows="2" required></textarea>
            </div>

            <button type="submit" class="btn btn-orange">Add Question to Bank</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Question Bank (<?= count($questions) ?> Questions)</h3>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Type &amp; Topic</th>
                <th>Question</th>
                <th>Correct Answer</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($questions as $q): ?>
                <tr>
                    <td class="text-small">
                        <span class="badge badge-blue"><?= e(ucfirst(str_replace('_', ' ', $q['question_type']))) ?></span><br>
                        <span class="text-muted"><?= e($q['topic_label']) ?></span>
                    </td>
                    <td><?= e($q['question_text']) ?></td>
                    <td class="text-small"><strong><?= e($q['correct_answer']) ?></strong></td>
                    <td>
                        <span class="badge <?= (int) $q['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                            <?= (int) $q['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td>
                        <div class="flex-row">
                            <form method="POST" action="<?= e(url('admin/content/questions/' . $q['id'] . '/toggle')) ?>" style="margin: 0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-secondary btn-sm">
                                    <?= (int) $q['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                                </button>
                            </form>
                            <form method="POST" action="<?= e(url('admin/content/questions/' . $q['id'] . '/delete')) ?>" data-confirm="Delete this question from the bank?" style="margin: 0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
