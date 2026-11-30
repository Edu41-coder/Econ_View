<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\HttpException;
use App\Models\User;

final class AuthService
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300;

    public function login(string $email, string $password): bool
    {
        $this->checkRateLimit();

        $users = new User();
        $user = $users->findByEmail($email);
        $passwordValid = $user !== null
            && password_verify($password, (string) $user['password_hash']);
        $valid = $passwordValid && $user['status'] === 'active';

        if (!$valid) {
            $this->recordFailedAttempt();
            $this->runDummyPasswordCheck($user, $password);
            Flash::add('error', 'Correo electrónico o contraseña incorrectos.');
            return false;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $users->updatePassword((int) $user['id'], $password);
        }

        $user['roles'] = $users->rolesFor((int) $user['id']);
        $user['permissions'] = $users->permissionsFor((int) $user['id']);
        $users->recordSuccessfulLogin((int) $user['id']);
        Auth::login($user);
        unset($_SESSION['_login_failures']);
        return true;
    }

    public function logout(): void
    {
        Auth::logout();
    }

    private function checkRateLimit(): void
    {
        $failures = $_SESSION['_login_failures'] ?? null;
        if (!is_array($failures)) {
            return;
        }

        $since = time() - (int) ($failures['first_at'] ?? time());
        if (($failures['count'] ?? 0) >= self::MAX_ATTEMPTS && $since < self::LOCKOUT_SECONDS) {
            throw new HttpException('Demasiados intentos. Espera cinco minutos antes de volver a intentar.', 429);
        }

        if ($since >= self::LOCKOUT_SECONDS) {
            unset($_SESSION['_login_failures']);
        }
    }

    private function recordFailedAttempt(): void
    {
        $failures = $_SESSION['_login_failures'] ?? ['count' => 0, 'first_at' => time()];
        $failures['count'] = (int) $failures['count'] + 1;
        $_SESSION['_login_failures'] = $failures;
    }

    private function runDummyPasswordCheck(?array $user, string $password): void
    {
        if ($user === null) {
            password_verify($password, '$2y$12$7dO5aLZxj9cYwU2C5tP8j.N6JQ7v7u3L8OQJbYQZVJjv4wqF3dGne');
        }
    }
}

