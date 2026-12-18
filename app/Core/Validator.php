<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function required(string $field, mixed $value): self
    {
        if (!is_string($value) || trim($value) === '') {
            $this->errors[$field] = ucfirst($field) . ' is required.';
        }

        return $this;
    }

    public function email(string $field, mixed $value): self
    {
        if (
            !is_string($value)
            || !filter_var($value, FILTER_VALIDATE_EMAIL)
        ) {
            $this->errors[$field] = 'Enter a valid email address.';
        }

        return $this;
    }

    public function min(
        string $field,
        mixed $value,
        int $length
    ): self {
        if (
            !is_string($value)
            || strlen($value) < $length
        ) {
            $this->errors[$field] =
                ucfirst($field) . " must contain at least {$length} characters.";
        }

        return $this;
    }

    public function max(
        string $field,
        mixed $value,
        int $length
    ): self {
        if (
            !is_string($value)
            || strlen($value) > $length
        ) {
            $this->errors[$field] =
                ucfirst($field) . " cannot exceed {$length} characters.";
        }

        return $this;
    }

    public function matches(
        string $field,
        mixed $value,
        mixed $other
    ): self {
        if (!is_string($value) || !is_string($other) || $value !== $other) {
            $this->errors[$field] = 'The passwords do not match.';
        }

        return $this;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }
}