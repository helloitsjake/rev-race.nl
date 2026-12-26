<?php

namespace App\Support;

/**
 * Abonnementen voor partners (plan 2027, Jake 26-12-2026): Topper in je regio en Dealer Pro, zie
 * config/leads.php. Een abonnement is alleen een prominente plek, nooit inbegrepen aanvragen. Met
 * intro_slots > 0 krijgen de eerste partners een introductieprijs (staat uit).
 * Bij het aanzetten in /beheer leggen we prijs en startdatum vast, zodat het factuuroverzicht klopt
 * ook als de prijzen later veranderen.
 */
class Plans
{
    public static function get(string $kind): array
    {
        return config('leads.plans.' . $kind);
    }

    /** Hoeveel introductieplekken zijn al vergeven. */
    public static function introTaken(string $kind): int
    {
        if (self::get($kind)['intro_slots'] < 1) {
            return 0;
        }
        $intro = self::get($kind)['intro_price'];
        $rows = $kind === 'school' ? SchoolPartners::all()->all() : VerifiedShops::all();

        return collect($rows)->filter(fn ($r) => ! empty($r['premium']) && (int) ($r['plan_price'] ?? 0) === $intro)->count();
    }

    public static function introLeft(string $kind): int
    {
        return max(0, self::get($kind)['intro_slots'] - self::introTaken($kind));
    }

    /** Prijs per maand voor wie nu instapt. */
    public static function currentPrice(string $kind): int
    {
        return self::introLeft($kind) > 0 ? self::get($kind)['intro_price'] : self::get($kind)['price'];
    }

    /** Velden die we vastleggen als het abonnement aangaat (of leeg bij uitzetten). */
    public static function start(string $kind): array
    {
        return ['premium' => true, 'plan_price' => self::currentPrice($kind), 'premium_since' => now()->toIso8601String()];
    }

    public static function stop(): array
    {
        return ['premium' => false, 'plan_price' => null, 'premium_until' => now()->toIso8601String()];
    }

    public static function eur(int|float $n): string
    {
        return '€ ' . number_format($n, 0, ',', '.');
    }
}
