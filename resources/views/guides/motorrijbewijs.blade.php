@extends('layouts.app')

@php
    /*
     * Motorrijbewijs halen (9-12-2026): de grootste starterszoekwoorden ("motorrijbewijs" 5.600,
     * "kosten motorrijbewijs" 2.000, piek in mei). CBR-tarieven uit config/guides.php (Staatscourant).
     * Lesprijs en aantal lessen zijn aannames die de bezoeker zelf aanpast.
     */
    $f = $fees;
    $eur = fn ($n, $d = 2) => '€ ' . number_format($n, $d, ',', '.');
    $cbrTotal = $f['theory'] + $f['avb'] + $f['avd'];
    $groups = collect([
        ['title' => 'Welk rijbewijs', 'items' => [
            ['q' => 'Vanaf welke leeftijd mag ik motorrijden?', 'a' => 'Volgens het CBR doe je praktijkexamen voor A1 (tot 125 cc en 11 kW) vanaf 18 jaar, voor A2 (tot 35 kW) vanaf 20 jaar en voor A vanaf 21 jaar. Het theorie-examen mag al vanaf 17 jaar. Wie twee jaar een A2-rijbewijs heeft, kan vanaf 22 jaar zonder nieuw theorie-examen door naar A.'],
            ['q' => 'Mag ik met mijn autorijbewijs op een 125 cc rijden?', 'a' => 'Nee. In Nederland geeft het autorijbewijs (B) geen recht op een motor, ook niet op een 125 cc. Daarvoor heb je minimaal een A1-rijbewijs nodig.'],
            ['q' => 'Wat is het verschil tussen A1, A2 en A?', 'a' => 'A1 is voor lichte motoren tot 125 cc en 11 kW. Met A2 rijd je motoren tot 35 kW (47 pk) met maximaal 0,2 kW per kilo. Met A rijd je elke motor. Op RevRace staan ' . $a2Count . ' modellen die binnen A2 vallen.'],
        ]],
        ['title' => 'Examens en kosten', 'items' => [
            ['q' => 'Wat kost het motorrijbewijs bij het CBR?', 'a' => 'In ' . $f['year'] . ' kost het theorie-examen ' . $eur($f['theory']) . ', het examen voertuigbeheersing (AVB) ' . $eur($f['avb']) . ' en het examen verkeersdeelneming (AVD) ' . $eur($f['avd']) . '. Samen ' . $eur($cbrTotal) . ' aan examengeld, zonder lessen en zonder herexamens.'],
            ['q' => 'Hoeveel motorlessen heb ik nodig?', 'a' => 'Dat verschilt per persoon. Veel rijscholen noemen 20 tot 25 lessen voor een beginner. Wie al jaren autorijdt, heeft vaak minder nodig omdat de verkeersregels al bekend zijn.'],
            ['q' => 'Wat zijn AVB en AVD?', 'a' => 'AVB is het examen voertuigbeheersing: oefeningen op een afgesloten terrein, zoals langzaam rijden, uitwijken en remmen. AVD is het examen verkeersdeelneming: een rit door het verkeer met een examinator. Je doet eerst AVB en daarna AVD.'],
            ['q' => 'Hoe lang is mijn theorie-examen geldig?', 'a' => 'Een behaald theorie-examen is anderhalf jaar geldig. Binnen die tijd moet je je praktijkexamens halen.'],
        ]],
    ]);
@endphp

