<?php

namespace App\Http\Controllers;

use App\Mail\ShopClaimReceived;
use App\Support\ClaimStore;
use App\Support\PlatformData;
use App\Support\ShopStats;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * "Is dit jouw zaak?" (7-12-2026): een motorzaak claimt gratis zijn vermelding. Levert ons een
 * warme lijst op (wie, welke rol, wil bezoekcijfers, interesse in een partnerplek) en de zaak
 * kloppende gegevens. Eigen pagina zonder publieke cache, want de zaakpagina zelf wordt
 * gecachet en kan dus geen CSRF-token dragen.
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
        ]);
    }

    public function store(Request $request, string $provincie, string $plaats, string $zaak): RedirectResponse
    {
        $shop = PlatformData::findShop($provincie, $plaats, $zaak);
        abort_unless($shop, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:' . implode(',', self::ROLES)],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'changes' => ['nullable', 'string', 'max:3000'],
            'stats' => ['nullable', 'boolean'],
            'partner' => ['nullable', 'boolean'],
            'authorized' => ['accepted'],
            'website' => ['prohibited'],
        ], [
            'authorized.accepted' => 'Bevestig dat je namens deze zaak spreekt.',
            'role.in' => 'Kies je rol in de zaak.',
        ]);

        $claim = [
            'shop' => ShopStats::key($shop),
            'shop_name' => $shop['name'],
            'city' => $shop['city'],
            'official' => (bool) $shop['official'],
            'url' => PlatformData::shopUrl($shop),
            'name' => $data['name'],
            'role' => $data['role'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? '',
            'changes' => $data['changes'] ?? '',
            'stats' => (bool) ($data['stats'] ?? false),
            'partner' => (bool) ($data['partner'] ?? false),
        ];

        ClaimStore::add($claim);
        ShopStats::add($claim['shop'], 'claim');

        // De claim staat al veilig in ClaimStore; een mislukte mail mag de bezoeker niet raken.
        try {
            Mail::to('jake@helloitsme.online')->send(new ShopClaimReceived($claim));
        } catch (\Throwable $e) {
            Log::warning('Mail zaakclaim mislukt: ' . $e->getMessage());
        }

        return redirect()->route('platform.dealers.claim', [$provincie, $plaats, $zaak])
            ->with('claimed', true)
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'zaak_claim']);
    }
}
