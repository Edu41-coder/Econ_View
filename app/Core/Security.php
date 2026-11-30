<?php

declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionPath = Config::get('session.path');
        if (!is_dir($sessionPath) && !mkdir($sessionPath, 0770, true) && !is_dir($sessionPath)) {
            throw new \RuntimeException('No se pudo crear el directorio privado de sesiones.');
        }

        session_save_path($sessionPath);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name((string) Config::get('session.name'));
        session_set_cookie_params([
            'lifetime' => (int) Config::get('session.lifetime'),
            'path' => self::cookiePath(),
            'domain' => '',
            'secure' => (bool) Config::get('session.secure'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new \RuntimeException('No se pudo iniciar la sesión.');
        }

        if (!isset($_SESSION['_created_at'])) {
            $_SESSION['_created_at'] = time();
        }
    }

    public static function regenerateSession(): void
    {
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('No se pudo renovar el identificador de sesión.');
        }

        $_SESSION['_created_at'] = time();
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function validateCsrf(?string $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        return is_string($sessionToken) && $sessionToken !== '' && is_string($token)
            && hash_equals($sessionToken, $token);
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $path = ''): string
    {
        return (string) Config::get('app.url') . '/' . ltrim($path, '/');
    }

    private static function cookiePath(): string
    {
        $urlPath = parse_url((string) Config::get('app.url'), PHP_URL_PATH);
        if (!is_string($urlPath) || $urlPath === '' || $urlPath === '/') {
            return '/';
        }

        return rtrim($urlPath, '/') . '/';
    }
}

