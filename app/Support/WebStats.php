<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Cijfers uit Google Analytics en Search Console voor beheer (17-12-2026). De agent op Jakes Mac
 * haalt ze op en stuurt ze door, zodat er geen Google-sleutel op de server hoeft te staan.
 * storage/app/beheer/webstats.json: {ga: {p7, p28, p90, daily}, gsc: {idem}, apify: {...}, received_at}.
 */
class WebStats
{
    public const PERIODS = [7 => '7 dagen', 28 => '28 dagen', 90 => '90 dagen'];

    public const CHANNELS = ['Organic Search' => 'Zoekmachines', 'Direct' => 'Direct', 'Referral' => 'Andere websites', 'Organic Social' => 'Social media', 'Organic Video' => 'Video', 'Organic Shopping' => 'Shopping', 'Email' => 'E-mail', 'Paid Search' => 'Betaald zoeken', 'Paid Social' => 'Betaald social', 'AI Assistant' => 'AI-assistenten', 'Unassigned' => 'Onbekend'];

    public const EVENTS = [
        'race_start' => 'Race gestart', 'race_complete' => 'Race afgerond', 'wizard_start' => 'Motortest gestart', 'wizard_complete' => 'Motortest afgerond',
        'offer_click' => 'Klik op aanbod', 'partner_click' => 'Klik naar partner', 'generate_lead' => 'Lead verstuurd', 'sign_up' => 'Account aangemaakt',
        'shop_click' => 'Klik bij motorzaak', 'dealer_near' => 'Motorzaak in de buurt gezocht', 'dealer_map' => 'Motorkaart gebruikt', 'search' => 'Gezocht op de site',
        'list_filter' => 'Lijst gefilterd', 'cost_calc' => 'Kosten berekend', 'cta_view' => 'Knop gezien', 'cta_click' => 'Klik op knop', 'share' => 'Uitslag gedeeld', 'scroll' => 'Tot onderaan gescrold',
    ];

    public static function path(): string
    {
        return storage_path('app/beheer/webstats.json');
    }

    public static function all(): array
    {
        return JsonFile::read(self::path());
    }

    /** Nieuwe cijfers per bron; een bron die nu ontbreekt (Google even stuk) houdt zijn oude cijfers. */
    public static function store(array $data): void
    {
        JsonFile::update(self::path(), function (array $old) use ($data) {
            foreach (['ga', 'gsc', 'apify'] as $k) {
                if (! empty($data[$k]) && is_array($data[$k])) {
                    $old[$k] = $data[$k] + ['at' => now()->toIso8601String()];
                }
            }

            return $old;
        });
    }

    /** Cijfers van één bron voor één periode, of null als er nog niets is. */
    public static function period(string $source, int $days): ?array
    {
        $s = self::all()[$source] ?? null;
        if (! $s || empty($s['p' . $days]['tot'])) {
            return null;
        }
        $at = Carbon::parse($s['at']);

        return $s['p' . $days] + [
            'daily' => array_slice($s['daily'] ?? [], -$days),
            'at' => $at->timezone('Europe/Amsterdam'),
            'stale' => $at->lt(now()->subHours(24)),
        ];
    }

    /** Analytics telt pas sinds 8-12-2026 iedereen; daarvoor alleen bezoekers met toestemming. */
    public const GA_COMPLETE_FROM = '2026-12-08';

    /** Is de periode ervoor ook compleet gemeten? Zo niet, dan is een groeicijfer schijn. */
    public static function gaComparable(int $days): bool
    {
        return now('Europe/Amsterdam')->subDays(2 * $days)->toDateString() >= self::GA_COMPLETE_FROM;
    }

    /**
     * Kansen zonder namen van motorzaken: wie daarop zoekt, wil die zaak zelf vinden.
     *
     * @param  array<int, array>  $rows
     * @param  iterable<array>  $shops
     */
    public static function withoutShopNames(array $rows, iterable $shops): array
    {
        $words = fn ($t) => array_filter(explode(' ', \Illuminate\Support\Str::slug($t, ' ')));
        $names = collect($shops)->map(fn ($s) => array_flip($words($s['name'] . ' ' . $s['city'])))->all();
        $cities = collect($shops)->flatMap(fn ($s) => $words($s['city']))->flip()->all();
        $generic = array_flip(['motor', 'motoren', 'motorzaak', 'motorshop', 'motorcycles', 'dealer', 'yamaha', 'honda', 'kawasaki', 'suzuki', 'bmw', 'ducati', 'ktm', 'triumph', 'harley', 'davidson']);

        return array_values(array_filter($rows, function ($r) use ($words, $names, $cities, $generic) {
            $q = $words($r[0]);
            if (! array_filter($q, fn ($w) => ! isset($generic[$w]) && ! isset($cities[$w]))) {
                return true; // alleen merk, plaats of algemeen woord: wel een kans
            }
            foreach ($names as $n) {
                if (! array_filter($q, fn ($w) => ! isset($n[$w]))) {
                    return false;
                }
            }

            return true;
        }));
    }

    /** Verschil in procenten met de periode ervoor; null als er niets te vergelijken valt. */
    public static function change(float|int|null $now, float|int|null $prev): ?int
    {
        return $prev ? (int) round(($now - $prev) / $prev * 100) : null;
    }
}
