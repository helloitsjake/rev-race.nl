<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Rijscholen die leads afnemen (9-12-2026, leadmachine). storage/app/beheer/rijschoolpartners.json.
 * Status: pending (aangemeld, nog niet gecontroleerd), active, paused. premium = betaalde uitgelichte
 * plek in de rijschoolvinder. leads_received telt de geleverde leads (de eerste is gratis).
 */
class SchoolPartners
{
    public static function path(): string
    {
        return storage_path('app/beheer/rijschoolpartners.json');
    }

    public static function all(): Collection
    {
        return collect(JsonFile::read(self::path()))->sortByDesc('created_at');
    }

    public static function find(string $id): ?array
    {
        return JsonFile::read(self::path())[$id] ?? null;
    }

    public static function create(array $p): array
    {
        $p = $p + ['id' => bin2hex(random_bytes(6)), 'status' => 'pending', 'premium' => false, 'leads_received' => 0, 'created_at' => now()->toIso8601String()];
        JsonFile::update(self::path(), function (array $all) use ($p) {
            $all[$p['id']] = $p;

            return $all;
        });

        return $p;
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

    /** Actieve partners die deze plek binnen hun werkgebied hebben, dichtstbij eerst, met 'km'. */
    public static function forPoint(?array $point): Collection
    {
        if (! $point) {
            return collect();
        }

        return self::all()->where('status', 'active')
            ->filter(fn ($p) => isset($p['lat']))
            ->map(fn ($p) => $p + ['km' => PlatformData::km($point, $p)])
            ->filter(fn ($p) => $p['km'] <= ($p['radius_km'] ?? config('leads.default_radius_km')))
            ->sortBy([fn ($a, $b) => ($b['premium'] <=> $a['premium']), fn ($a, $b) => $a['km'] <=> $b['km']])
            ->values();
    }

    /** Rijschoolnummers van actieve premium partners, voor de vinder. */
    public static function premiumNumbers(): array
    {
        return self::all()->where('status', 'active')->where('premium', true)->pluck('rijschoolnummer')->filter()->values()->all();
    }

    /**
     * Prijs van de volgende lead voor deze partner. Rijschool Partner (premium): de eerste 'included'
     * aanvragen per kalendermaand zitten in het abonnement, daarna de losse prijs. Zonder abonnement:
     * de eerste aanvraag ooit is gratis, daarna de losse prijs (plan 2027, 26-12-2026).
     */
    public static function nextPrice(array $p): int
    {
        if (! empty($p['premium'])) {
            return self::leadsThisMonth($p) < Plans::get('school')['included'] ? 0 : (int) config('leads.price');
        }

        return ($p['leads_received'] ?? 0) < config('leads.free_first') ? 0 : (int) config('leads.price');
    }

    public static function leadsThisMonth(array $p, ?string $month = null): int
    {
        return (int) ($p['leads_by_month'][$month ?? now()->format('Y-m')] ?? 0);
    }

    /** Een geleverde lead tellen, in totaal en per maand (voor de factuur). */
    public static function countLead(string $id, int $price): void
    {
        self::update($id, function ($x) use ($price) {
            $m = now()->format('Y-m');
            $x['leads_received'] = ($x['leads_received'] ?? 0) + 1;
            $x['leads_by_month'][$m] = ($x['leads_by_month'][$m] ?? 0) + 1;
            $x['billable_by_month'][$m] = ($x['billable_by_month'][$m] ?? 0) + $price;

            return $x;
        });
    }
}
