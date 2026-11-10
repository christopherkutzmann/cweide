<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, callable $callback): void
    {
        $this->add('GET', $path, $callback);
    }

    public function post(string $path, callable $callback): void
    {
        $this->add('POST', $path, $callback);
    }

    private function add(string $method, string $path, callable $callback): void
    {
        $path = '/' . trim($path, '/');

        $this->routes[$method][$path] = $callback;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');

        $callback = $this->routes[strtoupper($method)][$path] ?? null;

        if ($callback === null) {
            http_response_code(404);
            echo '404 - Seite nicht gefunden';
            return;
        }

        $callback();
    }
}