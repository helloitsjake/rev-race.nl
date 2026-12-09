<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Postcode naar coördinaten via PDOK Locatieserver (9-12-2026), een maand gecachet. */
class Geo
{
    public static function postcode(string $postcode): ?array
    {
        $pc = strtoupper(preg_replace('/\s+/', '', $postcode));
        if (! preg_match('/^[1-9]\d{3}([A-Z]{2})?$/', $pc)) {
            return null;
        }

        return Cache::remember('pc:' . $pc, now()->addMonth(), function () use ($pc) {
            try {
                $doc = Http::timeout(5)->get('https://api.pdok.nl/bzk/locatieserver/search/v3_1/free', [
                    'q' => $pc, 'fq' => strlen($pc) === 6 ? 'type:postcode' : 'type:woonplaats OR type:postcode', 'rows' => 1, 'fl' => 'centroide_ll,woonplaatsnaam,provincienaam',
                ])->json('response.docs.0');
            } catch (Throwable) {
                return null;
            }
            if (! $doc || ! preg_match('/POINT\(([\d.]+) ([\d.]+)\)/', $doc['centroide_ll'] ?? '', $m)) {
                return null;
            }

            return ['lat' => (float) $m[2], 'lon' => (float) $m[1], 'city' => $doc['woonplaatsnaam'] ?? null, 'province' => $doc['provincienaam'] ?? null];
        });
    }
}
