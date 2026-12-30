<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Motor;
use App\Models\Partner;
use App\Support\Alternatives;
use App\Support\PlatformData;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Sitemap-index met deelsitemaps (24-11-2026).
 *
 * Waarom: de oude /sitemap.xml zette ruim 27.000 URL's in één Blade-view en gebruikte daarvoor
 * ongeveer 119 MB van de 128 MB PHP-geheugen. Met meer motoren groeit het aantal vergelijkingen
 * kwadratisch, dus die ene sitemap zou vanzelf stukgaan. Nu: een index met kleine delen, en de
 * vergelijkingen worden met platte arrays opgebouwd in plaats van met duizenden modelobjecten.
 *
 * Geen <priority> en <changefreq>: Google negeert beide. Wel <lastmod> waar een betrouwbare
 * datum bestaat.
 */
class SitemapController extends Controller
{
    public const PER_FILE = 5000;

    /** @var array<string, list<array{0: string, 1: ?string}>>|null */
    private ?array $groups = null;

    public function index(): Response
    {
        // Per bestand een eigen lastmod (9-12-2026): eerder kreeg alles de laatste wijziging van een motor
        // (14 oktober), waardoor Google de nieuwe motorzaken- en plaatspagina's niet als nieuw zag.
        $lastmod = Motor::query()->max('updated_at');
        $pagesLastmod = max(array_filter([(string) $lastmod, $this->dataLastmod(['verzekeraars', 'mrb', 'trackdays']), (string) Article::query()->max('updated_at')]));
        $files = [
            ['loc' => route('sitemaps.pages'), 'lastmod' => $pagesLastmod],
            ['loc' => route('sitemaps.models'), 'lastmod' => $lastmod],
            ['loc' => route('sitemaps.motorzaken'), 'lastmod' => $this->shopsLastmod()],
        ];
        if (config('leads.enabled')) {
            $files[] = ['loc' => route('sitemaps.rijscholen'), 'lastmod' => $this->schoolsLastmod()];
        }
        for ($n = 1; $n <= $this->comparisonFileCount(); $n++) {
            $files[] = ['loc' => route('sitemaps.comparisons', $n), 'lastmod' => $lastmod];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($files as $file) {
            $xml .= '<sitemap><loc>' . e($file['loc']) . '</loc>' . $this->lastmod($file['lastmod']) . "</sitemap>\n";
        }

        return $this->xml($xml . '</sitemapindex>');
    }

    /** Vaste pagina's, merken, segmenten, A2, alternatieven, partners, artikelen en toplijsten. */
    public function pages(): Response
    {
        $motors = Motor::query()->get();
        $motorsLastmod = $motors->max('updated_at');

        $urls = collect([
            'home', 'wizard.index', 'simulation.index', 'most-searched.index', 'partners.index',
            'partners.apply', 'how-it-works', 'about', 'guides.licence', 'guides.fair', 'guides.roadtax', 'guides.map', 'kenteken.index', 'finders.schools', 'finders.theory', 'schools.join', 'shops.join', 'guides.passrates', 'guides.trackdayAdvanced', 'privacy', 'disclaimer', 'terms', 'contact', 'yearly-report.show',
        ])->map(fn ($name) => [route($name), null]);
        foreach (['kosten', 'examen', 'lessen'] as $page) {
            $urls->push([route('guides.licence.page', $page), null]);
        }

        foreach (['brands.index', 'segments.index', 'a2-motoren'] as $name) {
            $urls->push([route($name), $motorsLastmod]);
        }
        foreach (SegmentController::a2Segments($motors)->keys() as $key) {
            $urls->push([route('a2-motoren.segment', $key), $motorsLastmod]);
        }
        foreach ($motors->groupBy('brand') as $brand => $group) {
            $urls->push([route('brands.show', Str::slug($brand)), $group->max('updated_at')]);
        }
        foreach (array_keys(Motor::CATEGORIES) as $key) {
            $urls->push([route('segments.show', $key), $motors->where('category', $key)->max('updated_at')]);
        }
        foreach ($motors as $motor) {
            // Alleen modellen die echt een pagina hebben (genoeg alternatieven), anders 404's.
            if (Alternatives::isListed($motor) && Alternatives::for($motor, $motors)->count() >= Alternatives::MIN) {
                $urls->push([route('brands.alternatives', [Str::slug($motor->brand), $motor->slug()]), $motorsLastmod]);
            }
        }
        foreach (Partner::query()->verified()->get() as $partner) {
            $urls->push([route('partners.show', $partner), $partner->updated_at]);
        }
        foreach (Article::query()->published()->get()->filter->isIndexable() as $article) {
            $urls->push([route('kennis.show', $article), $article->updated_at]);
        }
        foreach (array_keys(ToplijstController::lists()) as $slug) {
            $urls->push([route('toplijst.show', $slug), $motorsLastmod]);
        }

        // Platformpagina's (4-12-2026): alleen wat ook echt een pagina heeft, zie PlatformController.
        $platform = [
            'platform.insurance' => ! empty(PlatformData::insurance()['insurers']),
            'platform.costs' => PlatformData::mrbByProvince()->isNotEmpty(),
            'platform.trackdays' => PlatformData::organizers()->isNotEmpty(),
        ];
        $platform['garage.start'] = $platform['garage.plus'] = true;
        $platform['detailers.index'] = \App\Support\Detailers::all()->isNotEmpty();
        foreach (array_keys(array_filter($platform)) as $name) {
            $urls->push([route($name), null]);
        }
        foreach (PlatformData::listedCircuits()->keys() as $slug) {
            $urls->push([route('platform.trackdays.circuit', $slug), $this->dataLastmod(['trackdays'])]);
        }

        return $this->urlset($urls->all());
    }

    /** Motorzaken (9-12-2026): overzicht, provincies, plaatsen, zaken en merken in een eigen sitemap. */
    public function motorzaken(): Response
    {
        $at = $this->shopsLastmod();
        $urls = collect();
        if (PlatformData::dealers()->isNotEmpty()) {
            $urls->push([route('platform.dealers'), $at]);
        }
        foreach (PlatformData::dealerProvinces()->keys() as $slug) {
            $urls->push([route('platform.dealers.province', $slug), $at]);
        }
        foreach (PlatformData::cities() as $c) {
            $urls->push([route('platform.dealers.city', [$c['province_slug'], $c['slug']]), $at]);
        }
        $verified = \App\Support\VerifiedShops::all();
        foreach (PlatformData::allShops() as $d) {
            $key = \App\Support\ShopStats::key($d);
            $urls->push([PlatformData::shopUrl($d), self::latest($verified[$key]['at'] ?? null, $at)]);
        }
        foreach (PlatformData::dealerBrands()->keys() as $brand) {
            $urls->push([route('platform.dealers.brand', Str::slug($brand)), $at]);
        }

        return $this->urlset($urls->all());
    }

    /** Rijscholen (20-12-2026): plaatspagina's en een pagina per school; sinds 26-12-2026 staan alle scholen erin. */
    public function rijscholen(): Response
    {
        abort_unless(config('leads.enabled'), 404);
        $at = $this->schoolsLastmod();
        $urls = [];
        foreach (\App\Support\DrivingSchools::cities() as $c) {
            $urls[] = [route('schools.city', $c['slug']), $at];
            foreach ($c['schools'] as $s) {
                $urls[] = [\App\Support\DrivingSchools::url($s), $at];
            }
        }

        return $this->urlset($urls);
    }

    /** Pagina's zelf (20-12-2026) of de CBR-data, of een school die van de site ging: de laatste telt. */
    public const SCHOOLS_TEMPLATE_CHANGED = '2026-12-27T12:51:00+01:00';

    private function schoolsLastmod(): ?string
    {
        $status = @filemtime(\App\Support\DrivingSchools::statusPath()) ?: null;

        return self::latest($this->dataLastmod(['rijscholen']), $status ? date(DATE_ATOM, $status) : null, self::SCHOOLS_TEMPLATE_CHANGED);
    }

    /** Laatste wijziging van de genoemde databestanden in resources/data, als ISO-datum. */
    private function dataLastmod(array $names): ?string
    {
        $times = array_filter(array_map(fn ($n) => @filemtime(resource_path('data/' . $n . '.json')) ?: null, $names));

        return $times ? date(DATE_ATOM, max($times)) : null;
    }

    /**
     * Laatste echte wijziging aan de motorzaakpagina's zelf (template), los van de data. Ophogen
     * als de zichtbare inhoud van al die pagina's verandert, niet bij code die bezoekers niet zien:
     * Google vertrouwt lastmod alleen zolang die klopt.
     * 20-12-2026: FAQ per zaak, nieuwe titles en descriptions, openingstijden-fix.
     */
    public const SHOPS_TEMPLATE_CHANGED = '2026-12-27T12:51:00+01:00';

    private function shopsLastmod(): ?string
    {
        $data = $this->dataLastmod(['dealers', 'motorzaken-rdw', 'motorzaken-osm']);
        $verified = @filemtime(\App\Support\VerifiedShops::path()) ?: null;

        return self::latest($data, $verified ? date(DATE_ATOM, $verified) : null, self::SHOPS_TEMPLATE_CHANGED);
    }

    /** De laatste van een paar datums (ISO-tekst of null). */
    private static function latest(?string ...$dates): ?string
    {
        $dates = array_filter($dates);

        return $dates ? collect($dates)->sortBy(fn ($d) => strtotime($d))->last() : null;
    }

    public function models(): Response
    {
        $urls = Motor::query()->get()
            ->map(fn (Motor $motor) => [route('brands.model', [Str::slug($motor->brand), $motor->slug()]), $motor->updated_at])
            ->all();

        return $this->urlset($urls);
    }

    public function comparisons(int $n): Response
    {
        abort_if($n < 1 || $n > $this->comparisonFileCount(), 404);

        $from = ($n - 1) * self::PER_FILE;
        $to = $from + self::PER_FILE;
        $base = rtrim(route('home'), '/') . '/vergelijk/';
        $urls = [];
        $i = 0;

        // Zelfde volgorde en canonieke richting als ComparisonController::pairs().
        foreach ($this->groupedMotors() as $group) {
            $count = count($group);
            for ($a = 0; $a < $count; $a++) {
                for ($b = $a + 1; $b < $count; $b++, $i++) {
                    if ($i < $from) {
                        continue;
                    }
                    if ($i >= $to) {
                        break 3;
                    }
                    $urls[] = [$base . $group[$a][0] . '-vs-' . $group[$b][0], max($group[$a][1], $group[$b][1])];
                }
            }
        }

        return $this->urlset($urls);
    }

    private function comparisonFileCount(): int
    {
        $total = 0;
        foreach ($this->groupedMotors() as $group) {
            $total += intdiv(count($group) * (count($group) - 1), 2);
        }

        return max(1, (int) ceil($total / self::PER_FILE));
    }

    /** @return array<string, list<array{0: string, 1: ?string}>> categorie => [[slug, updated_at], ...] */
    private function groupedMotors(): array
    {
        if ($this->groups === null) {
            $groups = [];
            $rows = Motor::query()->whereNotNull('category')
                ->orderBy('category')->orderBy('brand')->orderBy('model')->orderBy('year')->orderBy('id')
                ->toBase()->get(['category', 'brand', 'model', 'year', 'updated_at']);
            foreach ($rows as $row) {
                $groups[$row->category][] = [Str::slug("{$row->brand} {$row->model} {$row->year}"), $row->updated_at];
            }
            $this->groups = $groups;
        }

        return $this->groups;
    }

    /** @param  list<array{0: string, 1: mixed}>  $urls */
    private function urlset(array $urls): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $date]) {
            $xml .= '<url><loc>' . e($loc) . '</loc>' . $this->lastmod($date) . "</url>\n";
        }

        return $this->xml($xml . '</urlset>');
    }

    private function lastmod(mixed $date): string
    {
        return $date ? '<lastmod>' . Carbon::parse($date)->toAtomString() . '</lastmod>' : '';
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
