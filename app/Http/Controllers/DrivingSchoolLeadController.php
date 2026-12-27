<?php

namespace App\Http\Controllers;

use App\Support\DrivingSchools;
use App\Support\LeadBook;
use App\Support\LeadStore;
use App\Support\MailDrafts;
use App\Support\SchoolPartners;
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
            'school' => ['nullable', 'string', 'max:12'],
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
        // Proefles bij een gekozen rijschool (9-12-2026): de aanvraag gaat altijd naar die school.
        $school = DrivingSchools::find($data['school'] ?? null);
        if ($school && ! DrivingSchools::acceptsLeads($school['rijschoolnummer'])) {
            // Geen aanvragen (26-12-2026): de aanvraag komt bij RevRace, wij zoeken een school in de buurt.
            $school = null;
        }
        if ($school) {
            $lead['school'] = $school['rijschoolnummer'];
            $lead['school_name'] = $school['name'];
            $lead['consent'] = 'Toestemming om de aanvraag door te sturen naar ' . $school['name'];
        }

        LeadStore::add($lead);
        // Leadmachine (9-12-2026): ook in het leadboek met status en locatie, voor verdelen in /beheer.
        $geo = \App\Support\Geo::postcode($lead['postcode']);
        $book = LeadBook::create($lead + ['lat' => $geo['lat'] ?? null, 'lon' => $geo['lon'] ?? null, 'city' => $geo['city'] ?? null]);
        if ($school) {
            $this->draftForSchool($book, $school);
        }

        $this->notify($lead);

        return redirect()->route('leads.thanks')
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'rijschool', 'licence' => $lead['licence']])
            ->with('lead_name', $lead['name'])
            ->with('lead_school', $lead['school_name'] ?? null);
    }

    public function thanks(): View
    {
        return view('rijschool-bedankt', ['name' => session('lead_name'), 'school' => session('lead_school')]);
    }

    private function notify(array $lead): void
    {
        $licence = config('leads.licence')[$lead['licence']] ?? $lead['licence'];
        $start = config('leads.start')[$lead['start']] ?? $lead['start'];

        if ($to = config('leads.notify_email')) {
            $this->send($to, 'Nieuwe rijschoolaanvraag: ' . $lead['postcode'] . (! empty($lead['school_name']) ? ' voor ' . $lead['school_name'] . ' (concept staat klaar)' : ''), implode("\n", [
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

        $this->send($lead['email'], ! empty($lead['school_name']) ? 'Je proefles-aanvraag bij ' . $lead['school_name'] : 'We zoeken een motorrijschool voor je', implode("\n", ! empty($lead['school_name']) ? [
            'Hoi ' . $lead['name'] . ',',
            '',
            'Bedankt voor je aanvraag op RevRace. We sturen hem door naar ' . $lead['school_name'] . ', die daarna zelf contact met je opneemt over een proefles.',
            '',
            'Je koos: ' . $licence . ', ' . mb_strtolower($start) . '.',
            '',
            'Een tip voor de proefles: vraag hoeveel lessen de school voor jou verwacht en wat een les en een examenpakket kosten. Dan kun je eerlijk vergelijken, en een proefles verplicht je tot niets.',
            '',
            'Hoor je binnen een paar werkdagen niets? Antwoord dan op deze mail, dan helpen we je verder.',
            '',
            'Alvast kijken welke motor straks bij je past? Bekijk de A2-motoren: ' . route('a2-motoren'),
            '',
            'Groet,',
            'Jake en Rory van RevRace',
            'https://www.rev-race.nl',
        ] : [
            'Hoi ' . $lead['name'] . ',',
            '',
            'Bedankt voor je aanvraag op RevRace. We zoeken een motorrijschool bij jou in de buurt (' . $lead['postcode'] . ') en geven je aanvraag door aan één rijschool, die daarna zelf contact met je opneemt. Hoor je binnen twee werkdagen niets, dan zoeken we een andere rijschool voor je.',
            '',
            'Je koos: ' . $licence . ', ' . mb_strtolower($start) . '.',
            '',
            'Een tip voor de proefles: vraag hoeveel lessen de school voor jou verwacht en wat een les en een examenpakket kosten. Dan kun je eerlijk vergelijken, en een proefles verplicht je tot niets.',
            '',
            'Wil je je aanvraag intrekken? Antwoord dan op deze mail, dan verwijderen we je gegevens.',
            '',
            'Alvast kijken welke motor straks bij je past? Bekijk de A2-motoren: ' . route('a2-motoren'),
            '',
            'Groet,',
            'Jake en Rory van RevRace',
            'https://www.rev-race.nl',
        ]));
    }

    /** Formulier voor een proefles bij één rijschool. */
    /** Oude proeflespagina (9-12-2026): sinds 20-12-2026 staat het formulier op de pagina van de school. */
    public function trial(string $nummer): RedirectResponse
    {
        abort_unless(config('leads.enabled'), 404);
        $school = DrivingSchools::find(strtoupper($nummer));
        abort_unless($school, 404);

        return redirect()->to(DrivingSchools::url($school) . '#rijschool', 301);
    }

    /**
     * Concept in hello@ aan de gekozen school (9-12-2026). Tekst hangt af van de situatie:
     * partner (abonnement of per aanvraag), eerste aanvraag van een niet-partner (gratis plus aanbod), of
     * een volgende aanvraag van een niet-partner (aanmelden, anders geen aanvragen meer; de school blijft
     * zichtbaar met haar cijfers, plan 2027 van 26-12-2026).
     */
    private function draftForSchool(array $lead, array $school): void
    {
        $nr = $school['rijschoolnummer'];
        $n = DrivingSchools::countLead($nr);
        $partner = DrivingSchools::partner($nr);
        $email = $partner['email'] ?? ($school['email'] ?? null);
        $price = config('leads.price');
        $plan = \App\Support\Plans::get('school');
        $planNow = \App\Support\Plans::currentPrice('school');
        $licence = config('leads.licence')[$lead['licence']] ?? $lead['licence'];
        $start = config('leads.start')[$lead['start']] ?? $lead['start'];

        if ($partner) {
            $p = SchoolPartners::nextPrice($partner);
            $situation = 'partner';
            $intro = 'Er is een nieuwe aanvraag voor een proefles bij ' . $school['name'] . ' binnengekomen via RevRace. De aanvrager koos zelf voor jullie.';
            $deal = $p ? 'Kosten: € ' . $price . ' (excl. btw), op de maandfactuur.' : 'Kosten: gratis, dit is jullie eerste aanvraag via RevRace.';
            SchoolPartners::countLead($partner['id'], $p);
        } elseif ($n === 1) {
            $situation = 'eerste';
            $intro = 'Via RevRace heeft iemand een proefles bij jullie aangevraagd. RevRace ("' . config('revrace.brand.slogan') . '") helpt motorrijders van hun eerste les tot hun snelste ronde, en in onze rijschoolvinder staat ' . $school['name'] . ' met de eigen CBR-cijfers. De aanvrager koos zelf voor jullie.';
            $deal = implode("\n", [
                'Deze eerste aanvraag is gratis, zonder verplichtingen.',
                '',
                'Wil je vaker nieuwe motorleerlingen via RevRace? Meld je dan aan: je betaalt € ' . $price . ' per aanvraag (excl. btw), alleen als er een binnenkomt. Geen vaste kosten.',
                'Wil je daarnaast opvallen, dan kan dat met ' . $plan['name'] . ': ' . \App\Support\Plans::eur($planNow) . ' per maand voor de bovenste plek in jullie regio, met het label RevRace-partner. Dat is een plek op de site, geen garantie op aanvragen.',
                '',
                'Alles op een rij: ' . route('schools.join'),
            ]);
        } else {
            $situation = 'volgende';
            $intro = 'Er is opnieuw een aanvraag voor een proefles bij ' . $school['name'] . ' binnengekomen via RevRace (aanvraag ' . $n . '). We sturen hem door, want de aanvrager koos zelf voor jullie.';
            $deal = implode("\n", [
                'De eerste aanvraag was gratis. Vanaf nu kost een aanvraag € ' . $price . ' (excl. btw), alleen als er een binnenkomt. Aanmelden: ' . route('schools.join'),
                '',
                'Meld je je niet aan, dan blijft ' . $school['name'] . ' gewoon met de CBR-cijfers op RevRace staan, maar sturen we geen aanvragen meer door. Die gaan dan naar een andere school in de buurt.',
            ]);
        }

        $body = implode("\n", array_filter([
            $email ? null : '[LET OP: geen mailadres bekend. Bel ' . ($school['phone'] ?? 'de school') . ' of zoek het adres op ' . ($school['website'] ?: $school['cbr_url']) . ']' . "\n",
            'Hallo ' . ($partner['contact'] ?? $school['name']) . ',',
            '',
            $intro,
            '',
            'Naam: ' . $lead['name'],
            'E-mail: ' . $lead['email'],
            'Telefoon: ' . ($lead['phone'] ?: '-'),
            'Postcode: ' . $lead['postcode'] . (! empty($lead['city']) ? ' (' . $lead['city'] . ')' : ''),
            'Rijbewijs: ' . $licence,
            'Wil beginnen: ' . $start,
            '',
            $deal,
            '',
            'De aanvrager heeft toestemming gegeven om deze gegevens met jullie te delen. Gebruik ze alleen om contact op te nemen over lessen, en verwijder ze als het niets wordt.',
            '',
            'Liever geen aanvragen via RevRace? Laat het weten, dan sturen we er geen meer door.',
            '',
            'Groet,',
            'Jake van RevRace',
            'https://www.rev-race.nl',
        ], fn ($l) => $l !== null));

        $subject = ($situation === 'volgende' ? 'Weer een proefles-aanvraag' : 'Proefles-aanvraag') . ' via RevRace: ' . $lead['name'] . ' (' . $lead['postcode'] . ')';
        $ok = MailDrafts::put($email ?: config('revrace.inbox'), $subject, $body, config('revrace.inbox'));
        $leadPrice = $p ?? 0;
        LeadBook::update($lead['id'], function ($l) use ($ok, $situation, $email, $partner, $leadPrice) {
            $l['status'] = 'sent';
            $l['draft'] = ['ok' => $ok, 'situation' => $situation, 'to' => $email, 'at' => now()->toIso8601String()];
            if ($partner) {
                $l['assignments'][] = ['partner' => $partner['id'], 'name' => $partner['name'], 'price' => $leadPrice, 'at' => now()->toIso8601String()];
            }
            $l['log'][] = ['at' => now()->toIso8601String(), 'what' => ($ok ? 'Concept klaargezet' : 'Concept MISLUKT') . ' voor ' . $l['school_name'] . ' (' . $situation . ')'];

            return $l;
        });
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
