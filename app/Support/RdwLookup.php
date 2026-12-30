<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Motorpaspoort (9-12-2026): voertuiggegevens bij een kenteken uit de open data van de RDW (gratis,
 * CC-0, zonder sleutel). Twee datasets: gekentekende voertuigen (m9d7-ebf2) en brandstof met het
 * vermogen (8ys7-d773). De check
 * zelf bewaart geen kentekens, alleen een cache van een dag voor de RDW-antwoorden. Mijn garage bewaart het
 * kenteken wel, versleuteld, als iemand zijn motor toevoegt.
 */
class RdwLookup
{
    public static function normalize(string $plate): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plate));
    }

    public static function valid(string $plate): bool
    {
        return (bool) preg_match('/^[A-Z0-9]{6}$/', $plate);
    }

    /** Streepjes op de overgang tussen letters en cijfers, zoals op de plaat: MK12AB wordt MK-12-AB. */
    public static function pretty(string $plate): string
    {
        $p = preg_replace('/(?<=[A-Z])(?=\d)|(?<=\d)(?=[A-Z])/', '-', self::normalize($plate));
        if (substr_count($p, '-') === 1) {
            // Twee groepen, zoals AB-1234 of 1234-AB: de lange groep in tweeën.
            $p = preg_replace('/([A-Z]{2}|\d{2})(?=([A-Z]{2}|\d{2})(-|$))(?<!-)/', '$1-', $p, 1);
        }

        return $p;
    }

    /** null = niet gevonden; ['error' => true] = RDW niet bereikbaar. */
    public static function vehicle(string $plate): ?array
    {
        $plate = self::normalize($plate);
        if (! self::valid($plate)) {
            return null;
        }

        // Het kenteken staat niet leesbaar in de cache: de sleutel is een hash en de waarde bevat het niet.
        $key = 'rdw:' . hash_hmac('sha256', $plate, (string) config('app.key'));
        $found = Cache::get($key);
        if (! $found) {
            try {
                $v = Http::timeout(6)->acceptJson()->get('https://opendata.rdw.nl/resource/m9d7-ebf2.json', ['kenteken' => $plate])->throw()->json()[0] ?? null;
                if (! $v) {
                    return null;
                }
                $fuel = Http::timeout(6)->acceptJson()->get('https://opendata.rdw.nl/resource/8ys7-d773.json', ['kenteken' => $plate])->throw()->json()[0] ?? [];
            } catch (Throwable) {
                return ['error' => true]; // bewust niet bewaren, anders blijft een storing een dag hangen
            }
            $found = self::shape($v, $fuel);
            unset($found['plate']);
            Cache::put($key, $found, now()->addDay());
        }

        return ['plate' => $plate] + $found;
    }

    public static function shape(array $v, array $fuel): array
    {
        $date = fn ($s) => $s && preg_match('/^(\d{4})(\d{2})(\d{2})$/', $s, $m) ? "$m[1]-$m[2]-$m[3]" : null;
        $kw = isset($fuel['nettomaximumvermogen']) ? (float) $fuel['nettomaximumvermogen'] : null;
        $mass = isset($v['massa_rijklaar']) ? (int) $v['massa_rijklaar'] : (isset($v['massa_ledig_voertuig']) ? (int) $v['massa_ledig_voertuig'] : null);
        $first = $date($v['datum_eerste_toelating'] ?? null);
        $kwPerKg = isset($v['vermogen_massarijklaar']) ? (float) $v['vermogen_massarijklaar'] : ($kw && $mass ? round($kw / $mass, 2) : null);

        return [
            'plate' => $v['kenteken'],
            'motorcycle' => ($v['voertuigsoort'] ?? '') === 'Motorfiets',
            'kind' => $v['voertuigsoort'] ?? null,
            'brand' => self::title($v['merk'] ?? ''),
            'model' => $v['handelsbenaming'] ?? null,
            'first_admission' => $first,
            'year' => $first ? (int) substr($first, 0, 4) : null,
            'first_nl' => $date($v['datum_eerste_tenaamstelling_in_nederland'] ?? null),
            'cc' => isset($v['cilinderinhoud']) ? (int) $v['cilinderinhoud'] : null,
            'cylinders' => isset($v['aantal_cilinders']) ? (int) $v['aantal_cilinders'] : null,
            'mass' => $mass,
            'kw' => $kw,
            'hp' => $kw ? (int) round($kw * 1.36) : null,
            'kw_per_kg' => $kwPerKg,
            'a2' => $kw !== null && $kwPerKg !== null ? ($kw <= 35 && $kwPerKg <= 0.2) : null,
            'fuel' => $fuel['brandstof_omschrijving'] ?? null,
            'top_speed' => isset($v['maximale_constructiesnelheid']) ? (int) $v['maximale_constructiesnelheid'] : null,
            'insured' => ($v['wam_verzekerd'] ?? null) === 'Ja',
            'recall' => ($v['openstaande_terugroepactie_indicator'] ?? null) === 'Ja',
            'odometer' => $v['tellerstandoordeel'] ?? null,
            'list_price' => isset($v['catalogusprijs']) ? (int) $v['catalogusprijs'] : null,
            'exported' => ($v['export_indicator'] ?? null) === 'Ja',
        ];
    }

    private static function title(string $s): string
    {
        $s = mb_strtolower($s);

        return in_array($s, ['bmw', 'ktm', 'mv agusta', 'cfmoto'], true) ? mb_strtoupper($s) : ucwords($s, " -");
    }
}
