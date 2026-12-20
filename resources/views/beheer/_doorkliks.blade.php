{{-- Doorkliks (17-12-2026): wie stuurt RevRace door, waarheen en vanaf welke motor. Zie App\Support\ClickReport. --}}
@php($nf = fn ($v) => number_format((float) $v, 0, ',', '.'))
@php($d = $doorkliks)
<div class="bh-head"><h1>Doorkliks</h1></div>
@include('beheer._delen')
@if($part === 'overzicht')
    <div class="bh-stats">
        @include('beheer._cijfer', ['label' => 'Totaal', 'waarde' => $nf($d['total']), 'extra' => 'naar andere sites'])
        @include('beheer._cijfer', ['label' => 'Aanbod van motoren', 'waarde' => $nf($d['offers']), 'verschil' => \App\Support\WebStats::change($d['offers'], $d['offersPrev']), 'extra' => $d['offersPartial'] ? 'echte kliks, sinds 20 december' : 'Marktplaats en meer'])
        @if($gaOffers)@include('beheer._cijfer', ['label' => 'Aanbod volgens Analytics', 'waarde' => $nf($gaOffers[1]), 'extra' => 'door ' . $nf($gaOffers[2]) . ($gaOffers[2] == 1 ? ' persoon' : ' mensen')])@endif
        @include('beheer._cijfer', ['label' => 'Partners', 'waarde' => $nf($d['partners']), 'extra' => 'sinds 6 december geteld'])
        @include('beheer._cijfer', ['label' => 'Motorzaken', 'waarde' => $nf($d['shops']), 'extra' => 'website, route of bellen'])
    </div>
    @include('beheer._grafiek', ['rows' => $d['daily'], 'titel' => 'Doorkliks per dag'])
    <section class="bh-section"><h2>Waarheen</h2>
        @include('beheer._rang', ['items' => $d['to'], 'leeg' => 'Nog geen doorkliks in deze periode.'])
    </section>
    <section class="bh-section"><h2>Vanaf welke plek</h2>
        @include('beheer._rang', ['items' => $d['places'], 'leeg' => 'Nog geen kliks op aanbod in deze periode.'])
    </section>
@elseif($part === 'motoren')
    <section class="bh-section"><h2>{{ count($d['motors']) === 1 ? '1 motor' : $nf(count($d['motors'])) . ' motoren' }} met doorkliks</h2>
        @include('beheer._rang', ['items' => array_slice($d['motors'], 0, 50), 'leeg' => 'Nog geen kliks op aanbod in deze periode.'])
        @if(count($d['motors']) > 50)<p class="bh-src">Je ziet de 50 motoren met de meeste doorkliks.</p>@endif
    </section>
@else
    <section class="bh-section"><h2>Partners</h2>
        @include('beheer._rang', ['items' => $d['partnerRows'], 'leeg' => 'Nog geen kliks naar partners in deze periode.'])
    </section>
    <section class="bh-section"><h2>Motorzaken</h2>
        @include('beheer._rang', ['items' => $shopClicks->take(50)->map(fn ($r, $k) => [isset($shopNames[$k]) ? $shopNames[$k]['name'] . ', ' . $shopNames[$k]['city'] : $k, $r['clicks'], "Website {$r['website']}, route {$r['route']}, bellen {$r['phone']}"])->values()->all(), 'leeg' => 'Nog geen kliks bij motorzaken in deze periode.'])
    </section>
@endif
<p class="bh-src">Zelf geteld, zonder cookies, tot en met vandaag.@if($d['offersPartial']) Kliks op aanbod tellen sinds 20 december alleen nog als de browser ze zelf meldt; de oude teller telde ook bots en crawlers mee.@endif @if($d['partial']) Partners tellen mee vanaf 6 december en motorzaken vanaf 7 december.@endif</p>
