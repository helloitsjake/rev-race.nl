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

    /*
     * Pagina's per plaats en per school (20-12-2026, keuze Jake: plaats + school). Een school die van de
     * site is gehaald, krijgt een 301 naar zijn plaatspagina; de plaatspagina blijft zolang er in die
     * plaats nog een actieve school is.
     */

    /** Alleen scholen die niet van de site zijn gehaald. */
    public static function active(): Collection
    {
        $removed = self::removedNumbers();

        return self::all()->reject(fn ($s) => in_array($s['rijschoolnummer'] ?? null, $removed, true))->values();
    }

    public static function citySlug(array $s): string
    {
        return \Illuminate\Support\Str::slug($s['city']);
    }

    public static function slug(array $s): string
    {
        return \Illuminate\Support\Str::slug($s['name']);
    }

    public static function url(array $s): string
    {
        return route('schools.show', [self::citySlug($s), self::slug($s)]);
    }

    public static function cityUrl(array $s): string
    {
        return route('schools.city', self::citySlug($s));
    }

    public static function findBySlugs(string $city, string $school): ?array
    {
        return self::all()->first(fn ($s) => self::citySlug($s) === $city && self::slug($s) === $school);
    }

    /** Actieve scholen per plaats-slug: [slug => ['city', 'province', 'schools']]. */
    public static function cities(): Collection
    {
        return self::active()->groupBy(fn ($s) => self::citySlug($s))
            ->map(fn ($g, $slug) => ['slug' => $slug, 'city' => $g->first()['city'], 'province' => $g->first()['province'] ?? null, 'schools' => $g->values()])
            ->sortBy('city')->values()->keyBy('slug');
    }

    /** AVD/AVB-cijfers die we tonen: pas vanaf 10 examens. */
    public static function exam(array $s, string $kind): ?array
    {
        $x = $s['motor'][$kind] ?? null;

        return $x && ($x['exams'] ?? 0) >= \App\Http\Controllers\FinderController::MIN_EXAMS && $x['pass'] !== null ? $x : null;
    }

    /** Item voor de motorkaart (_place-row), gedeeld door de vinder en de plaatspagina's. */
    public static function mapItem(array $s, array $premium): array
    {
        $pct = fn ($x) => round($x * 100) . '%';
        $avd = self::exam($s, 'AVD');
        $avb = self::exam($s, 'AVB');
        $above = $avd && $avd['loc_avg'] !== null && $avd['pass'] >= $avd['loc_avg'];
        $isPremium = in_array($s['rijschoolnummer'] ?? null, $premium, true);
        $url = config('leads.enabled') && ! empty($s['rijschoolnummer']) ? self::url($s) : null;

        return [
            'kind' => $above ? 'official' : 'motorzaak',
            'kind_label' => ($isPremium ? 'RevRace-partner · ' : '') . ($above ? 'Motorrijschool · boven gemiddeld' : 'Motorrijschool'),
            'partner' => $isPremium,
            'name' => $s['name'],
            'street' => $s['street'] ?? null,
            'postcode' => $s['postcode'] ?? null,
            'city' => $s['city'],
            'province' => $s['province'] ?? null,
            'lat' => $s['lat'],
            'lon' => $s['lon'],
            // Leadmachine (9-12-2026, Jake): nooit naar de site van de rijschool, alles gaat naar onze eigen pagina.
            'url' => $url,
            'action' => $url ? [$url . '#rijschool', 'Vraag een proefles aan'] : null,
            'sort' => ($isPremium ? -1000000 : 0) + ($above ? 0 : 1) * 100000 - ($s['motor']['AVD']['exams'] ?? 0),
            'extra' => $avd
                ? 'AVD ' . $pct($avd['pass']) . ' geslaagd (' . $avd['exams'] . ' examens, gemiddeld ' . $pct($avd['loc_avg']) . ')' . ($avb ? ' · AVB ' . $pct($avb['pass']) : '')
                : null,
        ];
    }
}
