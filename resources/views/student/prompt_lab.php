<div class="flex-between mb-2">
    <div>
        <span class="badge badge-blue mb-1">Interactive Offline Sandbox</span>
        <h2 style="margin-bottom: 0.2rem;">Prompt Quality Lab (C-T-C-F Analyzer)</h2>
        <p class="text-small text-muted" style="margin: 0;">
            Test and strengthen your prompts locally using AIWise's 4-part structured framework &amp; privacy red-flag detector before ever opening an external AI tool.
        </p>
    </div>
    <a href="<?= e(url('student/modules')) ?>" class="btn btn-secondary btn-sm">
        <?= aiwise_icon('library', 'icon-svg icon-xs') ?>
        <span>View Module 2 Lessons</span>
    </a>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('sparkles', 'icon-svg icon-sm') ?>
                <span>Draft &amp; Analyze Your Prompt</span>
            </h3>
            <div class="flex-row">
                <button type="button" class="btn btn-secondary btn-sm" id="promptSampleWeak">Try Weak Prompt</button>
                <button type="button" class="btn btn-orange btn-sm" id="promptSampleStrong">Try Strong C-T-C-F Prompt</button>
            </div>
        </div>

        <div class="form-group">
            <label for="promptLabInput" class="form-label">Your Draft Prompt (Runs 100% Locally — Never Transmitted Externally)</label>
            <textarea id="promptLabInput" class="form-control" rows="7" placeholder="Example: Context: I am a Grade 11 TVL-ICT student studying PHP PDO prepared statements. Task: Explain how bindValue prevents SQL injection. Constraint: Use at most 150 words and include one quiz question so I can test myself. Format: Bullet points + 1 practice question."></textarea>
        </div>

        <div class="flex-between">
            <span class="text-small text-muted" id="promptWordCount">0 words</span>
            <button type="button" id="promptLabClear" class="btn btn-secondary btn-sm">Clear Draft</button>
        </div>
    </div>

    <div class="card" id="promptLabReport">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('shield-check', 'icon-svg icon-sm') ?>
                <span>Live C-T-C-F Score &amp; Safety Audit</span>
            </h3>
            <span class="badge badge-blue" id="promptScoreBadge">0 / 4 Criteria</span>
        </div>

        <div class="mb-2">
            <div class="flex-between text-small mb-1">
                <strong>Prompt Clarity Meter</strong>
                <span id="promptQualityLabel">Start typing to analyze</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="promptQualityBar" style="width: 0%;"></div>
            </div>
        </div>

        <div class="checklist-item">
            <div>
                <strong>C — Context &amp; Role</strong>
                <div class="text-small text-muted">Mentions grade level, subject, code language, or goal</div>
            </div>
            <span class="badge badge-gray" id="ctcfContext">Missing</span>
        </div>

        <div class="checklist-item">
            <div>
                <strong>T — Specific Learning Task</strong>
                <div class="text-small text-muted">Uses an explicit learning verb (explain, compare, trace, debug)</div>
            </div>
            <span class="badge badge-gray" id="ctcfTask">Missing</span>
        </div>

        <div class="checklist-item">
            <div>
                <strong>C — Constraints &amp; Guardrails</strong>
                <div class="text-small text-muted">Sets word limits, grade level, or "guide me step-by-step"</div>
            </div>
            <span class="badge badge-gray" id="ctcfConstraints">Missing</span>
        </div>

        <div class="checklist-item">
            <div>
                <strong>F — Output Format</strong>
                <div class="text-small text-muted">Specifies bullets, table, checklist, or self-check quiz</div>
            </div>
            <span class="badge badge-gray" id="ctcfFormat">Missing</span>
        </div>

        <div class="edu-callout mt-2" id="promptPrivacyBox">
            <strong>Privacy Red-Flag Scanner:</strong> No sensitive personal data, passwords, LRNs, emails, or student records detected yet.
        </div>

        <div class="edu-callout mt-2" id="promptShortcutWarning" style="display: none; border-left-color: var(--warning); background: var(--warning-soft);">
            <strong>Learning Guardrail Reminder:</strong> Avoid asking AI to complete or write your whole assignment. Ask for explanations, outlines, or hints so you stay in control of your learning.
        </div>
    </div>
</div>
