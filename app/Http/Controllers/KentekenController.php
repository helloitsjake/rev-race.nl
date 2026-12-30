<?php

namespace App\Http\Controllers;

use App\Support\PlatformData;
use App\Support\RdwLookup;
use App\Support\RdwMatch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
        [$match, $candidates] = $v && empty($v['error']) && $v['motorcycle'] ? RdwMatch::find($v) : [null, collect()];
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
}
