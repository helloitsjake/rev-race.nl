<?php

namespace App\Support;

use App\Models\GarageMotor;
use App\Models\MaintenanceEntry;
use Illuminate\Support\Carbon;

/**
 * Pitcrew-advies (29-12-2026): wanneer is deze motor toe aan een beurt, volgens het schema uit het
 * instructieboekje. De schema's staan in resources/data/onderhoudsschemas.json, elk met bron. Harde
 * regel: staat een interval niet letterlijk in het boekje, dan blijft het leeg en zeggen we niets.
 * Geen schema voor merk, model én bouwjaar betekent geen advies, nooit een gok op een lijkend model.
 */
class ServiceAdvice
{
    private const SERVICE = ['kleine_beurt', 'grote_beurt'];

    private static ?array $all = null;

    /** @return list<array> */
    public static function all(): array
    {
        return self::$all ??= is_file($f = resource_path('data/onderhoudsschemas.json')) ? (json_decode(file_get_contents($f), true) ?: []) : [];
    }

    /** Uitvoeringen van hetzelfde model (S, SP, GT) tellen we als één, zodat het getal niet opgeblazen is. */
    public static function modelCount(): int
    {
        return count(array_unique(array_map(fn ($s) => $s['brand'] . $s['models'][0], self::all())));
    }

    public static function schedule(GarageMotor $bike): ?array
    {
        $norm = fn (?string $v) => preg_replace('/[^a-z0-9]/', '', mb_strtolower(\Illuminate\Support\Str::ascii((string) $v)));
        $brand = $norm($bike->motor?->brand ?? $bike->brand);
        $model = $norm($bike->motor?->model ?? $bike->model);
        $year = $bike->buildYear();
        if (! $year || $model === '') {
            return null;
        }
        foreach (self::all() as $s) {
            if ($norm($s['brand']) === $brand && $year >= $s['year_from'] && $year <= $s['year_to'] && in_array($model, array_map($norm, $s['models']), true)) {
                return $s;
            }
        }

        return null;
    }

    /**
     * @return array{schedule: array, next: ?MaintenanceEntry, basis: string, last: ?MaintenanceEntry, planned: bool, checks: list<array>, fixed: array<string, string>, oil: ?MaintenanceEntry, oil_planned: bool}|null
     */
    public static function for(GarageMotor $bike): ?array
    {
        if (! $s = self::schedule($bike)) {
            return null;
        }
        $now = $bike->currentKm();
        $last = $bike->done()->first(fn (MaintenanceEntry $e) => in_array($e->type, self::SERVICE, true));
        $km = $s['service_km'] ?? null;
        $months = $s['service_months'] ?? null;
        $next = null;
        $first = $s['first_km'] ?? null; // inrijbeurt
        if ($last) {
            // Na de inrijbeurt telt het boekje vanaf nul, niet vanaf de inrijbeurt.
            $from = $first && $last->km !== null && $last->km <= $first * 2 ? 0 : $last->km;
            $next = self::entry($bike, $from !== null && $km ? $from + $km : null, $months ? $last->happened_on->copy()->addMonthsNoOverflow($months) : null);
        } elseif ($now !== null && $km) {
            $next = self::entry($bike, $first && $now < $first ? $first : (intdiv($now, $km) + 1) * $km, null);
        }

        // Sommige motoren (125's, MT-03) moeten vaker nieuwe olie dan een beurt: dan apart rekenen.
        $oil = null;
        if (($s['oil_km'] ?? null) && $km && $s['oil_km'] < $km) {
            $lastOil = $bike->done()->first(fn (MaintenanceEntry $e) => in_array($e->type, ['olie', ...self::SERVICE], true) && $e->km !== null);
            $from = $lastOil?->km ?? ($now !== null ? intdiv($now, $s['oil_km']) * $s['oil_km'] : null);
            $oil = $from === null ? null : self::entry($bike, $from + $s['oil_km'], null, 'olie');
        }

        // Onderdelen met een eigen ritme volgen de teller, zoals in het boekje: bij elk veelvoud.
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $checks = [];
        foreach (['valve_km' => 'Klepspeling controleren', 'plugs_km' => 'Bougies vervangen', 'air_filter_km' => 'Luchtfilter vervangen', 'belt_km' => 'Distributieriem vervangen'] as $key => $what) {
            if (! $every = $s[$key] ?? null) {
                continue;
            }
            $due = $now === null ? null : (intdiv($now, $every) + 1) * $every;
            $checks[] = [
                'what' => $what, 'every' => self::every($every, $key === 'belt_km' ? ($s['belt_months'] ?? null) : null), 'due' => $due ? "bij {$nf($due)} km" : null,
                'passed' => $due && $due > $every ? $nf($due - $every) : null,
            ];
        }
        $fixed = [];
        if (($s['oil_km'] ?? null) || ($s['oil_months'] ?? null)) {
            $fixed['Motorolie verversen'] = self::every($s['oil_km'] ?? null, $s['oil_months'] ?? null);
        }
        if ($s['oil_filter_km'] ?? null) {
            $fixed['Oliefilter vervangen'] = self::every($s['oil_filter_km'], null);
        }
        if ($s['brake_fluid_months'] ?? null) {
            $fixed['Remvloeistof vervangen'] = self::every($s['brake_fluid_km'] ?? null, $s['brake_fluid_months']);
        }
        if ($s['coolant_months'] ?? null) {
            $fixed['Koelvloeistof vervangen'] = self::every(null, $s['coolant_months']);
        }
        if ($s['chain_km'] ?? null) {
            $fixed['Ketting smeren en controleren'] = self::every($s['chain_km'], null);
        }

        return [
            'schedule' => $s, 'next' => $next, 'basis' => $last ? 'logboek' : 'teller', 'last' => $last,
            'planned' => $bike->planned()->contains(fn (MaintenanceEntry $e) => in_array($e->type, self::SERVICE, true)),
            'oil' => $oil, 'oil_planned' => $bike->planned()->contains(fn (MaintenanceEntry $e) => $e->type === 'olie'),
            'checks' => $checks, 'fixed' => $fixed,
        ];
    }

    /** Sleutel van het advies, zodat we elk advies één keer mailen. */
    public static function key(MaintenanceEntry $next): string
    {
        return $next->type . ' ' . ($next->due_km ?? '-') . '|' . ($next->due_on?->toDateString() ?? '-');
    }

    private static function entry(GarageMotor $bike, ?int $km, ?Carbon $on, string $type = 'kleine_beurt'): ?MaintenanceEntry
    {
        if ($km === null && $on === null) {
            return null;
        }

        return (new MaintenanceEntry(['status' => 'planned', 'type' => $type, 'due_km' => $km, 'due_on' => $on]))->setRelation('bike', $bike);
    }

    private static function every(?int $km, ?int $months): string
    {
        $parts = array_filter([
            $km ? 'elke ' . number_format($km, 0, ',', '.') . "\u{a0}km" : null,
            $months ? ($months === 12 ? 'elk jaar' : 'elke ' . ($months % 12 === 0 ? $months / 12 . ' jaar' : $months . ' maanden')) : null,
        ]);

        return implode(' of ', $parts);
    }
}
