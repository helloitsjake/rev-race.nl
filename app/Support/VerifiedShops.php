<?php

namespace App\Support;

/**
 * Zaken die hun vermelding geclaimd hebben en door Jake zijn goedgekeurd (8-12-2026). Die krijgen
 * het vinkje "Geverifieerd" op de site. Bewust geen hogere plek in lijsten: dat is later iets
 * voor de betaalde partnerplek.
 */
class VerifiedShops
{
    private static ?array $cache = null;

    public static function path(): string
    {
        return storage_path('app/beheer/geverifieerd.json');
    }

    public static function all(): array
    {
        return self::$cache ??= JsonFile::read(self::path());
    }

    public static function has(array|string $shop): bool
    {
        $key = is_array($shop) ? ShopStats::key($shop) : $shop;

        return isset(self::all()[$key]);
    }

    public static function add(string $key, array $claim): void
    {
        JsonFile::update(self::path(), function (array $all) use ($key, $claim) {
            $all[$key] = [
                'claim' => $claim['id'],
                'name' => trim(($claim['first_name'] ?? '') . ' ' . ($claim['last_name'] ?? '')),
                'at' => now()->toIso8601String(),
            ];

            return $all;
        });
        self::$cache = null;
    }

    /** Dealer Pro (plan 2027; was premium van 9-12-2026): uitgelicht en bovenaan, zie Plans. */
    public static function isPremium(array|string $shop): bool
    {
        $key = is_array($shop) ? ShopStats::key($shop) : $shop;

        return ! empty(self::all()[$key]['premium']);
    }

    public static function togglePremium(string $key): void
    {
        // Buiten het schrijfslot berekenen: Plans leest dit bestand ook (flock zou op zichzelf wachten).
        $change = self::isPremium($key) ? Plans::stop() : Plans::start('dealer');
        JsonFile::update(self::path(), function (array $all) use ($key, $change) {
            if (isset($all[$key])) {
                $all[$key] = array_merge($all[$key], $change);
            }

            return $all;
        });
        self::$cache = null;
    }

    public static function remove(string $key): void
    {
        JsonFile::update(self::path(), function (array $all) use ($key) {
            unset($all[$key]);

            return $all;
        });
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
