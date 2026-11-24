<?php

declare(strict_types=1);

if (!function_exists('e')) {
    /**
     * Escape string safely for HTML output.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('start_secure_session')) {
    /**
     * Configure and start the PHP session with strict cookie and idle timeout controls.
     */
    function start_secure_session(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_name('AIWISE_SESSID');
            session_start();
        }

        $timeoutSeconds = (int) app_config('app', 'session_lifetime_minutes', 60) * 60;
        if (isset($_SESSION['user_id'], $_SESSION['last_activity'])) {
            if ((time() - (int) $_SESSION['last_activity']) > $timeoutSeconds) {
                $wasLoggedIn = true;
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();
                session_start();
                session_regenerate_id(true);
                if ($wasLoggedIn) {
                    flash('warning', 'Your session expired due to inactivity. Please log in again.');
                }
                return;
            }
        }
        $_SESSION['last_activity'] = time();
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Generate or return the current session's CSRF token.
     */
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Return an HTML hidden input element containing the CSRF token.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    /**
     * Validate the submitted CSRF token on state-changing POST requests.
     */
    function verify_csrf(): void
    {
        $submitted = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($submitted) || $submitted === '' || $sessionToken === '' || !hash_equals($sessionToken, $submitted)) {
            abort_error(403, 'Invalid or expired security token (CSRF). Please go back, refresh the page, and try again.');
        }
    }
}

if (!function_exists('flash')) {
    /**
     * Store a flash message in session for the next request.
     */
    function flash(string $type, string $message): void
    {
        $_SESSION['_flashes'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('get_flashes')) {
    /**
     * Retrieve and clear pending flash messages.
     */
    function get_flashes(): array
    {
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return is_array($flashes) ? $flashes : [];
    }
}

if (!function_exists('set_old')) {
    /**
     * Persist old form values across redirects.
     */
    function set_old(array $input): void
    {
        unset($input['password'], $input['current_password'], $input['new_password'], $input['confirm_password'], $input['_csrf_token']);
        $_SESSION['_old'] = $input;
    }
}

if (!function_exists('old')) {
    /**
     * Retrieve a previously submitted form value.
     */
    function old(string $key, string $default = ''): string
    {
        return isset($_SESSION['_old'][$key]) && is_scalar($_SESSION['_old'][$key])
            ? (string) $_SESSION['_old'][$key]
            : $default;
    }
}

if (!function_exists('clear_old')) {
    /**
     * Clear persisted form values after rendering.
     */
    function clear_old(): void
    {
        unset($_SESSION['_old']);
    }
}

if (!function_exists('generate_temp_password')) {
    /**
     * Generate a readable, cryptographically random temporary password.
     */
    function generate_temp_password(int $length = 12): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $symbols = '@#$%!';
        $all = $upper . $lower . $digits . $symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        for ($i = 4; $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}

if (!function_exists('validate_password_strength')) {
    /**
     * Validate password length and character diversity. Returns error message or null.
     */
    function validate_password_strength(string $password): ?string
    {
        if (strlen($password) < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Password must include at least one letter and one number.';
        }
        return null;
    }
}

if (!function_exists('current_user')) {
    /**
     * Load the authenticated user record from the database for the current request.
     */
    function current_user(): ?array
    {
        static $resolved = false;
        static $cachedUser = null;

        if (empty($_SESSION['user_id'])) {
            return null;
        }

        if ($resolved && $cachedUser !== null && (int) $cachedUser['id'] === (int) $_SESSION['user_id']) {
            return $cachedUser;
        }

        $stmt = db()->prepare(
            "SELECT u.*, se.section_id AS active_section_id, s.name AS section_name,
                    s.school_year AS section_school_year, gl.id AS grade_level_id, gl.name AS grade_level_name
             FROM users u
             LEFT JOIN student_enrollments se ON se.student_id = u.id AND se.status = 'active'
             LEFT JOIN sections s ON s.id = se.section_id
             LEFT JOIN grade_levels gl ON gl.id = s.grade_level_id
             WHERE u.id = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch();

        $resolved = true;
        if (!$user || $user['status'] !== 'active') {
            $cachedUser = null;
            return null;
        }

        $cachedUser = $user;
        return $cachedUser;
    }
}

if (!function_exists('role_home_path')) {
    /**
     * Return the default dashboard route path for a given user role.
     */
    function role_home_path(string $role): string
    {
        return match ($role) {
            'admin' => 'admin/dashboard',
            'teacher' => 'teacher/dashboard',
            'student' => 'student/dashboard',
            default => 'login',
        };
    }
}