@section('title', 'Motorrijbewijs halen in ' . $f['year'] . ': kosten, stappen en A1, A2 of A | RevRace')
@section('description', 'Motorrijbewijs halen: examengeld bij het CBR is ' . $eur($cbrTotal) . ' (theorie, AVB en AVD, ' . $f['year'] . '). Reken je totale kosten uit met lessen, zie de 5 stappen en of A1, A2 of A bij je past.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', null]],
        'title' => 'Motorrijbewijs halen',
        'lead' => 'Wat het kost, welke stappen je zet en of A1, A2 of A bij je past. Met de officiële CBR-tarieven van ' . $f['year'] . '.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Examengeld CBR', 'value' => number_format($cbrTotal, 2, ',', '.'), 'pre' => '€ '],
            ['label' => 'Stappen', 'value' => 5],
            ['label' => 'A2-modellen', 'value' => $a2Count],
        ],
        'note' => 'Bron: ' . $f['source_label'],
        'jump' => [['Kosten', 'kosten'], ['Stappen', 'stappen'], ['A1, A2 of A', 'welk'], ['Vragen', 'faq']],
    ])

    @include('guides._licence-nav', ['current' => 'halen'])

    <section class="chapter chapter--tight" id="kosten">
        <div class="wrap guide-calc">
            <div class="guide-calc__text">
                <h2>Wat kost een motorrijbewijs?</h2>
                <p class="lede">Het examengeld staat vast, de lessen bepalen het grootste deel van het bedrag. Pas het aantal lessen en de lesprijs aan voor jouw situatie.</p>
                <dl class="guide-calc__fixed">
                    <div><dt>Theorie-examen</dt><dd>{{ $eur($f['theory']) }}</dd></div>
                    <div><dt>Examen voertuigbeheersing (AVB)</dt><dd>{{ $eur($f['avb']) }}</dd></div>
                    <div><dt>Examen verkeersdeelneming (AVD)</dt><dd>{{ $eur($f['avd']) }}</dd></div>
                </dl>
                <p class="guide-note">Tarieven {{ $f['year'] }} van het CBR, uit de <a href="{{ $f['source'] }}" target="_blank" rel="noopener">{{ $f['source_label'] }}</a>. Zonder herexamens en zonder de aanvraag van het rijbewijs bij je gemeente.</p>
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

    <section class="chapter chapter--dark chapter--tight" id="stappen">
        <div class="wrap">
            <h2>In 5 stappen naar je motorrijbewijs</h2>
            <ol class="guide-steps">
                <li><b>Theorie-examen</b><span>Leer de verkeersregels en doe het theorie-examen motor bij het CBR ({{ $eur($f['theory']) }}). Het is anderhalf jaar geldig. Snel klaar? <a href="{{ route('finders.theory') }}">Theorie in één dag</a>.</span></li>
                <li><b>Rijschool kiezen en lessen</b><span>Je leert de motor beheersen op een oefenterrein en daarna rijden in het verkeer. Vraag naar de lesmotoren en of je ook op een A2-motor kunt lessen. <a href="{{ route('finders.schools') }}">Zoek een motorrijschool</a>.</span></li>
                <li><b>Examen voertuigbeheersing (AVB)</b><span>Oefeningen op een afgesloten terrein: langzaam rijden, uitwijken en remmen ({{ $eur($f['avb']) }}).</span></li>
                <li><b>Examen verkeersdeelneming (AVD)</b><span>Een rit door het verkeer met een examinator ({{ $eur($f['avd']) }}).</span></li>
                <li><b>Rijbewijs aanvragen en je eerste motor</b><span>Vraag je rijbewijs aan bij je gemeente. Daarna begint het leukste deel: <a href="{{ route('wizard.index') }}">kijk welke motor bij je past</a>.</span></li>
            </ol>
        </div>
    </section>

    <section class="chapter chapter--tight" id="welk">
        <div class="wrap">
            <h2>A1, A2 of A: welk rijbewijs past bij jou?</h2>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">Vanaf 18 jaar</span><h3>A1</h3><p>Lichte motoren tot 125 cc en 11 kW. De enige keuze als je 18 of 19 bent: voor A2 moet je 20 zijn.</p></article>
                <article class="guide-card is-hot"><span class="guide-card__k">Vanaf 20 jaar</span><h3>A2</h3><p>Motoren tot 35 kW (47 pk) en 0,2 kW per kilo. Ruim genoeg voor dagelijks rijden en toeren. Na twee jaar A2 kun je zonder nieuw theorie-examen door naar A.</p><a class="btn btn--primary" href="{{ route('a2-motoren') }}">Bekijk {{ $a2Count }} A2-motoren</a></article>
                <article class="guide-card"><span class="guide-card__k">Vanaf 21 jaar</span><h3>A</h3><p>Elke motor, zonder grens aan het vermogen. Ben je 24 of ouder, dan kun je direct en zonder beperking voor A gaan; daaronder gelden <a href="https://www.rijksoverheid.nl/themas/verkeer-en-vervoer/rijbewijs/vraag-en-antwoord/rijbewijs/wanneer-mag-ik-rijles-nemen-en-rijexamen-doen-voor-mijn-motorrijbewijs" target="_blank" rel="noopener">extra voorwaarden</a>.</p><a class="btn btn--ghost" href="{{ route('wizard.index') }}">Welke motor past bij mij?</a></article>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight" id="daarna">
        <div class="wrap">
            <h2>En na je rijbewijs?</h2>
            <p class="lede">Met je rijbewijs op zak begint het pas. Dit zijn de volgende stappen, en ook daar helpen we je verder.</p>
            <div class="guide-cards">
                <article class="guide-card is-hot"><span class="guide-card__k">Stap 1</span><h3>Je eerste motor</h3><p>Let vooral op zithoogte en gewicht: een motor die je stilstaand goed onder controle hebt, rijdt prettiger dan een sterkere die net te zwaar is.</p><a class="btn btn--primary" href="{{ route('a2-motoren') }}">Bekijk de A2-motoren</a></article>
                <article class="guide-card"><span class="guide-card__k">Na 2 jaar A2</span><h3>Door naar A</h3><p>Twee jaar A2 gereden en minimaal 22? Dan haal je A met alleen een praktijkexamen, zonder nieuw theorie-examen.</p><a class="btn btn--ghost" href="{{ route('kennis.show', 'a2-naar-onbeperkt-rijbewijs-doorstromen') }}">Zo stroom je door</a></article>
                <article class="guide-card"><span class="guide-card__k">Als je eraan toe bent</span><h3>Het circuit op</h3><p>Op een circuit leer je zonder tegenliggers wat jij en je motor kunnen. Er zijn beginnersgroepen, en een straatmotor in goede staat volstaat.</p><a class="btn btn--ghost" href="{{ route('platform.trackdays') }}">Bekijk trackdays</a></article>
            </div>
        </div>
    </section>

    @include('partials.rijschool-lead', ['source' => 'motorrijbewijs', 'title' => 'Wij zoeken een motorrijschool bij jou in de buurt'])

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Motorrijbewijs: veelgestelde vragen', 'lead' => 'Over leeftijd, examens en kosten.'])

    @include('guides._licence-calc-js')
@endsection
