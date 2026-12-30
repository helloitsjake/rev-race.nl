<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Services\NewsCrawlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function link(User $user): string
    {
        Mail::fake();
        $this->post('/wachtwoord-vergeten', ['email' => $user->email])->assertRedirect()->assertSessionHas('sent');
        $link = null;
        Mail::assertSent(ResetPasswordMail::class, function ($m) use (&$link, $user) {
            $link = $m->link;

            return $m->hasTo($user->email);
        });

        return parse_url($link, PHP_URL_PATH);
    }

    public function test_nieuw_wachtwoord_kiezen_en_link_werkt_een_keer(): void
    {
        $user = User::factory()->create();
        $path = $this->link($user);
        $this->get($path)->assertRedirect('/nieuw-wachtwoord'); // token niet in de URL van een pagina met Analytics
        $this->get('/nieuw-wachtwoord')->assertOk()->assertDontSee(basename($path));
        $this->put('/nieuw-wachtwoord', ['password' => 'nieuwgeheim', 'password_confirmation' => 'anders123'])->assertSessionHasErrors('password');
        $this->put('/nieuw-wachtwoord', ['password' => 'nieuwgeheim', 'password_confirmation' => 'nieuwgeheim'])->assertRedirect('/garage');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('nieuwgeheim', $user->fresh()->password));

        $this->post('/logout');
        $this->get($path);
        $this->get('/nieuw-wachtwoord')->assertRedirect('/wachtwoord-vergeten');
    }

    public function test_onbekend_adres_geeft_hetzelfde_antwoord_en_geen_mail(): void
    {
        Mail::fake();
        $this->post('/wachtwoord-vergeten', ['email' => 'niemand@example.com'])->assertRedirect()->assertSessionHas('sent')->assertSessionHasNoErrors();
        Mail::assertNothingSent();
    }

    public function test_verlopen_link_en_token_van_een_ander(): void
    {
        $user = User::factory()->create();
        $path = $this->link($user);
        $other = User::factory()->create();
        $this->get('/nieuw-wachtwoord/' . $other->id . '/' . basename($path));
        $this->put('/nieuw-wachtwoord', ['password' => 'nieuwgeheim', 'password_confirmation' => 'nieuwgeheim'])->assertRedirect('/wachtwoord-vergeten');
        $this->assertGuest();
        $this->travel(61)->minutes();
        $this->get($path);
        $this->get('/nieuw-wachtwoord')->assertRedirect('/wachtwoord-vergeten');
    }

    public function test_herinneringen_lopen_mee_met_de_nieuwstaak(): void
    {
        $this->mock(NewsCrawlService::class)->shouldReceive('crawl')->once();
        $this->artisan('news:crawl')->expectsOutputToContain('herinneringen verstuurd')->assertSuccessful();
    }
}
