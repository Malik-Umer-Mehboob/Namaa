<?php

declare(strict_types=1);

namespace App\Services;

final class PhoneNormalizer
{
    public static function normalize(string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '966')) {
            $local = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $local = substr($digits, 1);
        } else {
            $local = $digits;
        }

        if (!preg_match('/^5\d{8}$/', $local)) {
            return null;
        }

        return '+966' . $local;
    }
}
