<?php

namespace App\Http\Controllers;

use App\Support\DrivingSchools;
use App\Support\PartnerAccess;
use App\Support\PlatformData;
use App\Support\SchoolPartners;
use App\Support\ShopStats;
use App\Support\TestRides;
use App\Support\VerifiedShops;
use Illuminate\Http\Response;

/**
 * Partneroverzicht via privélink (plan 2027, 26-12-2026): weergaven, kliks en aanvragen per maand,
 * de laatste drie maanden. Voor rijscholen ook de eigen CBR-cijfers naast het gemiddelde. Nooit
 * gecachet en nooit geïndexeerd; geen persoonsgegevens van aanvragers, alleen aantallen.
 */
class PartnerDashboardController extends Controller
{
    public function show(string $token): Response
    {
        $access = PartnerAccess::resolve($token);
        abort_unless($access, 404);
        $months = collect(range(0, 2))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)->format('Y-m'))->all();

        if ($access['kind'] === 'school') {
            $p = SchoolPartners::find($access['ref']);
            $s = $p ? DrivingSchools::find($p['rijschoolnummer']) : null;
            abort_unless($p && $s, 404);
            $key = ShopStats::SCHOOL_PREFIX . DrivingSchools::citySlug($s) . '/' . DrivingSchools::slug($s);
            $rows = collect($months)->map(fn ($m) => ['month' => $m] + ShopStats::month($m, $key) + [
                'leads' => SchoolPartners::leadsThisMonth($p, $m),
            ])->all();
            $data = [
                'kind' => 'school',
                'name' => $s['name'],
                'place' => $s['city'],
                'url' => DrivingSchools::url($s),
                'partner' => ! empty($p['premium']),
                'rows' => $rows,
                'included' => ! empty($p['premium']) ? config('leads.plans.school.included') : null,
                'avd' => DrivingSchools::exam($s, 'AVD'),
                'rank' => DrivingSchools::provinceRank($s),
                'province' => $s['province'] ?? null,
                'national' => DrivingSchools::totals()['pass'],
                'status' => $p['status'],
            ];
        } else {
            [$pr, $c, $z] = explode('/', $access['ref']) + [null, null, null];
            $shop = PlatformData::findShop((string) $pr, (string) $c, (string) $z);
            abort_unless($shop, 404);
            $rows = collect($months)->map(fn ($m) => ['month' => $m] + ShopStats::month($m, $access['ref']) + [
                'leads' => TestRides::forShop($access['ref'], $m)->count(),
            ])->all();
            $data = [
                'kind' => 'dealer',
                'name' => $shop['name'],
                'place' => $shop['city'],
                'url' => PlatformData::shopUrl($shop),
                'partner' => VerifiedShops::isPremium($access['ref']),
                'rows' => $rows,
                'included' => VerifiedShops::isPremium($access['ref']) ? config('leads.plans.dealer.included') : null,
                'status' => 'active',
            ];
        }

        return response()->view('partner.dashboard', $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
