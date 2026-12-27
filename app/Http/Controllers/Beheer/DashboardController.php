<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ShopClaimController;
use App\Mail\ClaimAlmostDone;
use App\Mail\ClaimApproved;
use App\Mail\ShopMonthlyReport;
use App\Mail\LeadToSchool;
use App\Support\LeadBook;
use App\Support\TikTokQueue;
use App\Support\SchoolPartners;
use App\Support\JsonFile;
use App\Services\AiSpendGuard;
use App\Support\Badge;
use App\Support\Beheer;
use App\Support\ClaimChecks;
use App\Support\ClaimStore;
use App\Support\ClickReport;
use App\Support\LeadStore;
use App\Support\Messages;
use App\Support\PlatformData;
use App\Support\ShopStats;
use App\Support\SocialRounds;
use App\Support\UsageReport;
use App\Support\WebStats;
use App\Support\VerifiedShops;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * /beheer (8-12-2026): één plek voor alles wat binnenkomt. Claims beoordelen met één klik,
 * cijfers per zaak, berichten, leads en het AI-verbruik.
 */
class DashboardController extends Controller
{
    public const TABS = ['overzicht' => 'Home', 'doorkliks' => 'Doorkliks', 'bezoekers' => 'Bezoekers', 'zoekverkeer' => 'Google', 'reacties' => 'Socials', 'leads' => 'Leads', 'rijscholen' => 'Rijscholen', 'claims' => 'Claims', 'zaken' => 'Motorzaken', 'facturen' => 'Facturen', 'berichten' => 'Berichten', 'cijfers' => 'AI-kosten'];

    /** Onderdelen binnen een tab: zelfde indeling in het menu en bovenaan het scherm (17-12-2026). */
    public const PARTS = [
        'doorkliks' => ['overzicht' => 'Overzicht', 'motoren' => 'Per motor', 'partners' => 'Partners'],
        'bezoekers' => ['overzicht' => 'Overzicht', 'paginas' => "Pagina's", 'herkomst' => 'Herkomst', 'acties' => 'Acties', 'races' => 'Races'],
        'zoekverkeer' => ['overzicht' => 'Overzicht', 'zoekwoorden' => 'Zoekwoorden', 'paginas' => "Pagina's", 'kansen' => 'Kansen'],
        'reacties' => ['voorstellen' => 'Voorstellen', 'resultaten' => 'Resultaten', 'afgekeurd' => 'Afgekeurd', 'status' => 'Status'],
    ];

