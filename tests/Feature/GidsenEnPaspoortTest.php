<?php

namespace Tests\Feature;

use App\Mail\ShopMonthlyReport;
use App\Support\Beheer;
use App\Support\ClaimStore;
use App\Support\PlatformData;
use App\Support\ShopStats;
use App\Support\Totp;
use App\Support\VerifiedShops;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Ronde 3 (9-12-2026): gidsen, Motorpaspoort, maandrapport, startbewijs. */
class GidsenEnPaspoortTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        PlatformData::$dir = base_path('tests/fixtures/platform');
        PlatformData::flush();
        VerifiedShops::flush();
        $this->storage = sys_get_temp_dir() . '/rr-r3-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        mkdir($this->storage . '/framework/views', 0777, true);
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->storage));
        PlatformData::$dir = null;
        PlatformData::flush();
        VerifiedShops::flush();
        parent::tearDown();
    }

    public function test_gidsen_tonen_officiele_bedragen_en_faq(): void
    {
        $this->get('/motorrijbewijs')->assertOk()
            ->assertSee('€ 50,50', false)->assertSee('€ 83,00', false)->assertSee('€ 147,00', false)
            ->assertSee('FAQPage', false);
        $this->get('/motorbeurs-utrecht')->assertOk()->assertSee('"@type":"Event"', false)->assertSee('2027-02-18', false);
        $this->get('/wegenbelasting-motor')->assertOk()->assertSee('per kwartaal', false)->assertSee('40 jaar', false);
        $this->get('/sitemaps/paginas.xml')->assertSee(route('guides.licence'), false)->assertSee(route('kenteken.index'), false);
    }

    public function test_kentekencheck_motor(): void
    {
        Cache::flush();
        Http::fake([
            'opendata.rdw.nl/resource/m9d7-ebf2.json*' => Http::response([[
                'kenteken' => 'MZ12AB', 'voertuigsoort' => 'Motorfiets', 'merk' => 'YAMAHA', 'handelsbenaming' => 'MT-07',
                'datum_eerste_toelating' => '20220301', 'cilinderinhoud' => '689', 'massa_rijklaar' => '184',
                'wam_verzekerd' => 'Ja', 'openstaande_terugroepactie_indicator' => 'Nee', 'vermogen_massarijklaar' => '0.19',
            ]]),
            'opendata.rdw.nl/resource/8ys7-d773.json*' => Http::response([['nettomaximumvermogen' => '35.00', 'brandstof_omschrijving' => 'Benzine']]),
        ]);

        $this->get('/kenteken-check')->assertOk()->assertSee('Kenteken check motor');
        $this->post('/kenteken-check', ['kenteken' => 'mz-12-ab'])->assertRedirect('/kenteken-check/MZ12AB');
        $this->post('/kenteken-check', ['kenteken' => '12'])->assertSessionHasErrors('kenteken');
        $this->get('/kenteken-check/MZ12AB')->assertOk()
            ->assertSee('Yamaha MT-07')
            ->assertSee('Mag met een A2-rijbewijs')
            ->assertSee('Geen openstaande terugroepactie')
            ->assertSee('noindex', false);
    }

    public function test_maandrapport_gaat_een_keer_per_zaak_per_maand(): void
    {
        Mail::fake();
        $claim = ClaimStore::create(['shop' => 'utrecht/utrecht/kruiswijk-motoren', 'shop_name' => 'Kruiswijk Motoren', 'city' => 'Utrecht', 'url' => 'https://example.nl', 'first_name' => 'Piet', 'last_name' => 'J', 'role' => 'Eigenaar', 'email' => 'piet@example.nl', 'phone' => '', 'kvk' => '12345678', 'changes' => '', 'stats' => true, 'partner' => false, 'official' => false, 'website' => null]);
        ClaimStore::update($claim['id'], fn ($c) => array_merge($c, ['status' => 'approved']));

        $secret = Totp::newSecret();
        Beheer::save('jake@example.nl', 'Jake', 'een-lang-wachtwoord', $secret);
        $res = $this->post('/beheer/inloggen', ['email' => 'jake@example.nl', 'password' => 'een-lang-wachtwoord', 'code' => Totp::at($secret, intdiv(time(), 30))]);
        $this->withCookie(Beheer::COOKIE, $res->getCookie(Beheer::COOKIE)->getValue());

        $this->get('/beheer?tab=zaken')->assertOk()->assertSee('Verstuur 1 maandrapport');
        $this->post('/beheer/rapporten')->assertRedirect();
        Mail::assertSent(ShopMonthlyReport::class, 1);
        $this->post('/beheer/rapporten');
        Mail::assertSent(ShopMonthlyReport::class, 1);
        $this->assertSame(0, ShopStats::month(now()->subMonthNoOverflow()->format('Y-m'), 'utrecht/utrecht/kruiswijk-motoren')['view']);
    }

    public function test_startbewijs_voor_onbekende_code_is_404(): void
    {
        $this->get('/og/race/abcdefg.png')->assertNotFound();
    }
}
