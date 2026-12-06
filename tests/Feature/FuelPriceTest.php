<?php

namespace Tests\Feature;

use App\Support\FuelPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Benzineprijs dagelijks van het CBS (6-12-2026). */
class FuelPriceTest extends TestCase
{
    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir() . '/rr-fuel-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        $this->app->useStoragePath($this->storage);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        @unlink($this->storage . '/app/fuel-price.json');
        @rmdir($this->storage . '/app');
        @rmdir($this->storage);
        parent::tearDown();
    }

    public function test_nieuwste_cbs_prijs_wordt_opgeslagen_en_gebruikt(): void
    {
        Http::fake(['opendata.cbs.nl/*' => Http::response(['value' => [
            ['Perioden' => '20261201', 'BenzineEuro95_1' => 2.091],
            ['Perioden' => '20261202', 'BenzineEuro95_1' => 2.087],
        ]])]);

        $stored = FuelPrice::refresh();
        $this->assertSame(2.087, $stored['price']);
        $this->assertSame('2026-12-02', $stored['date']);

        $current = FuelPrice::current(['price' => 2.0, 'date' => '2026-11-30']);
        $this->assertSame(2.087, $current['price']);
    }

    public function test_oudere_opgeslagen_prijs_wint_niet_van_nieuwere_terugval(): void
    {
        Http::fake(['opendata.cbs.nl/*' => Http::response(['value' => [['Perioden' => '20261101', 'BenzineEuro95_1' => 1.9]]])]);
        FuelPrice::refresh();

        $this->assertSame(2.104, FuelPrice::current(['price' => 2.104, 'date' => '2026-11-30'])['price']);
    }
}
