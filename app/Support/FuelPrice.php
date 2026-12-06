<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Benzineprijs, elke dag automatisch bijgewerkt (6-12-2026). Bron: CBS, "Pompprijzen
 * motorbrandstoffen; brandstofsoort, per dag" (dataset 80416ned, open data). Het CBS publiceert
 * met een paar dagen vertraging; we tonen dus altijd de datum erbij.
 *
 * Geen cronjob nodig (productie heeft geen php-cli): de eerste paginaweergave na 20 uur haalt de
 * nieuwe prijs op ná het versturen van de pagina (terminating), zodat geen bezoeker wacht. Lukt
 * het niet, dan blijft de laatst bekende prijs staan, en anders de prijs uit mrb.json.
 */
class FuelPrice
{
    private const URL = 'https://opendata.cbs.nl/ODataApi/odata/80416ned/TypedDataSet';

    public static function current(array $fallback): array
    {
        $stored = self::stored();
        $data = $stored && ($stored['date'] ?? '') >= ($fallback['date'] ?? '') ? $stored : $fallback;

        if (! app()->runningUnitTests() && (! $stored || Carbon::parse($stored['checked_at'] ?? '2000-01-01')->lt(now()->subHours(20)))) {
            app()->terminating(fn () => self::refresh());
        }

        return $data;
    }

    public static function refresh(): ?array
    {
        if (! Cache::add('fuel-price-refresh', 1, 600)) {
            return null; // een andere request is al bezig
        }
        try {
            $from = now()->subDays(21)->format('Ymd');
            $res = Http::timeout(8)->acceptJson()->get(self::URL, [
                '$filter' => "Perioden ge '{$from}'",
                '$select' => 'Perioden,BenzineEuro95_1',
            ]);
            $row = collect($res->json('value') ?? [])->filter(fn ($r) => ! empty($r['BenzineEuro95_1']))->sortBy('Perioden')->last();
            $stored = self::stored() ?? [];
            if ($row) {
                $date = Carbon::createFromFormat('Ymd', $row['Perioden']);
                $stored = [
                    'price' => round((float) $row['BenzineEuro95_1'], 3),
                    'date' => $date->toDateString(),
                    'date_label' => 'gemiddelde pompprijs CBS, ' . $date->locale('nl')->translatedFormat('j F Y'),
                    'source' => 'https://www.cbs.nl/nl-nl/cijfers/detail/80416ned',
                ];
            }
            $stored['checked_at'] = now()->toIso8601String();
            @mkdir(dirname(self::file()), 0775, true);
            file_put_contents(self::file(), json_encode($stored));

            return $stored;
        } catch (Throwable $e) {
            return null;
        }
    }

    private static function stored(): ?array
    {
        $f = self::file();

        return is_file($f) ? (json_decode(file_get_contents($f), true) ?: null) : null;
    }

    private static function file(): string
    {
        return storage_path('app/fuel-price.json');
    }
}
