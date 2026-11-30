<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function id(): ?int
    {
        $id = $_SESSION['_user_id'] ?? null;
        return is_numeric($id) ? (int) $id : null;
    }

    public static function user(): ?array
    {
        return is_array($_SESSION['_user'] ?? null) ? $_SESSION['_user'] : null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function login(array $user): void
    {
        unset($user['password_hash']);
        Security::regenerateSession();
        unset($_SESSION['_csrf_token']);
        Security::csrfToken();
        self::refresh($user);
    }

    public static function refresh(array $user): void
    {
        unset($user['password_hash']);
        $principal = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'locale' => (string) ($user['locale'] ?? 'es'),
            'roles' => array_values((array) ($user['roles'] ?? [])),
            'permissions' => array_values((array) ($user['permissions'] ?? [])),
        ];

        $_SESSION['_user_id'] = $principal['id'];
        $_SESSION['_user'] = $principal;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function hasRole(string $role): bool
    {
        $roles = self::user()['roles'] ?? [];
        return is_array($roles) && in_array($role, $roles, true);
    }

    public static function hasPermission(string $permission): bool
    {
        $permissions = self::user()['permissions'] ?? [];
        return is_array($permissions) && in_array($permission, $permissions, true);
    }
}

