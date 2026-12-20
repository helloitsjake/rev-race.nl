<?php

namespace App\Support;

/**
 * Titles en descriptions die passen (20-12-2026). Google kapt een title af rond 60 tekens en een
 * description rond 155. Geef kandidaten van rijk naar kaal; de eerste die past wint. Past er geen,
 * dan de laatste, ingekort op een woordgrens.
 */
class SeoText
{
    public const TITLE = 60;

    public const DESCRIPTION = 155;

    /** @param  list<string|null>  $candidates */
    public static function fit(array $candidates, int $max): string
    {
        $candidates = array_values(array_filter($candidates, fn ($c) => $c !== null && $c !== ''));
        foreach ($candidates as $c) {
            if (mb_strlen($c) <= $max) {
                return $c;
            }
        }
        $last = end($candidates) ?: '';
        $cut = mb_substr($last, 0, $max - 1);

        return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ') ?: $max - 1), ' ,.:;-') . '…';
    }

    /** Elke kandidaat eerst met merknaam erachter, dan zonder: een rijkere title gaat voor "| RevRace". */
    public static function title(array $candidates, string $sep = ' | '): string
    {
        $withBrand = [];
        foreach (array_filter($candidates) as $c) {
            $withBrand[] = $c . $sep . 'RevRace';
            $withBrand[] = $c;
        }

        return self::fit($withBrand, self::TITLE);
    }

    public static function description(array $candidates): string
    {
        return self::fit($candidates, self::DESCRIPTION);
    }

    /** "1 motorzaak", "3 motorzaken". */
    public static function count(int $n, string $one, string $many): string
    {
        return $n . ' ' . ($n === 1 ? $one : $many);
    }
}
