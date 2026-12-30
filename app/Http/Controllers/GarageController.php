<?php

namespace App\Http\Controllers;

use App\Mail\GarageConfirmEmail;
use App\Models\GarageMotor;
use App\Models\Motor;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** Overzicht van de garage, delen, e-mail bevestigen en Garage Plus (2.0, 29-12-2026). */
class GarageController extends Controller
{
    public function index(Request $request): View
    {
        return view('garage.index', [
            'user' => $request->user(),
            'garage' => $request->user()->garageMotors()->with(['motor', 'readings', 'entries'])->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function share(Request $request): RedirectResponse
    {
        $token = $request->user()->ensureGarageToken();

        return back()->with('status', 'Je garage is nu deelbaar: ' . route('garage.public', $token))
            ->with('track', ['event' => 'share', 'method' => 'garage_link']);
    }

    public function unshare(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['garage_token' => null])->save();

        return back()->with('status', 'Je garage is niet meer deelbaar. De oude link werkt niet meer.');
    }

    /** Publiek: nooit het kenteken, de kilometerstand of het logboek, en alleen de voornaam. */
    public function publicShow(string $token): View
    {
        $user = User::query()->where('garage_token', $token)->firstOrFail();

        return view('garage-public', [
            'owner' => strtok($user->name, ' ') ?: 'een rijder',
            'plus' => $user->isPremium(),
            'garage' => $user->garageMotors()->with('motor')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    /** De knop "Bewaar in garage" op vergelijk-, advies- en simulatiepagina's (JSON, of gewoon posten). */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'motor_id' => ['required', 'integer', 'exists:motors,id'],
            'nickname' => ['nullable', 'string', 'max:80'],
        ]);
        $state = self::add($request->user(), (int) $data['motor_id'], $data['nickname'] ?? null);

        return $request->wantsJson()
            ? response()->json(['state' => $state, 'garage' => route('garage.index')])
            : redirect()->route('garage.index')->with('status', $state === 'exists' ? 'Deze motor stond al in je garage.' : 'Motor toegevoegd aan je garage.');
    }

    /**
     * Eén klik vanaf een publieke pagina. Staat het model er al, dan niet nog eens: dat is bijna altijd
     * dubbel klikken. Twee keer hetzelfde model bezitten kan wel, via het kenteken.
     *
     * @return 'added'|'exists'
     */
    public static function add(User $user, int $motorId, ?string $nickname = null): string
    {
        if ($user->garageMotors()->where('motor_id', $motorId)->exists()) {
            return 'exists';
        }
        $motor = Motor::query()->findOrFail($motorId);
        $user->garageMotors()->create([
            'motor_id' => $motor->id, 'nickname' => $nickname,
            'brand' => $motor->brand, 'model' => $motor->model, 'year' => $motor->year,
            'sort_order' => (int) $user->garageMotors()->max('sort_order') + 1, 'created_at' => now(),
        ]);

        return 'added';
    }

    public function destroy(Request $request, GarageMotor $garageMotor): RedirectResponse
    {
        abort_unless($garageMotor->user_id === $request->user()->id, 404);
        $name = $garageMotor->name();
        $garageMotor->delete();

        return redirect()->route('garage.index')->with('status', $name . ' en het logboek zijn verwijderd.');
    }

    // ---------- e-mail: herinneringen gaan alleen naar een bevestigd adres ----------

    public function sendConfirmation(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->email_verified_at) {
            Mail::to($user->email)->send(new GarageConfirmEmail($user, rtrim(config('app.url'), '/') . (URL::temporarySignedRoute(
                'garage.email.confirm', now()->addDays(7), ['user' => $user->id, 'h' => sha1($user->email)], absolute: false,
            ))));
        }

        return back()->with('status', 'We hebben een link gestuurd naar ' . $user->email . '.');
    }

    public function confirmEmail(Request $request, User $user): RedirectResponse
    {
        abort_unless(hash_equals(sha1($user->email), (string) $request->query('h')), 403);
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now(), 'garage_mail' => true])->save();

        return redirect()->route('garage.index')->with('status', 'Je e-mailadres is bevestigd. Vanaf nu kunnen we je herinneren.');
    }

    /** Afmelden vanuit de mail. Met een knop, omdat mailscanners links vooraf openen. */
    public function unsubscribe(Request $request, User $user): View
    {
        if ($request->isMethod('post')) {
            $user->update(['garage_mail' => false]);
        }

        return view('garage.unsubscribe', ['done' => ! $user->garage_mail]);
    }

    public function toggleMail(Request $request): RedirectResponse
    {
        $on = ! $request->user()->garage_mail;
        $request->user()->update(['garage_mail' => $on]);

        return back()->with('status', $on ? 'Herinneringen staan aan.' : 'Herinneringen staan uit.');
    }

    // ---------- Garage Plus ----------

    public function plus(Request $request): View
    {
        return view('garage.plus', ['user' => $request->user()]);
    }

    /** Nog geen betaling: we tellen eerst wie Plus wil. */
    public function plusInterest(Request $request): RedirectResponse
    {
        $user = $request->user();
        $first = ! $user->plus_interest_at;
        if ($first) {
            $user->update(['plus_interest_at' => now()]);
        }
        $back = redirect()->route('garage.plus')->with('status', 'Je staat op de lijst. We mailen je één keer, zodra Garage Plus er is.');

        return $first ? $back->with('track', ['event' => 'plus_interest']) : $back;
    }
}
