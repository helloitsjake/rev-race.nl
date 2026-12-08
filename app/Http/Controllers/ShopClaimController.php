<?php

namespace App\Http\Controllers;

use App\Mail\ClaimVerifyEmail;
use App\Mail\ShopClaimReceived;
use App\Support\ClaimChecks;
use App\Support\ClaimStore;
use App\Support\PlatformData;
use App\Support\ShopStats;
use App\Support\VerifiedShops;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * "Is dit jouw zaak?" Een motorzaak claimt gratis zijn vermelding (7-12-2026), sinds 8-12-2026
 * met verificatie: e-mail bevestigen, KvK-nummer, automatische checks (ClaimChecks) en daarna
 * goedkeuring door Jake in /beheer. Pas dan het vinkje "Geverifieerd" en de badge.
 * Eigen pagina zonder publieke cache, want de zaakpagina wordt gecachet en kan geen CSRF-token dragen.
 */
class ShopClaimController extends Controller
{
    public const ROLES = ['Eigenaar', 'Bedrijfsleider', 'Verkoop of werkplaats', 'Marketing', 'Anders'];

    public function show(string $provincie, string $plaats, string $zaak): View
    {
        $shop = PlatformData::findShop($provincie, $plaats, $zaak);
        abort_unless($shop, 404);

        return view('platform.motorzaak-claim', [
            'shop' => $shop,
            'province' => PlatformData::PROVINCES[$provincie],
            'verified' => VerifiedShops::has($shop),
        ]);
    }

    public function store(Request $request, string $provincie, string $plaats, string $zaak): RedirectResponse
    {
        $shop = PlatformData::findShop($provincie, $plaats, $zaak);
        abort_unless($shop, 404);

        $request->merge(['kvk' => preg_replace('/\D/', '', (string) $request->input('kvk'))]);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'in:' . implode(',', self::ROLES)],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'kvk' => ['required', 'digits:8'],
            'changes' => ['nullable', 'string', 'max:3000'],
            'stats' => ['nullable', 'boolean'],
            'partner' => ['nullable', 'boolean'],
            'authorized' => ['accepted'],
            'website' => ['prohibited'],
        ], [
            'authorized.accepted' => 'Bevestig dat je namens deze zaak spreekt.',
            'role.in' => 'Kies je rol in de zaak.',
            'kvk.required' => 'Vul het KvK-nummer van de zaak in.',
            'kvk.digits' => 'Een KvK-nummer heeft 8 cijfers.',
        ]);

        $claim = ClaimStore::create([
            'shop' => ShopStats::key($shop),
            'shop_name' => $shop['name'],
            'city' => $shop['city'],
            'website' => $shop['website'] ?? null,
            'official' => (bool) $shop['official'],
            'url' => PlatformData::shopUrl($shop),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'role' => $data['role'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? '',
            'kvk' => $data['kvk'],
            'changes' => $data['changes'] ?? '',
            'stats' => (bool) ($data['stats'] ?? false),
            'partner' => (bool) ($data['partner'] ?? false),
        ]);
        ShopStats::add($claim['shop'], 'claim');
        self::sendVerifyMail($claim);

        return redirect()->route('platform.dealers.claim', [$provincie, $plaats, $zaak])
            ->with('claimed', $claim['email'])
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'zaak_claim']);
    }

    /** Link uit de bevestigingsmail: e-mail bevestigd, checks draaien, Jake krijgt een seintje. */
    public function verify(string $id): View
    {
        $claim = ClaimStore::find($id);
        abort_unless($claim, 404);
        $shop = PlatformData::findShop(...explode('/', $claim['shop']));
        abort_unless($shop, 404);

        $first = empty($claim['email_verified_at']);
        if ($first) {
            $claim = ClaimStore::update($id, fn ($c) => array_merge($c, ['email_verified_at' => now()->toIso8601String()]));
            $checks = ClaimChecks::run($claim, $shop);
            $claim = ClaimStore::update($id, fn ($c) => array_merge($c, [
                'checks' => $checks,
                'verdict' => ClaimChecks::verdict($checks),
                'status' => $c['status'] === 'email' ? 'review' : $c['status'],
            ]));
            ClaimStore::log($id, 'E-mail bevestigd, checks: ' . $claim['verdict']);
            \App\Support\Inbox::send(new ShopClaimReceived($claim), ['type' => 'zaakclaim', 'id' => $id, 'shop' => $claim['shop']]);
        }

        return view('platform.motorzaak-claim-bevestigd', ['shop' => $shop, 'claim' => $claim]);
    }

    public static function verifyLink(array $claim): string
    {
        // Relatief ondertekend: achter de proxy van Hostnet kan het schema intern http zijn.
        return url(URL::temporarySignedRoute('platform.dealers.claim.verify', now()->addDays(7), ['id' => $claim['id']], false));
    }

    public static function sendVerifyMail(array $claim): bool
    {
        try {
            Mail::to($claim['email'])->send(new ClaimVerifyEmail($claim, self::verifyLink($claim)));
            ClaimStore::log($claim['id'], 'Bevestigingsmail verstuurd');

            return true;
        } catch (Throwable $e) {
            Log::error('Bevestigingsmail claim mislukt', ['id' => $claim['id'], 'error' => $e->getMessage()]);
            ClaimStore::log($claim['id'], 'Bevestigingsmail MISLUKT');

            return false;
        }
    }
}
