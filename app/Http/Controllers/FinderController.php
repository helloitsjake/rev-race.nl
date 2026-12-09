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
        $pct = fn ($x) => round($x * 100) . '%';
        $premium = \App\Support\SchoolPartners::premiumNumbers();
        $removed = \App\Support\DrivingSchools::removedNumbers();
        $items = collect($d['schools'])->reject(fn ($s) => in_array($s['rijschoolnummer'] ?? null, $removed, true))->map(function ($s) use ($pct, $premium) {
            $avd = $s['motor']['AVD'] ?? null;
            $avb = $s['motor']['AVB'] ?? null;
            $enough = $avd && $avd['exams'] >= self::MIN_EXAMS && $avd['pass'] !== null;
            $above = $enough && $avd['loc_avg'] !== null && $avd['pass'] >= $avd['loc_avg'];
            // Premium leadpartner (9-12-2026): uitgelicht en bovenaan, met het label Partner.
            $isPremium = in_array($s['rijschoolnummer'] ?? null, $premium, true);

            return [
                'kind' => $above ? 'official' : 'motorzaak',
                'kind_label' => ($isPremium ? 'RevRace-partner · ' : '') . ($above ? 'Motorrijschool · boven gemiddeld' : 'Motorrijschool'),
                'partner' => $isPremium,
                'name' => $s['name'],
                'street' => $s['street'] ?? null,
                'postcode' => $s['postcode'] ?? null,
                'city' => $s['city'],
                'province' => $s['province'] ?? null,
                'lat' => $s['lat'],
                'lon' => $s['lon'],
                // Leadmachine (9-12-2026, Jake): nooit naar de site van de rijschool, de hele kaart en de
                // kaartstip gaan naar onze proeflespagina. Zo houden we de bezoeker en de lead.
                'url' => config('leads.enabled') && ! empty($s['rijschoolnummer']) ? route('finders.trial', $s['rijschoolnummer']) : null,
                'action' => config('leads.enabled') && ! empty($s['rijschoolnummer']) ? [route('finders.trial', $s['rijschoolnummer']), 'Vraag een proefles aan'] : null,
                'sort' => ($isPremium ? -1000000 : 0) + ($above ? 0 : 1) * 100000 - ($avd['exams'] ?? 0),
                'extra' => $enough
                    ? 'AVD ' . $pct($avd['pass']) . ' geslaagd (' . $avd['exams'] . ' examens, gemiddeld ' . $pct($avd['loc_avg']) . ')'
                        . ($avb && $avb['exams'] >= self::MIN_EXAMS && $avb['pass'] !== null ? ' · AVB ' . $pct($avb['pass']) : '')
                    : null,
            ];
        })->sortBy('sort')->values();

        return view('finders.rijscholen', [
            'items' => $items,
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
