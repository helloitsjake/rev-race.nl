<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Rijscholen uit de vinder (resources/data/rijscholen.json, CBR) plus hun status bij RevRace
 * (storage/app/beheer/rijschool-status.json): hoeveel aanvragen ze kregen en of ze van de site zijn
 * gehaald. Regel Jake (9-12-2026): een aanvraag gaat altijd door naar de gekozen school; betaalt een
 * school daarna niet, dan gaat hij van de site.
 */
class DrivingSchools
{
    private static ?array $schools = null;

    public static function all(): Collection
    {
        if (self::$schools === null) {
            $file = resource_path('data/rijscholen.json');
            self::$schools = is_file($file) ? (json_decode(file_get_contents($file), true)['schools'] ?? []) : [];
        }

        return collect(self::$schools);
    }

    public static function find(?string $nr): ?array
    {
        return $nr ? self::all()->firstWhere('rijschoolnummer', $nr) : null;
    }

    public static function statusPath(): string
    {
        return storage_path('app/beheer/rijschool-status.json');
    }

    public static function status(?string $nr = null): array
    {
        $all = JsonFile::read(self::statusPath());

        return $nr === null ? $all : ($all[$nr] ?? ['leads' => 0, 'removed' => false]);
    }

    public static function removedNumbers(): array
    {
        return array_keys(array_filter(self::status(), fn ($s) => ! empty($s['removed'])));
    }

    public static function isRemoved(string $nr): bool
    {
        return ! empty(self::status($nr)['removed']);
    }

    /** Telt een aanvraag en geeft het nieuwe aantal terug. */
    public static function countLead(string $nr): int
    {
        $n = 0;
        JsonFile::update(self::statusPath(), function (array $all) use ($nr, &$n) {
            $all[$nr] = ($all[$nr] ?? ['leads' => 0, 'removed' => false]);
            $n = ++$all[$nr]['leads'];

            return $all;
        });

        return $n;
    }

    public static function setRemoved(string $nr, bool $removed): void
    {
        JsonFile::update(self::statusPath(), function (array $all) use ($nr, $removed) {
            $all[$nr] = ($all[$nr] ?? ['leads' => 0]) + ['removed' => false];
            $all[$nr]['removed'] = $removed;
            $all[$nr]['removed_at'] = $removed ? now()->toIso8601String() : null;

            return $all;
        });
    }

    /** Actieve leadpartner bij dit rijschoolnummer, of null. */
    public static function partner(string $nr): ?array
    {
        return SchoolPartners::all()->first(fn ($p) => ($p['rijschoolnummer'] ?? null) === $nr && $p['status'] === 'active');
    }
}
