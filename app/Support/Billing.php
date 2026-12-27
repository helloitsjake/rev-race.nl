<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Factuuroverzicht per maand (plan 2027, 26-12-2026), voor Jake die zelf factureert zolang er geen
 * boekhoudkoppeling is. Per partner: pakket, vast maandbedrag, aanvragen en losse aanvragen.
 * Bedragen excl. btw. Een abonnement telt in een maand als het vóór het einde van die maand aanging
 * en niet vóór het begin ervan stopte.
 */
class Billing
{
    /** @return Collection<int, array{kind:string,name:string,plan:string,since:?string,fee:int,leads:int,extra:int,total:int}> */
    public static function month(string $month): Collection
    {
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $active = fn (array $r) => ! empty($r['premium_since']) && Carbon::parse($r['premium_since'])->lte($end)
            && (! empty($r['premium']) || (! empty($r['premium_until']) && Carbon::parse($r['premium_until'])->gte($start)));

        $schools = SchoolPartners::all()->map(function ($p) use ($month, $active) {
            $sub = $active($p);
            $extra = (int) ($p['billable_by_month'][$month] ?? 0);
            $fee = $sub ? (int) ($p['plan_price'] ?? 0) : 0;

            return ['kind' => 'Rijschool', 'name' => $p['name'], 'plan' => $sub ? Plans::get('school')['name'] : 'Per aanvraag', 'since' => $sub ? $p['premium_since'] : null,
                'fee' => $fee, 'leads' => (int) ($p['leads_by_month'][$month] ?? 0), 'extra' => $extra, 'total' => $fee + $extra];
        });

        $rides = TestRides::all()->where('month', $month)->groupBy('shop');
        $verified = VerifiedShops::all();
        $keys = collect(array_keys($verified))->filter(fn ($k) => $active($verified[$k]))->merge($rides->keys())->unique();
        $dealers = $keys->map(function ($key) use ($verified, $rides, $active) {
            $v = $verified[$key] ?? [];
            $sub = $v && $active($v);
            $rows = $rides->get($key, collect());
            $fee = $sub ? (int) ($v['plan_price'] ?? 0) : 0;
            $extra = (int) $rows->sum('price');
            [$p, $c, $z] = explode('/', $key) + [null, null, null];
            $shop = PlatformData::findShop((string) $p, (string) $c, (string) $z);

            return ['kind' => 'Motorzaak', 'name' => $shop['name'] ?? ($rows->first()['shop_name'] ?? $key), 'plan' => $sub ? Plans::get('dealer')['name'] : 'Per aanvraag', 'since' => $sub ? ($v['premium_since'] ?? null) : null,
                'fee' => $fee, 'leads' => $rows->count(), 'extra' => $extra, 'total' => $fee + $extra];
        });

        // Motordetailers (27-12-2026): alleen losse aanvragen (€ 19,95, eerste gratis), geen abonnement.
        $detailers = Detailers::leads()->where('month', $month)->filter(fn ($l) => ! empty($l['detailer']))->groupBy('detailer')
            ->map(fn ($rows) => ['kind' => 'Motordetailer', 'name' => $rows->first()['detailer_name'], 'plan' => 'Per aanvraag', 'since' => null,
                'fee' => 0, 'leads' => $rows->count(), 'extra' => round((float) $rows->sum('price'), 2), 'total' => round((float) $rows->sum('price'), 2)])->values();

        return $schools->concat($dealers)->concat($detailers)->filter(fn ($r) => $r['total'] > 0 || $r['leads'] > 0)->sortByDesc('total')->values();
    }
}
