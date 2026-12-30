{{-- Races en accounts uit de eigen database (17-12-2026). Alleen aantallen. --}}
@php($nf = fn ($v) => number_format((float) $v, 0, ',', '.'))
<div class="bh-stats">
    @include('beheer._cijfer', ['label' => 'Races', 'waarde' => $nf($usage['races']), 'verschil' => \App\Support\WebStats::change($usage['races'], $usage['racesPrev']), 'extra' => 'gereden op de site'])
    @include('beheer._cijfer', ['label' => 'Nieuwe accounts', 'waarde' => $nf($usage['usersNew']), 'verschil' => null, 'extra' => $nf($usage['users']) . ' in totaal'])
</div>
@include('beheer._grafiek', ['rows' => $usage['daily'], 'titel' => 'Races per dag'])
<section class="bh-section"><h2>Meest geracete motoren</h2>@include('beheer._rang', ['items' => $usage['motors'], 'leeg' => 'Geen races in deze periode.'])</section>
@if($usage['pairs'])<section class="bh-section"><h2>Populairste duels</h2>@include('beheer._rang', ['items' => $usage['pairs']])</section>@endif
<section class="bh-section"><h2>Mijn garage</h2>
    @if($usage['garage'])
    <div class="bh-stats">
        @include('beheer._cijfer', ['label' => 'Motoren', 'waarde' => $nf($usage['garage']), 'verschil' => null, 'extra' => $nf($usage['garageNew']) . ' nieuw, ' . $nf($usage['garagePlates']) . ' met kenteken'])
        @include('beheer._cijfer', ['label' => 'Accounts met motor', 'waarde' => $nf($usage['garageUsers']), 'verschil' => null, 'extra' => $nf($usage['garageActive']) . ' terug na 30 dagen'])
        @include('beheer._cijfer', ['label' => 'Onderhoud', 'waarde' => $nf($usage['garageEntries']), 'verschil' => null, 'extra' => 'regels in logboeken'])
        @include('beheer._cijfer', ['label' => 'Wil Garage Plus', 'waarde' => $nf($usage['plusInterest']), 'verschil' => null, 'extra' => 'op de wachtlijst'])
    </div>
    @else
    <div class="bh-empty">Nog niemand heeft een motor in de garage gezet.</div>
    @endif
</section>
@if($usage['sources'])<section class="bh-section"><h2>Hoe accounts RevRace kennen</h2>@include('beheer._rang', ['items' => $usage['sources']])</section>@endif
<p class="bh-src">Eigen telling, tot en met vandaag. Een race telt mee zodra de uitslag er is.</p>
