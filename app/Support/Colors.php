<?php

namespace App\Support;

/** Small colour helpers: hex checks, mixing (for emails, which cannot use CSS variables) and WCAG contrast. */
class Colors
{
    public const DEFAULTS = ['primary' => '#6B1F2A', 'accent' => '#C9A25B', 'background' => '#FAF3E3', 'dark' => '#2B1810'];

    public static function isHex(?string $value): bool
    {
        return is_string($value) && (bool) preg_match('/^#[0-9A-Fa-f]{6}$/', $value);
    }

    /** @return array{0:int,1:int,2:int} */
    public static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** Mix: $ratio of $a with the remainder of $b. */
    public static function mix(string $a, string $b, float $ratio): string
    {
        [$ar, $ag, $ab] = self::rgb($a);
        [$br, $bg, $bb] = self::rgb($b);
        $f = fn ($x, $y) => (int) round($x * $ratio + $y * (1 - $ratio));

        return sprintf('#%02X%02X%02X', $f($ar, $br), $f($ag, $bg), $f($ab, $bb));
    }

    public static function luminance(string $hex): float
    {
        $c = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /** WCAG contrast ratio, 1 to 21. 4.5 or more is comfortable for normal text. */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }
}
