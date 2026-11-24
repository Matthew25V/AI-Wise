<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Authentication, role-based authorization, and forced first-login password change checks.
 */
class AuthMiddleware
{
    public static function requireGuest(): void
    {
        $user = current_user();
        if ($user !== null) {
            if ((int) $user['must_change_password'] === 1) {
                redirect('change-password');
            }
            redirect(role_home_path($user['role']));
        }
    }

    public static function requireAuth(bool $allowPasswordChangeRoute = false): array
    {
        $user = current_user();
        if ($user === null) {
            unset($_SESSION['user_id']);
            flash('warning', 'Please log in to access this page.');
            redirect('login');
        }

        if (!$allowPasswordChangeRoute && (int) $user['must_change_password'] === 1) {
            $path = current_path();
            if ($path !== '/change-password' && $path !== '/logout') {
                flash('warning', 'You must change your temporary password before continuing.');
                redirect('change-password');
            }
        }

        return $user;
    }

    /**
     * @param string[] $allowedRoles
     */
    public static function requireRole(array $allowedRoles): array
    {
        $user = self::requireAuth();
        if (!in_array($user['role'], $allowedRoles, true)) {
            abort_error(403, 'You do not have permission to access this area.');
        }
        return $user;
    }
}
