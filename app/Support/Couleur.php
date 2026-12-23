<?php

namespace App\Support;

/**
 * Calculs sur des couleurs hexadecimales (#rrggbb) : melange, teinte/saturation/luminosite, contraste.
 */
final class Couleur
{
    public static function valide(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1;
    }

    /** @return array{0:int,1:int,2:int} */
    public static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    public static function hex(int $r, int $g, int $b): string
    {
        $c = fn (int $v) => str_pad(dechex(max(0, min(255, $v))), 2, '0', STR_PAD_LEFT);

        return '#' . $c($r) . $c($g) . $c($b);
    }

    /**
     * Teinte (0-360), saturation (0-1), luminosite (0-1).
     *
     * @return array{0:float,1:float,2:float}
     */
    public static function hsl(string $hex): array
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, self::rgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;

        if ($max === $min) {
            return [0.0, 0.0, $l];
        }

        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match (true) {
            $max === $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
            $max === $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };

        return [$h * 60, $s, $l];
    }

    /** Melange $a avec $b : $t = 0 donne $a, $t = 1 donne $b. */
    public static function melanger(string $a, string $b, float $t): string
    {
        [$r1, $g1, $b1] = self::rgb($a);
        [$r2, $g2, $b2] = self::rgb($b);

        return self::hex(
            (int) round($r1 + ($r2 - $r1) * $t),
            (int) round($g1 + ($g2 - $g1) * $t),
            (int) round($b1 + ($b2 - $b1) * $t)
        );
    }

    public static function eclaircir(string $hex, float $t): string
    {
        return self::melanger($hex, '#ffffff', $t);
    }

    public static function assombrir(string $hex, float $t): string
    {
        return self::melanger($hex, '#000000', $t);
    }

    /** Rapport de contraste WCAG entre deux couleurs (1 a 21). */
    public static function contraste(string $a, string $b): float
    {
        $l1 = self::luminance($a);
        $l2 = self::luminance($b);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
