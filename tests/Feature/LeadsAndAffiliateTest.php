<?php

namespace Tests\Feature;

use App\Models\Motor;
use App\Support\LeadStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Rijschoolaanvragen en affiliateblokken (24-11-2026). */
class LeadsAndAffiliateTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // Nooit in de echte storage/app/leads schrijven.
        $this->storage = sys_get_temp_dir() . '/rr-leads-' . uniqid();
        mkdir($this->storage . '/app', 0777, true);
        $this->app->useStoragePath($this->storage);
        config(['leads.enabled' => true]);
    }

    protected function tearDown(): void
    {
        @unlink($this->storage . '/app/leads/rijschool.jsonl');
        @rmdir($this->storage . '/app/leads');
        @rmdir($this->storage . '/app');
        @rmdir($this->storage);
        parent::tearDown();
    }

    private function lead(array $override = []): array
    {
        return $override + [
            'name' => 'Test Persoon', 'email' => 'Test@Example.com', 'postcode' => '1234ab',
            'licence' => 'A2', 'start' => 'zsm', 'consent' => '1', 'source' => 'a2-motoren',
        ];
    }

    public function test_formulier_staat_op_de_a2_paginas(): void
    {
        $this->get('/a2-motoren')->assertOk()->assertSee(route('leads.store'), false);
        $this->get('/a2-motoren/naked')->assertOk()->assertSee('Zoek een rijschool voor me');
    }

    public function test_aanvraag_wordt_opgeslagen_en_gaat_naar_bedankpagina_met_lead_event(): void
    {
        Mail::fake();

        $this->post('/rijschool-aanvraag', $this->lead())->assertRedirect(route('leads.thanks'));

        $this->assertSame(1, LeadStore::count());
        $saved = LeadStore::recent()->first();
        $this->assertSame('test@example.com', $saved['email']);
        $this->assertSame('1234 AB', $saved['postcode']);

        $this->get(route('leads.thanks'))->assertOk()
            ->assertSee('Bedankt, Test Persoon.')
            ->assertSee('"lead_type":"rijschool"', false);
    }

    public function test_zonder_toestemming_geen_aanvraag(): void
    {
        $this->from('/a2-motoren')->post('/rijschool-aanvraag', $this->lead(['consent' => null]))
            ->assertSessionHasErrors('consent');

        $this->assertSame(0, LeadStore::count());
    }

    public function test_ongeldige_postcode_en_honeypot_worden_geweigerd(): void
    {
        $this->post('/rijschool-aanvraag', $this->lead(['postcode' => '0123']))->assertSessionHasErrors('postcode');
        $this->post('/rijschool-aanvraag', $this->lead(['website' => 'spam']))->assertSessionHasErrors('website');

        $this->assertSame(0, LeadStore::count());
    }

    public function test_mislukte_mail_breekt_de_aanvraag_niet(): void
    {
        config(['leads.notify_email' => 'meldingen@example.com', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $this->post('/rijschool-aanvraag', $this->lead())->assertRedirect(route('leads.thanks'));

        $this->assertSame(1, LeadStore::count());
    }

    public function test_formulier_staat_uit_zonder_vlag(): void
    {
        config(['leads.enabled' => false]);

        $this->get('/a2-motoren')->assertOk()->assertDontSee(route('leads.store'), false);
        $this->post('/rijschool-aanvraag', $this->lead())->assertNotFound();
        $this->assertSame(0, LeadStore::count());
    }

    public function test_affiliateblok_is_onzichtbaar_zonder_link_en_zichtbaar_met_link(): void
    {
        $motor = Motor::query()->first();
        $url = '/merken/' . Str::slug($motor->brand) . '/' . $motor->slug();

        $this->get($url)->assertOk()->assertDontSee('data-affiliate=', false);

        config(['affiliates.offers.verzekering.url' => 'https://partner.example/klik', 'affiliates.offers.verzekering.partner' => 'Voorbeeld']);

        $this->get($url)->assertOk()
            ->assertSee('data-affiliate="verzekering"', false)
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertSee('Wat kost een verzekering voor de ' . $motor->shortLabel() . '?', false);
    }
}
