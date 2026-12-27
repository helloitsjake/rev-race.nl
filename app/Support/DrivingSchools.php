<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Rijscholen uit de vinder (resources/data/rijscholen.json, CBR) plus hun status bij RevRace
 * (storage/app/beheer/rijschool-status.json): hoeveel aanvragen ze kregen en of ze nog aanvragen
 * aannemen.
 *
 * Gratis vermelding (plan 2027, Jake 26-12-2026): elke school blijft zichtbaar met haar CBR-cijfers,
 * want een compleet overzicht is wat bezoekers zoeken en wat Google beloont. Betaalt een school na de
 * gratis eerste aanvraag niet, dan zet Jake "geen aanvragen" aan: de pagina blijft, het
 * proeflesformulier gaat dan naar RevRace zelf (wij zoeken een school in de buurt). Vervangt de regel
 * van 9-12-2026 "niet betalen = van de site"; een oude 'removed' telt als "geen aanvragen".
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

    /**
     * Eén keer per verzoek lezen: mapItem() vraagt het per school (992 keer op de vinder). Per pad,
     * zodat tests met een eigen storage-map nooit oude status zien.
     */
    private static array $statusCache = [];

    public static function flush(): void
    {
        self::$statusCache = [];
    }

    public static function status(?string $nr = null): array
    {
        $all = self::$statusCache[self::statusPath()] ??= JsonFile::read(self::statusPath());

        return $nr === null ? $all : ($all[$nr] ?? ['leads' => 0, 'removed' => false]);
    }

    /** Neemt deze school aanvragen via RevRace aan? Nee na "geen aanvragen" (of het oude "van de site"). */
    public static function acceptsLeads(string $nr): bool
    {
        $st = self::status($nr);

        return empty($st['no_leads']) && empty($st['removed']);
    }

    /** Rijschoolnummers die geen aanvragen meer krijgen. */
    public static function noLeadNumbers(): array
    {
        return array_keys(array_filter(self::status(), fn ($s) => ! empty($s['no_leads']) || ! empty($s['removed'])));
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
        self::flush();

        return $n;
    }

    public static function setNoLeads(string $nr, bool $off): void
    {
        JsonFile::update(self::statusPath(), function (array $all) use ($nr, $off) {
            $all[$nr] = ($all[$nr] ?? ['leads' => 0]);
            unset($all[$nr]['removed'], $all[$nr]['removed_at']);
            $all[$nr]['no_leads'] = $off;
            $all[$nr]['no_leads_at'] = $off ? now()->toIso8601String() : null;

            return $all;
        });
        self::flush();
    }

    /** Actieve partner (aanvragen) bij dit rijschoolnummer, of null. */
    public static function partner(string $nr): ?array
    {
        return SchoolPartners::all()->first(fn ($p) => ($p['rijschoolnummer'] ?? null) === $nr && $p['status'] === 'active');
    }

    /*
     * Pagina's per plaats en per school (20-12-2026, keuze Jake: plaats + school). Sinds 26-12-2026
     * blijven alle scholen zichtbaar (gratis vermelding), dus active() is gewoon alles.
     */

    public static function active(): Collection
    {
        return self::all()->values();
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
        $leads = ! empty($s['rijschoolnummer']) && self::acceptsLeads($s['rijschoolnummer']);

        return [
            'kind' => $above ? 'official' : 'motorzaak',
            'kind_label' => ($isPremium ? 'RevRace-partner · ' : '') . ($above ? 'Motorrijschool · boven gemiddeld' : 'Motorrijschool'),
            'partner' => $isPremium,
            // Uitleg bij het label (rebranding 27-12-2026), voor een title-attribuut in _place-row.
            'kind_title' => $isPremium ? 'Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk.' : null,
            'name' => $s['name'],
            'street' => $s['street'] ?? null,
            'postcode' => $s['postcode'] ?? null,
            'city' => $s['city'],
            'province' => $s['province'] ?? null,
            'lat' => $s['lat'],
            'lon' => $s['lon'],
            // Leadmachine (9-12-2026, Jake): nooit naar de site van de rijschool, alles gaat naar onze eigen pagina.
            'url' => $url,
            'action' => $url ? [$url . '#rijschool', $leads ? 'Vraag een proefles aan' : 'Bekijk de cijfers'] : null,
            'sort' => ($isPremium ? -1000000 : 0) + ($above ? 0 : 1) * 100000 - ($s['motor']['AVD']['exams'] ?? 0),
            'extra' => $avd
                ? 'AVD ' . $pct($avd['pass']) . ' geslaagd (' . $avd['exams'] . ' examens, gemiddeld ' . $pct($avd['loc_avg']) . ')' . ($avb ? ' · AVB ' . $pct($avb['pass']) : '')
                : null,
        ];
    }

    /**
     * Landelijke en provinciale cijfers uit dezelfde CBR-data (26-12-2026), voor de pagina's voor
     * rijscholen, de verkooppagina per school en de datapagina. Gewogen naar aantal examens.
     * ['exams', 'passed', 'pass', 'schools', 'provinces' => [naam => [...zelfde..., 'best' => school]]]
     */
    public static function totals(string $kind = 'AVD'): array
    {
        static $cache = [];
        if (isset($cache[$kind])) {
            return $cache[$kind];
        }
        $sum = fn (Collection $rows) => [
            'exams' => $e = (int) $rows->sum(fn ($s) => $s['motor'][$kind]['exams'] ?? 0),
            'passed' => $p = (int) round($rows->sum(fn ($s) => ($s['motor'][$kind]['exams'] ?? 0) * ($s['motor'][$kind]['pass'] ?? 0))),
            'pass' => $e ? $p / $e : null,
            'schools' => $rows->count(),
        ];
        $with = self::all()->filter(fn ($s) => ($s['motor'][$kind]['exams'] ?? 0) > 0);
        $provinces = $with->groupBy(fn ($s) => $s['province'] ?? 'Onbekend')
            ->reject(fn ($rows, $name) => $name === 'Onbekend')
            ->map(fn (Collection $rows) => $sum($rows) + [
                'top' => $rows->filter(fn ($s) => ($s['motor'][$kind]['exams'] ?? 0) >= 20)
                    ->sortByDesc(fn ($s) => $s['motor'][$kind]['pass'] * 1000 + $s['motor'][$kind]['exams'])->take(3)->values()->all(),
            ])
            ->sortKeys();

        return $cache[$kind] = $sum($with) + ['provinces' => $provinces->all()];
    }

    /** Positie van een school binnen haar provincie op slagingspercentage (1 = beste), of null. */
    public static function provinceRank(array $school, string $kind = 'AVD'): ?array
    {
        if (! self::exam($school, $kind) || empty($school['province'])) {
            return null;
        }
        $peers = self::all()->filter(fn ($s) => ($s['province'] ?? null) === $school['province'] && self::exam($s, $kind))
            ->sortByDesc(fn ($s) => $s['motor'][$kind]['pass'])->values();
        $pos = $peers->search(fn ($s) => $s['rijschoolnummer'] === $school['rijschoolnummer']);

        return $pos === false ? null : ['rank' => $pos + 1, 'of' => $peers->count()];
    }
}