    public function index(Request $request, AiSpendGuard $guard): View
    {
        $q = $request->query('tab') === 'tiktok' ? 'reacties' : $request->query('tab');
        $tab = array_key_exists($q, self::TABS) || $q === 'meer' ? $q : 'overzicht';
        $claims = ClaimStore::all();
        $shopStats = ShopStats::summary(30);

        $data = [
            'tab' => $tab,
            'tabs' => self::TABS,
            'claims' => $claims,
            'waiting' => $claims->where('status', 'review')->count(),
            'verified' => VerifiedShops::all(),
            'shopStats' => $shopStats,
            'shopNames' => PlatformData::allShops()->keyBy(fn ($d) => ShopStats::key($d)),
            'messages' => $messages = Messages::all(),
            'messagesOpen' => $messages->where('done', false)->count(),
            'leadCount' => LeadStore::count(),
        ];
        $data['leadsNew'] = LeadBook::all()->where('status', 'new')->count();
        $data['partnersPending'] = SchoolPartners::all()->where('status', 'pending')->count();
        if ($tab === 'leads') {
            $data['leads'] = LeadBook::all()->map(fn ($l) => $l + [
                'partners' => SchoolPartners::forPoint(isset($l['lat']) ? $l : null),
                'nearby' => self::nearbySchools($l),
            ]);
            // Aanvragen van voor de leadmachine (9-12-2026) staan alleen in het oude logboek.
            $known = $data['leads']->pluck('email')->all();
            $data['oldLeads'] = LeadStore::recent(50)->reject(fn ($l) => in_array($l['email'] ?? '', $known, true))->values();
            $data['revenue'] = LeadBook::all()->flatMap(fn ($l) => $l['assignments'] ?? [])
                ->groupBy(fn ($a) => substr($a['at'], 0, 7))->map(fn ($g) => ['count' => $g->count(), 'paid' => $g->where('price', '>', 0)->count(), 'sum' => $g->sum('price')])->sortKeysDesc();
        }
        $parts = self::PARTS[$tab] ?? [];
        // De gekozen periode geldt voor alle cijferschermen, tot je een andere kiest.
        $days = (int) $request->query('periode', $request->session()->get('beheer_periode', 28));
        if (isset(WebStats::PERIODS[$days])) {
            $request->session()->put('beheer_periode', $days);
        }
        $data += [
            'parts' => $parts,
            'part' => isset($parts[(string) $request->query('deel')]) ? (string) $request->query('deel') : array_key_first($parts),
            'days' => isset(WebStats::PERIODS[$days]) ? $days : 28,
        ];
        if ($tab === 'doorkliks') {
            $data['doorkliks'] = ClickReport::make($data['days']);
            // Ter vergelijking (20-12-2026): wat Google Analytics telt als klik op aanbod (alleen echte browsers).
            $ga = WebStats::period('ga', $data['days']);
            $data['gaOffers'] = $ga ? collect($ga['events'] ?? [])->firstWhere(0, 'offer_click') ?? ['offer_click', 0, 0] : null;
            $data['shopClicks'] = ShopStats::summary($data['days'])->filter(fn ($r) => $r['clicks'] > 0)->sortByDesc('clicks');
        }
        if ($tab === 'bezoekers' && $data['part'] === 'races') {
            $data['usage'] = UsageReport::make($data['days']);
        }
        if ($tab === 'bezoekers' || $tab === 'zoekverkeer') {
            $data['stats'] = WebStats::period($tab === 'bezoekers' ? 'ga' : 'gsc', $data['days']);
            if ($data['part'] === 'kansen' && $data['stats']) {
                $data['stats']['chances'] = array_slice(WebStats::withoutShopNames($data['stats']['chances'] ?? [], $data['shopNames']), 0, 50);
            }
        }
        $data['tiktokDrafts'] = TikTokQueue::all()->where('status', 'draft')->count();
        $data['agent'] = TikTokQueue::agentStatus();
        if ($tab === 'reacties') {
            $all = TikTokQueue::all();
            $data += [
                'drafts' => $all->where('status', 'draft')->sortBy('created_at')->values(),
                'tkQueue' => $all->where('status', 'approved'),
                'tkFailed' => $all->where('status', 'failed'),
                'tkPosted' => $all->where('status', 'posted'),
                'postedToday' => TikTokQueue::today('posted_at'),
                'paused' => TikTokQueue::pausedUntil(),
                'tiktokMeta' => TikTokQueue::meta(),
                'autopost' => (bool) config('revrace.tiktok_autopost'),
                'rounds' => SocialRounds::rounds($data['days']),
                'rejected' => SocialRounds::rejected(),
                'socialError' => SocialRounds::currentError(),
                'apify' => WebStats::all()['apify'] ?? null,
                'socialVisits' => collect(WebStats::period('ga', $data['days'])['sources'] ?? [])->filter(fn ($r) => preg_match('/tiktok|youtube|instagram/i', $r[0])),
            ];
        }
        if ($tab === 'rijscholen') {
            $data['schoolPartners'] = SchoolPartners::all()->values();
            $data['removedSchools'] = collect(\App\Support\DrivingSchools::noLeadNumbers())->map(fn ($nr) => \App\Support\DrivingSchools::find($nr))->filter()->values();
        }
        if ($tab === 'zaken') {
            $data['report'] = self::reportStatus();
            $data['testRides'] = \App\Support\TestRides::all()->take(30);
            $data['detailerLeads'] = \App\Support\Detailers::leads()->take(30);
        }
        if ($tab === 'facturen') {
            // Deze en vorige maand: vorige maand is wat je nu factureert.
            $data['billing'] = collect([now()->subMonthNoOverflow()->format('Y-m'), now()->format('Y-m')])
                ->mapWithKeys(fn ($m) => [$m => \App\Support\Billing::month($m)]);
        }
        if ($tab === 'cijfers') {
            $data['ai'] = app(AiUsageController::class)->payload($guard);
        }
        if ($tab === 'overzicht') {
            $data['report'] = self::reportStatus();
            $data['spentToday'] = $guard->spentToday();
            $data['budget'] = $guard->dailyBudget();
            $data['doorkliks'] = ClickReport::make(28);
            $data['ga'] = WebStats::period('ga', 28);
            $data['gsc'] = WebStats::period('gsc', 28);
            $data['socialError'] = SocialRounds::currentError();
        }

        return view('beheer.dashboard', $data);
    }

