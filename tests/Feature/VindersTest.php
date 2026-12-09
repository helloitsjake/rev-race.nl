<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Vinders (9-12-2026): motorrijscholen, theoriecursussen, rondetijden op circuits. */
class VindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_motorrijschool_vinder_toont_kaart_en_bron(): void
    {
        $this->get('/motorrijschool')->assertOk()
            ->assertSee('data-mx-item', false)
            ->assertSee('data-noun-many="motorrijscholen"', false)
            ->assertSee('CBR Opleiderresultaten 2017/2018', false)
            ->assertSee('FAQPage', false);
    }

    public function test_theorie_vinder_toont_aanbieders_en_examencentra(): void
    {
        $this->get('/theorie-dagcursus-motor')->assertOk()
            ->assertSee('CBR-examencentrum')
            ->assertSee('Aanbieders naast elkaar');
    }

    public function test_rondetijden_op_circuitpagina(): void
    {
        $m = \App\Models\Motor::query()->create(['brand' => 'Yamaha', 'model' => 'Testmotor RR', 'year' => 2019, 'power_hp' => 73, 'torque_nm' => 67, 'weight_kg' => 184, 'engine_type' => 'parallel-twin', 'displacement_cc' => 689, 'drag_coefficient' => 0.6, 'frontal_area_m2' => 0.6, 'category' => 'naked']);
        $lap = app(\App\Services\SimulationService::class)->lap($m, 'assen');
        $this->assertGreaterThan(80, $lap['time']);
        $this->assertNull(app(\App\Services\SimulationService::class)->lap($m, 'bestaat-niet'));
    }
}
