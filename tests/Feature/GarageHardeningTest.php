<?php

namespace Tests\Feature;

use App\Mail\GarageConfirmEmail;
use App\Mail\GarageReminder;
use App\Mail\ResetPasswordMail;
use App\Models\GarageMotor;
use App\Models\User;
use App\Support\RdwLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Gaten die bij de controle van 30-12-2026 gevonden zijn. Elk punt hieronder ging eerst fout. */
class GarageHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function bike(?User $user = null): GarageMotor
    {
        return ($user ?? User::factory()->create())->garageMotors()->create(['brand' => 'Yamaha', 'model' => 'MT-07', 'year' => 2021, 'usage' => 'toer', 'created_at' => now()]);
    }

    public function test_foute_kilometerstand_is_te_herstellen(): void
    {
        $bike = $this->bike();
        $bike->recordKm(18000, today()->subDays(40));
        $bike->recordKm(184200, today()->subDay()); // tikfout van gisteren
        $this->actingAs($bike->user)->post("/garage/{$bike->id}/km", ['km' => 18420])->assertSessionHasErrors('km');
        $wrong = $bike->readings()->where('km', 184200)->first();
        $this->get("/garage/{$bike->id}/instellingen")->assertSee('184.200 km');

        $this->actingAs(User::factory()->create())->delete("/garage/{$bike->id}/km/{$wrong->id}")->assertNotFound();
        $other = $this->bike($bike->user);
        $this->actingAs($bike->user)->delete("/garage/{$other->id}/km/{$wrong->id}")->assertNotFound();
        $this->delete("/garage/{$bike->id}/km/{$wrong->id}")->assertRedirect();
        $this->post("/garage/{$bike->id}/km", ['km' => 18420])->assertSessionHasNoErrors();
        $this->assertSame(18420, $bike->fresh()->currentKm());
    }

    public function test_rdw_storing_blijft_niet_hangen_en_kenteken_staat_niet_leesbaar_in_de_cache(): void
    {
        config(['cache.default' => 'database']);
        $ok = ['kenteken' => 'MK12AB', 'voertuigsoort' => 'Motorfiets', 'merk' => 'YAMAHA', 'handelsbenaming' => 'MTN690', 'datum_eerste_toelating' => '20210421'];
        Http::fake(['*m9d7-ebf2*' => Http::sequence()->push(['message' => 'te druk'], 429)->push([$ok]), '*8ys7-d773*' => Http::response([])]);
        $this->assertTrue(RdwLookup::vehicle('MK12AB')['error']);
        $this->assertSame('MK12AB', RdwLookup::vehicle('MK12AB')['plate']);
        $this->assertSame('Yamaha', RdwLookup::vehicle('mk-12-ab')['brand']); // uit de cache
        $this->assertStringNotContainsString('MK12AB', DB::table('cache')->get()->toJson());
    }

    public function test_naam_kan_geen_tekst_of_link_in_onze_mail_zetten(): void
    {
        foreach (["Win\u{a0}prijs:\nhttps://evil.example/x", 'evil.example/login', "Jan\tKlik\there"] as $name) {
            $user = User::factory()->create(['name' => $name]);
            foreach ([new GarageConfirmEmail($user, 'https://x'), new ResetPasswordMail($user, 'https://x'), new GarageReminder($user, [['name' => 'A', 'url' => 'u', 'lines' => ['b']]])] as $mail) {
                $body = $mail->render();
                $this->assertStringNotContainsString('evil', $body);
                $this->assertStringNotContainsString('Klik', $body);
            }
        }
        $this->assertSame('Hoi Anne-Loïs,', strtok((new GarageConfirmEmail(User::factory()->create(['name' => 'Anne-Loïs de Vries']), 'x'))->render(), "\n"));
        $this->assertSame('Hoi,', strtok((new GarageConfirmEmail(User::factory()->create(['name' => 'evil.nl']), 'x'))->render(), "\n"));
    }

    public function test_maillink_volgt_app_url_en_niet_het_verzoek(): void
    {
        Mail::fake();
        config(['app.url' => 'https://www.rev-race.nl']);
        $this->actingAs(User::factory()->unverified()->create())->post('http://evil.example/garage/e-mail');
        Mail::assertSent(GarageConfirmEmail::class, fn ($m) => str_starts_with($m->link, 'https://www.rev-race.nl/garage/e-mail/'));
    }

    public function test_vreemde_invoer_geeft_geen_storing(): void
    {
        Http::fake();
        $bike = $this->bike();
        $this->post('/mijn-garage', ['kenteken' => ['x']])->assertSessionHasErrors('kenteken');
        $this->actingAs($bike->user)->put("/garage/{$bike->id}/kenteken", ['kenteken' => ['x']])->assertSessionHasErrors('kenteken');
        $this->get("/garage/{$bike->id}/onderhoud/nieuw?km[]=1&datum[]=2&soort[]=x&status[]=y")->assertOk();
        $this->get("/garage/{$bike->id}/onderhoud/nieuw?status=gepland&datum=2027-19-39&km=5")->assertOk();
    }

    public function test_garage_wordt_nergens_bewaard_of_ingelijst(): void
    {
        $bike = $this->bike();
        foreach (['/garage', "/garage/{$bike->id}", '/mijn-garage'] as $url) {
            $r = $this->actingAs($bike->user)->get($url)->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        }
        // Publieke pagina's: voor iemand die ingelogd is staat zijn naam in de kop, dus dan niet publiek bewaren.
        $this->assertStringNotContainsString('public', $this->get('/disclaimer')->headers->get('Cache-Control'));
        auth()->logout();
        $this->assertStringContainsString('public', $this->get('/disclaimer')->headers->get('Cache-Control'));
    }

    public function test_bestanden_hebben_een_grens(): void
    {
        Storage::fake('local');
        $bike = $this->bike(User::factory()->create(['is_premium' => true]));
        $entry = $bike->entries()->create(['status' => 'done', 'type' => 'olie', 'happened_on' => today()]);
        foreach (range(1, 12) as $i) {
            $entry->photos()->create(['path' => "p$i", 'mime' => 'image/jpeg']);
        }
        $this->actingAs($bike->user)->put("/garage/{$bike->id}/onderhoud/{$entry->id}", ['status' => 'done', 'type' => 'olie', 'happened_on' => today()->toDateString(), 'photos' => [UploadedFile::fake()->image('a.jpg', 50, 50)]])->assertSessionHasErrors('photos');
        $this->assertSame(12, $entry->photos()->count());
    }

    public function test_een_kapotte_motor_houdt_andere_herinneringen_niet_tegen(): void
    {
        Mail::fake();
        Http::fake();
        $broken = $this->bike(User::factory()->create(['garage_mail' => true]));
        DB::table('garage_motors')->where('id', $broken->id)->update(['plate' => 'niet-te-ontsleutelen']);
        $fine = $this->bike(User::factory()->create(['garage_mail' => true]));
        $fine->entries()->create(['status' => 'planned', 'type' => 'olie', 'due_on' => today()->addDay()]);
        $this->artisan('garage:herinner')->assertSuccessful();
        Mail::assertSent(GarageReminder::class, fn ($m) => $m->hasTo($fine->user->email));
    }

    public function test_dagtaak_ruimt_verlopen_kentekens_op(): void
    {
        config(['cache.default' => 'database']);
        foreach (['rdw:AA11BB' => -10, 'rdw:CC22DD' => 9000, 'iets-anders' => -10] as $key => $s) {
            DB::table('cache')->insert(['key' => $key, 'value' => 'x', 'expiration' => now()->getTimestamp() + $s]);
        }
        $this->artisan('garage:herinner')->assertSuccessful();
        $this->assertEqualsCanonicalizing(['rdw:CC22DD', 'iets-anders'], DB::table('cache')->pluck('key')->all());
    }
}
