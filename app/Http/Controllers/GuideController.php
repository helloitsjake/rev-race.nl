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
}
