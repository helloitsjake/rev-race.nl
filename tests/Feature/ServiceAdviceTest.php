<?php

namespace Tests\Feature;

use App\Mail\GarageReminder;
use App\Models\GarageMotor;
use App\Models\User;
use App\Support\ServiceAdvice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ServiceAdviceTest extends TestCase
{
    use RefreshDatabase;

    private const S = ['brand' => 'Testmerk', 'models' => ['XY-07'], 'year_from' => 2018, 'year_to' => 2022, 'service_km' => 10000, 'service_months' => 12,
        'oil_km' => 10000, 'oil_months' => 12, 'valve_km' => 40000, 'brake_fluid_months' => 24, 'source_url' => 'https://example.com/boekje.pdf', 'source_title' => 'Testboekje 2018'];

    protected function setUp(): void
    {
        parent::setUp();
        (new \ReflectionProperty(ServiceAdvice::class, 'all'))->setValue(null, [self::S]);
    }

    protected function tearDown(): void
    {
        (new \ReflectionProperty(ServiceAdvice::class, 'all'))->setValue(null, null);
        parent::tearDown();
    }

    private function bike(bool $plus = true, array $extra = [], ?int $km = 41200): GarageMotor
    {
        $user = User::factory()->create(['is_premium' => $plus, 'garage_mail' => true]);
        $bike = $user->garageMotors()->create($extra + ['brand' => 'TESTMERK', 'model' => 'XY07', 'year' => 2021, 'usage' => 'toer', 'created_at' => now()]);
        if ($km !== null) {
            $bike->recordKm($km, today());
        }

        return $bike->fresh();
    }

    public function test_alleen_advies_bij_merk_model_en_bouwjaar(): void
    {
        $this->assertNotNull(ServiceAdvice::for($this->bike()));
        $this->assertNull(ServiceAdvice::for($this->bike(extra: ['year' => 2023])));
        $this->assertNull(ServiceAdvice::for($this->bike(extra: ['model' => 'XY-07 Tracer'])));
        $this->assertNull(ServiceAdvice::for($this->bike(extra: ['year' => null])));
    }

    public function test_rekent_vanaf_laatste_beurt_en_anders_met_de_teller(): void
    {
        $bike = $this->bike();
        $a = ServiceAdvice::for($bike);
        $this->assertSame([50000, null, 'teller'], [$a['next']->due_km, $a['next']->due_on, $a['basis']]);
        $this->assertSame('bij 80.000 km', $a['checks'][0]['due']);
        $this->assertSame('40.000', $a['checks'][0]['passed']);

        $bike->entries()->create(['status' => 'done', 'type' => 'olie', 'happened_on' => today(), 'km' => 41200]); // olie is geen beurt
        $bike->entries()->create(['status' => 'done', 'type' => 'grote_beurt', 'happened_on' => today()->subMonths(6), 'km' => 36500]);
        $a = ServiceAdvice::for($bike->fresh());
        $this->assertSame([46500, today()->subMonths(6)->addMonths(12)->toDateString(), 'logboek'], [$a['next']->due_km, $a['next']->due_on->toDateString(), $a['basis']]);
    }

    public function test_inrijbeurt(): void
    {
        (new \ReflectionProperty(ServiceAdvice::class, 'all'))->setValue(null, [['first_km' => 1000] + self::S]);
        $bike = $this->bike(km: 300);
        $this->assertSame(1000, ServiceAdvice::for($bike)['next']->due_km);
        $bike->entries()->create(['status' => 'done', 'type' => 'kleine_beurt', 'happened_on' => today(), 'km' => 1040]);
        $this->assertSame(10000, ServiceAdvice::for($bike->fresh())['next']->due_km);
    }

    public function test_olie_vaker_dan_een_beurt_rekent_apart(): void
    {
        $this->assertNull(ServiceAdvice::for($this->bike())['oil']);
        (new \ReflectionProperty(ServiceAdvice::class, 'all'))->setValue(null, [['oil_km' => 5000] + self::S]);
        $bike = $this->bike(km: 44800);
        $this->assertSame(45000, ServiceAdvice::for($bike)['oil']->due_km);
        $bike->entries()->create(['status' => 'done', 'type' => 'olie', 'happened_on' => today(), 'km' => 44000]);
        $a = ServiceAdvice::for($bike->fresh());
        $this->assertSame([49000, 50000], [$a['oil']->due_km, $a['next']->due_km]);
        $this->actingAs($bike->user)->get("/garage/{$bike->id}")->assertOk()->assertSee('Nieuwe olie bij 49.000 km');
    }

    public function test_pagina_plus_gratis_en_zonder_schema(): void
    {
        $bike = $this->bike();
        $this->actingAs($bike->user)->get("/garage/{$bike->id}")->assertOk()->assertSee('bij 50.000 km')->assertSee('Testboekje 2018')->assertSee('officieel instructieboekje');
        $this->get("/garage/{$bike->id}/onderhoud/nieuw?status=gepland&soort=kleine_beurt&km=50000&datum=2030-01-02")->assertOk()->assertSee('value="50000"', false)->assertSee('value="2030-01-02"', false);
        $free = $this->bike(plus: false);
        $this->actingAs($free->user)->get("/garage/{$free->id}")->assertOk()->assertSee('We hebben het onderhoudsschema')->assertDontSee('50.000 km');
        $none = $this->bike(extra: ['model' => 'Onbekend']);
        $this->actingAs($none->user)->get("/garage/{$none->id}")->assertOk()->assertSee('Nog geen schema voor deze motor');
    }

    public function test_mailt_advies_een_keer_en_alleen_met_plus(): void
    {
        Mail::fake();
        foreach ([true, false] as $plus) {
            $bike = $this->bike(plus: $plus, km: 49700);
            $this->assertNotNull($bike->user->email_verified_at);
        }
        $this->artisan('garage:herinner')->assertSuccessful();
        $this->artisan('garage:herinner')->assertSuccessful();
        Mail::assertSent(GarageReminder::class, 1);
    }

    /** Bewaakt het echte bestand: elk schema heeft een bron en waarden binnen het redelijke. */
    public function test_schemabestand_klopt(): void
    {
        (new \ReflectionProperty(ServiceAdvice::class, 'all'))->setValue(null, null);
        $seen = [];
        $this->assertNotEmpty(ServiceAdvice::all());
        foreach (ServiceAdvice::all() as $s) {
            $id = $s['brand'] . ' ' . implode('/', $s['models']);
            $this->assertStringStartsWith('https://', $s['source_url'], $id);
            $this->assertNotEmpty($s['source_title'], $id);
            $this->assertTrue($s['year_from'] <= $s['year_to'], $id);
            $this->assertTrue(($s['service_km'] ?? null) || ($s['service_months'] ?? null), $id);
            foreach (['service_km' => [3000, 30000], 'oil_km' => [3000, 30000], 'oil_filter_km' => [3000, 50000], 'valve_km' => [5000, 60000], 'plugs_km' => [5000, 60000], 'air_filter_km' => [5000, 60000], 'belt_km' => [20000, 40000], 'chain_km' => [300, 2000], 'service_months' => [6, 24], 'oil_months' => [6, 24], 'brake_fluid_months' => [12, 48], 'coolant_months' => [12, 60]] as $k => [$min, $max]) {
                $this->assertTrue(($s[$k] ?? null) === null || ($s[$k] >= $min && $s[$k] <= $max), "$id: $k = " . ($s[$k] ?? ''));
            }
            foreach ($s['models'] as $m) {
                foreach (range($s['year_from'], $s['year_to']) as $y) {
                    $this->assertArrayNotHasKey($k = $s['brand'] . $m . $y, $seen, 'dubbel schema: ' . $k);
                    $seen[$k] = true;
                }
            }
        }
    }
}
