<?php

namespace App\Http\Controllers;

use App\Models\GarageMotor;
use App\Models\Motor;
use App\Models\User;
use App\Support\RdwLookup;
use App\Support\RdwMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Een motor toevoegen (29-12-2026): kenteken, "Klopt deze motor?", kilometerstand. Werkt ook zonder
 * account: de invoer wacht dan in de sessie tot na registreren. Het kenteken staat bewust niet in de
 * URL, zodat het niet in Analytics of serverlogs belandt.
 */
class GarageStartController extends Controller
{
    private const FOUND = 'garage.found';

    private const DRAFT = 'garage.draft';

    public function index(): View
    {
        return view('garage.start');
    }

    public function plate(Request $request): RedirectResponse
    {
        $found = self::lookup($request->input('kenteken'));
        if (is_string($found)) {
            return back()->withInput()->withErrors(['kenteken' => $found]);
        }
        $request->session()->put(self::FOUND, ['plate' => $found['plate']]);

        return redirect()->route('garage.confirm');
    }

    /** Zoekt een motor bij de RDW. Geeft de gegevens, of een foutmelding als tekst. */
    public static function lookup(mixed $input): array|string
    {
        $plate = is_string($input) ? RdwLookup::normalize($input) : '';
        if (! RdwLookup::valid($plate)) {
            return 'Vul een Nederlands kenteken in, bijvoorbeeld MK-12-AB.';
        }
        $v = RdwLookup::vehicle($plate);
        if ($v === null) {
            return 'We vinden dit kenteken niet bij de RDW. Controleer of je het goed hebt ingevuld.';
        }
        if (! empty($v['error'])) {
            return 'De RDW is nu niet bereikbaar. Probeer het over een paar minuten opnieuw, of zoek je motor op naam.';
        }
        if (! $v['motorcycle']) {
            return 'Dit kenteken hoort bij een ' . mb_strtolower($v['kind'] ?? 'ander voertuig') . ', niet bij een motor.';
        }

        return ['plate' => $plate] + $v;
    }

    /** Zonder kenteken: een motor uit onze database. */
    public function pick(Request $request): RedirectResponse
    {
        $data = $request->validate(['motor_id' => ['required', 'integer', 'exists:motors,id']], ['motor_id.*' => 'Kies een motor uit de lijst.']);
        $request->session()->put(self::FOUND, ['motor_id' => (int) $data['motor_id']]);

        return redirect()->route('garage.confirm');
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $found = $request->session()->get(self::FOUND);
        if (! $found) {
            return redirect()->route('garage.start');
        }
        $v = isset($found['plate']) ? RdwLookup::vehicle($found['plate']) : null;
        if (isset($found['plate']) && (! $v || ! empty($v['error']))) {
            return redirect()->route('garage.start')->withErrors(['kenteken' => 'De RDW is nu niet bereikbaar. Probeer het over een paar minuten opnieuw.']);
        }
        [$match, $candidates] = $v ? RdwMatch::find($v) : [Motor::query()->find($found['motor_id']), collect()];

        return view('garage.confirm', [
            'plate' => isset($found['plate']) ? RdwLookup::pretty($found['plate']) : null,
            'v' => $v,
            'options' => $match ? collect([$match]) : $candidates,
            'sure' => (bool) $match,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $found = $request->session()->get(self::FOUND);
        if (! $found) {
            return redirect()->route('garage.start');
        }
        $data = $request->validate([
            'motor_id' => ['nullable', 'integer', 'exists:motors,id'],
            'km' => ['required', 'integer', 'between:0,999999'],
            'usage' => ['required', Rule::in(array_keys(GarageMotor::USAGES))],
            'nickname' => ['nullable', 'string', 'max:80'],
        ], [
            'km.*' => 'Vul de kilometerstand in als heel getal, bijvoorbeeld 18420.',
            'usage.*' => 'Kies hoe je de motor vooral gebruikt.',
        ]);
        $draft = $found + $data;
        $draft['motor_id'] = $data['motor_id'] ?? $found['motor_id'] ?? null;
        $request->session()->forget(self::FOUND);

        if (! $request->user()) {
            $request->session()->put(self::DRAFT, $draft);

            return redirect()->route('register');
        }

        return self::create($request->user(), $draft);
    }

    /** De naam van de motor die op een account wacht, voor de registratiepagina. */
    public static function draftName(Request $request): ?string
    {
        $draft = $request->session()->get(self::DRAFT);
        if (! $draft) {
            return null;
        }
        $v = isset($draft['plate']) ? RdwLookup::vehicle($draft['plate']) : null;

        return Motor::query()->find($draft['motor_id'] ?? 0)?->shortLabel() ?? trim(($v['brand'] ?? '') . ' ' . ($v['model'] ?? '')) ?: 'Je motor';
    }

    /** Na inloggen of registreren: zet de wachtende motor alsnog in de garage. */
    public static function claimDraft(Request $request): ?RedirectResponse
    {
        $draft = $request->session()->pull(self::DRAFT);

        return $draft ? self::create($request->user(), $draft) : null;
    }

    private static function create(User $user, array $draft): RedirectResponse
    {
        $plate = $draft['plate'] ?? null;
        // Het kenteken staat versleuteld in de database, dus vergelijken doen we hier en niet in SQL.
        if ($plate && $same = $user->garageMotors()->get()->first(fn ($m) => $m->plate === $plate)) {
            return redirect()->route('garage.show', $same)->with('status', 'Deze motor stond al in je garage.');
        }
        $v = $plate ? RdwLookup::vehicle($plate) : null;
        $v = $v && empty($v['error']) ? $v : null;
        $motor = Motor::query()->find($draft['motor_id'] ?? 0);

        $bike = $user->garageMotors()->create([
            'motor_id' => $motor?->id,
            'plate' => $plate,
            'nickname' => $draft['nickname'] ?? null,
            'brand' => $v['brand'] ?? $motor?->brand,
            'model' => $v['model'] ?? $motor?->model,
            'year' => $v['year'] ?? $motor?->year,
            'rdw' => $v ? self::snapshot($v) : null,
            'rdw_checked_at' => $v ? now() : null,
            'usage' => $draft['usage'],
            'km_reminder_months' => 3,
            'sort_order' => (int) $user->garageMotors()->max('sort_order') + 1,
            'created_at' => now(),
        ]);
        $bike->recordKm((int) $draft['km'], today());

        return redirect()->route('garage.show', $bike)->with('status', $bike->name() . ' staat in je garage.')
            ->with('track', ['event' => 'garage_add', 'method' => $plate ? 'kenteken' : 'zoeken']);
    }

    /** Wat we van de RDW bewaren: zonder kenteken. */
    public static function snapshot(array $v): array
    {
        return array_intersect_key($v, array_flip(['brand', 'model', 'first_admission', 'year', 'cc', 'mass', 'kw', 'hp', 'recall', 'insured', 'a2']));
    }
}
