<?php

declare(strict_types=1);

namespace App\Core;

final class Flash
{
    public static function add(string $type, string $message, bool $autoDismiss = false): void
    {
        $_SESSION['_flash'][$type][] = $autoDismiss
            ? ['message' => $message, 'autoDismiss' => true]
            : $message;
    }

    public static function consume(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($messages) ? $messages : [];
    }
}

