<?php

namespace App\Support;

use App\Models\Motor;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Data voor de platformpagina's (4-12-2026): verzekeraars, wegenbelasting, dealers en trackdays.
 *
 * Bron: JSON in resources/data/, verzameld uit openbare bronnen (sites van verzekeraars, de
 * Belastingdienst, dealerlocators van de importeurs, agenda's van organisatoren). Elk bestand
 * heeft een peildatum ('checked') die op de pagina staat. JSON in plaats van de database: de
 * server heeft geen php-cli voor migraties, en zo gaat een update gewoon met een deploy mee.
 */
class PlatformData
{
    public const PROVINCES = [
        'drenthe' => 'Drenthe', 'flevoland' => 'Flevoland', 'friesland' => 'Friesland',
        'gelderland' => 'Gelderland', 'groningen' => 'Groningen', 'limburg' => 'Limburg',
        'noord-brabant' => 'Noord-Brabant', 'noord-holland' => 'Noord-Holland',
        'overijssel' => 'Overijssel', 'utrecht' => 'Utrecht', 'zeeland' => 'Zeeland',
        'zuid-holland' => 'Zuid-Holland',
    ];

    /** Minimaal aantal dealers voor een eigen merk- of provinciepagina (anders dun). */
    public const MIN_DEALERS = 3;

    /** Minimaal aantal organisatoren voor een eigen circuitpagina. */
    public const MIN_ORGANIZERS = 3;

    /** @var array<string, array> */
    private static array $cache = [];

    /** Andere map met JSON (tests). Null = resources/data. */
    public static ?string $dir = null;

    public static function load(string $name): array
    {
        return self::$cache[$name] ??= (function () use ($name) {
            $path = (self::$dir ?? resource_path('data')) . "/{$name}.json";

            return is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
        })();
    }

    /** Alleen voor tests. */
    public static function flush(): void
    {
        self::$cache = [];
        self::$shops = null;
    }

    // ---------- verzekering ----------

    public static function insurance(): array
    {
        return self::load('verzekeraars');
    }

    // ---------- kosten ----------

    public static function mrb(): array
    {
        $mrb = self::load('mrb');
        if (! empty($mrb['fuel'])) {
            $mrb['fuel'] = FuelPrice::current($mrb['fuel']);
        }

        return $mrb;
    }

    /**
     * Geschat verbruik in liter per 100 km (6-12-2026), op vermogen én cilinderinhoud. Er staat geen
     * fabrieksverbruik in de database; dit is een schatting die aansluit bij typische WMTC-waarden
     * (MT-07 ±4,1, CBR500R ±3,5, S1000RR ±6,7, Hayabusa ±6,6). Zonder vermogen: fuelRule op cc.
     */
    public static function fuelEstimate(?int $cc, ?int $hp): float
    {
        if (! $hp) {
            return self::fuelRule($cc);
        }

        return round(min(8.0, max(2.8, 2.4 + 0.018 * $hp + 0.0006 * (int) $cc)), 1);
    }

    /** MRB per kwartaal per provincie, [slug => bedrag]. */
    public static function mrbByProvince(): Collection
    {
        return collect(self::mrb()['provinces'] ?? [])->sortKeys();
    }

    /**
     * Verbruik in liter per 100 km als vuistregel op cilinderinhoud. Geen meting: de database
     * heeft geen verbruik per model. Op de pagina staat het als schatting die je zelf aanpast.
     */
    public static function fuelRule(?int $cc): float
    {
        return match (true) {
            ! $cc => 5.0,
            $cc < 400 => 3.5,
            $cc < 700 => 4.5,
            $cc < 1000 => 5.5,
            $cc < 1300 => 6.0,
            default => 6.5,
        };
    }

    /** Standaardrekensom voor één model: gemiddelde MRB en brandstof bij 500 km per maand. */
    public static function monthlyCost(Motor $motor, int $kmPerMonth = 500): ?array
    {
        $mrb = self::mrbByProvince();
        $fuelPrice = self::mrb()['fuel']['price'] ?? null;
        if ($mrb->isEmpty() || ! $fuelPrice) {
            return null;
        }
        $litres = self::fuelEstimate($motor->displacement_cc, $motor->power_hp);
        $fuel = $kmPerMonth / 100 * $litres * $fuelPrice;

        return [
            'mrb_min' => $mrb->min() / 3,
            'mrb_max' => $mrb->max() / 3,
            'litres' => $litres,
            'fuel' => $fuel,
            'km' => $kmPerMonth,
            'fuel_price' => $fuelPrice,
            'total_min' => $mrb->min() / 3 + $fuel,
            'total_max' => $mrb->max() / 3 + $fuel,
        ];
    }

    // ---------- dealers ----------

    /** Alle dealers als platte lijst met 'brand' en 'province_slug'. */
    public static function dealers(): Collection
    {
        return collect(self::load('dealers')['brands'] ?? [])
            ->flatMap(fn ($b, $brand) => collect($b['dealers'] ?? [])->map(fn ($d) => $d + [
                'brand' => $brand,
                'province_slug' => array_search($d['province'] ?? '', self::PROVINCES, true) ?: null,
            ]))
            ->filter(fn ($d) => $d['province_slug'] && ! empty($d['name']) && ! empty($d['city']))
            ->values();
    }

    /**
     * Dealers van een merk, met de sleutel van hun zaakpagina erbij (26-12-2026), zodat een Dealer Pro
     * ook op de merkpagina bovenaan staat met het partnerlabel.
     */
    public static function dealersForBrand(string $brand): Collection
    {
        $shops = self::allShops()->where('official', true)->keyBy(fn ($d) => self::shopKey($d));

        return self::dealers()->where('brand', $brand)
            ->map(function ($d) use ($shops) {
                $shop = $shops->get(self::shopKey($d));

                return $shop ? $d + ['city_slug' => $shop['city_slug'], 'slug' => $shop['slug']] : $d;
            })
            ->sortBy([['province', 'asc'], ['city', 'asc']])->values();
    }

    public static function dealerSource(string $brand): ?string
    {
        return self::load('dealers')['brands'][$brand]['source'] ?? null;
    }

    /** [merk => aantal] voor merken met genoeg dealers. */
    public static function dealerBrands(): Collection
    {
        return self::dealers()->countBy('brand')->filter(fn ($n) => $n >= self::MIN_DEALERS)->sortKeys();
    }

    /**
     * Vrije motorzaken (6-12-2026, uitgebreid 7-12-2026). Twee bronnen, al ontdubbeld tegen de
     * officiële dealers en tegen elkaar:
     * - OpenStreetMap shop=motorcycle (Data/dealer-scripts/geo_merge.py), licentie ODbL: naamsvermelding
     *   "© OpenStreetMap-bijdragers" op elke pagina die ze toont;
     * - RDW open data: erkende bedrijven met een handelserkenning en een motornaam (rdw_merge.py), CC0.
     */
    public static function independents(): Collection
    {
        return collect(self::load('motorzaken-osm')['shops'] ?? [])->map(fn ($d) => $d + ['source' => 'osm'])
            ->concat(collect(self::load('motorzaken-rdw')['shops'] ?? [])->map(fn ($d) => $d + ['source' => 'rdw']))
            ->map(fn ($d) => $d + [
                'brand' => null,
                'brands' => [],
                'type' => $d['kind'] ?? 'motorzaak',
                'province_slug' => array_search($d['province'] ?? '', self::PROVINCES, true) ?: null,
            ])
            ->filter(fn ($d) => $d['province_slug'] && ! empty($d['name']) && ! empty($d['city']))
            ->values();
    }

    private static ?Collection $shops = null;

    /**
     * Alle vestigingen: officiële dealers samengevoegd per adres (met hun merken) plus vrije zaken.
     * Elke vestiging krijgt een plaats-slug en een eigen slug binnen die plaats (7-12-2026), voor
     * /motorzaken/{provincie}/{plaats}/{zaak}. Slugs zijn stabiel zolang naam en adres gelijk blijven.
     */
    public static function allShops(): Collection
    {
        if (self::$shops) {
            return self::$shops;
        }
        $official = self::dealers()
            ->groupBy(fn ($d) => self::shopKey($d))
            ->map(fn ($group) => $group->first() + ['brands' => $group->pluck('brand')->unique()->sort()->values()->all(), 'official' => true, 'source' => 'merk'])
            ->values();

        $all = $official->concat(self::independents()->map(fn ($d) => $d + ['official' => false]))
            ->map(fn ($d) => ['city' => self::CITY_ALIAS[$d['city']] ?? $d['city']] + $d)
            ->map(fn ($d) => $d + ['city_slug' => self::citySlug($d['city'])])
            ->sortBy(fn ($d) => ($d['official'] ? '0' : '1') . $d['name'] . ($d['street'] ?? ''))
            ->values();

        $taken = [];

        return self::$shops = $all->map(function ($d) use (&$taken) {
            $base = Str::slug(preg_replace('/\s*\b(b\.?v\.?|v\.?o\.?f\.?)$/i', '', $d['name'])) ?: 'motorzaak';
            $slug = $base;
            $street = Str::slug(preg_replace('/\s*\d.*$/', '', (string) ($d['street'] ?? '')));
            $k = $d['province_slug'] . '/' . $d['city_slug'] . '/';
            if (isset($taken[$k . $slug]) && $street) {
                $slug = $base . '-' . $street;
            }
            for ($i = 2; isset($taken[$k . $slug]); $i++) {
                $slug = $base . '-' . $i;
            }
            $taken[$k . $slug] = true;

            return $d + ['slug' => $slug, 'kind_label' => $d['official'] ? 'Officiële dealer' : (($d['type'] ?? '') === 'werkplaats' ? 'Werkplaats' : 'Motorzaak')];
        })->values();
    }

    /** Zo zoeken mensen: "motorzaak den haag", niet "'s-gravenhage". */
    public const CITY_ALIAS = ["'s-Gravenhage" => 'Den Haag', "'s-Hertogenbosch" => 'Den Bosch'];

    /** "'s-Hertogenbosch" -> "s-hertogenbosch", "Damwâld" -> "damwald". */
    public static function citySlug(string $city): string
    {
        return Str::slug(str_replace("'", '', $city));
    }

    /** Minimaal aantal zaken voor een eigen plaatspagina; daaronder alleen in de provincie. */
    public const MIN_CITY = 2;

    /**
     * Plaatsen met genoeg zaken, [provincie/plaats => [...]]. Een plaatsnaam kan in twee
     * provincies voorkomen (Hengelo), dus de sleutel bevat de provincie.
     */
    public static function cities(): Collection
    {
        return self::allShops()->groupBy(fn ($d) => $d['province_slug'] . '/' . $d['city_slug'])
            ->filter(fn ($g) => $g->count() >= self::MIN_CITY)
            ->map(fn ($g) => [
                'city' => $g->first()['city'],
                'slug' => $g->first()['city_slug'],
                'province_slug' => $g->first()['province_slug'],
                'count' => $g->count(),
                'official' => $g->where('official', true)->count(),
                'lat' => round($g->avg('lat'), 5),
                'lon' => round($g->avg('lon'), 5),
            ])
            ->sortByDesc('count');
    }

    public static function shopsInCity(string $province, string $city): Collection
    {
        return self::allShops()->where('province_slug', $province)->where('city_slug', $city)
            ->sortBy([['official', 'desc'], ['name', 'asc']])->values();
    }

    public static function findShop(string $province, string $city, string $slug): ?array
    {
        return self::allShops()->first(fn ($d) => $d['province_slug'] === $province && $d['city_slug'] === $city && $d['slug'] === $slug);
    }

    /** Afstand in km, hemelsbreed. */
    public static function km(array $a, array $b): float
    {
        if (empty($a['lat']) || empty($b['lat'])) {
            return INF;
        }
        $r = M_PI / 180;
        $h = sin(($b['lat'] - $a['lat']) * $r / 2) ** 2 + cos($a['lat'] * $r) * cos($b['lat'] * $r) * sin(($b['lon'] - $a['lon']) * $r / 2) ** 2;

        return 2 * 6371 * asin(sqrt($h));
    }

    /** De $n dichtstbijzijnde zaken bij een punt, met 'km', zonder $except. */
    public static function nearestShops(array $point, int $n = 6, ?array $except = null): Collection
    {
        return self::allShops()
            ->filter(fn ($d) => ! empty($d['lat']) && ! ($except && $d['slug'] === $except['slug'] && $d['city_slug'] === $except['city_slug'] && $d['province_slug'] === $except['province_slug']))
            ->map(fn ($d) => $d + ['km' => self::km($point, $d)])
            ->sortBy('km')->take($n)->values();
    }

    public static function shopUrl(array $d): string
    {
        return route('platform.dealers.shop', [$d['province_slug'], $d['city_slug'], $d['slug']]);
    }

    /** URL van de plaatspagina, of null als de plaats te weinig zaken heeft. */
    public static function cityUrl(array $d): ?string
    {
        return self::cities()->has($d['province_slug'] . '/' . $d['city_slug'])
            ? route('platform.dealers.city', [$d['province_slug'], $d['city_slug']]) : null;
    }

    /** [provincieslug => aantal vestigingen] voor provincies met genoeg vestigingen. */
    public static function dealerProvinces(): Collection
    {
        return self::allShops()->countBy('province_slug')->filter(fn ($n) => $n >= self::MIN_DEALERS)
            ->sortKeys();
    }

    /**
     * Eén vestiging verkoopt vaak meerdere merken; op een provinciepagina voegen we die samen.
     * Merken noemen dezelfde zaak soms anders, dus sleutel op postcode plus huisnummer; zonder
     * postcode op naam plus plaats.
     */
    public static function shopsInProvince(string $slug): Collection
    {
        return self::allShops()->where('province_slug', $slug)
            ->sortBy([['city', 'asc'], ['official', 'desc'], ['name', 'asc']])
            ->values();
    }

    public static function shopKey(array $d): string
    {
        $pc = strtoupper(str_replace(' ', '', (string) ($d['postcode'] ?? '')));
        if (preg_match('/^\d{4}[A-Z]{2}$/', $pc) && preg_match('/\d+/', (string) ($d['street'] ?? ''), $m)) {
            return $pc . '-' . $m[0];
        }

        return Str::slug(preg_replace('/\b(bv|b\.v\.|vof|v\.o\.f\.)\b/i', '', $d['name'])) . '|' . Str::slug($d['city']);
    }

    // ---------- trackdays ----------

    /** Ligging van de circuits dichtbij, voor "circuit in de buurt" op de pagina van een zaak (benadering). */
    public const CIRCUIT_POINTS = [
        'assen' => [52.9614, 6.5236], 'zandvoort' => [52.3888, 4.5409], 'lelystad' => [52.4600, 5.5250],
        'zolder' => [50.9894, 5.2578], 'spa-francorchamps' => [50.4372, 5.9714], 'mettet' => [50.3036, 4.6497],
        'meppen' => [52.7000, 7.3300],
    ];

    /** Dichtstbijzijnde circuit met trackdays, met 'km'. */
    public static function nearestCircuit(array $point): ?array
    {
        $circuits = self::circuits();

        return collect(self::CIRCUIT_POINTS)
            ->filter(fn ($p, $slug) => $circuits->has($slug))
            ->map(fn ($p, $slug) => $circuits[$slug] + ['km' => self::km($point, ['lat' => $p[0], 'lon' => $p[1]]), 'listed' => self::listedCircuits()->has($slug)])
            ->sortBy('km')->first();
    }

    public static function trackdays(): array
    {
        return self::load('trackdays');
    }

    public static function organizers(): Collection
    {
        return collect(self::trackdays()['organizers'] ?? [])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /** [slug => circuit] */
    public static function circuits(): Collection
    {
        return collect(self::trackdays()['circuits'] ?? [])->keyBy('slug');
    }

    /** Circuits met genoeg organisatoren voor een eigen pagina, met 'count'. */
    public static function listedCircuits(): Collection
    {
        $counts = self::organizers()->flatMap(fn ($o) => $o['circuits'] ?? [])->countBy();

        return self::circuits()
            ->map(fn ($c, $slug) => $c + ['count' => $counts[$slug] ?? 0])
            ->filter(fn ($c) => $c['count'] >= self::MIN_ORGANIZERS)
            ->sortByDesc('count');
    }
}
