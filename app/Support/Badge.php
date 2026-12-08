<?php

namespace App\Support;

/**
 * De "Te vinden op RevRace"-badge (8-12-2026) die geverifieerde zaken op hun eigen site zetten.
 * Een gewone link met een plaatje, geen script: snel, geen cookies, en een link terug naar de
 * pagina van de zaak op RevRace.
 */
class Badge
{
    /** variant => [bestand, breedte, hoogte, alt] (bestanden zijn 2x zo groot voor scherpe schermen) */
    public const VARIANTS = [
        'licht' => ['licht.png', 150, 46, 'Te vinden op RevRace'],
        'donker' => ['donker.png', 150, 46, 'Te vinden op RevRace'],
        'klein' => ['klein.png', 104, 30, 'RevRace'],
    ];

    public static function snippet(array $shop, string $variant = 'licht'): string
    {
        [$file, $w, $h, $alt] = self::VARIANTS[$variant] ?? self::VARIANTS['licht'];

        return '<a href="' . PlatformData::shopUrl($shop) . '" title="' . e($shop['name']) . ' op RevRace">'
            . '<img src="' . url('images/badge/' . $file) . '" width="' . $w . '" height="' . $h . '" alt="' . $alt . '"></a>';
    }
}
