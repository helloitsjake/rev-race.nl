<?php

namespace App\Http\Controllers;

use App\Support\MailDrafts;
use App\Support\PlatformData;
use App\Support\Plans;
use App\Support\ShopStats;
use App\Support\TestRides;
use App\Support\VerifiedShops;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Proefritaanvraag op de pagina van een motorzaak (plan 2027, 26-12-2026). Zelfde patroon als de
 * rijschoolaanvraag: opslaan, concept voor de zaak in hello@ (Jake verstuurt zelf), bevestiging
 * naar de aanvrager, en een eigen bedankpagina (niet gecachet) met de conversiemeting.
 */
class TestRideController extends Controller
{
    public function store(Request $request, string $provincie, string $plaats, string $zaak): RedirectResponse
    {
        $shop = PlatformData::findShop($provincie, $plaats, $zaak);
        abort_unless($shop && self::offers($shop), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()\-]{8,30}$/'],
            'model' => ['nullable', 'string', 'max:100'],
            'licence' => ['required', 'in:' . implode(',', array_keys(config('leads.testride.licence')))],
            'when' => ['required', 'in:' . implode(',', array_keys(config('leads.testride.when')))],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ], [
            'phone.regex' => 'Vul een geldig telefoonnummer in, dan kan de zaak je bellen voor een afspraak.',
            'consent.accepted' => 'Zonder toestemming kunnen we je aanvraag niet doorgeven aan de zaak.',
        ]);

        $key = ShopStats::key($shop);
        $price = TestRides::nextPrice($key);
        $ride = TestRides::create([
            'shop' => $key,
            'shop_name' => $shop['name'],
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => $data['phone'],
            'model' => trim((string) ($data['model'] ?? '')) ?: null,
            'licence' => $data['licence'],
            'when' => $data['when'],
            'price' => $price,
            'plan' => VerifiedShops::isPremium($key) ? 'pro' : 'los',
            'consent' => 'Toestemming om de aanvraag door te sturen naar ' . $shop['name'],
        ]);

        $this->draft($ride, $shop, $price);
        $this->confirm($ride);

        return redirect()->route('testride.thanks')
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'proefrit'])
            ->with('ride_name', $ride['name'])
            ->with('ride_shop', $shop['name']);
    }

    public function thanks(): View
    {
        return view('platform.proefrit-bedankt', ['name' => session('ride_name'), 'shop' => session('ride_shop')]);
    }

    /** Proefrit alleen bij zaken die motoren verkopen: dealers en motorzaken, geen werkplaats of servicepunt. */
    public static function offers(array $shop): bool
    {
        return ! in_array($shop['type'] ?? null, ['werkplaats', 'service'], true);
    }

    private function draft(array $ride, array $shop, int $price): void
    {
        $key = $ride['shop'];
        $email = TestRides::emailFor($key);
        $plan = Plans::get('dealer');
        $pro = $ride['plan'] === 'pro';
        $first = ! $pro && $price === 0;
        $licence = config('leads.testride.licence')[$ride['licence']] ?? $ride['licence'];
        $when = config('leads.testride.when')[$ride['when']] ?? $ride['when'];

        $deal = $pro
            ? ($price ? 'Kosten: € ' . $price . ' (excl. btw), op de maandfactuur.' : 'Kosten: gratis, dit is jullie eerste proefritaanvraag via RevRace.')
            : ($first
                ? implode("\n", [
                    'Deze eerste aanvraag is gratis, zonder verplichtingen.',
                    '',
                    'Wil je vaker proefritaanvragen via RevRace? Dan kost een aanvraag € ' . $plan['lead_price'] . ' (excl. btw), alleen als er een binnenkomt.',
                    'Wil je daarnaast opvallen, dan kan dat met Dealer Pro (' . Plans::eur(Plans::currentPrice('dealer')) . ' per maand): bovenaan in jouw regio en op de merkpagina\'s, met een eigen overzicht van je bezoek en kliks. Dat is een plek op de site, geen garantie op aanvragen.',
                    'Alles op een rij: ' . route('shops.join'),
                ])
                : 'Kosten: € ' . $price . ' (excl. btw), op de maandfactuur. Meer over aanvragen en Dealer Pro: ' . route('shops.join'));

        $body = implode("\n", array_filter([
            $email ? null : '[LET OP: geen mailadres bekend (zaak niet geclaimd). Bel ' . ($shop['phone'] ?? 'de zaak') . ($shop['website'] ?? null ? ' of zoek het adres op ' . $shop['website'] : '') . ']' . "\n",
            'Hallo ' . $shop['name'] . ',',
            '',
            'Via RevRace wil iemand een proefrit bij jullie maken. RevRace helpt motorrijders van hun eerste les tot hun snelste ronde, ook bij het kiezen en kopen van hun motor. ' . $shop['name'] . ' heeft er een eigen pagina, en de aanvrager koos zelf voor jullie.',
            '',
            'Naam: ' . $ride['name'],
            'E-mail: ' . $ride['email'],
            'Telefoon: ' . $ride['phone'],
            'Motor: ' . ($ride['model'] ?: 'nog niet gekozen'),
            'Rijbewijs: ' . $licence,
            'Wanneer: ' . $when,
            '',
            $deal,
            '',
            'De aanvrager heeft toestemming gegeven om deze gegevens met jullie te delen. Gebruik ze alleen om een proefrit af te spreken, en verwijder ze als het niets wordt.',
            '',
            'Liever geen aanvragen via RevRace? Laat het weten, dan sturen we er geen meer door.',
            '',
            'Groet,',
            'Jake van RevRace',
            config('revrace.brand.slogan'),
            'https://www.rev-race.nl',
        ], fn ($l) => $l !== null));

        $ok = MailDrafts::put($email ?: config('revrace.inbox'), 'Proefrit-aanvraag via RevRace: ' . $ride['name'] . ($ride['model'] ? ' (' . $ride['model'] . ')' : ''), $body, config('revrace.inbox'));
        TestRides::update($ride['id'], function ($r) use ($ok, $email) {
            $r['status'] = 'sent';
            $r['draft'] = ['ok' => $ok, 'to' => $email, 'at' => now()->toIso8601String()];
            $r['log'][] = ['at' => now()->toIso8601String(), 'what' => $ok ? 'Concept klaargezet' : 'Concept MISLUKT'];

            return $r;
        });
    }

    private function confirm(array $ride): void
    {
        $lines = [
            'Hoi ' . $ride['name'] . ',',
            '',
            'Bedankt voor je aanvraag op RevRace. We geven hem door aan ' . $ride['shop_name'] . ', die daarna zelf contact met je opneemt om een proefrit af te spreken.',
            '',
            'Hoor je binnen een paar werkdagen niets? Antwoord dan op deze mail, dan helpen we je verder.',
            '',
            'Groet,',
            'Jake en Rory van RevRace',
            config('revrace.brand.slogan'),
            'https://www.rev-race.nl',
        ];
        try {
            Mail::raw(implode("\n", $lines), fn ($m) => $m->to($ride['email'])->subject('Je proefrit-aanvraag bij ' . $ride['shop_name'])->replyTo(config('revrace.inbox')));
            if ($to = config('leads.notify_email')) {
                Mail::raw('Nieuwe proefritaanvraag voor ' . $ride['shop_name'] . ' (concept staat klaar). Beheer: ' . route('beheer.index', ['tab' => 'zaken']), fn ($m) => $m->to($to)->subject('Proefritaanvraag: ' . $ride['shop_name']));
            }
        } catch (Throwable $e) {
            Log::error('Proefritmail mislukt', ['id' => $ride['id'], 'error' => $e->getMessage()]);
        }
    }
}
