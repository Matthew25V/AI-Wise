<section class="auth-page">
    <div class="auth-card auth-card-wide">
        <div class="mb-2" style="text-align: center;">
            <img src="<?= e(asset('images/aiwise-logo.svg')) ?>" alt="AIWise Logo" style="width: 52px; height: 52px; margin-bottom: 0.6rem;">
            <h1 style="font-size: 1.55rem; margin-bottom: 0.3rem;">Sign In to AIWise</h1>
            <p class="text-muted text-small" style="margin: 0;">
                CMDI Bay 2 Campus &mdash; Sign in with your credentials or use Easy Login below.
            </p>
        </div>

        <form method="POST" action="<?= e(url('login')) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="username" class="form-label">Username <span class="req-star">*</span></label>
                <input type="text" id="username" name="username" class="form-control" value="<?= e(old('username')) ?>" required autofocus autocomplete="username" placeholder="Enter your username">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password <span class="req-star">*</span></label>
                <div class="password-input-wrap">
                    <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password" placeholder="Enter your password">
                    <button type="button" id="togglePasswordBtn" class="password-toggle-btn" aria-label="Show password" title="Show password">
                        <?= aiwise_icon('eye', 'icon-svg icon-sm') ?>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                <?= aiwise_icon('unlock', 'icon-svg icon-sm') ?>
                <span>Login to AIWise</span>
            </button>
        </form>

        <?php if (!empty($isLocalEnv)): ?>
            <div class="easy-login-section" aria-label="Easy Login">
                <div class="easy-login-header">
                    <span class="badge badge-orange">
                        <?= aiwise_icon('sparkles', 'icon-svg icon-xs') ?>
                        <span>Easy Login (One-Click Role Access)</span>
                    </span>
                    <span class="text-small text-muted">Local Environment</span>
                </div>

                <div class="easy-login-roles">
                    <form method="POST" action="<?= e(url('login/quick')) ?>" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="role" value="admin">
                        <button type="submit" class="easy-role-btn">
                            <span class="easy-role-icon blue"><?= aiwise_icon('shield-check', 'icon-svg icon-sm') ?></span>
                            <span><strong>Administrator</strong><small>Platform Control</small></span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('login/quick')) ?>" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="role" value="teacher">
                        <button type="submit" class="easy-role-btn">
                            <span class="easy-role-icon orange"><?= aiwise_icon('graduation-cap', 'icon-svg icon-sm') ?></span>
                            <span><strong>Teacher</strong><small>Classes &amp; Reviews</small></span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('login/quick')) ?>" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="role" value="student">
                        <button type="submit" class="easy-role-btn">
                            <span class="easy-role-icon blue"><?= aiwise_icon('user-round', 'icon-svg icon-sm') ?></span>
                            <span><strong>Student</strong><small>Modules &amp; Quizzes</small></span>
                        </button>
                    </form>
                </div>

                <?php if (!empty($quickAccounts)): ?>
                    <div class="easy-accounts-wrap">
                        <div class="text-small text-muted mb-1"><strong>Or select a specific active account:</strong></div>
                        <div class="easy-accounts-list">
                            <?php foreach ($quickAccounts as $qa): ?>
                                <?php
                                $meta = '@' . $qa['username'];
                                if ($qa['role'] === 'student' && !empty($qa['section_name'])) {
                                    $meta .= ' · ' . trim(($qa['grade_level_name'] ?? '') . ' ' . $qa['section_name']);
                                } elseif ($qa['role'] === 'teacher' && !empty($qa['teacher_sections'])) {
                                    $meta .= ' · ' . $qa['teacher_sections'];
                                }
                                ?>
                                <form method="POST" action="<?= e(url('login/quick')) ?>" style="margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $qa['id'] ?>">
                                    <button type="submit" class="easy-account-btn">
                                        <span class="easy-account-main">
                                            <strong><?= e($qa['full_name']) ?></strong>
                                            <small class="text-muted"><?= e($meta) ?></small>
                                        </span>
                                        <span class="badge <?= $qa['role'] === 'admin' ? 'badge-blue' : ($qa['role'] === 'teacher' ? 'badge-orange' : 'badge-success') ?>">
                                            <?= e(ucfirst($qa['role'])) ?>
                                        </span>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="mt-2 text-small text-muted" style="border-top: 1px solid var(--border); padding-top: 0.9rem;">
            Public self-registration is disabled. Contact your AIWise Administrator if you need account access or a password reset.
            <?php if (!empty($needsInitialSetup)): ?>
                <div class="mt-1">
                    <strong>First-time installation?</strong> <a href="<?= e(url('setup')) ?>">Create the initial Administrator account</a>.
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
