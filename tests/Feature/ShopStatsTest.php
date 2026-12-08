<?php

namespace Tests\Feature;

use App\Support\PlatformData;
use App\Support\ShopStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Bezoek en kliks per motorzaak, en zaak claimen (7-12-2026). */
class ShopStatsTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        PlatformData::$dir = base_path('tests/fixtures/platform');
        PlatformData::flush();
        $this->storage = sys_get_temp_dir() . '/rr-shopstats-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        foreach (['shopstats', 'leads'] as $d) {
            array_map('unlink', glob($this->storage . '/app/' . $d . '/*') ?: []);
            @rmdir($this->storage . '/app/' . $d);
        }
        @rmdir($this->storage . '/app');
        @rmdir($this->storage);
        PlatformData::$dir = null;
        PlatformData::flush();
        parent::tearDown();
    }

    public function test_weergaven_en_kliks_per_zaak(): void
    {
        $z = 'utrecht/utrecht/kruiswijk-motoren';
        $this->post('/zaak-stat', ['z' => $z, 'a' => 'view'])->assertNoContent();
        $this->post('/zaak-stat', ['z' => $z, 'a' => 'view'])->assertNoContent();
        $this->post('/zaak-stat', ['z' => $z, 'a' => 'route'])->assertNoContent();
        $this->post('/zaak-stat', ['z' => $z, 'a' => 'hack'])->assertNoContent();
        $this->post('/zaak-stat', ['z' => 'utrecht/utrecht/bestaat-niet', 'a' => 'view'])->assertNoContent();
        $this->post('/zaak-stat', ['z' => '../../etc', 'a' => 'view'])->assertNoContent();

        $sum = ShopStats::summary();
        $this->assertCount(1, $sum);
        $this->assertSame(2, $sum[$z]['view']);
        $this->assertSame(1, $sum[$z]['route']);
        $this->assertSame(1, $sum[$z]['clicks']);
    }

    public function test_zaakpagina_heeft_meetpunten_en_claimknop(): void
    {
        $this->get('/motorzaken/utrecht/utrecht/kruiswijk-motoren')->assertOk()
            ->assertSee('data-shop-stat="utrecht/utrecht/kruiswijk-motoren"', false)
            ->assertSee('data-stat="route"', false)
            ->assertSee(route('platform.dealers.claim', ['utrecht', 'utrecht', 'kruiswijk-motoren']), false);
    }

}
