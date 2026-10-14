<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function required(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value === '') {
            $this->fail($field, $label . ' is required.');
        }
        return $this;
    }

    public function email(string $field, string $label = 'Email address'): self
    {
        $value = $this->value($field);
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->fail($field, 'Enter a valid email address.');
        }
        return $this;
    }

    public function max(string $field, int $max, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) > $max) {
            $this->fail($field, $label . ' must be at most ' . $max . ' characters.');
        }
        return $this;
    }

    public function min(string $field, int $min, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->fail($field, $label . ' must be at least ' . $min . ' characters.');
        }
        return $this;
    }

    public function confirmed(string $field, string $confirmation, string $label = 'Password'): self
    {
        if ($this->value($field) !== $this->value($confirmation)) {
            $this->fail($confirmation, $label . ' confirmation does not match.');
        }
        return $this;
    }

    public function accepted(string $field, string $message = 'You must accept the terms to continue.'): self
    {
        $value = $this->data[$field] ?? null;
        if (!in_array($value, ['1', 'on', 'true', true, 1], true)) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function companyName(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match("/^[\\p{L}\\p{M}0-9 .,&'()\\-\\/+]+$/u", $value)) {
            $this->fail($field, $label . ' contains invalid characters.');
        }
        return $this;
    }

    public function englishCompanyName(string $field): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (preg_match('/\p{Arabic}/u', $value)) {
            $this->fail($field, 'English company name cannot contain Arabic letters.');
            return $this;
        }
        if (!preg_match("/^[A-Za-z0-9 .,&'()\\-\\/+]+$/", $value) || !preg_match('/[A-Za-z]/', $value)) {
            $this->fail($field, 'Enter a valid English company name.');
        }
        return $this;
    }

    public function arabicCompanyName(string $field): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match('/\p{Arabic}/u', $value)) {
            $this->fail($field, 'Arabic company name must include Arabic letters.');
            return $this;
        }
        if (!preg_match("/^[\\p{Arabic}\\p{L}\\p{M}0-9 .,&'()\\-\\/+]+$/u", $value)) {
            $this->fail($field, 'Arabic company name contains invalid characters.');
        }
        return $this;
    }

    public function personName(string $field, string $label = 'Contact person name'): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match("/^[\\p{L}\\p{M} .'\\-]+$/u", $value)) {
            $this->fail($field, $label . ' may contain letters, spaces, hyphens, and apostrophes only.');
        }
        return $this;
    }

    public function addressText(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (mb_strlen($value) < 3) {
            $this->fail($field, $label . ' is too short.');
            return $this;
        }
        if (!preg_match("/^[\\p{L}\\p{M}0-9 .,#'\\-\\/]+$/u", $value)) {
            $this->fail($field, $label . ' contains invalid characters.');
        }
        return $this;
    }

    public function arabicAddress(string $field, string $label = 'Arabic address'): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match('/\p{Arabic}/u', $value)) {
            $this->fail($field, $label . ' must include Arabic letters.');
            return $this;
        }
        if (!preg_match("/^[\\p{Arabic}\\p{L}\\p{M}\\p{N} .,،#'():\\-\\/]+$/u", $value)) {
            $this->fail($field, $label . ' contains invalid characters.');
        }
        return $this;
    }

    public function digits(string $field, int $length, string $label): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        $pattern = '/^\d{' . $length . '}$/';
        if (!preg_match($pattern, $value)) {
            $this->fail($field, $label . ' must be exactly ' . $length . ' digits.');
        }
        return $this;
    }

    public function digitRange(string $field, int $min, int $max, string $label): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (!preg_match('/^\d+$/', $value) || strlen($value) < $min || strlen($value) > $max) {
            $this->fail($field, $label . ' must contain ' . $min . '–' . $max . ' digits.');
        }
        return $this;
    }

    public function country(string $field): self
    {
        $value = $this->value($field);
        $allowed = ['SA', 'AE', 'KW', 'BH', 'OM', 'QA'];
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->fail($field, 'Select a valid country.');
        }
        return $this;
    }

    public function vatNumber(string $field, bool $required): self
    {
        $value = $this->value($field);
        if ($value === '') {
            if ($required) {
                $this->fail($field, 'VAT registration number is required when the organization is VAT-registered.');
            }
            return $this;
        }
        if (!preg_match('/^3\d{13}3$/', $value)) {
            $this->fail($field, 'VAT number must be 15 digits, starting and ending with 3.');
        }
        return $this;
    }

    public function password(string $field = 'password'): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (strlen($value) < 8) {
            $this->fail($field, 'Password must be at least 8 characters.');
        } elseif (!preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value)) {
            $this->fail($field, 'Password must include at least one letter and one number.');
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $message): self
    {
        $value = $this->value($field);
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function fail(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }
}