<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\Middleware;

final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    public function dispatch(Request $request): void
    {
        $route = $this->findRoute($request->method(), $request->path());
        if ($route === null) {
            throw new HttpException('Página no encontrada.', 404);
        }

        $request->validateCsrf();
        $request->setRouteParameters($route['parameters']);
        foreach ($route['middleware'] as $middleware) {
            if (!$middleware instanceof Middleware) {
                throw new \RuntimeException('Un middleware de ruta no es válido.');
            }
            $middleware->handle($request);
        }

        [$class, $method] = $route['handler'];
        if (!class_exists($class) || !method_exists($class, $method)) {
            throw new \RuntimeException('La ruta está asociada a un controlador no válido.');
        }

        (new $class($request))->{$method}();
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        if (count($handler) !== 2) {
            throw new \InvalidArgumentException('El controlador debe contener clase y método.');
        }

        $normalizedPath = $this->normalize($path);
        $this->routes[$method][] = [
            'path' => $normalizedPath,
            'pattern' => $this->pattern($normalizedPath),
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    private function normalize(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        return $path === '/' ? $path : rtrim($path, '/');
    }

    private function findRoute(string $method, string $path): ?array
    {
        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['pattern'], $path, $matches) !== 1) {
                continue;
            }

            $route['parameters'] = array_filter(
                $matches,
                static fn (mixed $value, int|string $key): bool => is_string($key) && $value !== '',
                ARRAY_FILTER_USE_BOTH,
            );
            return $route;
        }

        return null;
    }

    private function pattern(string $path): string
    {
        $quoted = preg_quote($path, '#');
        $pattern = preg_replace('/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/', '(?P<$1>[0-9]+)', $quoted);
        return '#^' . $pattern . '$#';
    }
}

