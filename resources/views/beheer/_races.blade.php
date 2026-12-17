{{-- Races en accounts uit de eigen database (17-12-2026). Alleen aantallen. --}}
@php($nf = fn ($v) => number_format((float) $v, 0, ',', '.'))
<div class="bh-stats">
    @include('beheer._cijfer', ['label' => 'Races', 'waarde' => $nf($usage['races']), 'verschil' => \App\Support\WebStats::change($usage['races'], $usage['racesPrev']), 'extra' => 'gereden op de site'])
    @include('beheer._cijfer', ['label' => 'Nieuwe accounts', 'waarde' => $nf($usage['usersNew']), 'verschil' => null, 'extra' => $nf($usage['users']) . ' in totaal'])
</div>
@include('beheer._grafiek', ['rows' => $usage['daily'], 'titel' => 'Races per dag'])
<section class="bh-section"><h2>Meest geracete motoren</h2>@include('beheer._rang', ['items' => $usage['motors'], 'leeg' => 'Geen races in deze periode.'])</section>
@if($usage['pairs'])<section class="bh-section"><h2>Populairste duels</h2>@include('beheer._rang', ['items' => $usage['pairs']])</section>@endif
<section class="bh-section"><h2>Garages</h2>
    <div class="bh-empty">{{ $usage['garage'] ? $nf($usage['garage']) . ($usage['garage'] === 1 ? ' motor' : ' motoren') . ' opgeslagen door ' . $nf($usage['garageUsers']) . ($usage['garageUsers'] === 1 ? ' account.' : ' accounts.') : 'Nog niemand heeft een motor in de garage gezet.' }}</div>
</section>
@if($usage['sources'])<section class="bh-section"><h2>Hoe accounts RevRace kennen</h2>@include('beheer._rang', ['items' => $usage['sources']])</section>@endif
<p class="bh-src">Eigen telling, tot en met vandaag. Een race telt mee zodra de uitslag er is.</p>
