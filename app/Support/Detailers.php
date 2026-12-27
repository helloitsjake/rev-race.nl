<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Motordetailers (27-12-2026, Jake). Alleen echte motordetailers: bedrijven die alleen of vooral
 * motoren doen, plus motorzaken met detailing als eigen dienst. Autodetailers die "ook motoren" doen
 * staan er bewust niet in: daarin onderscheidt RevRace zich (vergelijkers als detailerbuddy.nl zijn
 * op auto's gericht).
 *
 * Bron: resources/data/motordetailers.json, met de hand samengesteld uit de eigen sites van de
 * bedrijven (onderzoek in Onderzoek/motordetailers-2026-12-27.md). Website en mailadres staan er
 * alleen in voor Jake (concept), nooit op de pagina: contact loopt via een offerte op RevRace.
 *
 * Aanvragen: storage/app/beheer/detailer-aanvragen.json, sleutel = id. Eerste per detailer gratis,
 * daarna config('leads.detailer.lead_price'). Zonder gekozen detailer zoekt Jake er een in de buurt.
 */
class Detailers
{
    public const KINDS = ['official' => 'Motordetailer', 'werkplaats' => 'Komt aan huis', 'motorzaak' => 'Motorzaak met detailing'];

    public static function data(): array
    {
        return PlatformData::load('motordetailers');
    }

    /** @return Collection<int, array> */
    public static function all(): Collection
    {
        return collect(self::data()['items'] ?? [])
            ->filter(fn ($d) => ! empty($d['lat']) && ! empty($d['slug']))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public static function find(?string $slug): ?array
    {
        return $slug ? self::all()->firstWhere('slug', $slug) : null;
    }

    /** Item voor de motorkaart (platform._place-row). */
    public static function mapItem(array $d): array
    {
        $kind = match ($d['kind'] ?? 'detailer') { 'mobiel' => 'werkplaats', 'motorzaak' => 'motorzaak', default => 'official' };

        return [
            'kind' => $kind,
            'kind_label' => self::KINDS[$kind] . (! empty($d['mobile']) && $kind !== 'werkplaats' ? ' · ook aan huis' : ''),
            'name' => $d['name'],
            'street' => null,
            'postcode' => null,
            'city' => $d['city'] . (! empty($d['area']) ? ' · ' . $d['area'] : ''),
            'lat' => $d['lat'],
            'lon' => $d['lon'],
            'url' => null,
            'extra' => implode(' · ', array_slice($d['services'] ?? [], 0, 4)) . (! empty($d['price']) ? ' · ' . $d['price'] : ''),
            'tags' => [],
            'action' => ['#offerte', 'Vraag een offerte aan'],
            'action_cta' => 'offerte',
            'slug' => $d['slug'],
        ];
    }

    public static function path(): string
    {
        return storage_path('app/beheer/detailer-aanvragen.json');
    }

    public static function create(array $lead): array
    {
        $lead = $lead + ['id' => bin2hex(random_bytes(6)), 'status' => 'new', 'log' => [], 'created_at' => now()->toIso8601String(), 'month' => now()->format('Y-m')];
        JsonFile::update(self::path(), function (array $all) use ($lead) {
            $all[$lead['id']] = $lead;

            return $all;
        });

        return $lead;
    }

    public static function update(string $id, callable $fn): ?array
    {
        $out = null;
        JsonFile::update(self::path(), function (array $all) use ($id, $fn, &$out) {
            if (isset($all[$id])) {
                $all[$id] = $out = $fn($all[$id]);
            }

            return $all;
        });

        return $out;
    }

    /** @return Collection<int, array> nieuwste eerst */
    public static function leads(): Collection
    {
        return collect(JsonFile::read(self::path()))->sortByDesc('created_at')->values();
    }

    /** Prijs van de volgende aanvraag voor deze detailer (vóór het opslaan van de nieuwe). */
    public static function nextPrice(string $slug): float
    {
        return self::leads()->contains(fn ($l) => ($l['detailer'] ?? null) === $slug) ? (float) config('leads.detailer.lead_price') : 0.0;
    }

    public static function eur(float $n): string
    {
        return '€ ' . number_format($n, fmod($n, 1) ? 2 : 0, ',', '.');
    }
}
