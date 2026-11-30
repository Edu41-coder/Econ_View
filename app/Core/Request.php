<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $routeParameters = [];

    public function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }

        return $method;
    }

    public function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $basePath = parse_url((string) Config::get('app.url'), PHP_URL_PATH);

        if (is_string($basePath) && $basePath !== '' && str_starts_with((string) $path, $basePath)) {
            $path = substr((string) $path, strlen($basePath));
        }

        $path = '/' . ltrim((string) $path, '/');
        return $path === '/' ? $path : rtrim($path, '/');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    public function parameter(string $key, mixed $default = null): mixed
    {
        return $this->routeParameters[$key] ?? $default;
    }

    public function setRouteParameters(array $parameters): void
    {
        $this->routeParameters = $parameters;
    }

    public function isStateChanging(): bool
    {
        return in_array($this->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    public function validateCsrf(): void
    {
        $token = $this->post('_token');
        if (
            $this->isStateChanging()
            && !Security::validateCsrf(is_string($token) ? $token : null)
        ) {
            throw new HttpException('La solicitud ha caducado o no es válida. Recarga la página.', 403);
        }
    }
}

