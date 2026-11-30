<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $path): never
    {
        header('Location: ' . Security::url($path), true, 302);
        exit;
    }

    public static function abort(int $status, string $message): never
    {
        http_response_code($status);
        echo $message;
        exit;
    }
}

