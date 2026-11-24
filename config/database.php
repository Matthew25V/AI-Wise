<?php

declare(strict_types=1);

return [
    'host' => (string) env_val('DB_HOST', '127.0.0.1'),
    'port' => (int) env_val('DB_PORT', 3306),
    'database' => (string) env_val('DB_NAME', 'aiwise_db'),
    'username' => (string) env_val('DB_USER', 'root'),
    'password' => (string) env_val('DB_PASS', ''),
    'charset' => (string) env_val('DB_CHARSET', 'utf8mb4'),
];
