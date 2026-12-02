<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * New input must be a Pakistani mobile number: 03XXXXXXXXX (11 digits), +923XXXXXXXXX or 923XXXXXXXXX.
 * Spaces and dashes are tolerated and ignored; letters and other symbols are refused.
 * Saved as 03XXXXXXXXX. normalize() and digits() stay lenient so old records (including landlines) still display.
 */
class PakistaniPhone implements ValidationRule
{
    /** Strip formatting and return digits only, e.g. "+92 301-8160621" => "923018160621". */
    public static function digits(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value);

        return str_starts_with($digits, '0092') ? substr($digits, 2) : $digits;
    }

    /** Normalise to local format: 03018160621. */
    public static function normalize(string $value): string
    {
        $digits = self::digits($value);

        return str_starts_with($digits, '92') ? '0'.substr($digits, 2) : $digits;
    }

    /** 92XXXXXXXXXX for wa.me links, from any stored format. */
    public static function international(string $value): string
    {
        $local = self::normalize($value);

        return str_starts_with($local, '0') ? '92'.substr($local, 1) : $local;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $raw = trim((string) $value);
        $ok = preg_match('/^\+?[0-9][0-9\s\-]*$/', $raw) === 1
            && ! str_starts_with(preg_replace('/\D+/', '', $raw), '0092') // 0092 is not an accepted format
            && preg_match('/^03\d{9}$/', self::normalize($raw)) === 1
            && (str_starts_with($raw, '0') || str_starts_with($raw, '+92') || str_starts_with($raw, '92'));

        if (! $ok) {
            $fail('Please enter a Pakistani mobile number: 11 digits starting with 03 (example 03011234567), or +923011234567.');
        }
    }
}
