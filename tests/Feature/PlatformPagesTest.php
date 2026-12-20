<?php

namespace Tests\Feature;

use App\Models\Motor;
use App\Support\PlatformData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Verzekering, kosten, motorzaken en trackdays (4-12-2026), op vaste testdata. */
class PlatformPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        PlatformData::$dir = base_path('tests/fixtures/platform');
        PlatformData::flush();
    }

    protected function tearDown(): void
    {
        PlatformData::$dir = null;
        PlatformData::flush();
        parent::tearDown();
    }

    public function test_verzekeringspagina_toont_aanbieders_circuitdekking_en_utm(): void
    {
        $this->get('/motorverzekering')->assertOk()
            ->assertSee('Alpha Verzekeringen')
            ->assertSee('Geen dekking tijdens snelheidsritten', false)
            ->assertSee('https://beta.example/motor?x=1&amp;utm_source=rev-race.nl', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertDontSee('passende verzekering');
    }

    public function test_kostenpagina_rekent_met_mrb_en_geschat_verbruik(): void
    {
        $motor = Motor::query()->where('displacement_cc', '>=', 700)->where('displacement_cc', '<', 1000)->first();

        // Utrecht 45/3 = 15, brandstof 500 km x geschat verbruik (vermogen + cc) x € 2.
        $litres = \App\Support\PlatformData::fuelEstimate($motor->displacement_cc, $motor->power_hp);
        $expected = number_format(15 + 5 * $litres * 2, 0, ',', '.');
        $this->get('/kosten-motor-per-maand?motor=' . $motor->id)->assertOk()
            ->assertSee('€ ' . $expected . '<small>per maand</small>', false)
            ->assertSee('Verbruik geschat op ' . $motor->power_hp . ' pk', false)
            ->assertSee('Wat kost de ' . $motor->brand . ' ' . $motor->model, false)
            ->assertSee('<link rel="canonical" href="' . route('platform.costs') . '">', false);
    }

    public function test_plaatspagina_en_pagina_per_zaak(): void
    {
        // Utrecht heeft twee zaken (dealer + RDW-zaak): eigen plaatspagina. Amersfoort één: niet.
        $this->get('/motorzaken/utrecht/utrecht')->assertOk()
            ->assertSee('Motorzaak Utrecht')
            ->assertSee('Kruiswijk Motoren')
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('data-mx', false);
        $this->get('/motorzaken/utrecht/amersfoort')->assertNotFound();

        $this->get('/motorzaken/utrecht/utrecht/kruiswijk-motoren')->assertOk()
            ->assertSee('<h1>Kruiswijk Motoren</h1>', false)
            ->assertSee('"@type":"MotorcycleDealer"', false)
            ->assertSee('erkend voor de handel in voertuigen')
            ->assertSee('Moto Utrecht')
            ->assertSee('vrijdag');
        $this->get('/motorzaken/utrecht/utrecht/bestaat-niet')->assertNotFound();

        $this->get('/sitemaps/motorzaken.xml')->assertOk()
            ->assertSee(route('platform.dealers.shop', ['utrecht', 'utrecht', 'kruiswijk-motoren']), false)
            ->assertSee(route('platform.dealers.city', ['utrecht', 'utrecht']), false);
    }

    public function test_dealers_per_merk_en_provincie(): void
    {
        $this->get('/merken/honda/dealers')->assertOk()
            ->assertSee('Honda-dealers in Nederland')
            ->assertSee('Honda Amersfoort');

        // Zelfde zaak voor twee merken wordt op de provinciepagina één kaart met beide merken.
        $html = $this->get('/motorzaken/utrecht')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '>Moto Utrecht</a></h3>'));
        $this->assertStringContainsString('<span>Honda</span><span>Yamaha</span>', $html);

        // Te weinig dealers: geen dunne pagina.
        $this->get('/merken/yamaha/dealers')->assertNotFound();
        $this->get('/motorzaken/zuid-holland')->assertNotFound();
        $this->get('/motorzaken')->assertOk()->assertSee(route('platform.dealers.province', 'utrecht'), false);
    }

    public function test_trackdays_overzicht_en_circuitpagina(): void
    {
        $this->get('/trackdays')->assertOk()
            ->assertSee('Trackdays4all')
            ->assertSee('Zuid Racing')
            ->assertSee(route('platform.trackdays.circuit', 'assen'), false);

        $this->get('/trackdays/assen')->assertOk()->assertSee('Trackday op TT Circuit Assen');
        $this->get('/trackdays/zolder')->assertNotFound();
    }

    public function test_faq_schema_gelijk_aan_zichtbare_vragen(): void
    {
        foreach (['/trackdays', '/trackdays/assen', '/motorverzekering', '/kosten-motor-per-maand', '/motorzaken', '/motorzaken/utrecht', '/merken/honda/dealers', '/motorzaken/utrecht/utrecht/kruiswijk-motoren'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
            $faq = collect($m[1])->map(fn ($j) => json_decode($j, true))->firstWhere('@type', 'FAQPage');
            $this->assertNotNull($faq, $url);
            $this->assertGreaterThanOrEqual(4, count($faq['mainEntity']), $url);
            $this->assertSame(count($faq['mainEntity']), substr_count($html, '<details class="faq-item"'), $url);
        }
    }

    public function test_geen_product_schema_op_model_en_vergelijking(): void
    {
        // Motorcycle/Vehicle/Product zonder offers/review/aggregateRating = fout in Search Console.
        [$a, $b] = Motor::query()->where('brand', 'Honda')->limit(2)->get()->all();
        foreach (['/merken/honda/' . $a->slug(), '/vergelijk/' . $a->slug() . '-vs-' . $b->slug()] as $url) {
            $res = $this->get($url);
            $html = $res->isRedirect() ? $this->get($res->headers->get('Location'))->assertOk()->getContent() : $res->assertOk()->getContent();
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
            $this->assertNotEmpty($m[1], $url);
            foreach ($m[1] as $json) {
                $this->assertNotNull(json_decode($json, true), $url);
                $this->assertDoesNotMatchRegularExpression('/"@type":"(Product|Vehicle|Motorcycle|ProductModel)"/', $json, $url);
            }
        }
    }

    public function test_interne_vergelijkingslinks_zijn_canoniek(): void
    {
        // Ahrefs (20-12-2026): 307 pagina's linkten naar de niet-canonieke richting (301).
        $honda = Motor::query()->where('brand', 'Honda')->whereNotNull('category')->get();
        $pages = ['/merken/honda', '/merken/honda/' . $honda->first()->slug(), '/merken/honda/' . $honda->last()->slug()];
        $first = $honda->first();
        $other = $honda->first(fn ($m) => $m->category === $first->category && $m->isNot($first));
        $pages[] = '/vergelijk/' . \App\Http\Controllers\ComparisonController::canonicalSlug($first, $other);
        $checked = 0;
        foreach ($pages as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            preg_match_all('#href="' . preg_quote(url('/vergelijk'), '#') . '/([^"?]+)"#', $html, $m);
            foreach (array_unique($m[1]) as $slug) {
                // Alleen de richting controleren, zonder de zware racepagina te renderen.
                [$sa, $sb] = explode('-vs-', $slug, 2);
                $ma = Motor::all()->first(fn ($x) => $x->slug() === $sa);
                $mb = Motor::all()->first(fn ($x) => $x->slug() === $sb);
                $this->assertNotNull($ma, $slug);
                $this->assertSame(\App\Http\Controllers\ComparisonController::canonicalSlug($ma, $mb), $slug, $page);
                $checked++;
            }
        }
        $this->assertGreaterThan(5, $checked);
    }

    public function test_zelfde_model_ander_jaar_heeft_een_canonieke_richting(): void
    {
        $a = Motor::query()->first();
        $b = $a->replicate();
        $b->year = $a->year + 3;
        $b->save();
        $canon = \App\Http\Controllers\ComparisonController::canonicalSlug($a, $b);
        $this->assertSame($a->slug() . '-vs-' . $b->slug(), $canon);
        $this->get('/vergelijk/' . $canon)->assertOk();
        $this->get('/vergelijk/' . $b->slug() . '-vs-' . $a->slug())->assertRedirect('/vergelijk/' . $canon);
    }

    public function test_motorzaakpagina_faq_en_passende_title(): void
    {
        $html = $this->get('/motorzaken/utrecht/utrecht/kruiswijk-motoren')->assertOk()
            ->assertSee('Wat is het adres van', false)
            ->assertSee('Klopt de informatie over', false)
            ->getContent();
        foreach (['/motorzaken', '/motorzaken/utrecht', '/motorzaken/utrecht/utrecht', '/merken/honda/dealers', '/motorzaken/utrecht/utrecht/kruiswijk-motoren'] as $url) {
            $page = $url === '/motorzaken/utrecht/utrecht/kruiswijk-motoren' ? $html : $this->get($url)->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#s', $page, $t);
            preg_match('#<meta name="description" content="(.*?)"#s', $page, $d);
            $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode(trim($t[1]), ENT_QUOTES)), $url . ': ' . $t[1]);
            $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($d[1], ENT_QUOTES)), $url . ': ' . $d[1]);
            $this->assertStringNotContainsString(' 1 zaken', $t[1], $url);
        }
    }

    public function test_seotext_kiest_de_rijkste_die_past(): void
    {
        $this->assertSame('Kort | RevRace', \App\Support\SeoText::title(['Kort']));
        $this->assertSame(str_repeat('a', 58), \App\Support\SeoText::title([str_repeat('a', 70), str_repeat('a', 58)]));
        $this->assertLessThanOrEqual(155, mb_strlen(\App\Support\SeoText::description([str_repeat('woord ', 60)])));
        $this->assertSame('1 zaak', \App\Support\SeoText::count(1, 'zaak', 'zaken'));
    }

    public function test_sitemap_motorzaken_lastmod_niet_ouder_dan_template(): void
    {
        $xml = $this->get('/sitemaps/motorzaken.xml')->assertOk()->getContent();
        preg_match_all('#<lastmod>([^<]+)</lastmod>#', $xml, $m);
        $this->assertNotEmpty($m[1]);
        $min = strtotime(\App\Http\Controllers\SitemapController::SHOPS_TEMPLATE_CHANGED);
        foreach ($m[1] as $d) {
            $this->assertGreaterThanOrEqual($min, strtotime($d), $d);
        }
    }

    public function test_modelpagina_heeft_het_blok_rijden_met(): void
    {
        $motor = Motor::query()->where('brand', 'Honda')->first();

        $this->get('/merken/honda/' . $motor->slug())->assertOk()
            ->assertSee('Rijden met de ' . $motor->shortLabel(), false)
            ->assertSee(route('platform.dealers.brand', 'honda'), false)
            ->assertSee(route('platform.costs', ['motor' => $motor->id]), false);
    }

    public function test_sitemap_bevat_platformpaginas(): void
    {
        $this->get('/sitemaps/paginas.xml')->assertOk()
            ->assertSee(route('platform.insurance'), false)
            ->assertSee(route('platform.trackdays.circuit', 'assen'), false);
        // Motorzaken staan sinds 9-12-2026 in een eigen sitemap met een eigen lastmod.
        $this->get('/sitemaps/motorzaken.xml')->assertOk()
            ->assertSee(route('platform.dealers'), false)
            ->assertSee(route('platform.dealers.brand', 'honda'), false)
            ->assertSee('/motorzaken/utrecht/utrecht/kruiswijk-motoren', false)
            ->assertSee('<lastmod>', false)
            ->assertDontSee(route('platform.dealers.brand', 'yamaha'), false);
        $this->get('/sitemap.xml')->assertSee(route('sitemaps.motorzaken'), false);
    }

    public function test_zonder_data_geen_paginas(): void
    {
        PlatformData::$dir = sys_get_temp_dir() . '/bestaat-niet-' . uniqid();
        PlatformData::flush();

        $this->get('/motorverzekering')->assertNotFound();
        $this->get('/trackdays')->assertNotFound();
        $motor = Motor::query()->first();
        $this->get('/merken/' . Str::slug($motor->brand) . '/' . $motor->slug())->assertOk()->assertDontSee('id="rijden"', false);
    }
}
