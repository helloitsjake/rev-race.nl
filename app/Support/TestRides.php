<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Proefritaanvragen bij motorzaken (plan 2027, 26-12-2026). storage/app/beheer/proefritten.json,
 * sleutel = id. Zelfde opzet als LeadBook: eerst opslaan, dan een concept in hello@ voor de zaak.
 * Prijs: Dealer Pro heeft er 'included' per maand inbegrepen, daarboven lead_price; zonder Dealer
 * Pro is de eerste per zaak gratis en daarna lead_price. Jake factureert zelf (overzicht in /beheer).
 */
class TestRides
{
    public const STATUSES = ['new' => 'Nieuw', 'sent' => 'Concept klaar', 'withdrawn' => 'Ingetrokken'];

    public static function path(): string
    {
        return storage_path('app/beheer/proefritten.json');
    }

    public static function create(array $ride): array
    {
        $ride = $ride + ['id' => bin2hex(random_bytes(6)), 'status' => 'new', 'log' => [], 'created_at' => now()->toIso8601String(), 'month' => now()->format('Y-m')];
        JsonFile::update(self::path(), function (array $all) use ($ride) {
            $all[$ride['id']] = $ride;

            return $all;
        });

        return $ride;
    }

    public static function find(string $id): ?array
    {
        return JsonFile::read(self::path())[$id] ?? null;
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
    public static function all(): Collection
    {
        return collect(JsonFile::read(self::path()))->sortByDesc('created_at')->values();
    }

    public static function forShop(string $key, ?string $month = null): Collection
    {
        return self::all()->filter(fn ($r) => $r['shop'] === $key && ($month === null || $r['month'] === $month))->values();
    }

    /** Prijs van de volgende aanvraag voor deze zaak (vóór het opslaan van de nieuwe). */
    public static function nextPrice(string $key): int
    {
        $plan = Plans::get('dealer');
        if (VerifiedShops::isPremium($key)) {
            return self::forShop($key, now()->format('Y-m'))->count() < $plan['included'] ? 0 : (int) $plan['lead_price'];
        }

        return self::forShop($key)->isEmpty() ? 0 : (int) $plan['lead_price'];
    }

    /** Mailadres van de zaak: alleen bekend als hij geclaimd en goedgekeurd is. */
    public static function emailFor(string $key): ?string
    {
        $claimId = VerifiedShops::all()[$key]['claim'] ?? null;

        return $claimId ? (ClaimStore::find($claimId)['email'] ?? null) : null;
    }
}
