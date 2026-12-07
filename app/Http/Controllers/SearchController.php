<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Motor;
use App\Support\PlatformData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Zoeken vanuit het menu (6-12-2026): motoren, merken, segmenten, circuits, motorzaken per plaats
 * en provincie, platformpagina's en kennisartikelen. Een klein index-array (gecachet, een uur),
 * filteren in PHP: bij een paar duizend items is dat snel genoeg en hoeft er geen zoekdienst bij.
 * "mt07" vindt "MT-07": we vergelijken ook zonder spaties en streepjes.
 */
class SearchController extends Controller
{
    private const TYPES = ['page' => 0, 'motor' => 1, 'brand' => 2, 'dealer' => 3, 'circuit' => 4, 'segment' => 5, 'article' => 6];

    public function index(Request $request): JsonResponse
    {
        $q = self::norm((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }
        $tokens = array_values(array_filter(explode(' ', $q)));
        $compactQ = str_replace(' ', '', $q);

        $hits = collect(self::buildIndex())
            ->filter(function ($item) use ($tokens, $compactQ) {
                if (str_contains($item['compact'], $compactQ)) {
                    return true;
                }
                foreach ($tokens as $t) {
                    if (! str_contains($item['hay'], $t) && ! str_contains($item['compact'], $t)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(function ($item) use ($q, $compactQ) {
                $label = self::norm($item['label']);
                $item['score'] = (str_starts_with($label, $q) || str_starts_with(str_replace(' ', '', $label), $compactQ) ? 0 : 10)
                    + self::TYPES[$item['type']]
                    - (count(array_intersect($tokensOrQ = explode(' ', $q), explode(' ', $label))) === count($tokensOrQ) ? 3 : 0)
                    + ($item['type'] === 'motor' ? (2100 - (int) ($item['year'] ?? 2000)) / 100 : 0);

                return $item;
            })
            ->sortBy('score')
            ->take(8)
            ->map(fn ($i) => ['type' => $i['type'], 'label' => $i['label'], 'sub' => $i['sub'], 'url' => $i['url']])
            ->values();

        return response()->json(['results' => $hits])->header('Cache-Control', 'public, max-age=600');
    }

    private static function buildIndex(): array
    {
        return Cache::remember('search-index-v4', 3600, function () {
            $items = [];
            $add = function (string $type, string $label, string $sub, string $url, string $extra = '', ?int $year = null) use (&$items) {
                $hay = self::norm($label . ' ' . $extra);
                $items[] = ['type' => $type, 'label' => $label, 'sub' => $sub, 'url' => $url, 'hay' => $hay, 'compact' => str_replace(' ', '', $hay), 'year' => $year];
            };

            $add('page', 'Welke motor past bij mij?', 'Simuleer jouw nieuwe motor', route('wizard.index'), 'advies test simulator kiezen');
            $add('page', 'Vergelijken', 'Race twee motoren tegen elkaar', route('simulation.index'), 'simulatie race vs');
            $add('page', 'Kosten per maand', 'Wegenbelasting en brandstof', route('platform.costs'), 'wegenbelasting mrb brandstof verbruik kosten schorsen');
            $add('page', 'Motorverzekering', '6 verzekeraars vergeleken', route('platform.insurance'), 'verzekering wa allrisk casco');
            $add('page', 'Motorzaken', 'Officiële dealers in Nederland', route('platform.dealers'), 'dealer motorzaak winkel proefrit');
            $add('page', 'Trackdays', 'Alle organisatoren vergeleken', route('platform.trackdays'), 'circuit circuitdag circuittraining racen');
            $add('page', 'A2-motoren', 'Tot 35 kW', route('a2-motoren'), 'a2 rijbewijs 35 kw beginner');

            $motors = Motor::query()->orderBy('brand')->orderBy('model')->get();
            foreach ($motors as $m) {
                $add('motor', $m->label(), $m->categoryLabel() . ' · ' . $m->power_hp . ' pk · ' . $m->weight_kg . ' kg', route('brands.model', [Str::slug($m->brand), $m->slug()]), $m->model, $m->year);
            }
            foreach ($motors->groupBy('brand') as $brand => $group) {
                $add('brand', $brand, $group->count() . ' modellen', route('brands.show', Str::slug($brand)), 'merk modellen');
            }
            foreach (Motor::CATEGORIES as $key => $label) {
                $add('segment', is_array($label) ? ($label['label'] ?? $key) : $label, 'Segment', route('segments.show', $key), $key);
            }
            foreach (PlatformData::dealerBrands() as $brand => $n) {
                $add('dealer', $brand . '-dealers', $n . ' vestigingen in Nederland', route('platform.dealers.brand', Str::slug($brand)), 'dealer motorzaak ' . $brand);
            }
            foreach (PlatformData::dealerProvinces() as $slug => $n) {
                $add('dealer', 'Motorzaken provincie ' . PlatformData::PROVINCES[$slug], $n . ' motorzaken', route('platform.dealers.province', $slug), 'dealer motorzaak provincie');
            }
            // 7-12-2026: plaatspagina's en elke zaak met een eigen pagina.
            foreach (PlatformData::cities() as $c) {
                $add('dealer', 'Motorzaak ' . $c['city'], $c['count'] . ' motorzaken · ' . PlatformData::PROVINCES[$c['province_slug']], route('platform.dealers.city', [$c['province_slug'], $c['slug']]), 'dealer motorzaak plaats');
            }
            foreach (PlatformData::allShops() as $d) {
                $add('dealer', $d['name'], $d['kind_label'] . ' · ' . $d['city'], PlatformData::shopUrl($d), 'motorzaak ' . $d['city'] . ' ' . implode(' ', $d['brands']));
            }
            foreach (PlatformData::listedCircuits() as $slug => $c) {
                $add('circuit', $c['name'], 'Trackdays · ' . $c['count'] . ' organisatoren', route('platform.trackdays.circuit', $slug), 'trackday circuit ' . ($c['city'] ?? ''));
            }
            foreach (Article::query()->published()->latest()->limit(300)->get(['title', 'slug']) as $a) {
                $add('article', $a->title, 'Kennisbank', route('kennis.show', $a));
            }

            return $items;
        });
    }

    private static function norm(string $s): string
    {
        $s = mb_strtolower(Str::ascii($s));

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', ' ', $s)));
    }
}
