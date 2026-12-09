<?php

namespace App\Http\Controllers;

use App\Support\LeadStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Rijschoolaanvragen (24-11-2026), zie config/leads.php.
 *
 * Eerst opslaan, dan pas mailen, en een mislukte mail breekt de aanvraag nooit: een bezoeker die
 * een foutpagina krijgt terwijl zijn aanvraag wel binnen is, probeert het opnieuw of haakt af.
 * Na verzenden naar een eigen bedankpagina (niet gecachet), niet back() naar de gecachte pagina:
 * die zou de browser uit zijn cache tonen, zonder bevestiging en zonder conversiemeting.
 */
class DrivingSchoolLeadController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('leads.enabled'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()\-]{8,30}$/'],
            'postcode' => ['required', 'string', 'regex:/^[1-9][0-9]{3}\s?([A-Za-z]{2})?$/'],
            'licence' => ['required', 'in:' . implode(',', array_keys(config('leads.licence')))],
            'start' => ['required', 'in:' . implode(',', array_keys(config('leads.start')))],
            'consent' => ['accepted'],
            'source' => ['nullable', 'string', 'max:120'],
            'website' => ['prohibited'],
        ], [
            'postcode.regex' => 'Vul een Nederlandse postcode in, bijvoorbeeld 1234 AB.',
            'phone.regex' => 'Vul een geldig telefoonnummer in, of laat het veld leeg.',
            'consent.accepted' => 'Zonder toestemming kunnen we je aanvraag niet doorgeven aan een rijschool.',
        ]);

        $lead = [
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            // Altijd als "1234 AB" (of "1234" zonder letters), ongeacht hoe het is ingetikt.
            'postcode' => trim(preg_replace('/^(\d{4})\s*([A-Z]{2})?$/', '$1 $2', mb_strtoupper(trim($data['postcode'])))),
            'licence' => $data['licence'],
            'start' => $data['start'],
            'source' => $data['source'] ?? null,
            'consent' => 'Toestemming om gegevens te delen met een motorrijschool in de regio (exclusief, bij geen reactie een volgende)',
        ];

        LeadStore::add($lead);
        // Leadmachine (9-12-2026): ook in het leadboek met status en locatie, voor verdelen in /beheer.
        $geo = \App\Support\Geo::postcode($lead['postcode']);
        \App\Support\LeadBook::create($lead + ['lat' => $geo['lat'] ?? null, 'lon' => $geo['lon'] ?? null, 'city' => $geo['city'] ?? null]);

        $this->notify($lead);

        return redirect()->route('leads.thanks')
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'rijschool', 'licence' => $lead['licence']])
            ->with('lead_name', $lead['name']);
    }

    public function thanks(): View
    {
        return view('rijschool-bedankt', ['name' => session('lead_name')]);
    }

    private function notify(array $lead): void
    {
        $licence = config('leads.licence')[$lead['licence']] ?? $lead['licence'];
        $start = config('leads.start')[$lead['start']] ?? $lead['start'];

        if ($to = config('leads.notify_email')) {
            $this->send($to, 'Nieuwe rijschoolaanvraag: ' . $lead['postcode'], implode("\n", [
                'Nieuwe aanvraag via RevRace',
                '',
                'Naam: ' . $lead['name'],
                'E-mail: ' . $lead['email'],
                'Telefoon: ' . ($lead['phone'] ?: '-'),
                'Postcode: ' . $lead['postcode'],
                'Rijbewijs: ' . $licence,
                'Starten: ' . $start,
                'Vanaf pagina: ' . ($lead['source'] ?: '-'),
                '',
                'Verdeel de lead in het beheer: ' . route('beheer.index', ['tab' => 'leads']),
            ]));
        }

        $this->send($lead['email'], 'We zoeken een motorrijschool voor je', implode("\n", [
            'Hoi ' . $lead['name'] . ',',
            '',
            'Bedankt voor je aanvraag op RevRace. We zoeken een motorrijschool bij jou in de buurt (' . $lead['postcode'] . ') en geven je aanvraag door aan één rijschool, die daarna zelf contact met je opneemt. Hoor je binnen twee werkdagen niets, dan zoeken we een andere rijschool voor je.',
            '',
            'Je koos: ' . $licence . ', ' . mb_strtolower($start) . '.',
            '',
            'Wil je je aanvraag intrekken? Antwoord dan op deze mail, dan verwijderen we je gegevens.',
            '',
            'Groet,',
            'Jake en Rory van RevRace',
            'https://www.rev-race.nl',
        ]));
    }

    private function send(string $to, string $subject, string $body): void
    {
        try {
            Mail::raw($body, fn ($message) => $message->to($to)->subject($subject));
        } catch (Throwable $e) {
            Log::warning('Rijschoolaanvraag: mail niet verstuurd', ['to' => $to, 'error' => $e->getMessage()]);
        }
    }
}
