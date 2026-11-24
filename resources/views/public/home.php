<section class="hero-section">
    <div class="container hero-grid">
        <div>
            <span class="hero-kicker">
                <?= aiwise_icon('graduation-cap', 'icon-svg icon-xs') ?>
                <span>CMDI Bay 2 Campus &bull; Grade 11 &amp; 12 TVL-ICT</span>
            </span>
            <h1 class="hero-title">Learn to Use <span>Artificial Intelligence</span> Responsibly.</h1>
            <p class="hero-subtitle">
                Develop your AI literacy, improve your digital skills, and learn how to use Generative AI responsibly in your academic journey.
            </p>
            <div class="hero-actions">
                <?php if (!empty($currentUser)): ?>
                    <a href="<?= e(url(role_home_path($currentUser['role']))) ?>" class="btn btn-primary btn-lg">
                        <?= aiwise_icon('layout-dashboard', 'icon-svg icon-sm') ?>
                        <span>Open My Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('login')) ?>" class="btn btn-primary btn-lg">
                        <span>Access AIWise / Login</span>
                        <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
                    </a>
                <?php endif; ?>
                <a href="#modules" class="btn btn-secondary btn-lg">
                    <?= aiwise_icon('library', 'icon-svg icon-sm') ?>
                    <span>Explore Learning Modules</span>
                </a>
            </div>
        </div>

        <div class="hero-panel">
            <div class="hero-pillar">
                <span class="pillar-num blue">1</span>
                <div>
                    <strong>Learn</strong>
                    <p class="text-small text-muted" style="margin: 0.15rem 0 0;">Understand how Generative AI works, write clearer prompts, and use AI as a study guide.</p>
                </div>
            </div>
            <div class="hero-pillar">
                <span class="pillar-num orange">2</span>
                <div>
                    <strong>Verify</strong>
                    <p class="text-small text-muted" style="margin: 0.15rem 0 0;">Spot AI hallucinations, fact-check claims against trusted manuals, and audit responses critically.</p>
                </div>
            </div>
            <div class="hero-pillar">
                <span class="pillar-num blue">3</span>
                <div>
                    <strong>Think</strong>
                    <p class="text-small text-muted" style="margin: 0.15rem 0 0;">Protect your privacy, uphold academic integrity, and strengthen independent problem-solving.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="about" class="landing-section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">About AIWise</span>
            <h2 class="section-heading">Why AI Literacy Matters for TVL-ICT Students</h2>
            <p class="section-lead">
                Grounded in institutional research at CARD MRI Development Institute (CMDI), Bay 2 Campus, AIWise addresses a central question: how can students benefit from Generative AI without becoming overly dependent on AI-generated answers?
            </p>
        </div>

        <div class="about-grid">
            <div class="card">
                <div class="flex-row mb-1">
                    <span class="module-icon-box" style="width: 36px; height: 36px;"><?= aiwise_icon('book-open', 'icon-svg icon-sm') ?></span>
                    <h3 style="margin: 0;">What AIWise Is</h3>
                </div>
                <p class="text-muted" style="margin: 0;">
                    AIWise is a structured educational learning hub built specifically for Grade 11 and Grade 12 TVL-ICT learners. It provides guided modules, practical activities reviewed by teachers, and randomized mastery assessments—operating reliably offline without external AI API dependencies.
                </p>
            </div>
            <div class="card">
                <div class="flex-row mb-1">
                    <span class="module-icon-box" style="width: 36px; height: 36px; background: var(--brand-orange-soft); color: var(--brand-orange-dark);"><?= aiwise_icon('shield-check', 'icon-svg icon-sm') ?></span>
                    <h3 style="margin: 0;">Why AI Literacy Matters</h3>
                </div>
                <p class="text-muted" style="margin: 0;">
                    Generative AI should serve as a supplementary learning resource rather than a replacement for independent effort. AIWise develops behavioral, cognitive, and emotional engagement by training students to think first, verify evidence, and own their work.
                </p>
            </div>
        </div>
    </div>
</section>

