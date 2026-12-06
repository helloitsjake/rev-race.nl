<?php

namespace Tests\Feature;

use App\Support\ClickStore;
use Tests\TestCase;

/** Eigen kliktelling zonder cookies (6-12-2026). */
class ClickStoreTest extends TestCase
{
    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir() . '/rr-clicks-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->storage . '/app/clicks/*') ?: []);
        @rmdir($this->storage . '/app/clicks');
        @rmdir($this->storage . '/app');
        @rmdir($this->storage);
        parent::tearDown();
    }

    public function test_klik_wordt_per_domein_en_campagne_opgeteld(): void
    {
        $this->post('/klik', ['u' => 'https://www.trackdays4all.nl/agenda', 'c' => 'trackdays'])->assertNoContent();
        $this->post('/klik', ['u' => 'https://trackdays4all.nl/', 'c' => 'trackdays'])->assertNoContent();
        $this->post('/klik', ['u' => 'geen-url', 'c' => 'x'])->assertNoContent();

        $sum = ClickStore::summary();
        $this->assertSame(2, $sum['trackdays4all.nl']['total']);
        $this->assertSame(2, $sum['trackdays4all.nl']['campaigns']['trackdays']);
        $this->assertCount(1, $sum);
    }
}
