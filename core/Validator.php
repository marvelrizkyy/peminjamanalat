<?php
declare(strict_types=1);

/**
 * Helper validasi input sisi server.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, ?string $value, string $label): self
    {
        if ($value === null || trim($value) === '') {
            $this->errors[$field] = "{$label} wajib diisi.";
        }
        return $this;
    }

    public function lengthBetween(string $field, string $value, int $min, int $max, string $label): self
    {
        $len = mb_strlen(trim($value), 'UTF-8');
        if ($len < $min || $len > $max) {
            $this->errors[$field] = "{$label} harus antara {$min} hingga {$max} karakter.";
        }
        return $this;
    }

    public function maxLength(string $field, ?string $value, int $max, string $label): self
    {
        if ($value !== null && mb_strlen($value, 'UTF-8') > $max) {
            $this->errors[$field] = "{$label} maksimal {$max} karakter.";
        }
        return $this;
    }

    public function username(string $field, string $value, string $label = 'Username'): self
    {
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $value)) {
            $this->errors[$field] = "{$label} harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.";
        }
        return $this;
    }

    public function phone(string $field, ?string $value, string $label = 'Nomor telepon'): self
    {
        $trimmed = trim((string) $value);
        if ($trimmed !== '' && !preg_match('/^[0-9+\-\s()]{7,15}$/', $trimmed)) {
            $this->errors[$field] = "{$label} tidak valid (7–15 karakter angka).";
        }
        return $this;
    }

    public function inEnum(string $field, string $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "Pilihan {$label} tidak valid.";
        }
        return $this;
    }

    public function minInt(string $field, mixed $value, int $min, string $label): self
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min) {
            $this->errors[$field] = "{$label} harus berupa bilangan bulat minimal {$min}.";
        }
        return $this;
    }

    public function date(string $field, string $value, string $label): self
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            $this->errors[$field] = "Format {$label} tidak valid (YYYY-MM-DD).";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }
}
