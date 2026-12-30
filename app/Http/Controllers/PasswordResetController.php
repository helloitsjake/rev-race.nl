<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

/**
 * Wachtwoord vergeten (29-12-2026). Drie bewuste keuzes:
 * - het antwoord is altijd hetzelfde en de mail gaat pas ná het antwoord weg, zodat niemand kan
 *   aflezen of een adres een account heeft;
 * - de link opent een tussenstap die token en account in de sessie zet, want op de pagina zelf
 *   draait Analytics en die zou de link meesturen;
 * - de link gebruikt APP_URL en niet de Host-header van het verzoek.
 */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:191']], ['email.*' => 'Vul je e-mailadres in, bijvoorbeeld naam@voorbeeld.nl.']);

        dispatch(function () use ($data): void {
            try {
                Password::sendResetLink(['email' => $data['email']], function (User $user, string $token): void {
                    $link = rtrim(config('app.url'), '/') . route('password.open', ['user' => $user->id, 'token' => $token], false);
                    Mail::to($user->email)->send(new ResetPasswordMail($user, $link));
                });
            } catch (Throwable $e) {
                report($e);
            }
        })->afterResponse();

        return back()->with('sent', true);
    }

    public function open(Request $request, int $user, string $token): RedirectResponse
    {
        $request->session()->put('password.reset', ['user' => $user, 'token' => $token]);

        return redirect()->route('password.edit');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $reset = $request->session()->get('password.reset');
        $user = $reset ? User::query()->find($reset['user']) : null;
        if (! $user || ! Password::tokenExists($user, $reset['token'])) {
            return $this->expired($request);
        }

        return view('auth.reset', ['email' => $user->email]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(8)]], [
            'password.confirmed' => 'De twee wachtwoorden zijn niet gelijk.', 'password.*' => 'Kies een wachtwoord van minstens 8 tekens.',
        ]);
        $reset = $request->session()->get('password.reset');
        $user = $reset ? User::query()->find($reset['user']) : null;
        if (! $user) {
            return $this->expired($request);
        }
        $status = Password::reset(
            ['email' => $user->email, 'token' => $reset['token'], 'password' => $data['password']],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            },
        );
        if ($status !== Password::PASSWORD_RESET) {
            return $this->expired($request);
        }
        // Wie het oude wachtwoord kende, moet overal uitgelogd zijn.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        }
        $request->session()->forget('password.reset');
        Auth::login($user->fresh());
        $request->session()->regenerate();

        return (GarageStartController::claimDraft($request) ?? redirect()->route('garage.index'))
            ->with('status', 'Je nieuwe wachtwoord is opgeslagen en je bent ingelogd.');
    }

    private function expired(Request $request): RedirectResponse
    {
        $request->session()->forget('password.reset');

        return redirect()->route('password.request')->withErrors(['email' => 'Deze link is verlopen of al gebruikt. Vraag hieronder een nieuwe aan.']);
    }
}
