<?php

namespace App\Http\Controllers;

use App\Models\Motor;
use App\Support\PlatformData;
use App\Support\RdwLookup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Motorpaspoort / kentekencheck motor (9-12-2026). Formulier op /kenteken-check, uitslag op
 * /kenteken-check/{kenteken} (noindex). Koppelt de RDW-gegevens aan RevRace: A2-geschikt,
 * wegenbelasting per provincie, en het model in onze database als we het herkennen.
 */
class KentekenController extends Controller
{
    public function index(): View
    {
        return view('kenteken.index');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $plate = RdwLookup::normalize((string) $request->input('kenteken'));
        if (! RdwLookup::valid($plate)) {
            return back()->withInput()->withErrors(['kenteken' => 'Vul een Nederlands kenteken in, bijvoorbeeld MZ-12-AB.']);
        }

        return redirect()->route('kenteken.show', $plate);
    }

    public function show(string $kenteken): View|RedirectResponse
    {
        $plate = RdwLookup::normalize($kenteken);
        if ($plate !== $kenteken) {
            return redirect()->route('kenteken.show', $plate, 301);
        }
        $v = RdwLookup::vehicle($plate);
        [$match, $candidates] = $v && empty($v['error']) && $v['motorcycle'] ? $this->match($v) : [null, collect()];
        $age = $v && ! empty($v['year']) ? (int) date('Y') - $v['year'] : null;

        return view('kenteken.show', [
            'plate' => $plate,
            'v' => $v,
            'match' => $match,
            'candidates' => $candidates,
            'provinces' => PlatformData::mrbByProvince(),
            'exempt' => $age !== null && $age >= 40,
        ]);
    }

    /**
     * Modellen uit de RevRace-database die passen: zelfde merk, cilinderinhoud binnen 5% en vermogen in de
     * buurt. Een zekere match alleen als ook de naam overeenkomt; de RDW gebruikt vaak fabriekscodes
     * (MTT890 is een Tracer 9), dus anders tonen we kandidaten als "mogelijk".
     *
     * @return array{0: ?Motor, 1: \Illuminate\Support\Collection<int, Motor>}
     */
    private function match(array $v): array
    {
        if (! $v['brand'] || ! $v['cc']) {
            return [null, collect()];
        }
        $alnum = fn ($s) => preg_replace('/[^a-z0-9]/', '', Str::lower((string) $s));
        $rdwName = $alnum($v['model']);
        $pool = Motor::query()->whereRaw('lower(brand) = ?', [mb_strtolower($v['brand'])])->get()
            ->filter(fn (Motor $m) => $m->displacement_cc && abs($m->displacement_cc - $v['cc']) <= $v['cc'] * 0.05)
            ->filter(fn (Motor $m) => ! $v['hp'] || abs($m->power_hp - $v['hp']) <= max(8, $v['hp'] * 0.15))
            ->sortBy(fn (Motor $m) => abs(($m->year ?? 0) - ($v['year'] ?? 0)));
        $sure = strlen($rdwName) >= 3 ? $pool->first(function (Motor $m) use ($alnum, $rdwName) {
            $name = $alnum($m->model);

            return $name !== '' && (str_contains($rdwName, $name) || str_contains($name, $rdwName));
        }) : null;

        return [$sure, $sure ? collect() : $pool->unique(fn (Motor $m) => Str::lower($m->model))->take(3)->values()];
    }
}
