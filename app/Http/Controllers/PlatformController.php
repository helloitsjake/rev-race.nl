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
            'shops' => PlatformData::allShops()->count(),
            'officialCount' => PlatformData::allShops()->where('official', true)->count(),
            'cities' => PlatformData::cities(),
            // Alle vestigingen voor de motorkaart: officiële dealers eerst, dan op plaats. Met de kaart
            // erbij sorteert motorkaart.js op afstand tot het midden van de kaart.
            'allShops' => PlatformData::allShops()
                ->sortBy(fn ($d) => (\App\Support\VerifiedShops::isPremium($d) ? '0' : '1') . ($d['official'] ? '0' : '1') . preg_replace("/^'[st][- ]/i", '', $d['city']) . ' ' . $d['name'], SORT_NATURAL | SORT_FLAG_CASE)->values(),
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

    /** Plaatspagina (7-12-2026): de zaken in de plaats plus die in de buurt, gesorteerd op afstand tot het centrum. */
    public function dealersCity(string $provincie, string $plaats): View
    {
        $city = PlatformData::cities()->get($provincie . '/' . $plaats);
        abort_unless($city, 404);

        $center = ['lat' => $city['lat'], 'lon' => $city['lon']];
        $inCity = PlatformData::shopsInCity($provincie, $plaats);
        $nearby = PlatformData::allShops()
            ->filter(fn ($d) => ! ($d['province_slug'] === $provincie && $d['city_slug'] === $plaats) && ! empty($d['lat']))
            ->map(fn ($d) => $d + ['km' => PlatformData::km($center, $d)])
            ->filter(fn ($d) => $d['km'] <= 20)->sortBy(fn ($d) => (\App\Support\VerifiedShops::isPremium($d) ? 0 : 1000) + $d['km'])->take(30)->values();

        return view('platform.motorzaken-plaats', [
            'city' => $city,
            'province' => PlatformData::PROVINCES[$provincie],
            'shops' => $inCity,
            'nearby' => $nearby,
            'circuit' => PlatformData::nearestCircuit($center),
            'otherCities' => PlatformData::cities()
                ->reject(fn ($c, $k) => $k === $provincie . '/' . $plaats)
                ->map(fn ($c) => $c + ['km' => PlatformData::km($center, $c)])
                ->sortBy('km')->take(8),
            'mrb' => PlatformData::mrbByProvince()->get($provincie),
        ]);
    }

    /** Pagina per zaak (7-12-2026). */
    public function dealersShop(string $provincie, string $plaats, string $zaak): View
    {
        $shop = PlatformData::findShop($provincie, $plaats, $zaak);
        abort_unless($shop, 404);

        $nearby = PlatformData::nearestShops($shop, 7, $shop);
        $brandDealers = collect();
        if (! $shop['official']) {
            // Voor een vrije zaak: de dichtstbijzijnde officiële dealer per merk, binnen 40 km.
            $brandDealers = PlatformData::allShops()->where('official', true)
                ->map(fn ($d) => $d + ['km' => PlatformData::km($shop, $d)])
                ->filter(fn ($d) => $d['km'] <= 40)->sortBy('km')
                ->flatMap(fn ($d) => collect($d['brands'])->map(fn ($b) => ['brand' => $b, 'shop' => $d]))
                ->unique('brand')->take(8)->values();
        }

        return view('platform.motorzaak', [
            'shop' => $shop,
            'province' => PlatformData::PROVINCES[$provincie],
            'cityUrl' => PlatformData::cityUrl($shop),
            'nearby' => $nearby,
            'brandDealers' => $brandDealers,
            'circuit' => PlatformData::nearestCircuit($shop),
            'mrb' => PlatformData::mrbByProvince()->get($provincie),
            'motors' => $shop['official'] ? Motor::query()->whereIn('brand', $shop['brands'])->count() : 0,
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
