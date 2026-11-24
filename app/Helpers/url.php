<?php

declare(strict_types=1);

if (!function_exists('base_path')) {
    /**
     * Return the raw URL base path (e.g. "/AI Wise/public") without trailing slash.
     */
    function base_path(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = str_replace('\\', '/', dirname($scriptName));
        $base = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        return $base;
    }
}

if (!function_exists('url')) {
    /**
     * Build a properly encoded application URL relative to public/.
     */
    function url(string $path = ''): string
    {
        $encodedBase = str_replace(' ', '%20', base_path());
        $cleanPath = ltrim($path, '/');
        if ($cleanPath === '') {
            return ($encodedBase === '' ? '' : $encodedBase) . '/';
        }
        return $encodedBase . '/' . $cleanPath;
    }
}

if (!function_exists('asset')) {
    /**
     * Build a URL for a static asset inside public/assets/.
     */
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('current_path')) {
    /**
     * Return the normalized application route path starting with "/".
     */
    function current_path(): string
    {
        if (!empty($_GET['_route']) && is_string($_GET['_route'])) {
            $route = '/' . ltrim($_GET['_route'], '/');
            return $route === '/' ? '/' : rtrim($route, '/');
        }

        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $decodedUri = rawurldecode($uriPath);
        $base = base_path();

        if ($base !== '' && stripos($decodedUri, $base) === 0) {
            $decodedUri = substr($decodedUri, strlen($base));
        }

        $decodedUri = '/' . ltrim($decodedUri, '/');
        if (str_starts_with($decodedUri, '/index.php')) {
            $decodedUri = substr($decodedUri, strlen('/index.php')) ?: '/';
        }

        return $decodedUri === '/' ? '/' : rtrim($decodedUri, '/');
    }
}

if (!function_exists('is_active')) {
    /**
     * Check whether the current route matches a given prefix.
     */
    function is_active(string $prefix, bool $exact = false): bool
    {
        $cur = current_path();
        $target = '/' . ltrim($prefix, '/');
        if ($target !== '/') {
            $target = rtrim($target, '/');
        }
        if ($exact) {
            return $cur === $target;
        }
        return $cur === $target || str_starts_with($cur, $target . '/');
    }
}

if (!function_exists('redirect')) {
    /**
     * Send an HTTP redirect response and terminate execution.
     */
    function redirect(string $path): never
    {
        $target = preg_match('#^https?://#i', $path) ? $path : url($path);
        header('Location: ' . $target);
        exit;
    }
}
