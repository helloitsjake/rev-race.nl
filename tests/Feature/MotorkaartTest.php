<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Motorkaart van Nederland (9-12-2026): data-PR met CBS- en RDW-cijfers. */
class MotorkaartTest extends TestCase
{
    public function test_motorkaart_toont_de_cijfers_met_bron(): void
    {
        $this->get('/motorkaart-van-nederland')->assertOk()
            ->assertSee('Drenthe is de motorprovincie van Nederland')
            ->assertSee('<svg class="mk-chart"', false)
            ->assertSee('85238NED')
            ->assertSee('Bron: RevRace, Motorkaart van Nederland', false);
    }
}
