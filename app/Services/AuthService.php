<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

/**
 * Handles authentication, password lifecycle, and administrator-managed user provisioning.
 */
class AuthService
{
    public function hasAnyAdmin(): bool
    {
        $count = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        return $count > 0;
    }

    /**
     * Authenticate a user by username and password.
     *
     * @return array{ok: bool, error: ?string, user: ?array}
     */
    public function attemptLogin(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['ok' => false, 'error' => 'Please enter both username and password.', 'user' => null];
        }

        $limiter = new RateLimiterService();
        $rateMax = (int) app_config('app', 'rate_limit_login_max', 5);
        $rateKey = strtolower($username) . '|' . RateLimiterService::clientIp();
        $chk = $limiter->check('login_attempt', $rateKey, $rateMax, 900);
        if (!$chk['allowed']) {
            AuditService::log(null, 'rate_limit_exceeded', "Login rate limit locked for @{$username}", [
                'ip' => RateLimiterService::clientIp(),
                'retry_after' => $chk['retry_after'],
            ]);
            return [
                'ok' => false,
                'error' => 'Too many failed login attempts. Login is temporarily locked for ' . $chk['retry_after'] . ' seconds.',
                'user' => null,
                'rate_limited' => true,
            ];
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $hit = $limiter->hit('login_attempt', $rateKey, $rateMax, 900, 300);
            AuditService::log(null, 'login_failed', "Failed login attempt for @{$username}", [
                'ip' => RateLimiterService::clientIp(),
                'attempts' => $hit['hits'],
            ]);
            if (!$hit['allowed']) {
                return [
                    'ok' => false,
                    'error' => 'Too many failed login attempts. Login is temporarily locked for ' . $hit['retry_after'] . ' seconds.',
                    'user' => null,
                    'rate_limited' => true,
                ];
            }
            return ['ok' => false, 'error' => 'Invalid username or password.', 'user' => null];
        }

        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => 'Your account is currently deactivated. Contact your administrator.', 'user' => null];
        }

        $limiter->clear('login_attempt', $rateKey);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, $user['id']]);
            $user['password_hash'] = $newHash;
        }

        $updLogin = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $updLogin->execute([$user['id']]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['ua_fingerprint'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown-agent'));

        $jwtService = new JwtService();
        $token = $jwtService->issueToken($user);
        $_SESSION['jwt_token'] = $token;
        $jwtService->setAuthCookie($token);

        return ['ok' => true, 'error' => null, 'user' => $user];
    }

    public function logout(): void
    {
        destroy_authenticated_session();
    }

    /**
     * Update a user's password after verifying their current/temporary password.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        $limiter = new RateLimiterService();
        $pwRateKey = 'uid:' . $userId . '|' . RateLimiterService::clientIp();
        $chk = $limiter->check('password_change', $pwRateKey, 5, 600);
        if (!$chk['allowed']) {
            AuditService::log($userId, 'rate_limit_exceeded', 'Password change attempts rate-limited', [
                'retry_after' => $chk['retry_after'],
            ]);
            return ['ok' => false, 'error' => 'Too many incorrect password attempts. Please wait ' . $chk['retry_after'] . ' seconds before trying again.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => 'New password and confirmation do not match.'];
        }

        $strengthErr = validate_password_strength($newPassword);
        if ($strengthErr !== null) {
            return ['ok' => false, 'error' => $strengthErr];
        }

        if ($currentPassword === $newPassword) {
            return ['ok' => false, 'error' => 'Your new password must be different from your temporary or current password.'];
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            $hit = $limiter->hit('password_change', $pwRateKey, 5, 600, 300);
            if (!$hit['allowed']) {
                AuditService::log($userId, 'rate_limit_exceeded', 'Password change locked after repeated invalid current password attempts');
            }
            return ['ok' => false, 'error' => 'The current password you entered is incorrect.'];
        }

        $limiter->clear('password_change', $pwRateKey);

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?');
        $upd->execute([$hash, $userId]);

        $row['password_hash'] = $hash;
        $row['must_change_password'] = 0;
        $jwtService = new JwtService();
        $token = $jwtService->issueToken($row);
        $_SESSION['jwt_token'] = $token;
        $jwtService->setAuthCookie($token);

        return ['ok' => true, 'error' => null];
    }

    /**
     * Create a new user account (used by Admin user creation and first-time Admin setup).
     *
     * @return array{ok: bool, error: ?string, user_id?: int, temp_password?: string}
     */
    public function createUser(array $data, ?int $createdBy, bool $requirePasswordChange = true): array
    {
        $username = trim((string) ($data['username'] ?? ''));
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $role = (string) ($data['role'] ?? 'student');
        $status = (string) ($data['status'] ?? 'active');
        $customPassword = (string) ($data['password'] ?? '');
        $sectionId = isset($data['section_id']) && $data['section_id'] !== '' ? (int) $data['section_id'] : null;
        $teacherSectionIds = array_values(array_unique(array_filter(array_map('intval', $data['teacher_section_ids'] ?? []))));

        if (!preg_match('/^[a-zA-Z0-9._-]{4,50}$/', $username)) {
            return ['ok' => false, 'error' => 'Username must be 4-50 characters and contain only letters, numbers, dots, underscores, or hyphens.'];
        }
        if ($fullName === '') {
            return ['ok' => false, 'error' => 'Full name is required.'];
        }
        if (!in_array($role, ['admin', 'teacher', 'student'], true)) {
            return ['ok' => false, 'error' => 'Invalid role selected.'];
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address or leave it blank.'];
        }

        $tempPassword = $customPassword !== '' ? $customPassword : generate_temp_password(12);
        $pwErr = validate_password_strength($tempPassword);
        if ($pwErr !== null) {
            return ['ok' => false, 'error' => $pwErr];
        }

        $pdo = db();
        $dupCheck = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $dupCheck->execute([$username]);
        if ($dupCheck->fetch()) {
            return ['ok' => false, 'error' => 'That username is already in use.'];
        }

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                'INSERT INTO users (username, password_hash, role, full_name, email, status, must_change_password, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $username,
                password_hash($tempPassword, PASSWORD_DEFAULT),
                $role,
                $fullName,
                $email !== '' ? $email : null,
                $status,
                $requirePasswordChange ? 1 : 0,
                $createdBy,
            ]);
            $userId = (int) $pdo->lastInsertId();

            if ($role === 'student' && $sectionId !== null && $sectionId > 0) {
                $secCheck = $pdo->prepare('SELECT id FROM sections WHERE id = ? AND is_active = 1 LIMIT 1');
                $secCheck->execute([$sectionId]);
                if ($secCheck->fetch()) {
                    $enr = $pdo->prepare("INSERT INTO student_enrollments (student_id, section_id, status) VALUES (?, ?, 'active')");
                    $enr->execute([$userId, $sectionId]);
                }
            }

            if ($role === 'teacher' && $teacherSectionIds !== []) {
                $assignStmt = $pdo->prepare('INSERT IGNORE INTO teacher_assignments (teacher_id, section_id) VALUES (?, ?)');
                foreach ($teacherSectionIds as $sid) {
                    $assignStmt->execute([$userId, $sid]);
                }
            }

            $pdo->commit();
            AuditService::log($createdBy, 'user_created', "Created {$role} account {$username}", [
                'user_id' => $userId,
                'role' => $role,
                'username' => $username,
            ]);
            return ['ok' => true, 'error' => null, 'user_id' => $userId, 'temp_password' => $tempPassword];
        } catch (Throwable $e) {
            $pdo->rollBack();
            app_log('error', 'User creation failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Could not create the user account due to a database error.'];
        }
    }

    /**
     * Reset a user's password to a newly generated temporary password and require change on next login.
     *
     * @return array{ok: bool, temp_password?: string, error?: string}
     */
    public function resetPassword(int $userId): array
    {
        $stmt = db()->prepare('SELECT id, username FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return ['ok' => false, 'error' => 'User account not found.'];
        }

        $tempPassword = generate_temp_password(12);
        $upd = db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?');
        $upd->execute([password_hash($tempPassword, PASSWORD_DEFAULT), $userId]);

        $actorId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : (current_user()['id'] ?? null);
        AuditService::log($actorId !== null ? (int) $actorId : null, 'password_reset', "Reset temporary password for {$user['username']}", [
            'user_id' => $userId,
            'username' => $user['username'],
        ]);

        return ['ok' => true, 'temp_password' => $tempPassword, 'username' => $user['username']];
    }

    /**
     * Fetch active accounts for the local Easy Login panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getQuickLoginAccounts(): array
    {
        return db()->query(
            "SELECT u.id, u.username, u.full_name, u.role,
                    s.name AS section_name, gl.name AS grade_level_name,
                    (SELECT GROUP_CONCAT(CONCAT(gl2.name, ' ', s2.name) ORDER BY s2.name SEPARATOR ', ')
                     FROM teacher_assignments ta2
                     INNER JOIN sections s2 ON s2.id = ta2.section_id
                     INNER JOIN grade_levels gl2 ON gl2.id = s2.grade_level_id
                     WHERE ta2.teacher_id = u.id) AS teacher_sections
             FROM users u
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             LEFT JOIN sections s ON s.id = se.section_id
             LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE u.status = 'active'
             ORDER BY FIELD(u.role, 'admin', 'teacher', 'student'), u.id ASC"
        )->fetchAll();
    }

    /**
     * Perform one-click Easy Login when APP_ENV=local.
     *
     * @return array{ok: bool, error: ?string, user: ?array}
     */
    public function quickLogin(int $userId = 0, string $role = ''): array
    {
        if (app_config('app', 'env', 'local') !== 'local') {
            return ['ok' => false, 'error' => 'Easy Login is disabled outside the local development environment.', 'user' => null];
        }

        $pdo = db();
        $user = null;

        if ($userId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch() ?: null;
        } elseif (in_array($role, ['admin', 'teacher', 'student'], true)) {
            if ($role === 'student') {
                $stmt = $pdo->query(
                    "SELECT u.* FROM users u
                     LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
                     WHERE u.role = 'student' AND u.status = 'active'
                     ORDER BY (se.section_id IS NOT NULL) DESC, u.id ASC
                     LIMIT 1"
                );
                $user = $stmt->fetch() ?: null;
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE role = ? AND status = 'active' ORDER BY id ASC LIMIT 1");
                $stmt->execute([$role]);
                $user = $stmt->fetch() ?: null;
            }

            // Auto-create a local demo user if no active account exists yet for this role
            if (!$user) {
                $demoUsername = 'demo_' . $role;
                $secId = (int) $pdo->query('SELECT id FROM sections WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
                $created = $this->createUser([
                    'username' => $demoUsername,
                    'full_name' => 'Demo ' . ucfirst($role),
                    'role' => $role,
                    'status' => 'active',
                    'section_id' => $role === 'student' && $secId > 0 ? $secId : null,
                    'teacher_section_ids' => $role === 'teacher' && $secId > 0 ? [$secId] : [],
                ], null, false);

                if ($created['ok'] && !empty($created['user_id'])) {
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([(int) $created['user_id']]);
                    $user = $stmt->fetch() ?: null;
                }
            }
        }

        if (!$user) {
            return ['ok' => false, 'error' => 'No active account was found for Easy Login.', 'user' => null];
        }

        $upd = $pdo->prepare('UPDATE users SET must_change_password = 0, last_login_at = NOW() WHERE id = ?');
        $upd->execute([(int) $user['id']]);
        $user['must_change_password'] = 0;

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['ua_fingerprint'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown-agent'));

        $jwtService = new JwtService();
        $token = $jwtService->issueToken($user);
        $_SESSION['jwt_token'] = $token;
        $jwtService->setAuthCookie($token);

        return ['ok' => true, 'error' => null, 'user' => $user];
    }
}