    public function approve(string $id): RedirectResponse
    {
        $claim = ClaimStore::find($id);
        abort_unless($claim && in_array($claim['status'], ['review', 'rejected'], true), 404);
        $shop = PlatformData::findShop(...explode('/', $claim['shop']));
        abort_unless($shop, 404);

        $claim = ClaimStore::update($id, fn ($c) => array_merge($c, ['status' => 'approved', 'approved_at' => now()->toIso8601String()]));
        VerifiedShops::add($claim['shop'], $claim);
        try {
            Mail::to($claim['email'])->send(new ClaimApproved($claim, route('badge', ['zaak' => $claim['shop']]), Badge::snippet($shop)));
            ClaimStore::log($id, 'Goedgekeurd, welkomstmail met badge verstuurd');
            $msg = $claim['shop_name'] . ' is geverifieerd. De welkomstmail met badge is verstuurd naar ' . $claim['email'] . '.';
        } catch (Throwable $e) {
            Log::error('Welkomstmail claim mislukt', ['id' => $id, 'error' => $e->getMessage()]);
            ClaimStore::log($id, 'Goedgekeurd, welkomstmail MISLUKT');
            $msg = $claim['shop_name'] . ' is geverifieerd, maar de welkomstmail kon niet verstuurd worden. Probeer het later opnieuw of mail zelf.';
        }

        // Dealer Pro-aanbod (plan 2027) als concept in hello@, Jake verstuurt zelf.
        $plan = \App\Support\Plans::get('dealer');
        $now = \App\Support\Plans::currentPrice('dealer');
        $ok = \App\Support\MailDrafts::put($claim['email'], 'Dealer Pro op RevRace: ' . $claim['shop_name'], implode("\n", [
            'Hallo ' . ($claim['first_name'] ?? '') . ',',
            '',
            'Welkom als geverifieerde locatie op RevRace. We helpen motorrijders van hun eerste les tot hun snelste ronde, en dus ook bij het kiezen en kopen van hun motor. ' . $claim['shop_name'] . ' staat nu met een vinkje op de Motorkaart en bij de motorzaken en dealers op RevRace, en je ontvangt elke maand een rapport met hoe vaak bezoekers je zaak bekeken.',
            '',
            'Op je pagina kunnen bezoekers nu ook een proefrit aanvragen. De eerste aanvraag is gratis, daarna € ' . $plan['lead_price'] . ' per aanvraag (excl. btw).',
            'Wil je meer opvallen? Met ' . $plan['name'] . ' sta je bovenaan in jouw regio en op de merkpagina\'s, met het label RevRace-partner en een eigen overzicht met je bezoek en kliks. Prijs: ' . \App\Support\Plans::eur($now) . ' per maand (excl. btw), maandelijks opzegbaar. Dat is een plek op de site, geen garantie op aanvragen.',
            '',
            'Alles op een rij: ' . route('shops.join'),
            '',
            'Interesse? Antwoord gewoon op deze mail, dan zetten we het voor je aan.',
            '',
            'Groet,',
            'Jake van RevRace',
            config('revrace.brand.slogan'),
            'https://www.rev-race.nl',
        ]), config('revrace.inbox'));
        ClaimStore::log($id, $ok ? 'Concept Dealer Pro-aanbod klaargezet' : 'Concept Dealer Pro-aanbod MISLUKT');
        $msg .= $ok ? ' Het Dealer Pro-aanbod staat als concept in je mailbox.' : ' Het concept met het Dealer Pro-aanbod kon niet klaargezet worden.';

        return redirect()->route('beheer.index', ['tab' => 'claims'])->with('status', $msg);
    }

