<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureBeheer;
use App\Support\Beheer;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inloggen op /beheer (8-12-2026): e-mail, wachtwoord en een code uit een authenticator-app,
 * zoals mainbrain. Ingelogd blijven tot maandag 05:00. Instellen van een beheerder kan alleen
 * zolang BEHEER_SETUP=true in .env staat.
 */
class LoginController extends Controller
{
    public function show(Request $request): Response
    {
        if (Beheer::check($request->cookie(Beheer::COOKIE))) {
            return redirect()->route('beheer.index');
        }

        return EnsureBeheer::headers(response()->view('beheer.login', ['setup' => config('revrace.beheer_setup')]));
    }

    public function login(Request $request): Response
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);
        $cookie = Beheer::attempt($data['email'], $data['password'], $data['code']);
        if (! $cookie) {
            Log::warning('Beheer: mislukte inlog', ['email' => $data['email'], 'ip' => $request->ip()]);

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Deze combinatie klopt niet. Let op: een code werkt maar één keer en is 30 seconden geldig.']);
        }
        $request->session()->regenerate();
        $minutes = (int) ceil((Beheer::sessionEnd()->getTimestamp() - time()) / 60);

        return redirect()->intended(route('beheer.index'))
            ->withCookie(cookie(Beheer::COOKIE, $cookie, $minutes, '/beheer', null, app()->isProduction() || $request->secure(), true, false, 'strict'));
    }

    public function logout(Request $request): Response
    {
        Beheer::logout($request->cookie(Beheer::COOKIE));

        return redirect()->route('beheer.login')->withCookie(cookie()->forget(Beheer::COOKIE, '/beheer'));
    }

    public function setupForm(Request $request): Response
    {
        abort_unless(config('revrace.beheer_setup'), 404);
        $secret = $request->session()->get('beheer_setup_secret') ?? Totp::newSecret();
        $request->session()->put('beheer_setup_secret', $secret);

        return EnsureBeheer::headers(response()->view('beheer.setup', ['secret' => $secret]));
    }

    public function setup(Request $request): Response
    {
        abort_unless(config('revrace.beheer_setup'), 404);
        $secret = (string) $request->session()->get('beheer_setup_secret');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'code' => ['required', 'string'],
        ], ['password.min' => 'Kies een wachtwoord van minimaal 12 tekens.']);
        // Tweede beheerder (27-12-2026): alleen het vrijgegeven adres, en nooit een bestaand account overschrijven.
        $allowed = mb_strtolower(trim((string) config('revrace.beheer_setup_email')));
        if (($allowed !== '' && mb_strtolower(trim($data['email'])) !== $allowed) || Beheer::find($data['email'])) {
            Log::warning('Beheer: instellen geweigerd', ['email' => $data['email'], 'ip' => $request->ip()]);

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Dit adres kan hier niet worden ingesteld.']);
        }
        if ($secret === '' || Totp::verify($secret, $data['code']) === null) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['code' => 'Die code klopt niet. Scan de QR-code opnieuw en vul de code in die je app nu toont.']);
        }
        Beheer::save($data['email'], $data['name'], $data['password'], $secret);
        $request->session()->forget('beheer_setup_secret');
        Log::notice('Beheer: beheerder ingesteld', ['email' => $data['email']]);

        return redirect()->route('beheer.login')->with('status', 'Ingesteld. Log nu in met je wachtwoord en een nieuwe code. Zet daarna BEHEER_SETUP weer uit.');
    }
}
