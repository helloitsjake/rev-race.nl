<?php

namespace App\Http\Controllers;

use App\Support\Geo;
use App\Support\SchoolPartners;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Voor rijscholen (9-12-2026, leadmachine): aanmelden als leadpartner. Het rijschoolnummer wordt
 * gecontroleerd tegen de CBR-data van de rijschoolvinder; Jake activeert daarna in /beheer.
 */
class SchoolPartnerController extends Controller
{
    public function show(): View
    {
        // ?nr=1234A5 (vanaf de verkooppagina per school): formulier alvast invullen.
        $s = \App\Support\DrivingSchools::find(strtoupper((string) request('nr')));

        return view('finders.voor-rijscholen', [
            'schoolCount' => count($this->schools()),
            'prefill' => $s ? ['rijschoolnummer' => $s['rijschoolnummer'], 'name' => $s['name'], 'postcode' => $s['postcode'] ?? ''] : [],
        ]);
    }

    /**
     * Verkooppagina per school (plan 2027, 26-12-2026): hun eigen CBR-cijfers naast het gemiddelde,
     * hun plek in de provincie, en de pakketten. Voor in de mail of het belgesprek; noindex en niet in
     * de sitemap. Alleen openbare CBR-cijfers, niets wat de school niet zelf ook kan zien.
     */
    public function pitch(string $nr): View
    {
        abort_unless(config('leads.enabled'), 404);
        $s = \App\Support\DrivingSchools::find(strtoupper($nr));
        abort_unless($s, 404);
        $key = \App\Support\ShopStats::SCHOOL_PREFIX . \App\Support\DrivingSchools::citySlug($s) . '/' . \App\Support\DrivingSchools::slug($s);
        $nearby = \App\Support\DrivingSchools::all()
            ->reject(fn ($o) => $o['rijschoolnummer'] === $s['rijschoolnummer'])
            ->filter(fn ($o) => ! empty($o['lat']) && ! empty($s['lat']) && \App\Support\PlatformData::km($s, $o) <= config('leads.default_radius_km'))
            ->count();

        return view('finders.voor-rijschool', [
            'school' => $s,
            'avd' => \App\Support\DrivingSchools::exam($s, 'AVD'),
            'avb' => \App\Support\DrivingSchools::exam($s, 'AVB'),
            'rank' => \App\Support\DrivingSchools::provinceRank($s),
            'totals' => \App\Support\DrivingSchools::totals(),
            'views' => \App\Support\ShopStats::month(now()->format('Y-m'), $key)['view'],
            'nearby' => $nearby,
            'isPartner' => \App\Support\DrivingSchools::partner($s['rijschoolnummer']) !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['rijschoolnummer' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('rijschoolnummer')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'rijschoolnummer' => ['required', 'string', 'max:12'],
            'kvk' => ['nullable', 'digits:8'],
            'postcode' => ['required', 'string', 'regex:/^[1-9][0-9]{3}\s?[A-Za-z]{2}$/'],
            'radius_km' => ['required', 'in:10,25,40'],
            'premium' => ['nullable', 'boolean'],
            'terms' => ['accepted'],
            'website' => ['prohibited'],
        ], [
            'terms.accepted' => 'Ga akkoord met de spelregels en de prijs per lead.',
            'postcode.regex' => 'Vul de postcode van je rijschool in, bijvoorbeeld 1234 AB.',
        ]);

        $cbr = collect($this->schools())->firstWhere('rijschoolnummer', $data['rijschoolnummer']);
        $geo = $cbr ? ['lat' => $cbr['lat'], 'lon' => $cbr['lon'], 'city' => $cbr['city']] : Geo::postcode($data['postcode']);
        $partner = SchoolPartners::create([
            'name' => $data['name'],
            'contact' => $data['contact'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'],
            'rijschoolnummer' => $data['rijschoolnummer'],
            'kvk' => $data['kvk'] ?? ($cbr['kvk'] ?? null),
            'postcode' => strtoupper($data['postcode']),
            'radius_km' => (int) $data['radius_km'],
            'premium_interest' => (bool) ($data['premium'] ?? false),
            'cbr_match' => (bool) $cbr,
            'cbr_name' => $cbr['name'] ?? null,
            'lat' => $geo['lat'] ?? null,
            'lon' => $geo['lon'] ?? null,
            'city' => $geo['city'] ?? null,
        ]);

        try {
            Mail::raw(implode("\n", [
                'Nieuwe rijschool aangemeld als leadpartner.', '',
                'Rijschool: ' . $partner['name'] . ($cbr ? ' (gevonden bij CBR als ' . $cbr['name'] . ')' : ' (rijschoolnummer NIET gevonden bij CBR)'),
                'Contact: ' . $partner['contact'] . ', ' . $partner['email'] . ', ' . $partner['phone'],
                'Werkgebied: ' . $partner['radius_km'] . ' km rond ' . $partner['postcode'],
                'Pakket: ' . ($partner['premium_interest'] ? 'per aanvraag + Topper in je regio' : 'per aanvraag'), '',
                'Controleren en activeren: ' . route('beheer.index', ['tab' => 'rijscholen']),
            ]), fn ($m) => $m->to(config('revrace.inbox'))->subject('Rijschool aangemeld: ' . $partner['name']));
            Mail::raw(implode("\n", [
                'Hallo ' . $partner['contact'] . ',', '',
                'Bedankt voor je aanmelding als leadpartner van RevRace. We controleren je gegevens en activeren je account binnen twee werkdagen. Daarna sturen we je aanvragen van motorleerlingen in jouw werkgebied (' . $partner['radius_km'] . ' km rond ' . $partner['postcode'] . ').', '',
                $partner['premium_interest']
                    ? 'Zo werkt het: elke aanvraag krijg je exclusief. De eerste is gratis, daarna € ' . config('leads.price') . ' per aanvraag (excl. btw). Je koos ook voor ' . \App\Support\Plans::get('school')['name'] . ': ' . \App\Support\Plans::eur(\App\Support\Plans::currentPrice('school')) . ' per maand (excl. btw) voor de bovenste plek in jullie regio. Dat is een plek op de site, geen garantie op aanvragen. Maandelijks opzegbaar.'
                    : 'Zo werkt het: elke aanvraag krijg je exclusief. De eerste is gratis, daarna € ' . config('leads.price') . ' per aanvraag (excl. btw), op een maandfactuur. Geen abonnement en geen vaste kosten.', '',
                'Vragen? Beantwoord gewoon deze mail.', '',
                'Groet,', 'Jake van RevRace', 'https://www.rev-race.nl',
            ]), fn ($m) => $m->to($partner['email'])->replyTo(config('revrace.inbox'))->subject('Je aanmelding als leadpartner van RevRace'));
        } catch (Throwable $e) {
            Log::error('Aanmelding rijschool: mail mislukt', ['error' => $e->getMessage()]);
        }

        return redirect()->route('schools.join')->with('joined', $partner['name'])
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'rijschool_partner']);
    }

    private function schools(): array
    {
        $file = resource_path('data/rijscholen.json');

        return is_file($file) ? (json_decode(file_get_contents($file), true)['schools'] ?? []) : [];
    }
}
