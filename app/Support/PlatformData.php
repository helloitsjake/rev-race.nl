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

    public static function dealersForBrand(string $brand): Collection
    {
        return self::dealers()->where('brand', $brand)->sortBy([['province', 'asc'], ['city', 'asc']])->values();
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

    /** [provincieslug => aantal vestigingen] voor provincies met genoeg vestigingen. */
    /**
     * Vrije motorzaken en werkplaatsen uit OpenStreetMap (6-12-2026), zie
     * Data/dealer-scripts/geo_merge.py. Al ontdubbeld tegen de officiële dealers. Licentie ODbL:
     * naamsvermelding "© OpenStreetMap-bijdragers" op elke pagina die ze toont.
     */
    public static function independents(): Collection
    {
        return collect(self::load('motorzaken-osm')['shops'] ?? [])
            ->map(fn ($d) => $d + [
                'brand' => null,
                'brands' => [],
                'type' => $d['kind'] ?? 'motorzaak',
                'province_slug' => array_search($d['province'] ?? '', self::PROVINCES, true) ?: null,
            ])
            ->filter(fn ($d) => $d['province_slug'] && ! empty($d['name']) && ! empty($d['city']))
            ->values();
    }

    /** Alle vestigingen: officiële dealers samengevoegd per adres (met hun merken) plus vrije zaken. */
    public static function allShops(): Collection
    {
        $official = self::dealers()
            ->groupBy(fn ($d) => self::shopKey($d))
            ->map(fn ($group) => $group->first() + ['brands' => $group->pluck('brand')->unique()->sort()->values()->all(), 'official' => true])
            ->values();

        return $official->concat(self::independents()->map(fn ($d) => $d + ['official' => false]))->values();
    }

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
