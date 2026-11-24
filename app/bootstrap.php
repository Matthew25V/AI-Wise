<?php

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/app/Helpers/env.php';
load_env(BASE_PATH . '/.env');

require_once BASE_PATH . '/app/Helpers/database.php';
require_once BASE_PATH . '/app/Helpers/url.php';
require_once BASE_PATH . '/app/Helpers/security.php';
require_once BASE_PATH . '/app/Helpers/view.php';

$tz = (string) app_config('app', 'timezone', 'Asia/Manila');
if ($tz !== '') {
    date_default_timezone_set($tz);
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (Throwable $e): void {
        app_log('error', 'Uncaught exception: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
        $debug = (bool) app_config('app', 'debug', false);
        $msg = $debug
            ? ($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine())
            : 'An unexpected error occurred while processing your request.';
        abort_error(500, $msg);
    });
}
