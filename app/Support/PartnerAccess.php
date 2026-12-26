<?php

namespace App\Support;

/**
 * Privélink naar het partneroverzicht (plan 2027, 26-12-2026). Geen account en geen wachtwoord: een
 * lange willekeurige link (128 bits) per partner, die Jake vanuit /beheer stuurt en daar ook kan
 * vervangen als hij uitlekt. storage/app/beheer/partner-links.json: token => kind, ref.
 * kind 'school' (ref = id uit SchoolPartners) of 'dealer' (ref = zaaksleutel uit ShopStats).
 */
class PartnerAccess
{
    public static function path(): string
    {
        return storage_path('app/beheer/partner-links.json');
    }

    public static function token(string $kind, string $ref): string
    {
        foreach (JsonFile::read(self::path()) as $t => $row) {
            if ($row['kind'] === $kind && $row['ref'] === $ref) {
                return $t;
            }
        }
        $t = bin2hex(random_bytes(16));
        JsonFile::update(self::path(), function (array $all) use ($t, $kind, $ref) {
            $all[$t] = ['kind' => $kind, 'ref' => $ref, 'at' => now()->toIso8601String()];

            return $all;
        });

        return $t;
    }

    public static function url(string $kind, string $ref): string
    {
        return route('partner.dashboard', self::token($kind, $ref));
    }

    public static function resolve(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{32}$/', $token) ? (JsonFile::read(self::path())[$token] ?? null) : null;
    }

    /** Oude link ongeldig maken en een nieuwe geven. */
    public static function rotate(string $token): ?string
    {
        $row = self::resolve($token);
        if (! $row) {
            return null;
        }
        JsonFile::update(self::path(), function (array $all) use ($token) {
            unset($all[$token]);

            return $all;
        });

        return self::token($row['kind'], $row['ref']);
    }
}
