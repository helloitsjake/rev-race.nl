<?php

namespace App\Support;

use App\Models\OutboundClick;
use Illuminate\Support\Carbon;

/**
 * Doorkliks vanaf RevRace (17-12-2026): naar aanbodsites (tabel outbound_clicks, per motor), naar
 * partners (ClickStore) en naar motorzaken (ShopStats). Dagen lopen tot en met vandaag.
 */
class ClickReport
{
    /** Vanaf wanneer partners en motorzaken geteld worden; aanbodkliks staan in de database. */
    public const PARTNERS_FROM = '2026-12-06';

    public const SHOPS_FROM = '2026-12-07';

    /**
     * Aanbodkliks tellen pas mee vanaf de dag dat de browser ze zelf meldt (20-12-2026). Daarvoor
     * telde elke opvraag van een /naar/-link, en dat waren vooral bots: die rijen laten we liggen.
     */
    public const OFFERS_FROM = '2026-12-20';

    public const PLATFORMS = ['marktplaats' => 'Marktplaats', 'motoroccasion' => 'Motoroccasion', 'google' => 'Google'];

    public const PLACES = ['vergelijk' => 'Vergelijking', 'vergelijk-balk' => 'Vergelijking, vaste balk', 'simulatie' => 'Uitslag van een race', 'wizard' => 'Motortest', 'model' => 'Modelpagina'];

    /** @return array{total: int, offers: int, offersPrev: ?int, partners: int, shops: int, daily: array, to: array, places: array, motors: array, partnerRows: array} */
    public static function make(int $days): array
    {
        $today = now('Europe/Amsterdam')->startOfDay();
        $from = $today->copy()->subDays($days - 1);
        $prevFrom = $from->copy()->subDays($days);
        $utc = fn (Carbon $d) => $d->copy()->utc();

        $clean = Carbon::parse(self::OFFERS_FROM, 'Europe/Amsterdam')->startOfDay();
        $clicks = OutboundClick::query()->where('created_at', '>=', $utc($from->copy()->max($clean)))->get(['motor_id', 'destination', 'source', 'created_at']);
        $comparable = $prevFrom->gte($clean);

        $daily = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $daily[$d->toDateString()] = 0;
        }
        foreach ($clicks->countBy(fn ($c) => $c->created_at->timezone('Europe/Amsterdam')->toDateString()) as $day => $n) {
            $daily[$day] = ($daily[$day] ?? 0) + $n;
        }
        $partners = ClickStore::summary($days);
        $shops = ShopStats::summary($days);
        foreach ([ClickStore::perDay($days), ShopStats::clicksPerDay($days)] as $rows) {
            foreach ($rows as $day => $n) {
                if (isset($daily[$day])) {
                    $daily[$day] += $n;
                }
            }
        }

        $to = $clicks->countBy('destination')->map(fn ($n, $k) => [self::PLATFORMS[$k] ?? $k, $n, 'Aanbod van motoren'])->values()
            ->concat($partners->map(fn ($r, $k) => [$k, $r['total'], 'Partner'])->values());
        if ($shops->sum('clicks')) {
            $to->push(['Motorzaken', $shops->sum('clicks'), 'Website, route of bellen']);
        }

        $motors = $clicks->load('motor')->groupBy('motor_id')->map(function ($g) {
            $split = $g->countBy('destination')->sortDesc()->map(fn ($n, $k) => (self::PLATFORMS[$k] ?? $k) . ' ' . $n)->implode(', ');
            $place = $g->countBy(fn ($c) => self::PLACES[$c->source] ?? 'Onbekend')->sortDesc()->keys()->first();

            return [$g->first()->motor?->label() ?? 'Verwijderde motor', $g->count(), $split, null, 'Meestal vanaf: ' . mb_strtolower($place)];
        })->sortByDesc(1)->values();

        return [
            'total' => $clicks->count() + $partners->sum('total') + $shops->sum('clicks'),
            'offers' => $clicks->count(),
            'offersPrev' => $comparable ? OutboundClick::query()->where('created_at', '>=', $utc($prevFrom))->where('created_at', '<', $utc($from))->count() : null,
            'partners' => $partners->sum('total'),
            'shops' => $shops->sum('clicks'),
            'daily' => array_map(null, array_keys($daily), array_values($daily)),
            'to' => $to->sortByDesc(1)->values()->all(),
            'places' => $clicks->countBy(fn ($c) => self::PLACES[$c->source] ?? 'Onbekend')->sortDesc()->map(fn ($n, $k) => [$k, $n, null])->values()->all(),
            'motors' => $motors->all(),
            'partnerRows' => $partners->map(fn ($r, $k) => [$k, $r['total'], 'Vanaf: ' . collect($r['campaigns'])->sortDesc()->map(fn ($n, $c) => "$c $n")->implode(', ')])->values()->all(),
            'partial' => $from->toDateString() < self::SHOPS_FROM,
            'offersPartial' => $from->lt($clean),
        ];
    }
}