<section id="modules" class="landing-section alt">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">Curriculum Preview</span>
            <h2 class="section-heading">Five Sequential Learning Modules</h2>
            <p class="section-lead">
                Every student progresses through 5 structured modules and 15 comprehensive lessons, reinforced with practice checks, teacher-reviewed practical tasks, and 10-question module assessments.
            </p>
        </div>

        <div class="modules-preview-grid">
            <?php foreach ($modules as $mod): ?>
                <article class="module-preview-card">
                    <div class="flex-between">
                        <div class="module-icon-box">
                            <?= aiwise_icon((string) $mod['icon_key']) ?>
                        </div>
                        <span class="badge badge-orange">Module <?= (int) $mod['module_number'] ?></span>
                    </div>
                    <div>
                        <h3 style="margin-bottom: 0.35rem;"><?= e($mod['title']) ?></h3>
                        <p class="text-small text-muted" style="margin: 0;"><?= e($mod['description']) ?></p>
                    </div>
                    <div class="text-small flex-row" style="color: var(--brand-blue); font-weight: 600; margin-top: auto;">
                        <?= aiwise_icon('layers', 'icon-svg icon-xs') ?>
                        <span>3 Lessons &bull; Practical Activity &bull; Final Assessment</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="features" class="landing-section">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">Platform Features</span>
            <h2 class="section-heading">Built for Real Classroom Learning &amp; Oversight</h2>
            <p class="section-lead">
                Designed around guided student mastery, teacher mentoring, and transparent academic tracking.
            </p>
        </div>

        <div class="features-grid">
            <div class="feature-item">
                <span class="feature-icon-wrap"><?= aiwise_icon('compass', 'icon-svg icon-sm') ?></span>
                <h3>Guided Learning</h3>
                <p class="text-small text-muted" style="margin: 0;">Sequential module and lesson progression ensures foundational mastery before advancing.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon-wrap"><?= aiwise_icon('pencil-line', 'icon-svg icon-sm') ?></span>
                <h3>Interactive Exercises</h3>
                <p class="text-small text-muted" style="margin: 0;">Scenario evaluations, prompt rewrites, and practice checks reinforce every lesson.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon-wrap"><?= aiwise_icon('search-check', 'icon-svg icon-sm') ?></span>
                <h3>AI Response Verification</h3>
                <p class="text-small text-muted" style="margin: 0;">Dedicated detective exercises train learners to catch hallucinations and missing evidence.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon-wrap"><?= aiwise_icon('clipboard-check', 'icon-svg icon-sm') ?></span>
                <h3>Knowledge Assessments</h3>
                <p class="text-small text-muted" style="margin: 0;">Randomized 10-item module assessments from 20-item banks with 70% mastery threshold and unlimited retakes.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon-wrap"><?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?></span>
                <h3>Teacher Feedback</h3>
                <p class="text-small text-muted" style="margin: 0;">Teachers review practical submissions, provide written guidance, request revisions, and approve mastery.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon-wrap"><?= aiwise_icon('file-bar-chart', 'icon-svg icon-sm') ?></span>
                <h3>Learning Progress</h3>
                <p class="text-small text-muted" style="margin: 0;">Clear, database-driven tracking of completed lessons, approved activities, assessment passes, and PDF reports.</p>
            </div>
        </div>
    </div>
</section>

<section id="process" class="landing-section alt">
    <div class="container">
        <div class="section-header">
            <span class="section-eyebrow">Learning Process</span>
            <h2 class="section-heading">How Students Master Each Module</h2>
            <p class="section-lead">
                Every module follows a clear four-step sequence verified by teachers and backed by database progression rules.
            </p>
        </div>

        <div class="process-grid">
            <div class="process-step">
                <span class="process-step-num">1</span>
                <h3>Study 3 Structured Lessons</h3>
                <p class="text-small text-muted" style="margin: 0;">Read concepts, real ICT examples, and curated demonstrations, then check understanding with practice quizzes.</p>
            </div>
            <div class="process-step">
                <span class="process-step-num">2</span>
                <h3>Complete Practical Activity</h3>
                <p class="text-small text-muted" style="margin: 0;">Analyze real scenarios, write your explanation and reflection, and attach optional supporting files securely.</p>
            </div>
            <div class="process-step">
                <span class="process-step-num">3</span>
                <h3>Earn Teacher Verification</h3>
                <p class="text-small text-muted" style="margin: 0;">Receive constructive teacher feedback, revise work if requested, and earn official activity approval.</p>
            </div>
            <div class="process-step">
                <span class="process-step-num">4</span>
                <h3>Pass Assessment (&ge;70%)</h3>
                <p class="text-small text-muted" style="margin: 0;">Pass a randomized 10-item module assessment to verify mastery and automatically unlock the next module.</p>
            </div>
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2 style="margin-bottom: 0.35rem;">Ready to Build Independent AI Literacy?</h2>
                <p class="text-muted" style="margin: 0;">
                    Sign in using your CMDI Bay 2 Campus credentials to start Module 1 or monitor your classes.
                </p>
            </div>
            <div>
                <?php if (!empty($currentUser)): ?>
                    <a href="<?= e(url(role_home_path($currentUser['role']))) ?>" class="btn btn-orange btn-lg">
                        <span>Go to My Dashboard</span>
                        <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('login')) ?>" class="btn btn-orange btn-lg">
                        <span>Access AIWise / Login</span>
                        <?= aiwise_icon('arrow-right', 'icon-svg icon-sm') ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
