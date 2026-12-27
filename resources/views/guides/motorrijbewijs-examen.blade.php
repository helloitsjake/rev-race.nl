@extends('layouts.app')

@php
    /*
     * Motorexamen (26-12-2026): theorie, AVB en AVD. Feiten letterlijk van cbr.nl (config/guides.php,
     * gelezen 26-12-2026), slagingspercentages uit onze CBR-examendata.
     */
    $e = $exam;
    $f = $fees;
    $pct = fn ($x) => round($x * 100) . '%';
    $eur = fn ($n) => '€ ' . number_format($n, 2, ',', '.');
    $src = $e['sources'];
    $groups = collect([['title' => 'Motorexamen', 'items' => [
        ['q' => 'Hoeveel vragen heeft het theorie-examen motor?', 'a' => 'Het theorie-examen heeft ' . $e['theory_questions'] . ' vragen. Je slaagt met minimaal ' . $e['theory_pass'] . ' goede antwoorden en hebt ' . $e['theory_minutes'] . ' minuten de tijd. Het mag vanaf ' . $e['theory_age'] . ' jaar en het certificaat is ' . $e['theory_valid'] . ' geldig.'],
        ['q' => 'Welke oefeningen zitten in het AVB-examen?', 'a' => 'Je laat ' . $e['avb_tasks'] . ' oefeningen zien op het examenterrein, in ongeveer ' . $e['avb_minutes'] . ' minuten. Verplicht zijn achteruit parkeren, de langzame slalom, de uitwijkoefening en de noodstop; de examinator kiest er drie bij. Je moet er ' . $e['avb_pass'] . ' van de ' . $e['avb_tasks'] . ' goed doen.'],
        ['q' => 'Hoe gaat het AVD-examen?', 'a' => 'Het examen verkeersdeelneming duurt ' . $e['avd_minutes'] . ' minuten, waarvan de rit ongeveer ' . $e['avd_ride'] . ' minuten. De examinator rijdt in een auto achter je aan en geeft aanwijzingen via een ontvanger in je helm. Je AVB mag dan niet langer dan ' . $e['avb_valid_for_avd'] . ' geleden zijn.'],
        ['q' => 'Hoeveel procent slaagt voor het motorexamen?', 'a' => 'Volgens de cijfers van het CBR (' . $period . ') slaagde ' . $pct($avb['pass']) . ' in één keer voor de AVB en ' . $pct($avd['pass']) . ' voor de AVD, over ' . number_format($avd['exams'], 0, ',', '.') . ' AVD-examens bij motorrijscholen.'],
        ['q' => 'Hoe snel kan ik een herexamen doen?', 'a' => 'Ben je gezakt voor de AVD, dan kun je op zijn vroegst na ' . $e['avd_retry_weeks'] . ' weken opnieuw. Wordt een examen afgebroken wegens gevaarlijk rijgedrag, dan wacht je op zijn vroegst 6 weken.'],
    ]]]);
@endphp

