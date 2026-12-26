@extends('layouts.app')

@php
    /*
     * Kosten motorrijbewijs (26-12-2026, "motorrijbewijs kosten" 800 per maand, KD 0). CBR-tarieven uit
     * config/guides.php; zakkans uit onze CBR-examendata. Lesprijs en aantal lessen zijn aannames.
     */
    $f = $fees;
    $eur = fn ($n, $d = 2) => '€ ' . number_format($n, $d, ',', '.');
    $cbrTotal = $f['theory'] + $f['avb'] + $f['avd'];
    $pct = fn ($x) => round($x * 100) . '%';
    $failAvd = 1 - $avd['pass'];
    $groups = collect([['title' => 'Kosten', 'items' => [
        ['q' => 'Wat kost een motorrijbewijs in ' . $f['year'] . '?', 'a' => 'Aan examengeld betaal je bij het CBR ' . $eur($cbrTotal) . ': theorie ' . $eur($f['theory']) . ', voertuigbeheersing (AVB) ' . $eur($f['avb']) . ' en verkeersdeelneming (AVD) ' . $eur($f['avd']) . '. Daar komen de lessen bij. Met ' . $f['lessons'] . ' lessen van ' . $eur($f['lesson_price'], 0) . ' kom je op ongeveer ' . $eur($cbrTotal + $f['lessons'] * $f['lesson_price'], 0) . '; dat zijn voorbeeldwaarden, geen officiële bedragen.'],
        ['q' => 'Wat is het duurste deel van het motorrijbewijs?', 'a' => 'De lessen. Het examengeld staat vast, het aantal lessen verschilt per leerling. Het CBR zegt zelf dat het aantal lessen per type leerling verschilt.'],
        ['q' => 'Hoe groot is de kans dat ik een herexamen moet betalen?', 'a' => 'In de cijfers van het CBR (' . $period . ') slaagde ' . $pct($avd['pass']) . ' van de motorkandidaten in één keer voor het praktijkexamen AVD, en ' . $pct($avb['pass']) . ' voor de AVB. Ongeveer ' . $pct($failAvd) . ' moest de AVD dus opnieuw doen. Een rijschool met een hoog slagingspercentage scheelt dus geld.'],
        ['q' => 'Wat kost het rijbewijs aanvragen bij de gemeente?', 'a' => 'Dat verschilt per gemeente. Na je examendag vraag je het rijbewijs aan bij je eigen gemeente; neem een pasfoto, je identiteitsbewijs en je huidige rijbewijs mee als je dat hebt.'],
    ]]]);
@endphp

@section('title', 'Kosten motorrijbewijs ' . $f['year'] . ': examengeld en lessen | RevRace')
@section('description', 'Een motorrijbewijs kost ' . $eur($cbrTotal) . ' aan CBR-examens (' . $f['year'] . ') plus je lessen. Reken je totaal uit en zie hoe groot de kans op een herexamen is.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', route('guides.licence')], ['Kosten', null]],
        'title' => 'Wat kost een motorrijbewijs?',
        'lead' => 'Het examengeld staat vast, de lessen bepalen de rest. Met de officiële CBR-tarieven van ' . $f['year'] . ' en de echte slagingspercentages.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Examengeld CBR', 'value' => number_format($cbrTotal, 2, ',', '.'), 'pre' => '€ '],
            ['label' => 'Slaagt in één keer (AVD)', 'value' => $pct($avd['pass'])],
            ['label' => 'Motorexamens geteld', 'value' => number_format($avd['exams'], 0, ',', '.')],
        ],
        'note' => 'Bron: ' . $f['source_label'] . '; examencijfers CBR, ' . $period . '.',
    ])

    @include('guides._licence-nav', ['current' => 'kosten'])

    <section class="chapter chapter--tight">
        <div class="wrap guide-calc">
            <div class="guide-calc__text">
                <h2>Rekenhulp</h2>
                <p class="lede">Pas het aantal lessen en de lesprijs aan. Het examengeld rekent de hulp er vast bij.</p>
                <dl class="guide-calc__fixed">
                    <div><dt>Theorie-examen</dt><dd>{{ $eur($f['theory']) }}</dd></div>
                    <div><dt>Examen voertuigbeheersing (AVB)</dt><dd>{{ $eur($f['avb']) }}</dd></div>
                    <div><dt>Examen verkeersdeelneming (AVD)</dt><dd>{{ $eur($f['avd']) }}</dd></div>
                </dl>
                <p class="guide-note">Tarieven {{ $f['year'] }} uit de <a href="{{ $f['source'] }}" target="_blank" rel="noopener">{{ $f['source_label'] }}</a>. Zonder herexamens en zonder de aanvraag bij je gemeente.</p>
            </div>
            <form class="guide-calc__box" data-licence-calc onsubmit="return false" data-cbr="{{ $cbrTotal }}">
                <label for="lc-lessons">Aantal lessen <output data-out-lessons>{{ $f['lessons'] }}</output></label>
                <input id="lc-lessons" type="range" min="5" max="45" step="1" value="{{ $f['lessons'] }}" data-lessons>
                <label for="lc-price">Prijs per les</label>
                <div class="guide-calc__money"><span>€</span><input id="lc-price" type="number" inputmode="numeric" min="20" max="150" value="{{ $f['lesson_price'] }}" data-price></div>
                <p class="guide-calc__hint">Voorbeeldwaarden. Vraag bij rijscholen naar hun pakketprijs.</p>
                <div class="guide-calc__total"><span>Totaal, ongeveer</span><b data-total>{{ $eur($cbrTotal + $f['lessons'] * $f['lesson_price'], 0) }}</b><small data-split>{{ $eur($f['lessons'] * $f['lesson_price'], 0) }} lessen + {{ $eur($cbrTotal) }} examens</small></div>
            </form>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap">
            <h2>De verborgen kostenpost: zakken</h2>
            <p class="lede" style="color:var(--paper-60)">Van de {{ number_format($avd['exams'], 0, ',', '.') }} motorexamens verkeersdeelneming slaagde {{ $pct($avd['pass']) }} in één keer. Ruim één op de {{ max(2, round(1 / max(.01, $failAvd))) }} kandidaten betaalde de AVD dus twee keer. Tussen rijscholen loopt dat flink uiteen.</p>
            <div class="guide-cta" style="background:var(--asphalt-raise)">
                <div><b style="color:var(--paper)">Vergelijk rijscholen op slagingspercentage</b><span style="color:var(--paper-60)">Per plaats, met de cijfers van het CBR.</span></div>
                <a class="btn btn--red" href="{{ route('finders.schools') }}">Zoek een motorrijschool</a>
            </div>
        </div>
    </section>

    @include('partials.rijschool-lead', ['source' => 'motorrijbewijs/kosten', 'title' => 'Wij zoeken een motorrijschool bij jou in de buurt'])

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Kosten motorrijbewijs: vragen', 'lead' => 'Over examengeld, lessen en herexamens.'])

    @include('guides._licence-calc-js')
@endsection
