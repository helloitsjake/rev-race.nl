<?php

namespace Tests\Feature;

use App\Mail\ClaimAlmostDone;
use App\Mail\ClaimApproved;
use App\Mail\ClaimVerifyEmail;
use App\Mail\ShopClaimReceived;
use App\Support\Beheer;
use App\Support\ClaimStore;
use App\Support\PlatformData;
use App\Support\ShopStats;
use App\Support\Totp;
use App\Support\VerifiedShops;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Claimen met verificatie, het beheer en het vinkje (8-12-2026). */
class BeheerTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        PlatformData::$dir = base_path('tests/fixtures/platform');
        PlatformData::flush();
        VerifiedShops::flush();
        $this->storage = sys_get_temp_dir() . '/rr-beheer-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        mkdir($this->storage . '/framework/views', 0777, true);
        $this->app->useStoragePath($this->storage);
        Http::fake([
            'motoutrecht.example*' => Http::response('<footer>Moto Utrecht · KvK 12345678</footer>'),
            'opendata.rdw.nl*' => Http::response([['naam_bedrijf' => 'MOTO UTRECHT']]),
        ]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->storage));
        PlatformData::$dir = null;
        PlatformData::flush();
        VerifiedShops::flush();
        parent::tearDown();
    }

    private function claim(array $extra = []): array
    {
        $this->post('/motorzaken/utrecht/utrecht/moto-utrecht/claimen', $extra + [
            'first_name' => 'Piet', 'last_name' => 'Jansen', 'role' => 'Eigenaar', 'email' => 'piet@motoutrecht.example',
            'kvk' => '1234 5678', 'stats' => '1', 'partner' => '1', 'authorized' => '1', 'changes' => 'Zaterdag open tot 16:00',
        ])->assertRedirect('/motorzaken/utrecht/utrecht/moto-utrecht/claimen');

        return ClaimStore::all()->first();
    }

    private function login(): void
    {
        $secret = Totp::newSecret();
        Beheer::save('jake@example.nl', 'Jake Andreas', 'een-lang-wachtwoord', $secret);
        $res = $this->post('/beheer/inloggen', ['email' => 'jake@example.nl', 'password' => 'een-lang-wachtwoord', 'code' => Totp::at($secret, intdiv(time(), 30))]);
        $res->assertRedirect('/beheer');
        $this->withCookie(Beheer::COOKIE, $res->getCookie(Beheer::COOKIE)->getValue());
    }

    public function test_totp_volgt_rfc_6238(): void
    {
        // RFC 6238 testvector: geheim "12345678901234567890", T=59 -> 94287082 (laatste 6 cijfers).
        $this->assertSame('287082', Totp::at('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
        $this->assertSame(1, Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', null, 59));
        $this->assertNull(Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 1, 59), 'een gebruikte code werkt niet nog een keer');
    }

    public function test_claimen_vraagt_kvk_en_bevestiging(): void
    {
        Mail::fake();
        $this->post('/motorzaken/utrecht/utrecht/moto-utrecht/claimen', ['first_name' => 'Piet', 'last_name' => 'J', 'role' => 'Eigenaar', 'email' => 'p@x.nl', 'kvk' => '123', 'authorized' => '1'])
            ->assertSessionHasErrors('kvk');

        $claim = $this->claim();
        $this->assertSame('email', $claim['status']);
        $this->assertSame('12345678', $claim['kvk']);
        Mail::assertSent(ClaimVerifyEmail::class, fn ($m) => $m->hasTo('piet@motoutrecht.example'));
        // Tekstmail: de link moet letterlijk bruikbaar zijn, niet met &amp; erin (8-12-2026 live misgegaan).
        Mail::assertSent(ClaimVerifyEmail::class, fn ($m) => str_contains($m->render(), '&signature=') && ! str_contains($m->render(), '&amp;'));
        Mail::assertNotSent(ShopClaimReceived::class);
        $this->get('/motorzaken/utrecht/utrecht/moto-utrecht/claimen')->assertSee('Check je mail');
    }

    public function test_bevestigen_draait_checks_en_seint_jake(): void
    {
        Mail::fake();
        $claim = $this->claim();
        $this->get('/zaak-bevestigen/' . $claim['id'])->assertForbidden(); // zonder handtekening

        $link = null;
        Mail::assertSent(ClaimVerifyEmail::class, function ($m) use (&$link) { $link = $m->link; return true; });
        $this->get($link)->assertOk()->assertSee('je e-mailadres is bevestigd', false);

        $claim = ClaimStore::find($claim['id']);
        $this->assertSame('review', $claim['status']);
        $this->assertSame('ok', $claim['verdict']);
        $this->assertTrue($claim['checks']['domain']['ok']);
        $this->assertTrue($claim['checks']['kvk']['ok']);
        $this->assertTrue($claim['checks']['rdw']['ok']);
        Mail::assertSent(ShopClaimReceived::class);
    }

    public function test_beheer_vraagt_inlog_met_code(): void
    {
        $this->get('/beheer')->assertRedirect('/beheer/inloggen');
        $this->get('/beheer/inloggen')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/beheer/instellen')->assertNotFound(); // BEHEER_SETUP staat uit

        $secret = Totp::newSecret();
        Beheer::save('jake@example.nl', 'Jake', 'een-lang-wachtwoord', $secret);
        $this->post('/beheer/inloggen', ['email' => 'jake@example.nl', 'password' => 'een-lang-wachtwoord', 'code' => '000000'])->assertSessionHasErrors('email');
        $this->post('/beheer/inloggen', ['email' => 'jake@example.nl', 'password' => 'fout', 'code' => Totp::at($secret, intdiv(time(), 30))])->assertSessionHasErrors('email');

        $this->login();
        $this->get('/beheer')->assertOk()->assertSee('Claims')->assertSee('te beoordelen');
    }

    public function test_instellen_alleen_met_vlag(): void
    {
        config(['revrace.beheer_setup' => true]);
        $this->get('/beheer/instellen')->assertOk()->assertSee('Beheerder instellen');
        $secret = session('beheer_setup_secret');
        $this->post('/beheer/instellen', ['name' => 'Jake', 'email' => 'jake@example.nl', 'password' => 'een-lang-wachtwoord', 'password_confirmation' => 'een-lang-wachtwoord', 'code' => Totp::at($secret, intdiv(time(), 30))])
            ->assertRedirect('/beheer/inloggen');
        $this->assertNotNull(Beheer::find('jake@example.nl'));
    }

    public function test_instellen_alleen_vrijgegeven_adres_en_nooit_overschrijven(): void
    {
        $jake = Totp::newSecret();
        Beheer::save('jake@example.nl', 'Jake', 'een-lang-wachtwoord', $jake);
        $hash = Beheer::find('jake@example.nl')['password'];
        config(['revrace.beheer_setup' => true, 'revrace.beheer_setup_email' => 'rory@example.nl']);
        $this->get('/beheer/instellen');
        $secret = session('beheer_setup_secret');
        $form = fn ($email) => ['name' => 'X', 'email' => $email, 'password' => 'nog-een-lang-wachtwoord', 'password_confirmation' => 'nog-een-lang-wachtwoord', 'code' => Totp::at($secret, intdiv(time(), 30))];

        $this->post('/beheer/instellen', $form('jake@example.nl'))->assertSessionHasErrors('email');
        $this->assertSame($hash, Beheer::find('jake@example.nl')['password'], 'Jake niet overschreven');
        $this->post('/beheer/instellen', $form('iemand@example.nl'))->assertSessionHasErrors('email');
        $this->assertNull(Beheer::find('iemand@example.nl'));
        $this->post('/beheer/instellen', $form('Rory@example.nl'))->assertRedirect('/beheer/inloggen');
        $this->assertNotNull(Beheer::find('rory@example.nl'));
    }

    public function test_goedkeuren_geeft_vinkje_en_welkomstmail(): void
    {
        Mail::fake();
        $claim = $this->claim();
        Mail::assertSent(ClaimVerifyEmail::class, function ($m) use (&$link) { $link = $m->link; return true; });
        $this->get($link);

        $this->login();
        $this->get('/beheer?tab=claims')->assertOk()->assertSee('Moto Utrecht')->assertSee('Definitief goedkeuren');
        $this->post('/beheer/claims/' . $claim['id'] . '/goedkeuren')->assertRedirect('/beheer?tab=claims');

        VerifiedShops::flush();
        $this->assertTrue(VerifiedShops::has('utrecht/utrecht/moto-utrecht'));
        Mail::assertSent(ClaimApproved::class, fn ($m) => $m->hasTo('piet@motoutrecht.example') && str_contains($m->snippet, '/motorzaken/utrecht/utrecht/moto-utrecht'));
        $this->get('/motorzaken/utrecht/utrecht/moto-utrecht')->assertSee('Geverifieerd');
        $this->get('/motorzaken/utrecht/utrecht/moto-utrecht/claimen')->assertSee('al geverifieerd');

        $this->post('/beheer/claims/' . $claim['id'] . '/afwijzen');
        VerifiedShops::flush();
        $this->assertFalse(VerifiedShops::has('utrecht/utrecht/moto-utrecht'), 'vinkje intrekken');
    }

    public function test_bijna_klaar_mail_noemt_wat_ontbreekt(): void
    {
        Mail::fake();
        $claim = $this->claim(['email' => 'piet@gmail.com', 'kvk' => '87654321']);
        $this->login();
        $this->post('/beheer/claims/' . $claim['id'] . '/bijna-klaar')->assertRedirect();
        Mail::assertSent(ClaimAlmostDone::class, fn ($m) => $m->missing === ['email', 'proof'] && $m->link !== null);
    }

    public function test_badgepagina(): void
    {
        $this->get('/badge?zaak=utrecht/utrecht/moto-utrecht')->assertOk()
            ->assertSee('noindex', false)
            ->assertSee('/motorzaken/utrecht/utrecht/moto-utrecht', false)
            ->assertSee('images/badge/licht.png', false);
        $this->get('/badge')->assertOk();
    }

    public function test_doorkliks_per_motor_platform_en_periode(): void
    {
        $this->travelTo('2026-12-27 12:00:00');
        $motor = \App\Models\Motor::query()->first();
        $klik = fn ($to, $from, $at) => \App\Models\OutboundClick::query()->forceCreate(['motor_id' => $motor->id, 'destination' => $to, 'source' => $from, 'created_at' => $at]);
        $klik('marktplaats', 'vergelijk', '2026-12-26 10:00:00');
        $klik('marktplaats', 'vergelijk', '2026-12-26 23:30:00'); // in Nederland al 27 december
        $klik('motoroccasion', 'model', '2026-12-20 11:00:00');
        $klik('google', null, '2026-12-10 10:00:00'); // oude teller (met bots): telt niet mee
        mkdir($this->storage . '/app/clicks', 0777, true);
        file_put_contents($this->storage . '/app/clicks/2026-10.json', json_encode(['2026-10-25' => ['trackdays4all.nl' => ['trackdays' => 5]]]));
        file_put_contents($this->storage . '/app/clicks/2026-12.json', json_encode(['2026-12-24' => ['trackdays4all.nl' => ['trackdays' => 3]]]));
        ShopStats::add('utrecht/utrecht/moto-utrecht', 'route');
        ShopStats::add('utrecht/utrecht/moto-utrecht', 'view');

        $r = \App\Support\ClickReport::make(7);
        $this->assertSame([2, 3, 1, 6], [$r['offers'], $r['partners'], $r['shops'], $r['total']]);
        $this->assertSame(['2026-12-27', 2], end($r['daily']));
        $this->assertSame(6, array_sum(array_column($r['daily'], 1)));
        $this->assertNull($r['offersPrev']); // de week ervoor valt voor 20 december: geen vergelijking
        $this->assertSame(3, \App\Support\ClickReport::make(28)['offers']);
        $r = \App\Support\ClickReport::make(90);
        $this->assertSame([3, 8, null, true], [$r['offers'], $r['partners'], $r['offersPrev'], $r['offersPartial']]);

        // Alleen de browser telt: de /naar/-link zelf niet, een bot ook niet.
        $before = \App\Models\OutboundClick::query()->count();
        $this->get('/naar/' . $motor->id . '/marktplaats')->assertRedirect();
        $this->post('/naar-klik', ['m' => $motor->id, 'd' => 'google', 's' => 'model'], ['User-Agent' => 'meta-externalagent/1.1'])->assertNoContent();
        $this->post('/naar-klik', ['m' => $motor->id, 'd' => 'nergens', 's' => 'model'])->assertNoContent();
        $this->assertSame($before, \App\Models\OutboundClick::query()->count());
        $this->post('/naar-klik', ['m' => $motor->id, 'd' => 'google', 's' => 'model'], ['User-Agent' => 'Mozilla/5.0 (iPhone)'])->assertNoContent();
        $this->assertSame($before + 1, \App\Models\OutboundClick::query()->count());
        $this->assertSame('model', \App\Models\OutboundClick::query()->latest('id')->first()->source);

        $this->login();
        $this->get('/beheer?tab=doorkliks&deel=motoren&periode=7')->assertOk()->assertSee($motor->label())->assertSee('Marktplaats 2')->assertDontSee('Motoroccasion 1');
        // De gekozen periode blijft staan op een ander cijferscherm.
        $this->get('/beheer?tab=doorkliks&deel=motoren')->assertDontSee('Motoroccasion 1');
        $this->get('/beheer?tab=doorkliks&deel=partners')->assertSee('trackdays4all.nl')->assertSee('Moto Utrecht');
        $this->get('/beheer?tab=doorkliks')->assertSee('Waarheen');
        $this->get('/beheer/app')->assertSee('Doorkliks')->assertSee('Te doen')->assertSee('Niets te doen');
        foreach (['cijfers', 'zaken', 'berichten', 'leads', 'rijscholen'] as $tab) {
            $this->get("/beheer?tab=$tab")->assertOk();
        }
    }

    public function test_berichten_een_lijst_en_afhandelen(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $motor = \App\Models\Motor::query()->first();
        $report = \App\Models\MotorReport::query()->create(['motor_id' => $motor->id, 'message' => 'Vermogen klopt niet']);
        $oud = \App\Models\MotorReport::query()->forceCreate(['motor_id' => $motor->id, 'message' => 'Oude melding', 'created_at' => '2026-11-01 10:00:00']);
        mkdir($this->storage . '/app/leads', 0777, true);
        file_put_contents($this->storage . '/app/leads/berichten.jsonl', implode("\n", array_map('json_encode', [
            ['type' => 'contact', 'name' => 'Daan', 'email' => 'daan@example.nl', 'message' => 'Hoi daar', 'mailed' => true, 'created_at' => '2026-12-16T10:00:00+00:00'],
            ['type' => 'melding', 'id' => $report->id, 'mailed' => false, 'created_at' => '2026-12-17T10:00:00+00:00'],
            ['type' => 'zaakclaim', 'id' => 'x', 'shop' => 'a/b/c', 'mailed' => true, 'created_at' => '2026-12-17T10:00:00+00:00'],
        ])) . "\n");

        $all = \App\Support\Messages::all();
        $this->assertSame(['melding-' . $report->id => false, $all[1]['key'] => false, 'melding-' . $oud->id => true], $all->pluck('done', 'key')->all());
        $this->assertFalse($all[0]['mailed']);

        $this->post('/beheer/berichten/melding-' . $report->id, ['done' => 1])->assertRedirect('/beheer/inloggen');
        $this->flushSession();
        $this->login();
        $this->get('/beheer/app')->assertSee('Berichten beantwoorden')->assertSee('1 niet in je mailbox');
        $this->get('/beheer?tab=berichten')->assertSee('Open (2)')->assertSee('mailen mislukte');
        $this->post('/beheer/berichten/melding-' . $report->id, ['done' => 1])->assertRedirect('/beheer?tab=berichten');
        $this->post('/beheer/berichten/contact-bestaatniet', ['done' => 1])->assertNotFound();
        $this->get('/beheer/app')->assertSee('Bericht beantwoorden')->assertDontSee('niet in je mailbox');
        $this->post('/beheer/berichten/melding-' . $report->id, ['done' => 0]);
        $this->assertSame(2, \App\Support\Messages::all()->where('done', false)->count());
    }

    public function test_races_en_accounts(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        [$a, $b] = \App\Models\Motor::query()->limit(2)->get()->all();
        foreach ([[$a, $b, 'A', '2026-12-16 23:30:00'], [$b, $a, 'A', '2026-12-15 10:00:00'], [$a, $b, 'B', '2026-10-01 10:00:00']] as $i => [$x, $y, $w, $at]) {
            \App\Models\SimulationResult::query()->forceCreate(['share_code' => 'code' . $i, 'motor_a_id' => $x->id, 'motor_b_id' => $y->id, 'road_type' => 'straight', 'road_condition' => 'dry', 'distance_m' => 400, 'time_a_s' => 10, 'time_b_s' => 11, 'winner' => $w, 'samples' => [], 'created_at' => $at]);
        }
        \App\Models\User::factory()->create(['referral_source' => 'motorforum', 'email' => 'geheim@example.nl']);

        $r = \App\Support\UsageReport::make(7);
        $this->assertSame([2, 1, 1], [$r['races'], $r['usersNew'], count($r['pairs'])]);
        $this->assertSame(2, $r['pairs'][0][1]); // A tegen B en B tegen A zijn hetzelfde duel
        $this->assertSame(['2026-12-17', 1], end($r['daily']));
        $this->assertSame(3, \App\Support\UsageReport::make(90)['races']);

        $this->login();
        $this->get('/beheer?tab=bezoekers&deel=races&periode=7')->assertOk()->assertSee($a->label())->assertSee('Motorforum')->assertDontSee('geheim@example.nl');
    }
}
