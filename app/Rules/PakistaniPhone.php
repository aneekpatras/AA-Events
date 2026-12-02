<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts Pakistani mobile numbers (0301-8160621, +92 301 8160621, 923018160621, 0092...)
 * and Lahore landlines (042-xxxxxxxx). Spaces and dashes are ignored.
 */
class PakistaniPhone implements ValidationRule
{
    /** Strip formatting and return digits only, e.g. "+92 301-8160621" => "923018160621". */
    public static function digits(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value);

        return str_starts_with($digits, '0092') ? substr($digits, 2) : $digits;
    }

    /** Normalise to local format: 03018160621 (or 04235761234). */
    public static function normalize(string $value): string
    {
        $digits = self::digits($value);

        return str_starts_with($digits, '92') ? '0'.substr($digits, 2) : $digits;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $local = self::normalize((string) $value);

        $isMobile = (bool) preg_match('/^03\d{9}$/', $local);
        $isLahoreLandline = (bool) preg_match('/^042\d{8}$/', $local);

        if (! $isMobile && ! $isLahoreLandline) {
            $fail('Please enter a valid Pakistani phone number, for example 0301-1234567.');
        }
    }
}
