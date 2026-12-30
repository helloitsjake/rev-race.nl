<?php

namespace App\Http\Controllers;

use App\Services\SimulationLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, SimulationLimitService $limits): View
    {
        return view('profile', [
            'user' => $request->user(),
            'limit' => $limits->status($request->user(), $request->ip()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'weight_kg' => ['nullable', 'integer', 'between:35,180'],
            'height_cm' => ['nullable', 'integer', 'between:120,230'],
            'riding_style' => ['required', 'in:recreatief,sportief,track'],
            'riding_experience_years' => ['nullable', 'integer', 'between:0,70'],
            'license_category' => ['required', 'in:A,A2,A1'],
        ]);

        // Geboortedatum vragen we niet meer (7-12-2026); bij opslaan ook de oude waarde wissen.
        $request->user()->update($data + ['birthdate' => null]);

        return back()->with('status', 'Profiel opgeslagen.');
    }

    /** Account verwijderen. Garage gaat mee (cascade), logs en uitslagen houden geen koppeling. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', [
            'password' => ['required', 'current_password'],
        ], ['password.current_password' => 'Dat wachtwoord klopt niet.']);

        $user = $request->user();
        Auth::logout();
        $user->garageMotors()->get()->each->delete(); // per stuk: ruimt ook de foto's van bonnen op
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Je account is verwijderd.');
    }
}
