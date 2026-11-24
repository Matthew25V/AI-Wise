<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight native PHP HTTP router supporting GET/POST routes and named path parameters.
 */
class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, handler: callable|array}>> */
    private array $routes = [
        'GET' => [],
        'POST' => [],
    ];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->addRoute('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): void
    {
        $this->addRoute('POST', $pattern, $handler);
    }

    private function addRoute(string $method, string $pattern, callable|array $handler): void
    {
        $normalized = $pattern === '/' ? '/' : rtrim($pattern, '/');
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $matches): string {
            return '(?P<' . $matches[1] . '>[^/]+)';
        }, $normalized);
        $this->routes[$method][] = [
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        if (!isset($this->routes[$method])) {
            abort_error(405);
        }

        if ($method === 'POST') {
            $limiter = new \App\Services\RateLimiterService();
            $ip = \App\Services\RateLimiterService::clientIp();
            $rl = $limiter->hit('http_post', $ip, 120, 60, 30);
            if (!$rl['allowed']) {
                if (PHP_SAPI !== 'cli' && !headers_sent()) {
                    header('Retry-After: ' . $rl['retry_after']);
                }
                \App\Services\AuditService::log(current_user()['id'] ?? null, 'rate_limit_exceeded', "HTTP POST flood limit exceeded from {$ip}", [
                    'retry_after' => $rl['retry_after'],
                    'hits' => $rl['hits'],
                ]);
                abort_error(429, 'Too many requests submitted in a short period. Please wait ' . $rl['retry_after'] . ' seconds and try again.');
            }
            verify_csrf();
        }

        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = $val;
                    }
                }
                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        abort_error(404);
    }

    private function invokeHandler(callable|array $handler, array $params): void
    {
        if (is_array($handler) && count($handler) === 2) {
            [$class, $action] = $handler;
            $controller = new $class();
            $controller->$action(...array_values($params));
            return;
        }
        $handler(...array_values($params));
    }
}
