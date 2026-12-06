<?php

namespace Tests\Feature;

use App\Models\Motor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Zoeken vanuit het menu (6-12-2026). */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_vindt_een_model_ook_zonder_streepje(): void
    {
        Cache::flush();
        $motor = Motor::query()->where('model', 'like', '%-%')->first();
        $q = strtolower(str_replace('-', '', $motor->model));

        $res = $this->getJson('/zoeken.json?q=' . urlencode($q))->assertOk()->json('results');
        $this->assertNotEmpty($res);
        $this->assertTrue(collect($res)->contains(fn ($r) => str_contains($r['label'], $motor->model)));
    }

    public function test_te_korte_vraag_geeft_niets(): void
    {
        $this->getJson('/zoeken.json?q=a')->assertOk()->assertExactJson(['results' => []]);
    }

    public function test_zoekvenster_staat_in_de_layout(): void
    {
        $this->get('/')->assertOk()->assertSee('data-site-search', false)->assertSee('speculationrules', false);
    }
}