    public function shopPremium(string $id): RedirectResponse
    {
        $claim = ClaimStore::find($id);
        abort_unless($claim && $claim['status'] === 'approved', 404);
        VerifiedShops::togglePremium($claim['shop']);
        $on = VerifiedShops::isPremium($claim['shop']);
        ClaimStore::log($id, $on ? 'Dealer Pro aan' : 'Dealer Pro uit');
        $price = VerifiedShops::all()[$claim['shop']]['plan_price'] ?? null;

        return back()->with('status', $claim['shop_name'] . ($on ? ' heeft nu Dealer Pro (' . \App\Support\Plans::eur((int) $price) . ' per maand, zelf factureren).' : ' heeft geen Dealer Pro meer.'));
    }

    /**
     * Rijschool wel of geen aanvragen meer sturen (26-12-2026, gratis vermelding: de school blijft op de
     * site; vervangt "niet betalen = van de site" van 9-12-2026).
     */
    public function schoolListing(Request $request, string $nr): RedirectResponse
    {
        abort_unless(\App\Support\DrivingSchools::find($nr), 404);
        $off = $request->input('action') === 'remove';
        \App\Support\DrivingSchools::setNoLeads($nr, $off);

        return back()->with('status', \App\Support\DrivingSchools::find($nr)['name'] . ($off ? ' krijgt geen aanvragen meer; de pagina blijft staan (formulier gaat binnen 24 uur naar RevRace, door de cache).' : ' krijgt weer aanvragen.'));
    }

    public function nudge(string $id): RedirectResponse
    {
        $claim = ClaimStore::find($id);
        abort_unless($claim && in_array($claim['status'], ['email', 'review'], true), 404);
        $missing = ClaimChecks::missing($claim);
        if ($missing === []) {
            return back()->with('status', 'Er ontbreekt niets meer, je kunt goedkeuren.');
        }
        $link = in_array('email', $missing, true) ? ShopClaimController::verifyLink($claim) : null;
        try {
            Mail::to($claim['email'])->send(new ClaimAlmostDone($claim, $missing, $link));
            ClaimStore::log($id, '"Bijna klaar"-mail verstuurd (' . implode(', ', $missing) . ')');
            $msg = 'De "bijna klaar"-mail is verstuurd naar ' . $claim['email'] . '.';
        } catch (Throwable $e) {
            Log::error('Bijna-klaar-mail mislukt', ['id' => $id, 'error' => $e->getMessage()]);
            $msg = 'De mail kon niet verstuurd worden. Probeer het later opnieuw.';
        }

        return redirect()->route('beheer.index', ['tab' => 'claims'])->with('status', $msg);
    }

    public function recheck(string $id): RedirectResponse
    {
        $claim = ClaimStore::find($id);
        abort_unless($claim, 404);
        $shop = PlatformData::findShop(...explode('/', $claim['shop']));
        abort_unless($shop, 404);
        $checks = ClaimChecks::run($claim, $shop);
        ClaimStore::update($id, fn ($c) => array_merge($c, ['checks' => $checks, 'verdict' => ClaimChecks::verdict($checks)]));
        ClaimStore::log($id, 'Checks opnieuw gedraaid: ' . ClaimChecks::verdict($checks));

        return redirect()->route('beheer.index', ['tab' => 'claims'])->with('status', 'Checks opnieuw gedraaid voor ' . $claim['shop_name'] . '.');
    }

    public function reject(string $id): RedirectResponse
    {
        $claim = ClaimStore::find($id);
        abort_unless($claim, 404);
        if ($claim['status'] === 'approved') {
            VerifiedShops::remove($claim['shop']);
        }
        ClaimStore::update($id, fn ($c) => array_merge($c, ['status' => 'rejected']));
        ClaimStore::log($id, $claim['status'] === 'approved' ? 'Vinkje ingetrokken' : 'Afgewezen');

        return redirect()->route('beheer.index', ['tab' => 'claims'])->with('status', $claim['status'] === 'approved'
            ? 'Het vinkje van ' . $claim['shop_name'] . ' is ingetrokken.'
            : 'De claim van ' . $claim['shop_name'] . ' is afgewezen. Er is geen mail verstuurd.');
    }

