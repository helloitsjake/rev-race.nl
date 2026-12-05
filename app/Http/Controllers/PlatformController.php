<?php

namespace App\Http\Controllers;

use App\Models\Motor;
use App\Models\Partner;
use App\Support\PlatformData;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Platformpagina's rond de koopbeslissing (4-12-2026): verzekering, kosten per maand, dealers en
 * trackdays. Data en bronnen: App\Support\PlatformData. Pagina's zonder genoeg data geven een 404
 * in plaats van een dunne pagina.
 */
class PlatformController extends Controller
{
    public function insurance(): View
    {
        $data = PlatformData::insurance();
        abort_if(empty($data['insurers']), 404);

        return view('platform.verzekering', ['data' => $data]);
    }

    public function costs(): View
    {
        abort_if(PlatformData::mrbByProvince()->isEmpty(), 404);

        $motors = Motor::query()->orderBy('brand')->orderBy('model')->orderBy('year')
            ->get(['id', 'brand', 'model', 'year', 'displacement_cc', 'power_hp', 'weight_kg', 'category']);

        $selected = request()->integer('motor') ? $motors->firstWhere('id', request()->integer('motor')) : null;

        return view('platform.kosten', [
            'mrb' => PlatformData::mrb(),
            'provinces' => PlatformData::mrbByProvince(),
            'motors' => $motors,
            'selected' => $selected,
        ]);
    }

    public function dealers(): View
    {
        abort_if(PlatformData::dealers()->isEmpty(), 404);

        return view('platform.motorzaken', [
            'brands' => PlatformData::dealerBrands(),
            'provinces' => PlatformData::dealerProvinces(),
            'total' => PlatformData::dealers()->count(),
            'shops' => PlatformData::dealers()->groupBy(fn ($d) => PlatformData::shopKey($d))->count(),
            // Alle vestigingen (samengevoegd per adres) voor de zoeklijst op het overzicht.
            'allShops' => collect(array_keys(PlatformData::PROVINCES))
                ->flatMap(fn ($p) => PlatformData::shopsInProvince($p))
                ->sortBy(fn ($d) => preg_replace("/^'s-/i", '', $d['city']) . ' ' . $d['name'], SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]);
    }

    public function dealersProvince(string $provincie): View
    {
        abort_unless(PlatformData::dealerProvinces()->has($provincie), 404);

        return view('platform.motorzaken-provincie', [
            'slug' => $provincie,
            'province' => PlatformData::PROVINCES[$provincie],
            'shops' => PlatformData::shopsInProvince($provincie),
            'provinces' => PlatformData::dealerProvinces(),
        ]);
    }

    public function dealersBrand(string $merk): View
    {
        $brand = PlatformData::dealerBrands()->keys()->first(fn ($b) => Str::slug($b) === $merk);
        abort_unless($brand, 404);

        $motors = Motor::query()->where('brand', $brand)->orderBy('model')->get();

        return view('platform.dealers-merk', [
            'brand' => $brand,
            'slug' => $merk,
            'dealers' => PlatformData::dealersForBrand($brand),
            'source' => PlatformData::dealerSource($brand),
            'motors' => $motors,
        ]);
    }

    public function trackdays(): View
    {
        $organizers = PlatformData::organizers();
        abort_if($organizers->isEmpty(), 404);

        return view('platform.trackdays', [
            'organizers' => $organizers,
            'circuits' => PlatformData::circuits(),
            'listed' => PlatformData::listedCircuits(),
            'data' => PlatformData::trackdays(),
            'partner' => $this->trackdayPartner(),
            'insurance' => PlatformData::insurance()['circuit_insurers'] ?? [],
        ]);
    }

    public function trackdaysCircuit(string $circuit): View
    {
        $listed = PlatformData::listedCircuits();
        abort_unless($listed->has($circuit), 404);

        return view('platform.trackdays-circuit', [
            'circuit' => $listed[$circuit],
            'organizers' => PlatformData::organizers()->filter(fn ($o) => in_array($circuit, $o['circuits'] ?? [], true))->values(),
            'listed' => $listed,
            'allCircuits' => PlatformData::circuits(),
            'data' => PlatformData::trackdays(),
            // Alleen uitlichten op een circuit waar de partner zelf rijdt.
            'partner' => in_array($circuit, PlatformData::organizers()->firstWhere('slug', self::TRACKDAY_PARTNER)['circuits'] ?? [], true)
                ? $this->trackdayPartner() : null,
        ]);
    }

    /**
     * Uitgelichte trackdaypartner (5-12-2026). Staat als aparte, duidelijk gemarkeerde plek boven
     * de lijst; de lijst zelf blijft alfabetisch en onbetaald. Zonder geverifieerde partner geen plek.
     */
    public const TRACKDAY_PARTNER = 'trackdays4all';

    private function trackdayPartner(): ?array
    {
        $partner = Partner::query()->verified()->where('slug', self::TRACKDAY_PARTNER)->first();
        $organizer = PlatformData::organizers()->firstWhere('slug', self::TRACKDAY_PARTNER);

        return $partner && $organizer ? ['model' => $partner, 'data' => $organizer] : null;
    }
}
