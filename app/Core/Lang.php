<?php

declare(strict_types=1);

namespace App\Core;

/** Textos visibles de la interfaz, por clave. */
final class Lang
{
    private static ?array $texts = null;

    /** @param array<string, string|int> $values Sustituye {nombre} por su valor. */
    public static function get(string $key, array $values = []): string
    {
        self::$texts ??= require dirname(__DIR__, 2) . '/lang/es.php';
        $replacements = [];
        foreach ($values as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr(self::$texts[$key] ?? $key, $replacements);
    }
}
