<?php

namespace App\Http\Controllers;

use App\Models\Motor;
use App\Support\PlatformData;
use Illuminate\Contracts\View\View;

/**
 * Gidsen voor nieuwe ingangen (9-12-2026, plan "naar het volgende niveau"): het motorrijbewijs
 * (starters, piek maart tot juni), de MOTORbeurs Utrecht (8.200 zoekopdrachten per maand) en de
 * wegenbelasting voor een motor (900 per maand). Alle bedragen uit officiële bronnen in config/guides.php.
 */
class GuideController extends Controller
{
    public function licence(): View
    {
        return view('guides.motorrijbewijs', [
            'fees' => config('guides.cbr'),
            'a2Count' => Motor::query()->get()->filter->isA2Eligible()->count(),
        ]);
    }

    /**
     * Subpagina's van de gids motorrijbewijs (plan 2027, 26-12-2026): kosten, examen en lessen. Feiten
     * uit config/guides.php (cbr.nl), slagingspercentages uit onze CBR-data (DrivingSchools::totals).
     */
    public function licencePage(string $page): View
    {
        abort_unless(in_array($page, ['kosten', 'examen', 'lessen'], true), 404);

        return view('guides.motorrijbewijs-' . $page, [
            'fees' => config('guides.cbr'),
            'exam' => config('guides.cbr.exam'),
            'avd' => \App\Support\DrivingSchools::totals('AVD'),
            'avb' => \App\Support\DrivingSchools::totals('AVB'),
            'period' => json_decode((string) @file_get_contents(resource_path('data/rijscholen.json')), true)['period'] ?? '',
        ]);
    }

    /** Datapagina slagingspercentages per provincie (plan 2027, 26-12-2026): voor pers en links. */
    public function passRates(): View
    {
        abort_unless(config('leads.enabled'), 404);

        return view('guides.slagingspercentages', [
            'avd' => \App\Support\DrivingSchools::totals('AVD'),
            'avb' => \App\Support\DrivingSchools::totals('AVB'),
            'period' => json_decode((string) @file_get_contents(resource_path('data/rijscholen.json')), true)['period'] ?? '',
        ]);
    }

    /** Trackdays voor gevorderden (rebranding 27-12-2026): de circuitrijder voorbij de eerste trackday. */
    public function trackdayAdvanced(): View
    {
        return view('guides.trackdays-gevorderden');
    }

    public function fair(): View
    {
        return view('guides.motorbeurs', [
            'fair' => config('guides.motorbeurs'),
            'a2Count' => Motor::query()->get()->filter->isA2Eligible()->count(),
            'motorCount' => Motor::query()->count(),
            'shopCount' => PlatformData::allShops()->count(),
        ]);
    }

    public function roadTax(): View
    {
        abort_if(PlatformData::mrbByProvince()->isEmpty(), 404);

        return view('guides.wegenbelasting', [
            'mrb' => PlatformData::mrb(),
            'provinces' => PlatformData::mrbByProvince()->sort(),
        ]);
    }

    /** Motorkaart van Nederland (9-12-2026): data-PR uit CBS en RDW, bedoeld om naar te linken. */
    public function map(): View
    {
        $path = resource_path('data/motorkaart.json');
        abort_unless(is_file($path), 404);

        return view('guides.motorkaart', ['d' => json_decode(file_get_contents($path), true)]);
    }
}
