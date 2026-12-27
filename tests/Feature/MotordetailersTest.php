<?php

namespace Tests\Feature;

use App\Support\Detailers;
use App\Support\MailDrafts;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MotordetailersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        @unlink(Detailers::path());
        Mail::fake();
    }

    protected function tearDown(): void
    {
        @unlink(Detailers::path());
        parent::tearDown();
    }

    public function test_pagina_toont_alleen_motordetailers_zonder_websites(): void
    {
        $r = $this->get('/motordetailers')->assertOk()
            ->assertSee('Motordetailer bij jou in de buurt')
            ->assertSee('Maeijer Motive')
            ->assertSee('Vraag een offerte aan');
        foreach (Detailers::all() as $d) {
            if (! empty($d['website'])) {
                $r->assertDontSee($d['website']);
            }
        }
    }

    private function form(array $extra = []): array
    {
        return $extra + ['name' => 'Sam', 'email' => 'sam@example.com', 'phone' => '0612345678', 'postcode' => '3511ab',
            'motor' => 'Honda CB1300 2006', 'service' => 'coating', 'when' => 'maand', 'consent' => '1'];
    }

    public function test_eerste_aanvraag_gratis_daarna_1995(): void
    {
        $this->post('/motordetailers/aanvraag', $this->form(['detailer' => 'maeijer-motive']))->assertRedirect(route('detailers.thanks'));
        $this->post('/motordetailers/aanvraag', $this->form(['detailer' => 'maeijer-motive']))->assertRedirect();
        $leads = Detailers::leads();
        $this->assertCount(2, $leads);
        $this->assertSame([0.0, 19.95], $leads->sortBy('created_at')->pluck('price')->map(fn ($p) => (float) $p)->sort()->values()->all());
        $this->assertSame('3511 AB', $leads->first()['postcode']);
    }

    public function test_zonder_voorkeur_geen_prijs_en_bedankpagina(): void
    {
        $this->post('/motordetailers/aanvraag', $this->form())->assertRedirect(route('detailers.thanks'));
        $this->assertNull(Detailers::leads()->first()['price']);
        $this->assertNull(Detailers::leads()->first()['detailer']);
        $this->withSession(['detailer_lead_name' => 'Sam'])->get('/motordetailers/bedankt')->assertOk()->assertSee('We zoeken een motordetailer');
    }

    public function test_honeypot_en_toestemming(): void
    {
        $this->post('/motordetailers/aanvraag', $this->form(['website' => 'x']))->assertSessionHasErrors('website');
        $this->post('/motordetailers/aanvraag', array_diff_key($this->form(), ['consent' => 1]))->assertSessionHasErrors('consent');
        $this->assertCount(0, Detailers::leads());
    }
}