    /** Welke maand is aan de beurt, wie krijgt een rapport en wie heeft hem al (9-12-2026). */
    public static function reportStatus(): array
    {
        $month = now()->subMonthNoOverflow()->format('Y-m');
        $sent = JsonFile::read(storage_path('app/beheer/rapporten.json'))[$month] ?? [];
        $targets = ClaimStore::all()->where('status', 'approved')->where('stats', true)->unique('shop')->values();

        return [
            'month' => $month,
            'label' => \Illuminate\Support\Carbon::parse($month . '-01')->locale('nl')->translatedFormat('F Y'),
            'targets' => $targets,
            'sent' => $sent,
            'todo' => $targets->reject(fn ($c) => isset($sent[$c['shop']]))->values(),
        ];
    }

    /** Maandrapport versturen naar alle geverifieerde zaken die erom vroegen, één keer per maand per zaak. */
    public function reports(): RedirectResponse
    {
        $r = self::reportStatus();
        $prevMonth = \Illuminate\Support\Carbon::parse($r['month'] . '-01')->subMonth()->format('Y-m');
        $ok = 0;
        $fail = 0;
        foreach ($r['todo'] as $claim) {
            $stats = ShopStats::month($r['month'], $claim['shop']);
            $prev = ShopStats::month($prevMonth, $claim['shop']);
            try {
                Mail::to($claim['email'])->send(new ShopMonthlyReport($claim, $r['label'], $stats, ['view' => $prev['view'] ?: null]));
                JsonFile::update(storage_path('app/beheer/rapporten.json'), function (array $all) use ($r, $claim) {
                    $all[$r['month']][$claim['shop']] = now()->toIso8601String();

                    return $all;
                });
                ClaimStore::log($claim['id'], 'Maandrapport ' . $r['label'] . ' verstuurd');
                $ok++;
            } catch (Throwable $e) {
                Log::error('Maandrapport mislukt', ['shop' => $claim['shop'], 'error' => $e->getMessage()]);
                $fail++;
            }
        }

        return redirect()->route('beheer.index', ['tab' => 'zaken'])->with('status', $ok . ' maandrapport' . ($ok === 1 ? '' : 'en') . ' over ' . $r['label'] . ' verstuurd' . ($fail ? ', ' . $fail . ' mislukt (zie log)' : '') . '.');
    }

    /** De 3 dichtstbijzijnde motorrijscholen uit de vinder (geen partner nodig), om te benaderen. */
    public static function nearbySchools(array $lead): \Illuminate\Support\Collection
    {
        if (! isset($lead['lat'])) {
            return collect();
        }
        $file = resource_path('data/rijscholen.json');
        $schools = is_file($file) ? (json_decode(file_get_contents($file), true)['schools'] ?? []) : [];

        return collect($schools)->map(fn ($s) => $s + ['km' => PlatformData::km($lead, $s)])->sortBy('km')->take(3)->values();
    }

    /** Lead exclusief naar een rijschoolpartner sturen (9-12-2026). */
    public function sendLead(string $id, string $partner): RedirectResponse
    {
        $lead = LeadBook::find($id);
        $p = SchoolPartners::find($partner);
        abort_unless($lead && $p && $p['status'] === 'active', 404);
        $last = collect($lead['assignments'] ?? [])->last();
        if ($last && now()->diffInHours(\Illuminate\Support\Carbon::parse($last['at'])) < config('leads.reassign_hours') && $lead['status'] === 'sent') {
            return back()->with('status', 'Deze lead is minder dan ' . config('leads.reassign_hours') . ' uur geleden naar ' . $last['name'] . ' gegaan. Exclusief betekent: eerst wachten.');
        }
        $price = SchoolPartners::nextPrice($p);
        try {
            Mail::to($p['email'])->send(new LeadToSchool($lead, $p, $price));
        } catch (Throwable $e) {
            Log::error('Lead doorsturen mislukt', ['lead' => $id, 'error' => $e->getMessage()]);

            return back()->with('status', 'De mail naar ' . $p['name'] . ' kon niet verstuurd worden. Probeer het opnieuw.');
        }
        LeadBook::update($id, function ($l) use ($p, $price) {
            $l['status'] = 'sent';
            $l['assignments'][] = ['partner' => $p['id'], 'name' => $p['name'], 'price' => $price, 'at' => now()->toIso8601String()];
            $l['log'][] = ['at' => now()->toIso8601String(), 'what' => 'Doorgestuurd naar ' . $p['name'] . ($price ? ' (€ ' . $price . ')' : ' (gratis eerste lead)')];

            return $l;
        });
        SchoolPartners::countLead($p['id'], $price);

        return redirect()->route('beheer.index', ['tab' => 'leads'])->with('status', 'Lead doorgestuurd naar ' . $p['name'] . ($price ? ' voor € ' . $price . '.' : ', gratis als eerste lead.'));
    }

