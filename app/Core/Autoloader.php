<?php

declare(strict_types=1);

namespace App\Core;

final class Autoloader
{
    public static function register(string $appPath): void
    {
        spl_autoload_register(static function (string $class) use ($appPath): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
            $file = $appPath . DIRECTORY_SEPARATOR . $relativePath . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }
}

