<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Vinders naast de motorzaken (9-12-2026): motorrijscholen en theoriecursussen motor, op dezelfde kaart.
 * Data in resources/data/rijscholen.json (CBR-opleiderresultaten 2017/2018 plus OpenStreetMap) en
 * theorie.json (eigen sites van aanbieders, CBR-examencentra), verzameld op 9-12-2026.
 */
class FinderController extends Controller
{
    /** Onder dit aantal motorexamens tonen we geen slagingspercentage: te weinig om iets te zeggen. */
    public const MIN_EXAMS = 10;

    public function schools(): View
    {
        $d = $this->load('rijscholen');
        $items = collect($d['schools'])->map(function ($s) {
            $cbr = $s['cbr_motor'] ?? null;

            return [
                'kind' => $cbr ? 'official' : 'motorzaak',
                'kind_label' => $cbr ? 'Motorrijschool · CBR-cijfers' : 'Motorrijschool',
                'name' => $s['name'],
                'street' => $s['street'] ?? null,
                'postcode' => $s['postcode'] ?? null,
                'city' => $s['city'],
                'province' => $s['province'] ?? null,
                'lat' => $s['lat'],
                'lon' => $s['lon'],
                'url' => $s['website'] ?: 'https://www.google.com/maps/search/?api=1&query=' . urlencode($s['name'] . ' ' . $s['city']),
                'extra' => $cbr && $cbr['exams'] >= self::MIN_EXAMS
                    ? 'Motor: ' . round($cbr['pass_rate'] * 100) . '% geslaagd bij ' . $cbr['exams'] . ' examens (CBR 2017/18)'
                    : null,
            ];
        })->sortBy('city')->values();

        return view('finders.rijscholen', [
            'items' => $items,
            'withCbr' => $items->where('kind', 'official')->count(),
            'provinces' => $items->countBy('province')->sortDesc(),
            'sources' => $d['sources'],
            'updated' => $d['updated'],
        ]);
    }

    public function theory(): View
    {
        $d = $this->load('theorie');
        $providers = collect($d['providers']);
        $label = ['dagcursus_examen' => 'Dagcursus met examen', 'dagcursus' => 'Dagcursus'];
        $items = $providers->filter(fn ($p) => isset($label[$p['type']]))->flatMap(fn ($p) => collect($p['locations'] ?? [])->map(fn ($l) => [
            'kind' => $p['type'] === 'dagcursus_examen' ? 'official' : 'werkplaats',
            'kind_label' => $label[$p['type']],
            'name' => $p['name'],
            'street' => $l['venue'] ?? $l['street'] ?? null,
            'postcode' => $l['postcode'] ?? null,
            'city' => $l['city'],
            'lat' => $l['lat'],
            'lon' => $l['lon'],
            'url' => $p['website'],
            'extra' => $p['price_from'] ? 'Vanaf € ' . number_format($p['price_from'], 0, ',', '.') . ' (prijs van 9 december 2026)' : null,
        ]))->concat(collect($d['cbr_theory_centers'] ?? [])->map(fn ($c) => [
            'kind' => 'motorzaak',
            'kind_label' => 'CBR-examencentrum',
            'name' => $c['name'],
            'street' => $c['street'] ?? null,
            'postcode' => $c['postcode'] ?? null,
            'city' => $c['city'],
            'lat' => $c['lat'],
            'lon' => $c['lon'],
            'url' => $c['source'] ?? 'https://www.cbr.nl',
            'extra' => 'Hier doe je het theorie-examen',
        ]))->sortBy('city')->values();

        return view('finders.theorie', [
            'items' => $items,
            'providers' => $providers,
            'online' => $providers->where('type', 'online')->values(),
            'cities' => $items->where('kind', '!=', 'motorzaak')->pluck('city')->unique()->count(),
            'priceMin' => $providers->whereIn('type', ['dagcursus_examen', 'dagcursus'])->pluck('price_from')->filter()->min(),
            'sources' => $d['sources'] ?? [],
        ]);
    }

    private function load(string $name): array
    {
        $path = resource_path('data/' . $name . '.json');
        abort_unless(is_file($path), 404);

        return json_decode(file_get_contents($path), true) ?: [];
    }
}
