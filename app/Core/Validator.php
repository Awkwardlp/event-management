<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if (trim((string) $value) === '') {
            $this->errors[$field] = "{$label} wajib diisi.";
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $min, string $label): self
    {
        if (mb_strlen(trim($value)) < $min) {
            $this->errors[$field] = "{$label} minimal {$min} karakter.";
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $max, string $label): self
    {
        if (mb_strlen(trim($value)) > $max) {
            $this->errors[$field] = "{$label} maksimal {$max} karakter.";
        }
        return $this;
    }

    public function email(string $field, string $value, string $label = 'Email'): self
    {
        if ($value !== '' && filter_var(trim($value), FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = "Format {$label} tidak valid.";
        }
        return $this;
    }

    public function indonesianPhone(string $field, string $value, string $label = 'Nomor WhatsApp/HP'): self
    {
        $clean = preg_replace('/[\s\-\(\)]+/', '', trim($value));
        if ($clean === '' || !preg_match('/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/', (string) $clean)) {
            $this->errors[$field] = "Format {$label} harus nomor Indonesia yang valid (contoh: 081234567890).";
        }
        return $this;
    }

    public function matches(string $field, string $value, string $otherValue, string $label): self
    {
        if ($value !== $otherValue) {
            $this->errors[$field] = "{$label} tidak cocok.";
        }
        return $this;
    }

    public function numericRange(string $field, mixed $value, float $min, float $max, string $label): self
    {
        if (!is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            $this->errors[$field] = "{$label} harus berada di antara {$min} hingga {$max}.";
        }
        return $this;
    }

    public function inArray(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "Pilihan {$label} tidak valid.";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        if ($this->errors === []) {
            return null;
        }
        return (string) reset($this->errors);
    }
}
