<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $values = [];

    public static function initialize(string $rootPath): void
    {
        Env::load($rootPath . DIRECTORY_SEPARATOR . '.env');

        $app = require $rootPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
        $database = require $rootPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

        self::$values = [
            'app' => $app,
            'database' => $database,
            'session' => [
                'name' => Env::get('SESSION_NAME', 'econ_view_session'),
                'lifetime' => Env::int('SESSION_LIFETIME', 7200),
                'secure' => Env::bool('SESSION_SECURE', false),
                'path' => $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions',
            ],
        ];

        self::validate();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$values;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    private static function validate(): void
    {
        $requiredDatabaseValues = ['host', 'port', 'database', 'username', 'charset'];
        foreach ($requiredDatabaseValues as $name) {
            $value = self::get('database.' . $name);
            if ($value === null || $value === '') {
                throw new \RuntimeException('Falta la configuración de base de datos: DB_' . strtoupper($name));
            }
        }

        if (!in_array(self::get('app.env'), ['development', 'testing', 'production'], true)) {
            throw new \RuntimeException('APP_ENV debe ser development, testing o production.');
        }

        if (self::get('session.lifetime') < 300) {
            throw new \RuntimeException('SESSION_LIFETIME debe ser al menos 300 segundos.');
        }

        if (self::get('app.env') === 'production') {
            $appKey = (string) self::get('app.key', '');
            if (strlen($appKey) < 32) {
                throw new \RuntimeException('APP_KEY debe contener al menos 32 caracteres en producción.');
            }

            if (self::get('app.debug')) {
                throw new \RuntimeException('APP_DEBUG debe estar desactivado en producción.');
            }

            if (!self::get('session.secure')) {
                throw new \RuntimeException('SESSION_SECURE debe estar activado en producción.');
            }

            if (!str_starts_with((string) self::get('app.url'), 'https://')) {
                throw new \RuntimeException('APP_URL debe usar HTTPS en producción.');
            }
        }
    }
}

