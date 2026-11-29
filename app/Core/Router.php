<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, array{0:class-string,1:string}>> */
    private array $routes = ['GET' => [], 'POST' => [], 'PUT' => [], 'PATCH' => [], 'DELETE' => []];

    public function get(string $path, array $action): void
    {
        $this->map('GET', $path, $action);
    }

    public function post(string $path, array $action): void
    {
        $this->map('POST', $path, $action);
    }

    private function map(string $method, string $path, array $action): void
    {
        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        } else {
            $path = '/';
        }
        $this->routes[$method][$path] = $action;
    }

    public function dispatch(Request $request): void
    {
        // The payment webhook is called by Moyasar's server (no browser session); it is checked by its own secret.
        // The phone photo upload (/scan) has no session either; its secret 40-character link is the check.
        if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !in_array($request->path, ['/billing/webhook', '/scan'], true)) {
            Csrf::assert();
        }

        $action = $this->routes[$request->method][$request->path] ?? null;
        if ($action === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Page not found'], 'layouts/auth');
            return;
        }

        [$class, $method] = $action;
        $controller = new $class();
        $controller->{$method}($request);
    }
}
