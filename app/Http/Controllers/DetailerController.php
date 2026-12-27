<?php

namespace App\Http\Controllers;

use App\Support\Detailers;
use App\Support\MailDrafts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Motordetailer vinden (27-12-2026, Jake): één vinderpagina met kaart, uitleg en een offerteaanvraag.
 * Zelfde patroon als de proefritaanvraag: opslaan, concept voor de detailer in hello@ (Jake verstuurt
 * zelf), bevestiging naar de aanvrager, eigen bedankpagina (niet gecachet) met de conversiemeting.
 */
class DetailerController extends Controller
{
    public function index(): View
    {
        $all = Detailers::all();
        abort_if($all->isEmpty(), 404);

        return view('platform.motordetailers', [
            'detailers' => $all,
            'items' => $all->map(fn ($d) => Detailers::mapItem($d)),
            'provinces' => $all->pluck('province')->filter()->unique()->count(),
            'mobile' => $all->filter(fn ($d) => ($d['kind'] ?? null) === 'mobiel' || ! empty($d['mobile']))->count(),
            'checked' => self::checked(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()\-]{8,30}$/'],
            'postcode' => ['required', 'string', 'regex:/^[1-9][0-9]{3}\s?([A-Za-z]{2})?$/'],
            'motor' => ['required', 'string', 'max:100'],
            'service' => ['required', 'in:' . implode(',', array_keys(config('leads.detailer.services')))],
            'when' => ['required', 'in:' . implode(',', array_keys(config('leads.detailer.when')))],
            'detailer' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:600'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ], [
            'postcode.regex' => 'Vul een Nederlandse postcode in, bijvoorbeeld 1234 AB.',
            'phone.regex' => 'Vul een geldig telefoonnummer in, dan kan de detailer je bellen.',
            'consent.accepted' => 'Zonder toestemming kunnen we je aanvraag niet doorgeven aan een detailer.',
        ]);

        $detailer = Detailers::find($data['detailer'] ?? null);
        $price = $detailer ? Detailers::nextPrice($detailer['slug']) : null;
        $lead = Detailers::create([
            'detailer' => $detailer['slug'] ?? null,
            'detailer_name' => $detailer['name'] ?? null,
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => $data['phone'],
            'postcode' => trim(preg_replace('/^(\d{4})\s*([A-Z]{2})?$/', '$1 $2', mb_strtoupper(trim($data['postcode'])))),
            'motor' => trim($data['motor']),
            'service' => $data['service'],
            'when' => $data['when'],
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
            'price' => $price,
            'consent' => $detailer ? 'Toestemming om de aanvraag door te sturen naar ' . $detailer['name'] : 'Toestemming om de aanvraag door te sturen naar één motordetailer in de buurt',
        ]);

        if ($detailer) {
            $this->draft($lead, $detailer, $price);
        }
        $this->confirm($lead);

        return redirect()->route('detailers.thanks')
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'detailer'])
            ->with('detailer_lead_name', $lead['name'])
            ->with('detailer_lead_to', $lead['detailer_name']);
    }

    public function thanks(): View
    {
        return view('platform.detailer-bedankt', ['name' => session('detailer_lead_name'), 'detailer' => session('detailer_lead_to')]);
    }

    public static function checked(): string
    {
        return \Illuminate\Support\Carbon::parse(Detailers::data()['generated'] ?? now())->locale('nl')->translatedFormat('j F Y');
    }

    private function draft(array $lead, array $d, float $price): void
    {
        $first = $price == 0;
        $service = config('leads.detailer.services')[$lead['service']] ?? $lead['service'];
        $when = config('leads.detailer.when')[$lead['when']] ?? $lead['when'];
        $email = $d['email'] ?? null;
        $deal = $first
            ? implode("\n", [
                'Deze eerste aanvraag is gratis, zonder verplichtingen.',
                '',
                'Wil je vaker aanvragen via RevRace? Dan kost een aanvraag ' . Detailers::eur((float) config('leads.detailer.lead_price')) . ' (excl. btw), alleen als er een binnenkomt. Geen abonnement, geen vaste kosten. Laat het weten als je liever geen aanvragen meer krijgt.',
            ])
            : 'Kosten: ' . Detailers::eur($price) . ' (excl. btw), op de maandfactuur.';

        $body = implode("\n", array_filter([
            $email ? null : '[LET OP: geen mailadres bekend. Zoek contact via ' . ($d['website'] ?? 'de site van de detailer') . ']' . "\n",
            'Hallo ' . $d['name'] . ',',
            '',
            'Via RevRace wil iemand een offerte voor zijn motor. RevRace ("' . config('revrace.brand.slogan') . '") helpt motorrijders van hun eerste les tot hun snelste ronde. In onze vinder voor motordetailers staan alleen bedrijven die echt motoren doen, waaronder ' . $d['name'] . '. De aanvrager koos zelf voor jullie.',
            '',
            'Naam: ' . $lead['name'],
            'E-mail: ' . $lead['email'],
            'Telefoon: ' . $lead['phone'],
            'Postcode: ' . $lead['postcode'],
            'Motor: ' . $lead['motor'],
            'Wil: ' . $service,
            'Wanneer: ' . $when,
            $lead['note'] ? 'Toelichting: ' . $lead['note'] : null,
            '',
            $deal,
            '',
            'De aanvrager heeft toestemming gegeven om deze gegevens met jullie te delen. Gebruik ze alleen voor deze offerte, en verwijder ze als het niets wordt.',
            '',
            'Groet,',
            'Jake van RevRace',
            config('revrace.brand.slogan'),
            'https://www.rev-race.nl',
        ], fn ($l) => $l !== null));

        $ok = MailDrafts::put($email ?: config('revrace.inbox'), 'Offerteaanvraag via RevRace: ' . $lead['name'] . ' (' . $lead['motor'] . ')', $body, config('revrace.inbox'));
        Detailers::update($lead['id'], function ($l) use ($ok, $email) {
            $l['status'] = 'sent';
            $l['draft'] = ['ok' => $ok, 'to' => $email, 'at' => now()->toIso8601String()];
            $l['log'][] = ['at' => now()->toIso8601String(), 'what' => $ok ? 'Concept klaargezet' : 'Concept MISLUKT'];

            return $l;
        });
    }

    private function confirm(array $lead): void
    {
        $to = $lead['detailer_name'];
        $lines = [
            'Hoi ' . $lead['name'] . ',',
            '',
            $to
                ? 'Bedankt voor je aanvraag op RevRace. We geven hem door aan ' . $to . ', die daarna zelf contact met je opneemt over een offerte.'
                : 'Bedankt voor je aanvraag op RevRace. We zoeken een motordetailer bij jou in de buurt (' . $lead['postcode'] . ') en geven je aanvraag door aan één detailer, die daarna zelf contact met je opneemt.',
            '',
            'Een tip: vraag wat er precies in de prijs zit (hoeveel polijststappen, welke coating en hoe lang die meegaat) en of ze foto\'s van eerder motorwerk hebben. Dan kun je eerlijk vergelijken.',
            '',
            'Hoor je binnen een paar werkdagen niets? Antwoord dan op deze mail, dan helpen we je verder. Intrekken kan ook: antwoord op deze mail, dan verwijderen we je gegevens.',
            '',
            'Groet,',
            'Jake en Rory van RevRace',
            config('revrace.brand.slogan'),
            'https://www.rev-race.nl',
        ];
        try {
            Mail::raw(implode("\n", $lines), fn ($m) => $m->to($lead['email'])->subject($to ? 'Je offerteaanvraag bij ' . $to : 'We zoeken een motordetailer voor je')->replyTo(config('revrace.inbox')));
            if ($n = config('leads.notify_email')) {
                Mail::raw('Nieuwe offerteaanvraag motordetailer' . ($to ? ' voor ' . $to . ' (concept staat klaar)' : ', zonder voorkeur: zoek een detailer bij ' . $lead['postcode']) . "\n\nMotor: " . $lead['motor'] . "\nBeheer: " . route('beheer.index', ['tab' => 'zaken']), fn ($m) => $m->to($n)->subject('Detaileraanvraag: ' . ($to ?: $lead['postcode'])));
            }
        } catch (Throwable $e) {
            Log::error('Detailermail mislukt', ['id' => $lead['id'], 'error' => $e->getMessage()]);
        }
    }
}
