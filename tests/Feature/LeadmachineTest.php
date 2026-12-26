<?php

namespace Tests\Feature;

use App\Mail\LeadToSchool;
use App\Support\Beheer;
use App\Support\DrivingSchools;
use App\Support\LeadBook;
use App\Support\MailDrafts;
use App\Support\SchoolPartners;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Leadmachine: aanvraag, aanmelden als rijschool, exclusief doorsturen, eerste lead gratis (9-12-2026). */
class LeadmachineTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        config(['leads.enabled' => true, 'leads.notify_email' => 'hello@example.nl', 'revrace.inbox' => 'hello@example.nl']);
        $this->storage = sys_get_temp_dir() . '/rr-leads-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        mkdir($this->storage . '/framework/views', 0777, true);
        $this->app->useStoragePath($this->storage);
        Http::fake(['api.pdok.nl/*' => Http::response(['response' => ['docs' => [['centroide_ll' => 'POINT(5.12 52.09)', 'woonplaatsnaam' => 'Utrecht']]]])]);
        Mail::fake();
        MailDrafts::fake();
    }

    protected function tearDown(): void
    {
        MailDrafts::$fake = null;
        exec('rm -rf ' . escapeshellarg($this->storage));
        parent::tearDown();
    }

    private function login(): void
    {
        $secret = Totp::newSecret();
        Beheer::save('jake@example.nl', 'Jake', 'een-lang-wachtwoord', $secret);
        $res = $this->post('/beheer/inloggen', ['email' => 'jake@example.nl', 'password' => 'een-lang-wachtwoord', 'code' => Totp::at($secret, intdiv(time(), 30))]);
        $this->withCookie(Beheer::COOKIE, $res->getCookie(Beheer::COOKIE)->getValue());
    }

    private function lead(string $email = 'sanne@example.nl'): array
    {
        $this->post('/rijschool-aanvraag', ['name' => 'Sanne', 'email' => $email, 'postcode' => '3511 AB', 'licence' => 'A2', 'start' => 'zsm', 'consent' => '1'])->assertRedirect();

        return LeadBook::all()->firstWhere('email', $email);
    }

    private function join(): array
    {
        $this->post('/voor-rijscholen', ['name' => 'Rijschool Wierenga', 'contact' => 'André', 'email' => 'andre@example.nl', 'phone' => '0612345678',
            'rijschoolnummer' => '6231 a1', 'postcode' => '3500 AA', 'radius_km' => '25', 'premium' => '1', 'terms' => '1'])->assertRedirect('/voor-rijscholen');

        return SchoolPartners::all()->first();
    }

    public function test_aanvraag_komt_in_leadboek_met_locatie(): void
    {
        $l = $this->lead();
        $this->assertSame('new', $l['status']);
        $this->assertSame('Utrecht', $l['city']);
        $this->assertEqualsWithDelta(52.09, $l['lat'], 0.01);
    }

    public function test_rijschool_meldt_zich_aan_en_wordt_tegen_cbr_gecontroleerd(): void
    {
        $this->get('/voor-rijscholen')->assertOk()->assertSee('de eerste aanvraag is gratis', false)->assertSee('€ 40', false)
            ->assertSee('Rijschool Partner', false)->assertSee('€ 49', false)->assertSee('Nog 40 van de 40 introductieplekken', false);
        $p = $this->join();
        $this->assertSame('pending', $p['status']);
        $this->assertSame('6231A1', $p['rijschoolnummer']);
        $this->assertTrue($p['cbr_match']);
        $this->assertTrue($p['premium_interest']);
        $this->assertFalse($p['premium']);
    }

    public function test_lead_exclusief_doorsturen_eerste_gratis_daarna_40(): void
    {
        $p = $this->join();
        $this->login();
        $this->post('/beheer/rijscholen/' . $p['id'], ['action' => 'activate']);
        $this->get('/beheer?tab=leads')->assertOk();

        $l = $this->lead();
        $this->get('/beheer?tab=leads')->assertSee('Naar Rijschool Wierenga', false)->assertSee('gratis', false);
        $this->post('/beheer/leads/' . $l['id'] . '/naar/' . $p['id'])->assertRedirect();
        Mail::assertSent(LeadToSchool::class, fn ($m) => $m->hasTo('andre@example.nl') && $m->price === 0);
        $this->assertSame('sent', LeadBook::find($l['id'])['status']);

        // Binnen 48 uur niet nog eens doorsturen: exclusief.
        $this->post('/beheer/leads/' . $l['id'] . '/naar/' . $p['id']);
        $this->assertCount(1, LeadBook::find($l['id'])['assignments']);

        $l2 = $this->lead('tim@example.nl');
        $this->post('/beheer/leads/' . $l2['id'] . '/naar/' . $p['id']);
        Mail::assertSent(LeadToSchool::class, fn ($m) => $m->price === 40);
        $this->assertSame(2, SchoolPartners::find($p['id'])['leads_received']);
        $this->assertSame(40, SchoolPartners::find($p['id'])['billable_by_month'][now()->format('Y-m')]);
        $this->get('/beheer?tab=leads')->assertSee('€ 40', false);
    }

    public function test_rijschool_partner_heeft_drie_aanvragen_per_maand_inbegrepen(): void
    {
        $p = $this->join();
        $this->login();
        $this->post('/beheer/rijscholen/' . $p['id'], ['action' => 'activate']);
        $this->post('/beheer/rijscholen/' . $p['id'], ['action' => 'premium']);
        $p = SchoolPartners::find($p['id']);
        $this->assertSame(49, $p['plan_price']);
        config(['leads.plans.school.included' => 2]); // minder aanvragen nodig dan de rem (5 per minuut)
        foreach (['a', 'b', 'c'] as $who) {
            $l = $this->lead($who . '@example.nl');
            $this->post('/beheer/leads/' . $l['id'] . '/naar/' . $p['id']);
        }
        $p = SchoolPartners::find($p['id']);
        $this->assertSame(3, $p['leads_by_month'][now()->format('Y-m')]);
        $this->assertSame(40, $p['billable_by_month'][now()->format('Y-m')]);
        $this->assertSame(39, \App\Support\Plans::introLeft('school'));
    }

    public function test_premium_partner_bovenaan_in_vinder(): void
    {
        $p = $this->join();
        $this->login();
        $this->post('/beheer/rijscholen/' . $p['id'], ['action' => 'activate']);
        $this->post('/beheer/rijscholen/' . $p['id'], ['action' => 'premium']);
        $this->get('/motorrijschool')->assertOk()->assertSee('RevRace-partner', false)->assertSee('Voor rijscholen', false);
    }

    public function test_niet_actieve_partner_krijgt_geen_lead(): void
    {
        $p = $this->join();
        $l = $this->lead();
        $this->login();
        $this->post('/beheer/leads/' . $l['id'] . '/naar/' . $p['id'])->assertNotFound();
        Mail::assertNotSent(LeadToSchool::class);
    }

    private function trial(string $email = 'sanne@example.nl'): array
    {
        $this->post('/rijschool-aanvraag', ['name' => 'Sanne', 'email' => $email, 'postcode' => '3511 AB', 'licence' => 'A2', 'start' => 'zsm', 'consent' => '1', 'school' => '6231A1'])->assertRedirect();

        return LeadBook::all()->firstWhere('email', $email);
    }

    public function test_proefles_bij_gekozen_school_zet_concept_klaar(): void
    {
        $finder = $this->get('/motorrijschool')->assertSee('Vraag een proefles aan', false)->assertSee('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool', false);
        // Geen enkele link naar de site van een rijschool: de bezoeker blijft bij ons.
        $this->assertStringNotContainsString('rel="noopener nofollow"', $finder->getContent());
        $this->assertStringNotContainsString('data-stat-ext', $finder->getContent());
        // Sinds 20-12-2026: de oude proefles-URL gaat naar de pagina van de school, met het formulier erop.
        $this->get('/motorrijschool/6231A1/proefles')->assertRedirect('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool#rijschool');
        $page = $this->get('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool')->assertOk()->assertSee('<h1>Andre Wierenga', false)->assertSee('Proefles aanvragen bij Andre Wierenga', false)->assertSee('name="school" value="6231A1"', false)->assertSee('Praktijkexamen (AVD)', false);
        $this->assertStringNotContainsString('data-stat-ext', $page->getContent());
        $this->assertStringNotContainsString('rel="noopener nofollow"', $page->getContent());
        $this->get('/motorrijschool/utrecht')->assertOk()->assertSee('Motorrijschool Utrecht', false)->assertSee('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool', false);
        $this->get('/motorrijschool/XXXX/proefles')->assertNotFound();

        $l = $this->trial();
        $this->assertSame('sent', LeadBook::find($l['id'])['status']);
        $this->assertSame('eerste', LeadBook::find($l['id'])['draft']['situation']);
        $d = MailDrafts::$fake[0];
        $this->assertStringContainsString('Proefles-aanvraag via RevRace: Sanne', $d['subject']);
        $this->assertStringContainsString('Deze eerste aanvraag is gratis', $d['body']);
        $this->assertStringContainsString('€ 49 per maand', $d['body']);
        $this->assertStringContainsString('€ 40 (excl. btw)', $d['body']);
        $this->assertStringContainsString('sanne@example.nl', $d['body']);

        $this->trial('tim@example.nl');
        $d2 = MailDrafts::$fake[1];
        $this->assertStringContainsString('gewoon met de CBR-cijfers op RevRace staan', $d2['body']);
        $this->assertSame(2, DrivingSchools::status('6231A1')['leads']);
    }

    public function test_niet_betaald_geen_aanvragen_maar_wel_zichtbaar(): void
    {
        $this->trial();
        $this->login();
        $this->get('/beheer?tab=leads')->assertSee('Niet betaald: geen aanvragen meer', false)->assertSee('klaar in Concepten', false);
        $this->post('/beheer/vinder/6231A1', ['action' => 'remove'])->assertRedirect();
        $this->assertFalse(DrivingSchools::acceptsLeads('6231A1'));
        // Gratis vermelding (26-12-2026): de school blijft overal zichtbaar, het formulier gaat naar RevRace.
        $this->get('/motorrijschool')->assertSee('andre-wierenga-auto-en-motorrijschool', false);
        $page = $this->get('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool')->assertOk()
            ->assertSee('neemt geen aanvragen via RevRace aan', false)->assertSee('Zoek een school in de buurt', false);
        $this->assertStringNotContainsString('name="school" value="6231A1"', $page->getContent());
        $this->get('/motorrijschool/utrecht')->assertSee('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool', false);
        $this->get('/sitemaps/rijscholen.xml')->assertOk()->assertSee('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool', false);
        // Een aanvraag met het oude schoolnummer wordt een algemene aanvraag zonder concept naar de school.
        $before = count(MailDrafts::$fake);
        $l = $this->trial('tim@example.nl');
        $this->assertArrayNotHasKey('school', $l);
        $this->assertCount($before, MailDrafts::$fake);
        $this->get('/beheer?tab=rijscholen')->assertSee('Geen aanvragen meer', false);
        $this->post('/beheer/vinder/6231A1', ['action' => 'restore']);
        $this->assertTrue(DrivingSchools::acceptsLeads('6231A1'));
    }

    public function test_oude_status_van_de_site_telt_als_geen_aanvragen(): void
    {
        \App\Support\JsonFile::update(DrivingSchools::statusPath(), fn () => ['6231A1' => ['leads' => 2, 'removed' => true]]);
        DrivingSchools::flush();
        $this->assertFalse(DrivingSchools::acceptsLeads('6231A1'));
        $this->get('/motorrijschool/utrecht/andre-wierenga-auto-en-motorrijschool')->assertOk();
    }

    public function test_partner_krijgt_concept_met_prijs(): void
    {
        $p = $this->join();
        $this->login();
        $this->post('/beheer/rijscholen/' . $p['id'], ['action' => 'activate']);
        $this->trial();
        $this->assertStringContainsString('gratis, dit is jullie eerste lead', MailDrafts::$fake[0]['body']);
        $this->assertSame('andre@example.nl', MailDrafts::$fake[0]['to']);
        $this->trial('tim@example.nl');
        $this->assertStringContainsString('Kosten: € 40', MailDrafts::$fake[1]['body']);
    }

    public function test_concept_bevat_imap_bericht(): void
    {
        $m = MailDrafts::message('hello@example.nl', 'info@school.nl', 'Proefles-aanvraag', "Hallo,\nTest é");
        $this->assertStringContainsString('To: info@school.nl', $m);
        $this->assertStringContainsString('Content-Type: text/plain; charset=UTF-8', $m);
        $this->assertStringContainsString(base64_encode("Hallo,\nTest é"), str_replace("\r\n", '', $m));
    }
}
