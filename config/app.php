<?php

declare(strict_types=1);

return [
    'name' => env_val('APP_NAME', 'AIWise'),
    'tagline' => env_val('APP_TAGLINE', 'Learn. Verify. Think.'),
    'institution' => env_val('APP_INSTITUTION', 'CARD MRI Development Institute (CMDI), Bay 2 Campus'),
    'env' => env_val('APP_ENV', 'local'),
    'debug' => filter_var(env_val('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'timezone' => env_val('APP_TIMEZONE', 'Asia/Manila'),
    'session_lifetime_minutes' => max(5, (int) env_val('SESSION_LIFETIME_MINUTES', 60)),
    'jwt_secret' => (string) env_val('JWT_SECRET', ''),
    'rate_limit_login_max' => max(3, (int) env_val('RATE_LIMIT_LOGIN_MAX', 5)),
    'private_storage_path' => rtrim((string) env_val('PRIVATE_STORAGE_PATH', 'C:\\xampp\\AIWise-private-storage'), '\\/'),
    'mysql_bin_path' => (string) env_val('MYSQL_BIN_PATH', 'C:\\xampp\\mysql\\bin\\mysql.exe'),
    'mysqldump_path' => (string) env_val('MYSQLDUMP_PATH', 'C:\\xampp\\mysql\\bin\\mysqldump.exe'),
];
