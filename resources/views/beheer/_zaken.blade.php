{{-- Motorzaken (17-12-2026): één regel per zaak in plaats van zeven. --}}
<div class="bh-head"><h1>Motorzaken</h1><p>Bezoek en kliks per zaakpagina in de laatste 30 dagen. Handig voor je gesprek met een zaak.</p></div>
<section class="bh-section">
    <h2>Maandrapport {{ $report['label'] }}</h2>
    <div class="bh-msg">
        <p>{{ $report['targets']->count() }} geverifieerde {{ $report['targets']->count() === 1 ? 'zaak wil' : 'zaken willen' }} maandcijfers. {{ count($report['sent']) }} verstuurd, {{ $report['todo']->count() }} te gaan.</p>
        @if($report['todo']->isNotEmpty())
            @php($n = $report['todo']->count())
            <form method="post" action="{{ route('beheer.reports') }}" data-confirm="Tik nogmaals om te mailen">@csrf<button class="bh-btn bh-btn--go" type="submit">Verstuur {{ $n }} maandrapport{{ $n === 1 ? '' : 'en' }}</button></form>
        @endif
    </div>
</section>
<section class="bh-section">
    <h2>Proefritaanvragen ({{ $testRides->count() }})</h2>
    @if($testRides->isEmpty())
        <div class="bh-empty">Nog geen proefritaanvragen. Ze komen binnen via het formulier op de pagina van een zaak; het concept staat dan in je mailbox.</div>
    @else
        <div class="bh-list">
            @foreach($testRides as $r)
                <div class="bh-item"><span class="bh-item__t"><b>{{ $r['shop_name'] }}</b><small>{{ $r['model'] ?: 'geen model' }} · {{ config('leads.testride.when')[$r['when']] ?? $r['when'] }} · {{ $r['price'] ? '€ ' . $r['price'] : 'gratis' }}{{ empty($r['draft']['to']) ? ' · zaak bellen' : '' }}</small></span><small class="bh-item__at">{{ $when($r['created_at']) }}</small></div>
            @endforeach
        </div>
    @endif
</section>
<section class="bh-section">
    <h2>Offerteaanvragen motordetailers ({{ $detailerLeads->count() }})</h2>
    @if($detailerLeads->isEmpty())
        <div class="bh-empty">Nog geen aanvragen. Ze komen binnen via /motordetailers; bij een gekozen detailer staat het concept in je mailbox.</div>
    @else
        <div class="bh-list">
            @foreach($detailerLeads as $r)
                <div class="bh-item"><span class="bh-item__t"><b>{{ $r['detailer_name'] ?: 'Zonder voorkeur: zoek een detailer bij ' . $r['postcode'] }}</b><small>{{ $r['motor'] }} · {{ config('leads.detailer.services')[$r['service']] ?? $r['service'] }} · {{ $r['detailer'] ? ($r['price'] ? \App\Support\Detailers::eur((float) $r['price']) : 'gratis') : 'nog doorsturen' }}{{ $r['detailer'] && empty($r['draft']['to']) ? ' · contact opzoeken' : '' }}</small></span><small class="bh-item__at">{{ $when($r['created_at']) }}</small></div>
            @endforeach
        </div>
    @endif
</section>
<section class="bh-section">
    <h2>Keer bekeken ({{ $shopStats->count() }} zaken)</h2>
    @include('beheer._rang', ['items' => $shopStats->sortByDesc('view')->take(100)->map(function ($r, $key) use ($shopNames, $verified) {
        $s = $shopNames[$key] ?? null;

        return [$s ? $s['name'] . ', ' . $s['city'] : $key, $r['view'], "Website {$r['website']}, route {$r['route']}, bellen {$r['phone']}, op de kaart {$r['map']}" . ($r['claim'] ? ", claims {$r['claim']}" : ''), $s ? \App\Support\PlatformData::shopUrl($s) : null, isset($verified[$key]) ? 'Geverifieerd' : null];
    })->values()->all(), 'leeg' => 'Nog geen bezoek gemeten.'])
    <p class="bh-src">Zelf geteld, zonder cookies. Bekeken telt één keer per bezoek.</p>
</section>
<section class="bh-section">
    <h2>Geverifieerd ({{ count($verified) }})</h2>
    @if(empty($verified))
        <div class="bh-empty">Nog geen geverifieerde zaken.</div>
    @else
        <div class="bh-list">
            @foreach($verified as $key => $v)
                <div class="bh-item"><span class="bh-item__t"><b>{{ $shopNames[$key]['name'] ?? $key }}</b><small>{{ $v['name'] }}{{ ! empty($v['premium']) ? ', Dealer Pro' : '' }}</small></span><small class="bh-item__at">sinds {{ $when($v['at']) }}</small></div>
            @endforeach
        </div>
    @endif
</section>
