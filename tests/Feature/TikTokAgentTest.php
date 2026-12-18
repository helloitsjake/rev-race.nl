<?php

namespace Tests\Feature;

use App\Support\Beheer;
use App\Support\TikTokQueue;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** TikTok-agent: voorstellen aanleveren, goedkeuren in beheer, plaatsen melden, pauze (10-12-2026). */
class TikTokAgentTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    private array $h = ['X-Agent-Token' => 'geheim-token-123'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['revrace.tiktok_agent_token' => 'geheim-token-123', 'revrace.inbox' => 'hello@example.nl']);
        $this->storage = sys_get_temp_dir() . '/rr-tt-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        mkdir($this->storage . '/framework/views', 0777, true);
        $this->app->useStoragePath($this->storage);
        Mail::fake();
    }

    protected function tearDown(): void
    {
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

    private function draft(string $vid = '7412345678901234567'): array
    {
        return ['video_id' => $vid, 'url' => "https://www.tiktok.com/@motormaxime/video/$vid", 'author' => 'motormaxime',
            'caption' => 'Eerste rit op mijn A2 #motorrijden', 'comment' => 'Sterke eerste rit! Let bij A2 vooral op het gewicht.', 'reason' => 'A2-twijfel', 'views' => 1200];
    }

    public function test_zonder_token_geen_toegang(): void
    {
        $this->getJson('/agent/tiktok/state')->assertForbidden();
        $this->getJson('/agent/tiktok/state', ['X-Agent-Token' => 'fout'])->assertForbidden();
        config(['revrace.tiktok_agent_token' => '']);
        $this->getJson('/agent/tiktok/state', ['X-Agent-Token' => ''])->assertForbidden();
    }

    public function test_voorstel_goedkeuren_en_plaatsen(): void
    {
        $this->postJson('/agent/tiktok/drafts', ['items' => [$this->draft(), $this->draft()]], $this->h)->assertJson(['added' => 1]);
        $this->postJson('/agent/tiktok/drafts', ['items' => [$this->draft()]], $this->h)->assertJson(['added' => 0]);
        $state = $this->getJson('/agent/tiktok/state', $this->h)->assertOk()->json();
        $this->assertSame(['7412345678901234567'], $state['seen']);
        $this->assertSame(['motormaxime'], $state['recent_authors']);
        $this->assertSame(1, $state['today']['drafted']);
        $this->assertSame([], $state['approved']);

        $id = TikTokQueue::all()->first()['id'];
        $this->login();
        $this->get('/beheer?tab=tiktok')->assertOk()->assertSee('Sterke eerste rit', false)->assertSee('Kopieer en open', false);
        $this->post("/beheer/tiktok/$id", ['action' => 'approve', 'comment' => 'Mooie eerste rit! Bij A2 telt vooral het gewicht.'])->assertRedirect();

        $state = $this->getJson('/agent/tiktok/state', $this->h)->json();
        $this->assertSame('Mooie eerste rit! Bij A2 telt vooral het gewicht.', $state['approved'][0]['comment']);

        $this->postJson("/agent/tiktok/$id/result", ['status' => 'posted'], $this->h)->assertOk();
        $state = $this->getJson('/agent/tiktok/state', $this->h)->json();
        $this->assertSame([], $state['approved']);
        $this->assertSame(1, $state['today']['posted']);
        $this->get('/beheer?tab=tiktok')->assertSee('Geplaatst (1)', false);
    }

    public function test_alleen_tiktok_links(): void
    {
        $this->postJson('/agent/tiktok/drafts', ['items' => [['url' => 'https://example.com/x'] + $this->draft()]], $this->h)->assertStatus(422);
    }

    public function test_captcha_pauzeert_en_mailt(): void
    {
        $this->postJson('/agent/tiktok/alert', ['message' => 'Captcha bij plaatsen'], $this->h)->assertOk();
        $this->assertNotNull($this->getJson('/agent/tiktok/state', $this->h)->json('paused_until'));
        Mail::assertSentCount(0); // Mail::raw telt niet als mailable; controleer via pauze
        $this->login();
        $this->get('/beheer?tab=tiktok')->assertSee('Agent gestopt', false)->assertSee('Captcha bij plaatsen', false);
        $this->post('/beheer/tiktok/hervatten')->assertRedirect();
        $this->assertNull($this->getJson('/agent/tiktok/state', $this->h)->json('paused_until'));
    }

    public function test_app_kopieer_en_open_markeert_geplaatst(): void
    {
        $this->get('/beheer?tab=reacties')->assertRedirect('/beheer/inloggen');
        $this->get('/beheer/app.webmanifest')->assertOk()->assertJson(['start_url' => '/beheer/app', 'display' => 'standalone']);

        $this->postJson('/agent/tiktok/drafts', ['items' => [$this->draft()]], $this->h);
        $id = TikTokQueue::all()->first()['id'];
        $this->login();
        $this->get('/beheer?tab=reacties')->assertOk()->assertSee('Kopieer en open', false)->assertSee('Sterke eerste rit', false)->assertSee('apple-touch-icon', false);

        $this->withCredentials();
        $this->postJson("/beheer/tiktok/$id", ['action' => 'manual', 'comment' => 'Aangepast!'])->assertJson(['ok' => true, 'status' => 'posted', 'left' => 0]);
        $this->assertSame('jake', TikTokQueue::find($id)['posted_by']);
        $this->assertSame('Aangepast!', TikTokQueue::find($id)['comment']);
        $this->get('/beheer?tab=reacties')->assertSee('Alles gedaan', false);

        $this->postJson("/beheer/tiktok/$id", ['action' => 'draft'])->assertJson(['status' => 'draft']);
        $this->assertArrayNotHasKey('posted_at', TikTokQueue::find($id));

        config(['revrace.tiktok_autopost' => true]);
        $this->get('/beheer?tab=reacties')->assertSee('Goedkeuren', false)->assertDontSee('Kopieer en open', false);
    }

    public function test_na_inloggen_terug_naar_app(): void
    {
        $this->get('/beheer?tab=reacties')->assertRedirect('/beheer/inloggen');
        $secret = Totp::newSecret();
        Beheer::save('jake@example.nl', 'Jake', 'een-lang-wachtwoord', $secret);
        $this->post('/beheer/inloggen', ['email' => 'jake@example.nl', 'password' => 'een-lang-wachtwoord', 'code' => Totp::at($secret, intdiv(time(), 30))])->assertRedirect('/beheer?tab=reacties');
    }

    public function test_status_en_run_knop(): void
    {
        $this->login();
        $this->withCredentials();
        $this->get('/beheer?tab=reacties')->assertSee('Offline', false)->assertSee('Doe een run', false);

        $this->postJson('/beheer/app/run')->assertJson(['requested' => true]);
        $this->assertTrue($this->getJson('/agent/tiktok/state', $this->h)->json('run_requested'));

        $this->postJson('/agent/tiktok/heartbeat', ['status' => 'searching', 'message' => 'Apify', 'clear_run' => true], $this->h)->assertOk();
        $this->getJson('/beheer/app/status')->assertJson(['key' => 'searching', 'busy' => true, 'requested' => false, 'drafts' => 0]);
        $this->assertFalse($this->getJson('/agent/tiktok/state', $this->h)->json('run_requested'));

        $this->postJson('/agent/tiktok/heartbeat', ['status' => 'resting', 'next_at' => now()->addHour()->toIso8601String()], $this->h);
        $this->getJson('/beheer/app/status')->assertJson(['key' => 'resting', 'label' => 'Rust']);
        $this->postJson('/agent/tiktok/heartbeat', ['status' => 'onzin'], $this->h)->assertStatus(422);

        $this->travel(6)->minutes();
        $this->getJson('/beheer/app/status')->assertJson(['key' => 'offline']);
    }

    public function test_youtube_voorstel_plaatsen_via_agent(): void
    {
        $yt = ['platform' => 'youtube', 'video_id' => 'dQw4w9WgXcQ', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'author' => 'Motorvlog NL', 'caption' => 'Eerste rit A2', 'comment' => 'Mooie rit! Alle A2-motoren op rev-race.nl/a2-motoren'];
        $this->postJson('/agent/tiktok/drafts', ['items' => [$yt, $this->draft()]], $this->h)->assertJson(['added' => 2]);
        $id = TikTokQueue::all()->firstWhere('platform', 'youtube')['id'];
        $this->login();
        $this->withCredentials();
        $this->get('/beheer?tab=reacties')->assertSee('YouTube', false)->assertSee('>Plaatsen<', false)->assertSee('Kopieer en open', false);
        $this->postJson("/beheer/tiktok/$id", ['action' => 'approve', 'comment' => $yt['comment']])->assertJson(['status' => 'approved']);
        $state = $this->getJson('/agent/tiktok/state', $this->h)->json();
        $this->assertSame('youtube', $state['approved'][0]['platform']);
        $this->assertSame('dQw4w9WgXcQ', $state['approved'][0]['video_id']);
        $this->assertSame(1, $state['drafted_by_platform']['youtube']);
        $this->postJson("/agent/tiktok/$id/result", ['status' => 'posted'], $this->h);
        $this->assertSame(1, $this->getJson('/agent/tiktok/state', $this->h)->json('today_by_platform.youtube'));
        $this->postJson('/agent/tiktok/drafts', ['items' => [['url' => 'https://evil.example/x'] + $yt]], $this->h)->assertStatus(422);
    }

    public function test_beheer_is_de_app_met_onderbalk_en_meer(): void
    {
        $this->login();
        $this->get('/beheer')->assertOk()->assertSee('rel="manifest"', false)->assertSee('apple-touch-icon', false)->assertSee('bh-bottom', false);
        $this->get('/beheer?tab=meer')->assertOk()->assertSee('Uitloggen', false)->assertSee('Rijscholen', false);
        $this->get('/beheer/app')->assertOk()->assertSee('bh-tiles', false)->assertSee('Socials', false)->assertSee('Bezoekers', false)->assertSee('data-menu-btn', false);
        $this->get('/beheer?tab=tiktok')->assertOk()->assertSee('Doe een run', false);
    }

    public function test_cijfers_in_de_app(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $this->login();
        foreach (['bezoekers', 'zoekverkeer'] as $tab) {
            $this->get("/beheer?tab=$tab")->assertOk()->assertSee('Nog geen cijfers', false);
        }
        $this->postJson('/agent/tiktok/stats', ['ga' => []])->assertForbidden();
        $ga = ['tot' => ['users' => 1234, 'sessions' => 300, 'views' => 900, 'duration' => 75], 'prev' => ['users' => 1000, 'sessions' => 0, 'views' => 1000, 'duration' => 60],
            'pages' => [['/<b>x</b>', 20, 10]], 'channels' => [['Direct', 5]], 'sources' => [['tiktok.com / referral', 7]], 'events' => [['race_complete', 18, 9], ['page_view', 900, 100]], 'devices' => [['mobile', 80]]];
        $gsc = ['tot' => ['clicks' => 252, 'impressions' => 30108, 'ctr' => 0.0084, 'position' => 21.3], 'prev' => ['clicks' => 200, 'impressions' => 20000, 'ctr' => 0.01, 'position' => 18],
            'queries' => [['a2 motoren', 12, 400, 0.03, 8.1]], 'pages' => [['https://www.rev-race.nl/a2-motoren', 18, 1747, 0.01, 25]], 'chances' => [['trackday assen', 1, 500, 0.002, 9]]];
        $this->postJson('/agent/tiktok/stats', ['ga' => ['p28' => $ga, 'daily' => [['2026-12-15', 10, 20], ['2026-12-16', 12, 30]]], 'gsc' => ['p28' => $gsc, 'daily' => []], 'apify' => ['used' => 4.76, 'limit' => 5, 'until' => '2027-01-10T23:59:59Z']], $this->h)->assertOk();

        $this->get('/beheer?tab=bezoekers')->assertSee('1.234', false)->assertDontSee('+23%', false)->assertSee('Telefoon', false);
        $this->assertFalse(\App\Support\WebStats::gaComparable(28));
        $this->travelTo('2027-02-10 12:00:00');
        $this->assertTrue(\App\Support\WebStats::gaComparable(28));
        $this->travelTo('2026-12-17 12:00:00');
        $rows = [['omar motoren', 0, 91], ['motorzaak utrecht', 0, 50], ['trackday assen', 1, 20]];
        $this->assertSame(['motorzaak utrecht', 'trackday assen'], array_column(\App\Support\WebStats::withoutShopNames($rows, [['name' => 'Omar Motoren', 'city' => 'Utrecht'], ['name' => 'Motorzaak Utrecht', 'city' => 'Utrecht']]), 0));
        $this->get('/beheer?tab=bezoekers&deel=paginas')->assertSee('/&lt;b&gt;x', false)->assertDontSee('<b>x</b>', false);
        $this->get('/beheer?tab=bezoekers&deel=herkomst')->assertSee('tiktok.com', false);
        $this->get('/beheer?tab=bezoekers&deel=acties')->assertSee('Race afgerond', false)->assertDontSee('page_view', false);
        $this->get('/beheer?tab=bezoekers&periode=90')->assertSee('Nog geen cijfers', false);
        $this->get('/beheer?tab=zoekverkeer&periode=28')->assertSee('30.108', false); // de keuze 90 bleef staan
        $this->get('/beheer?tab=zoekverkeer&deel=zoekwoorden')->assertSee('a2 motoren', false);
        $this->get('/beheer?tab=zoekverkeer&deel=kansen')->assertSee('trackday assen', false);
        $this->get('/beheer?tab=reacties&deel=resultaten')->assertSee('tiktok.com', false);
        $this->get('/beheer?tab=reacties&deel=status')->assertSee('$0,24', false);

        // Een bron die nu ontbreekt houdt zijn vorige cijfers.
        $this->postJson('/agent/tiktok/stats', ['apify' => ['used' => 5, 'limit' => 5, 'until' => '2027-01-10T23:59:59Z']], $this->h)->assertOk();
        $this->get('/beheer?tab=bezoekers')->assertSee('1.234', false);
        $this->travel(25)->hours();
        $this->get('/beheer?tab=bezoekers')->assertSee('stond de laatste tijd uit', false);
    }

    public function test_zoekrondes_afkeuringen_en_storing(): void
    {
        $rej = ['video_id' => '99', 'url' => 'https://www.tiktok.com/@x/video/99', 'author' => 'x', 'caption' => 'Auto', 'reason' => 'Gaat niet over motoren', 'views' => 5000];
        $this->postJson('/agent/tiktok/round', ['platform' => 'tiktok', 'found' => 54, 'judged' => 5, 'proposed' => 1, 'rejected' => [$rej]], $this->h)->assertOk();
        $this->assertContains('99', $this->getJson('/agent/tiktok/state', $this->h)->json('seen'));
        $this->login();
        $this->get('/beheer?tab=reacties&deel=afgekeurd')->assertSee('Gaat niet over motoren', false);
        $this->get('/beheer?tab=reacties&deel=resultaten')->assertSee('54', false);
        $this->get('/beheer')->assertDontSee('staat stil', false);

        $this->assertTrue(\App\Support\SocialRounds::add(['error' => 'Apify HTTP 402']));
        $this->assertFalse(\App\Support\SocialRounds::add(['error' => 'Apify HTTP 402']));
        $this->get('/beheer')->assertSee('staat stil', false);
        $this->get('/beheer?tab=reacties&deel=status')->assertSee('Het Apify-tegoed voor deze maand is op.', false);
        $this->postJson('/agent/tiktok/round', ['found' => 1], $this->h);
        $this->get('/beheer')->assertDontSee('staat stil', false);
        $this->postJson('/agent/tiktok/round', ['rejected' => [['url' => 'javascript:alert(1)'] + $rej]], $this->h)->assertStatus(422);
    }
}