    /**
     * TikTok-voorstel afhandelen. approve: in de wachtrij voor de agent. manual: Jake plaatste hem zelf
     * via "Kopieer en open". skip: afgekeurd. draft: terug naar voorstel (ongedaan maken).
     */
    public function tiktokDecide(Request $request, string $id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $action = (string) $request->input('action');
        abort_unless(TikTokQueue::find($id) && in_array($action, ['approve', 'manual', 'skip', 'draft'], true), 404);
        $comment = trim((string) $request->input('comment'));
        $item = TikTokQueue::update($id, function ($i) use ($action, $comment) {
            if (in_array($action, ['approve', 'manual'], true) && $comment !== '') {
                $i['comment'] = mb_substr($comment, 0, 300);
            }
            $i['status'] = ['approve' => 'approved', 'manual' => 'posted', 'skip' => 'skipped', 'draft' => 'draft'][$action];
            $i['decided_at'] = now()->toIso8601String();
            if ($action === 'manual') {
                $i['posted_at'] = now()->toIso8601String();
                $i['posted_by'] = 'jake';
            } elseif ($action === 'draft') {
                unset($i['posted_at'], $i['posted_by']);
            }

            return $i;
        });
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'status' => $item['status'], 'left' => TikTokQueue::all()->where('status', 'draft')->count()]);
        }

        return redirect()->to(route('beheer.index', ['tab' => 'reacties']))->with('status', $action === 'approve' ? 'Goedgekeurd, de agent plaatst hem.' : 'Bijgewerkt.');
    }

    public function tiktokResume(): RedirectResponse
    {
        TikTokQueue::resume();

        return redirect()->route('beheer.index', ['tab' => 'reacties'])->with('status', 'Agent hervat.');
    }

    /** Bericht afvinken of heropenen; verdwijnt dan uit Te doen. */
    public function messageDone(Request $request, string $key): RedirectResponse
    {
        abort_unless(Messages::all()->contains('key', $key), 404);
        $done = $request->boolean('done');
        Messages::setDone($key, $done, (string) Beheer::check($request->cookie(Beheer::COOKIE)));

        return redirect()->route('beheer.index', ['tab' => 'berichten'])->with('status', $done ? 'Bericht afgehandeld.' : 'Bericht staat weer open.');
    }

    public function leadStatus(Request $request, string $id): RedirectResponse
    {
        $status = (string) $request->input('status');
        abort_unless(LeadBook::find($id) && array_key_exists($status, LeadBook::STATUSES), 404);
        LeadBook::update($id, function ($l) use ($status) {
            $l['status'] = $status;
            $l['log'][] = ['at' => now()->toIso8601String(), 'what' => 'Status: ' . LeadBook::STATUSES[$status]];

            return $l;
        });

        return redirect()->route('beheer.index', ['tab' => 'leads'])->with('status', 'Status bijgewerkt.');
    }

    /** Rijschoolpartner: activeren, pauzeren, Topper in je regio (abonnement) aan of uit. */
    public function partnerUpdate(Request $request, string $id): RedirectResponse
    {
        $current = SchoolPartners::find($id);
        abort_unless($current, 404);
        $action = (string) $request->input('action');
        // Buiten het schrijfslot berekenen: Plans leest hetzelfde bestand (flock wacht anders op zichzelf).
        $change = match ($action) {
            'activate' => ['status' => 'active'],
            'pause' => ['status' => 'paused'],
            'premium' => empty($current['premium']) ? \App\Support\Plans::start('school') : \App\Support\Plans::stop(),
            default => [],
        };
        SchoolPartners::update($id, fn ($p) => array_merge($p, $change));

        return redirect()->route('beheer.index', ['tab' => 'rijscholen'])->with('status', 'Rijschool bijgewerkt.');
    }
}
