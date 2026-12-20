<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Vinders naast de motorzaken (9-12-2026): motorrijscholen en theoriecursussen motor, op dezelfde kaart.
 * Data in resources/data/rijscholen.json (CBR Rijschoolzoeker, actuele meetperiode, kwartaalupdate) en
 * theorie.json (eigen sites van aanbieders, CBR-examencentra), verzameld op 9-12-2026.
 */
class FinderController extends Controller
{
    /** Onder dit aantal motorexamens tonen we geen slagingspercentage: te weinig om iets te zeggen. */
    public const MIN_EXAMS = 10;

    public function schools(): View
    {
        $d = $this->load('rijscholen');
        $premium = \App\Support\SchoolPartners::premiumNumbers();
        $items = \App\Support\DrivingSchools::active()->map(fn ($s) => \App\Support\DrivingSchools::mapItem($s, $premium))->sortBy('sort')->values();

        return view('finders.rijscholen', [
            'items' => $items,
            'cities' => \App\Support\DrivingSchools::cities(),
            'above' => $items->where('kind', 'official')->count(),
            'period' => $d['period'],
            'exams' => collect($d['schools'])->sum(fn ($s) => $s['motor']['AVD']['exams'] ?? 0),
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
