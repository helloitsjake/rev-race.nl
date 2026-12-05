{{--
    Gids onder de verzekeraars (5-12-2026). Uitleg, geen advies (Wft): wat elke dekking vergoedt,
    wat je premie bepaalt en welk slot je nodig hebt voor diefstaldekking.
    1. Dekkingsmatrix: WA, WA+ en all-risk tegen vijf soorten schade, plus de vuistregel van verzekeraars.
    2. Wat bepaalt je premie: zes factoren op asfalt.
    3. Diefstal: ART-slot klasse 4 (Univé en ANWB noemen het letterlijk).
--}}
@php
    $rows = [
        ['Schade die je een ander toebrengt', [true, true, true]],
        ['Diefstal en joyriding', [false, true, true]],
        ['Brand, storm en natuurgeweld', [false, true, true]],
        ['Vandalisme', [false, true, true]],
        ['Eigen val of aanrijding die je zelf veroorzaakt', [false, false, true]],
    ];
    $tiers = [
        ['WA', 'Wettelijk verplicht', 'Vaak gekozen voor oudere motoren met een lage dagwaarde.'],
        ['WA+', 'Beperkt casco', 'Vaak gekozen voor motoren van een paar jaar oud.'],
        ['All-risk', 'Volledig casco', 'Vaak gekozen voor nieuwe en jonge motoren.'],
    ];
    $factors = [
        ['Je leeftijd', 'Jonge rijders betalen meer: zij hebben statistisch vaker schade.'],
        ['Je postcode', 'In steden met meer diefstal en verkeer is de premie hoger.'],
        ['Schadevrije jaren', 'Elk jaar zonder schade levert korting op. Bij de ANWB tot 80 procent.'],
        ['Je motor', 'Waarde, vermogen en hoe vaak het model gestolen wordt.'],
        ['Kilometers per jaar', 'Wie minder rijdt, loopt minder risico en betaalt minder.'],
        ['Dekking en eigen risico', 'Een hoger eigen risico of minder dekking verlaagt de premie.'],
    ];
@endphp

<section class="chapter chapter--tight" id="dekking">
    <div class="wrap">
        <div class="pf-head">
            <h2>WA, WA+ of all-risk?</h2>
            <p>Wat elke dekking vergoedt, in één overzicht.</p>
        </div>
        <div class="cov">
            <div class="cov__head">
                <span></span>
                @foreach($tiers as $i => [$name, $sub, $fit])
                    <div class="cov__tier{{ $i === 2 ? ' is-top' : '' }}"><b>{{ $name }}</b><small>{{ $sub }}</small></div>
                @endforeach
            </div>
            @foreach($rows as $r => [$label, $vals])
                <div class="cov__row" data-reveal style="--d: {{ $r * 60 }}ms">
                    <span class="cov__label">{{ $label }}</span>
                    @foreach($vals as $i => $v)
                        <span class="cov__cell{{ $v ? ' is-yes' : '' }}" aria-label="{{ $tiers[$i][0] }}: {{ $v ? 'gedekt' : 'niet gedekt' }}">
                            <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if($v)<path d="M3.5 8.5l3 3 6-7"/>@else<path d="M4.5 8h7"/>@endif</svg>
                        </span>
                    @endforeach
                </div>
            @endforeach
            <div class="cov__row cov__row--fit">
                <span class="cov__label">Vuistregel van verzekeraars</span>
                @foreach($tiers as [$name, $sub, $fit])<span class="cov__fit">{{ $fit }}</span>@endforeach
            </div>
        </div>
        <p class="cmp-note">Algemene uitleg, de precieze dekking staat in de voorwaarden van de aanbieder. RevRace geeft geen persoonlijk advies.</p>
    </div>
</section>

<section class="chapter chapter--dark chapter--tight" id="premie">
    <div class="wrap">
        <div class="pf-head pf-head--dark">
            <h2>Wat bepaalt je premie?</h2>
            <p>Zes dingen waar elke verzekeraar naar kijkt.</p>
        </div>
        <ol class="factors" data-inview>
            @foreach($factors as $i => [$t, $text])
                <li style="--i: {{ $i }}">
                    <span class="factors__n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $t }}</h3>
                    <p>{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        <div class="lockbar">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            <div>
                <h3>Diefstal gedekt? Dan heb je een ART-slot nodig</h3>
                <p>Voor diefstaldekking bij WA+ en all-risk eisen de meeste verzekeraars een goedgekeurd ART-slot, meestal klasse 4 of 5. Univé en de ANWB keren zonder ART-4-slot niet uit bij diefstal. Je polisblad zegt welke eis voor jouw motor geldt.</p>
            </div>
        </div>
    </div>
</section>
