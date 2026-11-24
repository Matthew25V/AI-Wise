<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/app/bootstrap.php';

start_secure_session();
send_security_headers();

$router = new \App\Core\Router();
$registerRoutes = require BASE_PATH . '/routes/web.php';
$registerRoutes($router);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = current_path();

$router->dispatch($method, $path);
