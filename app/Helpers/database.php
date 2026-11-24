<?php

declare(strict_types=1);

if (!function_exists('app_config')) {
    /**
     * Load and cache a configuration file from config/.
     */
    function app_config(string $name, ?string $key = null, mixed $default = null): mixed
    {
        static $cache = [];
        if (!isset($cache[$name])) {
            $path = BASE_PATH . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . $name . '.php';
            $cache[$name] = is_file($path) ? require $path : [];
        }

        if ($key === null) {
            return $cache[$name];
        }

        return $cache[$name][$key] ?? $default;
    }
}

if (!function_exists('app_log')) {
    /**
     * Append a structured entry to storage/logs/app.log.
     */
    function app_log(string $level, string $message, array $context = []): void
    {
        $logDir = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = sprintf(
            "[%s] %s: %s%s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'app.log', $line, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('db')) {
    /**
     * Return singleton PDO instance connected to the configured MySQL/MariaDB database.
     */
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $cfg = app_config('database');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['database'],
            $cfg['charset']
        );

        try {
            $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
        } catch (PDOException $e) {
            app_log('error', 'Database connection failed', ['error' => $e->getMessage()]);
            throw $e;
        }

        return $pdo;
    }
}

if (!function_exists('get_setting')) {
    /**
     * Retrieve a platform setting value from database with fallback default.
     */
    function get_setting(string $key, string $default = ''): string
    {
        static $settingsCache = null;
        if ($settingsCache === null) {
            $settingsCache = [];
            try {
                $stmt = db()->query('SELECT setting_key, setting_value FROM platform_settings');
                foreach ($stmt->fetchAll() as $row) {
                    $settingsCache[$row['setting_key']] = (string) $row['setting_value'];
                }
            } catch (Throwable $e) {
                return $default;
            }
        }
        return $settingsCache[$key] ?? $default;
    }
}
