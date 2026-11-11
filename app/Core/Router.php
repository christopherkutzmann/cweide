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
        $method = strtoupper($method);

        $this->routes[$method][$path] = $callback;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $path = '/' . trim($path, '/');
        $method = strtoupper($method);

        // Prüfen, ob der Pfad überhaupt registriert ist.
        if (!isset($this->routesByPath()[$path])) {
            http_response_code(404);
            echo '404 - Seite nicht gefunden';
            return;
        }

        // Prüfen, ob die HTTP-Methode für diesen Pfad erlaubt ist.
        if (!isset($this->routes[$method][$path])) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_keys($this->routesByPath()[$path])));
            echo '405 - Methode nicht erlaubt';
            return;
        }

        $callback = $this->routes[$method][$path];

        $callback();
    }

    private function routesByPath(): array
    {
        $routes = [];

        foreach ($this->routes as $method => $paths) {
            foreach ($paths as $path => $callback) {
                $routes[$path][] = $method;
            }
        }

        return $routes;
    }
}
