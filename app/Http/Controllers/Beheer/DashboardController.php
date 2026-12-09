<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ShopClaimController;
use App\Mail\ClaimAlmostDone;
use App\Mail\ClaimApproved;
use App\Mail\ShopMonthlyReport;
use App\Support\JsonFile;
use App\Models\MotorReport;
use App\Models\PartnerApplication;
use App\Services\AiSpendGuard;
use App\Support\Badge;
use App\Support\ClaimChecks;
use App\Support\ClaimStore;
use App\Support\ClickStore;
use App\Support\Inbox;
use App\Support\LeadStore;
use App\Support\PlatformData;
use App\Support\ShopStats;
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
    public const TABS = ['overzicht' => 'Overzicht', 'claims' => 'Claims', 'zaken' => 'Zaken', 'berichten' => 'Berichten', 'cijfers' => 'Cijfers en AI'];

    public function index(Request $request, AiSpendGuard $guard): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'overzicht';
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
            'messages' => Inbox::recent(200),
            'partners' => PartnerApplication::query()->latest()->limit(50)->get(),
            'reports' => MotorReport::query()->with('motor')->latest()->limit(50)->get(),
            'leadCount' => LeadStore::count(),
        ];
        if ($tab === 'zaken') {
            $data['report'] = self::reportStatus();
        }
        if ($tab === 'cijfers') {
            $data['ai'] = app(AiUsageController::class)->payload($guard);
        }
        if ($tab === 'overzicht') {
            $data['spentToday'] = $guard->spentToday();
            $data['budget'] = $guard->dailyBudget();
            $data['clicks'] = ClickStore::summary(30);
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

        return redirect()->route('beheer.index', ['tab' => 'claims'])->with('status', $msg);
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
}
