<?php

namespace Tests\Feature;

use App\Mail\GarageConfirmEmail;
use App\Mail\GarageReminder;
use App\Models\GarageMotor;
use App\Models\Motor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GarageTest extends TestCase
{
    use RefreshDatabase;

    private function rdw(array $extra = []): void
    {
        Http::fake([
            '*m9d7-ebf2*' => Http::response([$extra + [
                'kenteken' => 'MK12AB', 'voertuigsoort' => 'Motorfiets', 'merk' => 'YAMAHA', 'handelsbenaming' => 'MTN690',
                'datum_eerste_toelating' => '20210421', 'cilinderinhoud' => '689', 'massa_rijklaar' => '184', 'openstaande_terugroepactie_indicator' => 'Nee',
            ]]),
            '*8ys7-d773*' => Http::response([['nettomaximumvermogen' => '54.0', 'brandstof_omschrijving' => 'Benzine']]),
            '*' => Http::response([], 500),
        ]);
    }

    private function bike(?User $user = null, array $extra = [], ?int $km = 18000, int $daysAgo = 0): GarageMotor
    {
        $bike = ($user ?? User::factory()->create())->garageMotors()->create($extra + ['brand' => 'YAMAHA', 'model' => 'MTN690', 'year' => 2021, 'usage' => 'toer', 'created_at' => now()]);
        if ($km !== null) {
            $bike->recordKm($km, today()->subDays($daysAgo));
        }

        return $bike;
    }

    public function test_gast_voegt_motor_toe_met_kenteken_en_registreert(): void
    {
        $this->rdw();
        $this->get(route('garage.start'))->assertOk()->assertSee('Zoek mijn motor');
        $this->post(route('garage.start.plate'), ['kenteken' => 'mk-12-ab'])->assertRedirect(route('garage.confirm'));
        $this->get(route('garage.confirm'))->assertOk()->assertSee('Klopt deze motor?')->assertSee('MK-12-AB');
        $this->post(route('garage.confirm.save'), ['km' => 18420, 'usage' => 'circuit'])->assertRedirect(route('register'));
        $this->get(route('register'))->assertOk()->assertSee('staat voor de deur');
        $this->post(route('register.store'), ['name' => 'Rory Test', 'email' => 'r@example.com', 'password' => 'geheim123', 'password_confirmation' => 'geheim123'])
            ->assertSessionHasNoErrors();

        $bike = GarageMotor::query()->firstOrFail();
        $this->assertSame('MK12AB', $bike->plate);
        $this->assertSame(18420, $bike->currentKm());
        $this->assertStringNotContainsString('MK12AB', json_encode(DB::table('garage_motors')->first()), 'kenteken staat leesbaar in de database');
        $this->get(route('garage.show', $bike))->assertOk()->assertSee('MK-12-AB')->assertSee('18.420 km');
    }

    public function test_kenteken_fouten_geven_uitleg(): void
    {
        $this->rdw(['voertuigsoort' => 'Personenauto']);
        $this->post(route('garage.start.plate'), ['kenteken' => 'x'])->assertSessionHasErrors('kenteken');
        $this->post(route('garage.start.plate'), ['kenteken' => 'MK12AB'])->assertSessionHasErrors(['kenteken' => 'Dit kenteken hoort bij een personenauto, niet bij een motor.']);
    }

    public function test_geen_limiet_en_zelfde_kenteken_niet_dubbel(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 12) as $i) {
            $this->bike($user);
        }
        $this->actingAs($user)->get(route('garage.index'))->assertOk()->assertSee('12 motoren');

        $this->rdw();
        foreach ([1, 2] as $i) {
            $this->post(route('garage.start.plate'), ['kenteken' => 'MK12AB']);
            $this->post(route('garage.confirm.save'), ['km' => 1000, 'usage' => 'toer']);
        }
        $this->assertSame(13, $user->garageMotors()->count());
    }

    public function test_kenteken_achteraf_toevoegen_wijzigen_en_verwijderen(): void
    {
        $this->rdw(['openstaande_terugroepactie_indicator' => 'Ja']);
        $bike = $this->bike(extra: ['year' => null]);
        $bike->entries()->create(['status' => 'done', 'type' => 'olie', 'happened_on' => today()]);
        $this->actingAs($bike->user)->get("/garage/{$bike->id}")->assertSee('Nog geen kenteken');
        $this->put("/garage/{$bike->id}/kenteken", ['kenteken' => 'mk-12-ab'])->assertRedirect("/garage/{$bike->id}")->assertSessionHasNoErrors();
        $fresh = $bike->fresh();
        $this->assertSame(['MK12AB', 2021, 1], [$fresh->plate, $fresh->year, $fresh->entries()->count()]);
        $this->assertTrue($fresh->hasRecall());
        $this->get("/garage/{$bike->id}")->assertSee('MK-12-AB')->assertDontSee('Nog geen kenteken');

        $second = $this->bike($bike->user);
        $this->put("/garage/{$second->id}/kenteken", ['kenteken' => 'MK12AB'])->assertSessionHasErrors('kenteken'); // al in gebruik
        $honda = $this->bike(extra: ['brand' => 'Honda', 'model' => 'CB500F']);
        $this->actingAs($honda->user)->put("/garage/{$honda->id}/kenteken", ['kenteken' => 'MK12AB'])->assertSessionHasErrors('kenteken');
        $this->assertNull($honda->fresh()->plate);
        $this->put("/garage/{$bike->id}/kenteken", ['kenteken' => 'MK12AB'])->assertNotFound();
        $this->delete("/garage/{$bike->id}/kenteken")->assertNotFound();

        $this->actingAs($bike->user)->delete("/garage/{$bike->id}/kenteken")->assertRedirect();
        $this->assertNull($bike->fresh()->plate);
        $this->assertFalse($bike->fresh()->hasRecall());
    }

    public function test_een_ander_komt_nergens_bij(): void
    {
        $owner = User::factory()->create(['is_premium' => true]);
        $bike = $this->bike($owner);
        $entry = $bike->entries()->create(['status' => 'done', 'type' => 'olie', 'happened_on' => today()]);
        $photo = $entry->photos()->create(['path' => 'garage/x.jpg', 'mime' => 'image/jpeg']);
        $session = $bike->trackSessions()->create(['ridden_on' => today(), 'circuit' => 'Assen']);

        $this->get(route('garage.show', $bike))->assertRedirect(route('login'));
        $other = User::factory()->create(['is_premium' => true]);
        $mine = $this->bike($other);
        $this->actingAs($other);
        foreach (['garage.show' => [$bike], 'garage.edit' => [$bike], 'garage.dossier' => [$bike], 'garage.entry.create' => [$bike], 'garage.entry.edit' => [$bike, $entry],
            'garage.photo' => [$bike, $photo], 'garage.session.edit' => [$bike, $session]] as $name => $args) {
            $this->get(route($name, $args))->assertNotFound();
        }
        $this->post(route('garage.km', $bike), ['km' => 1])->assertNotFound();
        $this->put(route('garage.update', $bike), ['usage' => 'toer', 'km_reminder_months' => 3])->assertNotFound();
        $this->delete(route('garage.destroy', $bike))->assertNotFound();
        // Eigen motor in de url, onderdeel van een ander.
        $this->get(route('garage.entry.edit', [$mine, $entry]))->assertNotFound();
        $this->delete(route('garage.entry.destroy', [$mine, $entry]))->assertNotFound();
        $this->put(route('garage.entry.update', [$mine, $entry]), ['status' => 'done', 'type' => 'olie', 'happened_on' => today()->toDateString()])->assertNotFound();
        $this->get(route('garage.photo', [$mine, $photo]))->assertNotFound();
        $this->delete(route('garage.session.destroy', [$mine, $session]))->assertNotFound();
        $this->assertDatabaseHas('maintenance_entries', ['id' => $entry->id]);
    }

    public function test_gedeelde_garage_toont_geen_kenteken_stand_of_achternaam(): void
    {
        $user = User::factory()->create(['name' => 'Jan Jansen']);
        $this->bike($user, ['plate' => 'MK12AB', 'nickname' => 'De blauwe']);
        $this->actingAs($user)->post(route('garage.share'));
        $url = route('garage.public', $user->fresh()->garage_token);
        $this->post(route('logout')); // als bezoeker kijken, anders staat je eigen naam in het menu
        $this->get($url)->assertOk()->assertSee('De garage van Jan')->assertSee('De blauwe')->assertDontSee('Jansen')
            ->assertDontSee('MK-12-AB')->assertDontSee('MK12AB')->assertDontSee('18.000');
        $this->actingAs($user->fresh())->delete(route('garage.unshare'));
        $this->get($url)->assertNotFound();
    }

    public function test_kilometerstand_moet_kloppen_met_de_historie(): void
    {
        $bike = $this->bike(km: 18000, daysAgo: 10);
        $this->actingAs($bike->user);
        $this->post(route('garage.km', $bike), ['km' => 17000])->assertSessionHasErrors('km');
        $this->post(route('garage.km', $bike), ['km' => 18500])->assertSessionHasNoErrors();
        // Oud onderhoud met een lagere stand mag, een hogere niet.
        $post = fn (int $km) => $this->post(route('garage.entry.store', $bike), ['status' => 'done', 'type' => 'olie', 'happened_on' => today()->subYear()->toDateString(), 'km' => $km]);
        $post(19000)->assertSessionHasErrors('km');
        $post(12000)->assertSessionHasNoErrors();
        $this->assertSame(18500, $bike->fresh()->currentKm());
        $this->assertSame(1, $bike->entries()->count());
    }

    public function test_afronden_zet_in_logboek_en_plant_de_volgende(): void
    {
        $bike = $this->bike();
        $this->actingAs($bike->user);
        $this->post(route('garage.entry.store', $bike), ['status' => 'planned', 'type' => 'kleine_beurt'])->assertSessionHasErrors('due_on');
        $this->post(route('garage.entry.store', $bike), ['status' => 'planned', 'type' => 'kleine_beurt', 'due_km' => 18300])->assertSessionHasNoErrors();
        $entry = $bike->entries()->firstOrFail();
        $this->get(route('garage.show', $bike))->assertSee('300 km');
        $this->get(route('garage.entry.edit', [$bike, $entry, 'klaar' => 1]))->assertOk()->assertSee('Kleine beurt afronden');
        $this->put(route('garage.entry.update', [$bike, $entry]), ['status' => 'done', 'type' => 'kleine_beurt', 'happened_on' => today()->toDateString(), 'km' => 18350, 'cost' => '189,50', 'done_by' => 'shop', 'shop_name' => 'Zaak', 'next_km' => 6000, 'next_months' => 12])
            ->assertSessionHasNoErrors();
        $this->assertSame(18950, $entry->fresh()->cost_cents);
        $this->assertDatabaseHas('maintenance_entries', ['status' => 'planned', 'due_km' => 24350]);
        $this->assertSame(18350, $bike->fresh()->currentKm());
    }

    public function test_plus_staat_overal_als_binnenkort(): void
    {
        $bike = $this->bike();
        foreach (['/garage-plus', '/mijn-garage'] as $url) {
            $this->get($url)->assertOk()->assertSee('Binnenkort');
        }
        // De korting op de pagina moet kloppen met de twee prijzen.
        $p = array_map(fn ($v) => (int) str_replace(',', '', $v), config('revrace.garage_plus'));
        $this->assertSame(12 * $p['month'] - $p['year'], $p['year_saving']);
        $this->get('/garage-plus')->assertSee('per jaar.')->assertSee(config('revrace.garage_plus.year'));
        $this->actingAs($bike->user)->get("/garage/{$bike->id}")->assertSee('Binnenkort')->assertSee('Nog niet beschikbaar');
        $this->get("/garage/{$bike->id}/onderhoud/nieuw")->assertSee('kan binnenkort met');
    }

    public function test_plus_onderdelen_zitten_dicht_zonder_plus(): void
    {
        Storage::fake('local');
        $bike = $this->bike();
        $this->actingAs($bike->user);
        $this->get(route('garage.dossier', $bike))->assertRedirect(route('garage.plus'));
        $this->post(route('garage.session.store', $bike), ['ridden_on' => today()->toDateString(), 'circuit' => 'Assen'])->assertRedirect(route('garage.plus'));
        $this->post(route('garage.entry.store', $bike), ['status' => 'done', 'type' => 'olie', 'happened_on' => today()->toDateString(), 'photos' => [UploadedFile::fake()->image('bon.jpg')]]);
        $this->assertDatabaseCount('maintenance_photos', 0);
        $this->assertDatabaseCount('track_sessions', 0);
        $this->post(route('garage.plus.interest'))->assertRedirect(route('garage.plus'));
        $this->assertNotNull($bike->user->fresh()->plus_interest_at);
        $this->get(route('garage.plus'))->assertSee('Je staat op de lijst');
    }

    public function test_plus_dossier_bonnen_circuit_en_kosten(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['is_premium' => true]);
        $bike = $this->bike($user, ['plate' => 'MK12AB'], 12000, 365);
        $bike->recordKm(18000, today());
        $this->actingAs($user);
        $this->post(route('garage.entry.store', $bike), ['status' => 'done', 'type' => 'grote_beurt', 'happened_on' => today()->toDateString(), 'cost' => '600',
            'photos' => [UploadedFile::fake()->image('bon.jpg', 3000, 2000), UploadedFile::fake()->create('f.pdf', 20, 'application/pdf')]])->assertSessionHasNoErrors();
        $photo = $bike->entries()->first()->photos()->where('mime', 'image/jpeg')->firstOrFail();
        $this->assertSame(1800, getimagesizefromstring(Storage::disk('local')->get($photo->path))[0]);
        $this->get(route('garage.photo', [$bike, $photo]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->post(route('garage.session.store', $bike), ['ridden_on' => today()->toDateString(), 'circuit' => 'Assen', 'front_bar' => '2,1', 'rear_bar' => '1,75', 'best_lap' => '1:58,4'])->assertSessionHasNoErrors();
        $this->put(route('garage.update', $bike), ['usage' => 'circuit', 'km_reminder_months' => 0, 'insurance' => '30', 'tax' => '39', 'start_number' => 46])->assertSessionHasNoErrors();
        // 600/12 + 30 + 39/3 = 93 per maand, 6000 km per jaar = 0,186 per km
        $this->get(route('garage.show', $bike))->assertOk()->assertSee('€ 93')->assertSee('€ 0,19')->assertSee('2,10 voor, 1,75 achter')->assertSee('46');
        $pdf = $this->get(route('garage.dossier', [$bike, 'kosten' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Motor weg, dan ook de bestanden.
        $this->delete(route('garage.destroy', $bike))->assertRedirect(route('garage.index'));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('maintenance_entries', 0);
        $this->assertDatabaseCount('mileage_readings', 0);
    }

    public function test_herinneringen_alleen_bevestigd_en_een_keer(): void
    {
        Mail::fake();
        $this->rdw(['openstaande_terugroepactie_indicator' => 'Ja']);
        $user = User::factory()->create(['email_verified_at' => null]);
        $bike = $this->bike($user, ['plate' => 'MK12AB', 'km_reminder_months' => 3], 18000, 100);
        $bike->entries()->create(['status' => 'planned', 'type' => 'olie', 'due_on' => today()->addDays(10)]);
        $bike->entries()->create(['status' => 'planned', 'type' => 'banden', 'due_on' => today()->addDays(60)]);

        $this->artisan('garage:herinner');
        Mail::assertNothingSent();

        $this->actingAs($user)->post(route('garage.email.send'));
        $link = null;
        Mail::assertSent(GarageConfirmEmail::class, function ($m) use (&$link) {
            $link = $m->link;

            return true;
        });
        $this->get($link . 'x')->assertForbidden();
        $this->get($link)->assertRedirect(route('garage.index'));

        $this->artisan('garage:herinner');
        $stop = null;
        Mail::assertSent(GarageReminder::class, function ($m) use (&$stop) {
            $stop = $m->stop;
            $text = implode(' ', $m->bikes[0]['lines']);

            return count($m->bikes[0]['lines']) === 3 && str_contains($text, 'terugroepactie') && str_contains($text, 'Olie en filter') && str_contains($text, 'kilometerstand')
                && str_contains($m->render(), 'pitbox');
        });
        $this->travel(8)->days(); // ook na de wekelijkse RDW-controle niet nog eens
        $this->artisan('garage:herinner');
        Mail::assertSent(GarageReminder::class, 1);

        $this->get($stop)->assertOk();
        $this->assertTrue($user->fresh()->garage_mail);
        $this->post($stop)->assertOk()->assertSee('staan uit');
        $this->assertFalse($user->fresh()->garage_mail);
    }

    public function test_logboek_overleeft_verwijderen_van_model_en_account_ruimt_op(): void
    {
        $motor = Motor::query()->firstOrFail();
        $user = User::factory()->create(['password' => 'geheim123']);
        $bike = $this->bike($user, ['motor_id' => $motor->id]);
        $motor->delete();
        $this->assertNull($bike->fresh()->motor_id);
        $this->actingAs($user)->get(route('garage.show', $bike))->assertOk()->assertSee('MTN690');
        $this->delete(route('profile.destroy'), ['password' => 'geheim123']);
        $this->assertDatabaseCount('garage_motors', 0);
    }
}
