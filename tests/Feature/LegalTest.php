<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Juridische pagina's, account verwijderen en meldingen naar de inbox (7-12-2026). */
class LegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_juridische_paginas_en_footer(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('RevRace is een product van ZKDN')->assertSee('hello@rev-race.nl')->assertSee('alleen met je toestemming');
        $this->get('/disclaimer')->assertOk()->assertSee('Simulaties zijn een benadering');
        $this->get('/voorwaarden')->assertOk()->assertSee('16 jaar of ouder');
        $this->get('/')->assertSee('een product van', false)->assertSee(route('terms'), false);
    }

    public function test_ga4_zonder_toestemming_volgt_de_vlag(): void
    {
        $this->get('/privacy?a=1')->assertSee('data-consent-ask', false);
        config(['revrace.analytics_consentless' => true]);
        $this->get('/privacy?a=2')->assertDontSee('data-consent-ask', false)->assertSee('vragen we vooraf geen toestemming');
    }

    public function test_account_verwijderen_vraagt_wachtwoord(): void
    {
        $user = User::factory()->create(['password' => Hash::make('geheim123')]);

        $this->actingAs($user)->delete('/profiel', ['password' => 'fout'])->assertSessionHasErrors('password', null, 'deleteAccount');
        $this->assertModelExists($user);

        $this->actingAs($user)->delete('/profiel', ['password' => 'geheim123'])->assertRedirect(route('home'));
        $this->assertModelMissing($user);
        $this->assertGuest();
    }

    public function test_contact_gaat_naar_inbox_en_overleeft_een_mailfout(): void
    {
        Mail::fake();
        $this->post('/contact', ['name' => 'Piet', 'email' => 'piet@example.nl', 'message' => 'Hoi'])->assertRedirect();
        Mail::assertSent(ContactMessage::class, fn ($m) => $m->hasTo('hello@rev-race.nl'));

        // Mailserver weigert: geen foutpagina, bericht bewaard.
        $this->app->useStoragePath($dir = sys_get_temp_dir() . '/rr-inbox-' . uniqid());
        @mkdir($dir . '/app', 0777, true);
        @mkdir($dir . '/logs', 0777, true);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('550 user unknown'));
        $this->post('/contact', ['name' => 'Piet', 'email' => 'piet@example.nl', 'message' => 'Tweede'])->assertRedirect()->assertSessionHas('status');
        $this->assertStringContainsString('Tweede', file_get_contents($dir . '/app/leads/berichten.jsonl'));
    }
}
