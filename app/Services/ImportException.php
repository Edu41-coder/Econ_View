<?php

declare(strict_types=1);

namespace App\Services;

/** Error de importación que se puede mostrar al usuario. */
final class ImportException extends \RuntimeException
{
    public function __construct(private readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