@section('title', 'Motorexamen: theorie, AVB en AVD uitgelegd | RevRace')
@section('description', 'Zo gaat het motorexamen: ' . $e['theory_questions'] . ' theorievragen, ' . $e['avb_tasks'] . ' AVB-oefeningen en een AVD-rit van ' . $e['avd_ride'] . ' minuten. Met de slagingspercentages van het CBR.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', route('guides.licence')], ['Examen', null]],
        'title' => 'Het motorexamen',
        'lead' => 'Eerst theorie, dan voertuigbeheersing op het terrein, dan de rit door het verkeer. Wat je per onderdeel moet laten zien, volgens het CBR.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Slaagt voor AVB', 'value' => $pct($avb['pass'])],
            ['label' => 'Slaagt voor AVD', 'value' => $pct($avd['pass'])],
            ['label' => 'Examengeld samen', 'value' => number_format($f['theory'] + $f['avb'] + $f['avd'], 2, ',', '.'), 'pre' => '€ '],
        ],
        'note' => 'Examencijfers CBR, ' . $period . '.',
        'jump' => [['Theorie', 'theorie'], ['AVB', 'avb'], ['AVD', 'avd'], ['Vragen', 'faq']],
    ])

    @include('guides._licence-nav', ['current' => 'examen'])

    <section class="chapter chapter--tight" id="theorie">
        <div class="wrap">
            <h2>1. Theorie-examen</h2>
            <div class="guide-cards guide-cards--facts">
                <article class="guide-card"><span class="guide-card__k">Vragen</span><h3>{{ $e['theory_questions'] }}</h3><p>Minimaal {{ $e['theory_pass'] }} goed om te slagen.</p></article>
                <article class="guide-card"><span class="guide-card__k">Tijd</span><h3>{{ $e['theory_minutes'] }} minuten</h3><p>Vanaf {{ $e['theory_age'] }} jaar. Kosten {{ $eur($f['theory']) }}.</p></article>
                <article class="guide-card"><span class="guide-card__k">Geldig</span><h3>{{ ucfirst($e['theory_valid']) }}</h3><p>Binnen die tijd haal je je praktijkexamens.</p></article>
            </div>
            <p class="guide-note">Bron: <a href="{{ $src['theorie'] }}" target="_blank" rel="noopener">CBR, hoe gaat het theorie-examen motor</a>.</p>
        </div>
    </section>

    <section class="chapter chapter--tight" id="avb">
        <div class="wrap">
            <h2>2. Voertuigbeheersing (AVB)</h2>
            <p class="lede">Op het examenterrein, in ongeveer {{ $e['avb_minutes'] }} minuten. Je laat {{ $e['avb_tasks'] }} oefeningen zien: uit elke groep één verplichte, en de examinator kiest er drie bij. {{ $e['avb_pass'] }} van de {{ $e['avb_tasks'] }} moeten goed. {{ $pct($avb['pass']) }} slaagt in één keer.</p>
            <div class="exam-clusters">
                @foreach($e['avb_clusters'] as $i => $c)
                    <div><b>Groep {{ $i + 1 }}</b><ul>@foreach($c as $j => $o)<li class="{{ $j === 0 ? 'is-must' : '' }}">{{ $o }}</li>@endforeach</ul></div>
                @endforeach
            </div>
            <p class="guide-note">Bron: <a href="{{ $src['avb'] }}" target="_blank" rel="noopener">CBR, oefeningen motorexamen voertuigbeheersing</a>. Kosten {{ $eur($f['avb']) }}.</p>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight" id="avd">
        <div class="wrap">
            <h2>3. Verkeersdeelneming (AVD)</h2>
            <ol class="guide-steps">
                <li><b>{{ $e['avd_minutes'] }} minuten in totaal</b><span>Waarvan de rit door het verkeer ongeveer {{ $e['avd_ride'] }} minuten duurt.</span></li>
                <li><b>De examinator rijdt achter je</b><span>In een eigen auto, met aanwijzingen via een ontvanger in je helm.</span></li>
                <li><b>Wat telt</b><span>Kijkgedrag, je plek op de weg, de verkeersregels en hoe je de motor in het verkeer beheerst.</span></li>
                <li><b>{{ $pct($avd['pass']) }} slaagt in één keer</b><span>Gezakt? Op zijn vroegst na {{ $e['avd_retry_weeks'] }} weken opnieuw. Je AVB mag niet ouder zijn dan {{ $e['avb_valid_for_avd'] }}.</span></li>
            </ol>
            <p class="guide-note" style="color:var(--paper-60)">Bron: <a style="color:var(--paper)" href="{{ $src['avd'] }}" target="_blank" rel="noopener">CBR, hoe gaat het motorexamen verkeersdeelneming</a>. Kosten {{ $eur($f['avd']) }}.</p>
        </div>
    </section>

    <section class="chapter chapter--tight" id="voorbereiden">
        <div class="wrap">
            <h2>Zo bereid je je voor</h2>
            <p class="lede">Geen trucs, wel een paar dingen die het verschil maken op de dag zelf.</p>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">Theorie</span><h3>Oefen met oefenexamens</h3><p>Ga pas op examen als je de oefenexamens haalt zonder te gokken. Twijfel je bij een vraag, zoek dan op waarom het antwoord klopt.</p></article>
                <article class="guide-card"><span class="guide-card__k">AVB</span><h3>Train de verplichte oefeningen</h3><p>De langzame slalom, de uitwijkoefening en de noodstop komen altijd terug. Oefen ze tot je er niet meer over nadenkt.</p></article>
                <article class="guide-card"><span class="guide-card__k">AVD</span><h3>Laat zien dat je kijkt</h3><p>De examinator rijdt achter je en ziet je ogen niet. Draai je hoofd duidelijk bij spiegels en dode hoek, zodat je kijkgedrag opvalt.</p></article>
                <article class="guide-card"><span class="guide-card__k">Rijschool</span><h3>Vraag om een proefexamen</h3><p>Een les in examenvorm laat zien waar je nog staat, en de echte dag voelt daarna minder nieuw.</p></article>
            </div>
            <p class="guide-note">Neem op de examendag een geldig identiteitsbewijs mee.</p>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap guide-cta">
            <div><b>Welke rijscholen slagen het vaakst?</b><span>Per provincie en per plaats, uit dezelfde CBR-cijfers.</span></div>
            <a class="btn btn--ghost" href="{{ route('guides.passrates') }}">Slagingspercentages per provincie</a>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Motorexamen: vragen', 'lead' => 'Over theorie, AVB, AVD en herexamens.'])
@endsection
