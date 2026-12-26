<?php

namespace Tests\Feature;

use App\Support\ClaimStore;
use App\Support\DrivingSchools;
use App\Support\MailDrafts;
use App\Support\PartnerAccess;
use App\Support\SchoolPartners;
use App\Support\ShopStats;
use App\Support\TestRides;
use App\Support\VerifiedShops;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Plan 2027 (26-12-2026): pakketten, proefritaanvraag, partneroverzicht, gratis vermelding. */
class PartnerPlansTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    private const SHOP = 'drenthe/eeserveen/adventure-shield';

    protected function setUp(): void
    {
        parent::setUp();
        config(['leads.enabled' => true, 'leads.notify_email' => 'hello@example.nl', 'revrace.inbox' => 'hello@example.nl']);
        $this->storage = sys_get_temp_dir() . '/rr-plans-' . uniqid();
        mkdir($this->storage . '/app/beheer', 0777, true);
        mkdir($this->storage . '/framework/views', 0777, true);
        $this->app->useStoragePath($this->storage);
        VerifiedShops::flush();
        DrivingSchools::flush();
        Mail::fake();
        MailDrafts::fake();
    }

    protected function tearDown(): void
    {
        MailDrafts::$fake = null;
        VerifiedShops::flush();
        exec('rm -rf ' . escapeshellarg($this->storage));
        parent::tearDown();
    }

    private function ride(string $email = 'kees@example.nl'): void
    {
        $this->post('/motorzaken/' . self::SHOP . '/proefrit', ['name' => 'Kees', 'email' => $email, 'phone' => '0612345678', 'model' => 'CFMoto 450MT', 'licence' => 'A2', 'when' => 'maand', 'consent' => '1'])
            ->assertRedirect(route('testride.thanks'));
    }

    private function verify(bool $pro = false): void
    {
        ClaimStore::create(['id' => 'c1', 'shop' => self::SHOP, 'shop_name' => 'Adventure Shield', 'email' => 'eigenaar@example.nl', 'first_name' => 'Eva', 'status' => 'approved']);
        VerifiedShops::add(self::SHOP, ['id' => ClaimStore::all()->first()['id'], 'first_name' => 'Eva']);
        if ($pro) {
            VerifiedShops::togglePremium(self::SHOP);
        }
    }

    public function test_motorzaak_heeft_proefritformulier_en_partnerpagina(): void
    {
        $this->get('/motorzaken/' . self::SHOP)->assertOk()->assertSee('Proefrit aanvragen bij Adventure Shield', false)->assertSee('/motorzaken/' . self::SHOP . '/proefrit', false)
            ->assertDontSee('partner-badge', false);
        $this->get('/voor-dealers')->assertOk()->assertSee('Dealer Pro', false)->assertSee('€ 199', false)->assertSee('€ 35', false)->assertSee('geen garantie op aanvragen', false)->assertDontSee('introductieplekken', false);
    }

    public function test_proefrit_zonder_claim_gaat_als_concept_naar_hello_en_eerste_is_gratis(): void
    {
        $this->ride();
        $r = TestRides::all()->first();
        $this->assertSame(self::SHOP, $r['shop']);
        $this->assertSame(0, $r['price']);
        $d = MailDrafts::$fake[0];
        $this->assertSame('hello@example.nl', $d['to']);
        $this->assertStringContainsString('geen mailadres bekend', $d['body']);
        $this->assertStringContainsString('Deze eerste aanvraag is gratis', $d['body']);
        $this->assertStringContainsString('CFMoto 450MT', $d['body']);
        $this->ride('lisa@example.nl');
        $this->assertSame(35, TestRides::all()->firstWhere('email', 'lisa@example.nl')['price']);
        $this->get(route('testride.thanks'))->assertOk();
    }

    public function test_dealer_pro_is_een_plek_en_staat_bovenaan(): void
    {
        $this->verify(pro: true);
        $this->assertSame(199, VerifiedShops::all()[self::SHOP]['plan_price']);
        $this->ride();
        $this->ride('lisa@example.nl');
        $d = MailDrafts::$fake[0];
        $this->assertSame('eigenaar@example.nl', $d['to']);
        $this->assertStringContainsString('eerste proefritaanvraag', $d['body']);
        $this->assertSame(35, TestRides::all()->firstWhere('email', 'lisa@example.nl')['price']);
        $this->get('/motorzaken/' . self::SHOP)->assertSee('partner-badge', false);
        $this->get('/merken/cfmoto/dealers')->assertOk()->assertSee('RevRace-partner · Officiële dealer', false);
    }

    public function test_werkplaats_heeft_geen_proefrit(): void
    {
        $this->get('/motorzaken/friesland/oosterwolde/asm-motoren')->assertOk()->assertDontSee('/proefrit', false);
        $this->post('/motorzaken/friesland/oosterwolde/asm-motoren/proefrit', [])->assertNotFound();
    }

    public function test_partneroverzicht_via_privelink(): void
    {
        $this->verify(pro: true);
        ShopStats::add(self::SHOP, 'view');
        ShopStats::add(self::SHOP, 'route');
        $this->ride();
        $url = PartnerAccess::url('dealer', self::SHOP);
        $this->assertSame($url, PartnerAccess::url('dealer', self::SHOP));
        $res = $this->get($url)->assertOk()->assertSee('Adventure Shield', false)->assertSee('Proefritaanvragen', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringNotContainsString('kees@example.nl', $res->getContent());
        $this->get('/partner/' . str_repeat('a', 32))->assertNotFound();
        // Vervangen maakt de oude link ongeldig.
        $new = PartnerAccess::rotate(basename($url));
        $this->get($url)->assertNotFound();
        $this->get(route('partner.dashboard', $new))->assertOk();
    }

    public function test_school_partneroverzicht_met_cbr_cijfers(): void
    {
        $p = SchoolPartners::create(['name' => 'Wierenga', 'contact' => 'André', 'email' => 'a@example.nl', 'rijschoolnummer' => '6231A1', 'status' => 'active']);
        ShopStats::add('motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool', 'view');
        $this->get(PartnerAccess::url('school', $p['id']))->assertOk()->assertSee('Andre Wierenga', false)->assertSee('Jullie examencijfers', false)->assertSee('Landelijk', false);
        // Rijscholen staan niet in de ranglijst van zaken.
        $this->assertFalse(ShopStats::summary()->has('motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool'));
    }

    public function test_facturen_tellen_abonnement_en_losse_aanvragen(): void
    {
        $this->verify(pro: true);
        $this->ride();
        $p = SchoolPartners::create(['name' => 'Wierenga', 'email' => 'a@example.nl', 'rijschoolnummer' => '6231A1', 'status' => 'active']);
        SchoolPartners::countLead($p['id'], 40);
        $rows = \App\Support\Billing::month(now()->format('Y-m'));
        $this->assertSame(199, $rows->firstWhere('name', 'Adventure Shield')['total']);
        $this->assertSame(40, $rows->firstWhere('name', 'Wierenga')['total']);
    }

    public function test_verkooppagina_en_gidspaginas(): void
    {
        $this->get('/voor-rijscholen/6231A1')->assertOk()->assertSee('Zo staat', false)->assertSee('noindex', false)->assertSee('nr=6231A1', false);
        $this->get('/voor-rijscholen?nr=6231A1')->assertOk()->assertSee('value="6231A1"', false);
        $this->get('/voor-rijscholen/9999Z9')->assertNotFound();
        foreach (['kosten', 'examen', 'lessen'] as $page) {
            $this->get('/motorrijbewijs/' . $page)->assertOk()->assertSee('licnav', false);
        }
        $this->get('/motorrijbewijs/examen')->assertSee('Langzame slalom', false)->assertSee('41', false);
        $this->get('/slagingspercentage-motorrijschool')->assertOk()->assertSee('Zuid-Holland', false)->assertSee('"@type":"Dataset"', false);
        $this->get('/motorrijbewijs')->assertOk()->assertSee('Vanaf 20 jaar', false)->assertDontSee('moet je 18 jaar zijn', false);
        $this->get('/sitemaps/paginas.xml')->assertSee('/motorrijbewijs/examen', false)->assertSee('/voor-dealers', false);
    }
}
