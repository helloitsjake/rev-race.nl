<?php

namespace App\Http\Controllers;

use App\Support\DrivingSchools;
use App\Support\PlatformData;
use App\Support\SchoolPartners;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Rijschoolpagina's per plaats en per school (20-12-2026). Doel: gevonden worden op "motorrijschool
 * {plaats}" en op de naam van de school, met het CBR-slagingspercentage als eigen, controleerbare data.
 * Geen website of telefoonnummer van de school (regel Jake 9-12-2026): de proefles loopt via ons.
 */
class SchoolPageController extends Controller
{
    /** Scholen in andere plaatsen die we op een plaatspagina meenemen. */
    private const NEARBY_KM = 15;

    public function city(string $plaats): View|RedirectResponse
    {
        abort_unless(config('leads.enabled'), 404);
        $city = DrivingSchools::cities()->get($plaats);
        if (! $city) {
            // Plaats bestaat, maar alle scholen zijn van de site gehaald: naar de vinder.
            abort_unless(DrivingSchools::all()->contains(fn ($s) => DrivingSchools::citySlug($s) === $plaats), 404);

            return redirect()->route('finders.schools', [], 301);
        }

        $premium = SchoolPartners::premiumNumbers();
        $center = ['lat' => $city['schools']->avg('lat'), 'lon' => $city['schools']->avg('lon')];
        $nearby = DrivingSchools::active()
            ->reject(fn ($s) => DrivingSchools::citySlug($s) === $plaats)
            ->map(fn ($s) => $s + ['km' => PlatformData::km($center, $s)])
            ->filter(fn ($s) => $s['km'] <= self::NEARBY_KM)
            ->sortBy('km')->take(12)->values();
        $items = $city['schools']->map(fn ($s) => DrivingSchools::mapItem($s, $premium))->sortBy('sort')->values();

        return view('finders.rijschool-plaats', [
            'city' => $city,
            'items' => $items,
            'nearbyItems' => $nearby->map(fn ($s) => DrivingSchools::mapItem($s, $premium) + ['km' => $s['km']])->values(),
            'nearby' => $nearby,
            'center' => $center,
            'period' => $this->period(),
        ]);
    }

    public function show(string $plaats, string $school): View|RedirectResponse
    {
        abort_unless(config('leads.enabled'), 404);
        $s = DrivingSchools::findBySlugs($plaats, $school);
        abort_unless($s, 404);
        if (DrivingSchools::isRemoved($s['rijschoolnummer'])) {
            // Niet betaald: van de site. De oude URL gaat naar de plaats, zodat bezoekers en links niet doodlopen.
            return DrivingSchools::cities()->has($plaats)
                ? redirect()->route('schools.city', $plaats, 301)
                : redirect()->route('finders.schools', [], 301);
        }

        $others = DrivingSchools::active()
            ->reject(fn ($o) => $o['rijschoolnummer'] === $s['rijschoolnummer'])
            ->map(fn ($o) => $o + ['km' => PlatformData::km($s, $o)])
            ->sortBy('km')->take(6)->values();

        return view('finders.rijschool', [
            'school' => $s,
            'others' => $others,
            'inCity' => DrivingSchools::cities()->get($plaats)['schools']->count() ?? 1,
            'period' => $this->period(),
        ]);
    }

    private function period(): string
    {
        $file = resource_path('data/rijscholen.json');

        return is_file($file) ? (json_decode(file_get_contents($file), true)['period'] ?? '') : '';
    }
}
