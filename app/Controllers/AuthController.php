<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AuthService;

/**
 * Handles login, logout, initial administrator setup, forced password change, and user profile.
 */
class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function showSetup(): void
    {
        if ($this->auth->hasAnyAdmin()) {
            abort_error(403, 'Initial administrator setup is locked because an administrator account already exists.');
        }

        view('auth/setup', [
            'pageTitle' => 'Initial Administrator Setup — AIWise',
        ], 'public');
    }

    public function setup(): void
    {
        if ($this->auth->hasAnyAdmin()) {
            abort_error(403, 'Initial administrator setup is locked because an administrator account already exists.');
        }

        set_old($_POST);
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if ($password !== $confirm) {
            flash('danger', 'Passwords do not match.');
            redirect('setup');
        }

        $res = $this->auth->createUser([
            'username' => $_POST['username'] ?? '',
            'full_name' => $_POST['full_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'role' => 'admin',
            'status' => 'active',
            'password' => $password,
        ], null, false);

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not create administrator account.');
            redirect('setup');
        }

        clear_old();
        flash('success', 'Initial administrator account created! Please log in with your credentials.');
        redirect('login');
    }

    public function showLogin(): void
    {
        AuthMiddleware::requireGuest();

        $isLocal = app_config('app', 'env', 'local') === 'local';

        view('auth/login', [
            'pageTitle' => 'Login — AIWise',
            'needsInitialSetup' => !$this->auth->hasAnyAdmin(),
            'isLocalEnv' => $isLocal,
            'quickAccounts' => $isLocal ? $this->auth->getQuickLoginAccounts() : [],
        ], 'public');
    }

    public function quickLogin(): void
    {
        AuthMiddleware::requireGuest();

        if (app_config('app', 'env', 'local') !== 'local') {
            abort_error(403, 'Easy Login is only available in local development mode.');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = trim((string) ($_POST['role'] ?? ''));

        $res = $this->auth->quickLogin($userId, $role);
        if (!$res['ok'] || !$res['user']) {
            flash('danger', $res['error'] ?? 'Could not complete Easy Login.');
            redirect('login');
        }

        $user = $res['user'];
        flash('success', 'Signed in via Easy Login as ' . $user['full_name'] . ' (' . ucfirst($user['role']) . ').');
        redirect(role_home_path($user['role']));
    }

    public function login(): void
    {
        AuthMiddleware::requireGuest();
        set_old($_POST);

        $username = (string) ($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $res = $this->auth->attemptLogin($username, $password);
        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Authentication failed.');
            redirect('login');
        }

        clear_old();
        $user = $res['user'];
        if ((int) $user['must_change_password'] === 1) {
            flash('warning', 'Welcome! Please replace your temporary password before accessing your dashboard.');
            redirect('change-password');
        }

        flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect(role_home_path($user['role']));
    }

    public function logout(): void
    {
        $this->auth->logout();
        flash('info', 'You have been logged out securely.');
        redirect('login');
    }

    public function showChangePassword(): void
    {
        $user = AuthMiddleware::requireAuth(true);

        view('auth/change_password', [
            'pageTitle' => 'Change Password',
            'mustChange' => (int) $user['must_change_password'] === 1,
        ], 'dashboard');
    }

    public function changePassword(): void
    {
        $user = AuthMiddleware::requireAuth(true);
        $res = $this->auth->changePassword(
            (int) $user['id'],
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );

        if (!$res['ok']) {
            flash('danger', $res['error'] ?? 'Could not update password.');
            redirect('change-password');
        }

        flash('success', 'Your password has been updated securely.');
        redirect(role_home_path($user['role']));
    }

    public function showProfile(): void
    {
        $user = AuthMiddleware::requireAuth();
        $assignedSections = [];
        if ($user['role'] === 'teacher') {
            $stmt = db()->prepare(
                'SELECT s.name AS section_name, s.school_year, gl.name AS grade_name
                 FROM teacher_assignments ta
                 INNER JOIN sections s ON s.id = ta.section_id
                 INNER JOIN grade_levels gl ON gl.id = s.grade_level_id
                 WHERE ta.teacher_id = ?
                 ORDER BY gl.sort_order ASC, s.name ASC'
            );
            $stmt->execute([(int) $user['id']]);
            $assignedSections = $stmt->fetchAll();
        }

        view('profile/index', [
            'pageTitle' => 'My Profile',
            'assignedSections' => $assignedSections,
        ], 'dashboard');
    }

    public function updateProfile(): void
    {
        $user = AuthMiddleware::requireAuth();
        $email = trim((string) ($_POST['email'] ?? ''));

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Please provide a valid email address or leave the field blank.');
            redirect('profile');
        }

        try {
            $upd = db()->prepare('UPDATE users SET email = ? WHERE id = ?');
            $upd->execute([$email !== '' ? $email : null, (int) $user['id']]);
            flash('success', 'Profile information updated.');
        } catch (\Throwable $e) {
            flash('danger', 'Could not update email address.');
        }
        redirect('profile');
    }
}
