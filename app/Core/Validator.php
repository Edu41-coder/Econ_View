<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->errors[$field][] = sprintf('%s es obligatorio.', $label);
        }

        return $this;
    }

    public function stringMax(string $field, mixed $value, int $max, string $label): self
    {
        if (is_string($value) && strlen($value) > $max) {
            $this->errors[$field][] = sprintf('%s no puede superar %d caracteres.', $label, $max);
        }

        return $this;
    }

    public function email(string $field, mixed $value, string $label): self
    {
        if (is_string($value) && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field][] = sprintf('%s no tiene un formato válido.', $label);
        }

        return $this;
    }

    public function minimum(string $field, mixed $value, int $minimum, string $label): self
    {
        if (is_string($value) && strlen($value) < $minimum) {
            $this->errors[$field][] = sprintf('%s debe tener al menos %d caracteres.', $label, $minimum);
        }

        return $this;
    }

    public function in(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field][] = sprintf('%s no contiene una opción válida.', $label);
        }

        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field][] = $message;
        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

