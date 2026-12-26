@extends('layouts.app')

@php
    /*
     * Rijschool kiezen en motorlessen (26-12-2026, "motorrijles" 1.100 per maand). Eigen data: beste
     * scholen per provincie uit de CBR-cijfers. Feit van cbr.nl: aantal lessen verschilt per leerling.
     */
    $pct = fn ($x) => round($x * 100) . '%';
    $src = $exam['sources'];
    $groups = collect([['title' => 'Motorlessen', 'items' => [
        ['q' => 'Hoeveel motorlessen heb ik nodig?', 'a' => 'Daar is geen vast aantal voor; volgens het CBR verschilt het per type leerling. Veel rijscholen noemen 20 tot 25 lessen voor een beginner. Wie al jaren autorijdt, heeft vaak minder nodig.'],
        ['q' => 'Vanaf welke leeftijd mag ik motorles nemen?', 'a' => 'Het theorie-examen mag vanaf ' . $exam['theory_age'] . ' jaar. Praktijkexamen doe je volgens het CBR voor A1 vanaf ' . $exam['ages']['A1'] . ', voor A2 vanaf ' . $exam['ages']['A2'] . ' en voor A vanaf ' . $exam['ages']['A'] . ' jaar.'],
        ['q' => 'Hoe kies ik een goede motorrijschool?', 'a' => 'Kijk naar het slagingspercentage voor de AVD naast het gemiddelde op dezelfde examenlocatie, vraag naar de lesmotoren (een A2-motor als je voor A2 gaat) en maak een proefles. Landelijk slaagt ' . $pct($avd['pass']) . ' in één keer voor de AVD.'],
    ]]]);
    $top = collect($avd['provinces'])->map(fn ($p, $name) => ['name' => $name, 'school' => $p['top'][0] ?? null])->filter(fn ($r) => $r['school']);
@endphp

@section('title', 'Motorrijles en een motorrijschool kiezen | RevRace')
@section('description', 'Motorrijles nemen: zo kies je een rijschool op slagingspercentage, lesmotor en proefles. Met de best scorende motorrijschool per provincie volgens het CBR.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', route('guides.licence')], ['Rijschool en lessen', null]],
        'title' => 'Motorrijles: zo kies je een rijschool',
        'lead' => 'Het aantal lessen verschilt per leerling. De rijschool die je kiest, bepaalt hoeveel je er nodig hebt en hoe groot de kans is dat je in één keer slaagt.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Motorrijscholen in de cijfers', 'value' => $avd['schools']],
            ['label' => 'Slaagt landelijk (AVD)', 'value' => $pct($avd['pass'])],
            ['label' => 'Provincies', 'value' => count($avd['provinces'])],
        ],
        'note' => 'Examencijfers CBR, ' . $period . '.',
    ])

    @include('guides._licence-nav', ['current' => 'lessen'])

    <section class="chapter chapter--tight">
        <div class="wrap">
            <h2>Drie dingen om op te letten</h2>
            <div class="guide-cards">
                <article class="guide-card is-hot"><span class="guide-card__k">1 · Cijfers</span><h3>Slagingspercentage</h3><p>Vergelijk het percentage voor de AVD met het gemiddelde op dezelfde examenlocatie. Pas bij genoeg examens zegt het iets; wij tonen het vanaf 10.</p></article>
                <article class="guide-card"><span class="guide-card__k">2 · Motor</span><h3>De lesmotor</h3><p>Ga je voor A2, vraag dan of je op een A2-motor lest en examen doet. Vraag ook naar de zithoogte als je kleiner bent.</p></article>
                <article class="guide-card"><span class="guide-card__k">3 · Gevoel</span><h3>Proefles</h3><p>Een proefles laat zien of het klikt met de instructeur. Vraag meteen naar de prijs per les en naar pakketten.</p></article>
            </div>
            <p class="guide-note">Het aantal lessen verschilt per type leerling, aldus het <a href="{{ $src['lessen'] }}" target="_blank" rel="noopener">CBR</a>.</p>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <h2>Hoogste slagingspercentage per provincie</h2>
            <p class="lede">Van de scholen met minstens 20 motorexamens (AVD) in {{ $period }}.</p>
            <div class="guide-table-wrap">
                <table class="guide-table">
                    <thead><tr><th>Provincie</th><th>Motorrijschool</th><th class="num">Geslaagd</th><th class="num">Examens</th></tr></thead>
                    <tbody>
                        @foreach($top as $r)
                            <tr><td>{{ $r['name'] }}</td><td><a href="{{ \App\Support\DrivingSchools::url($r['school']) }}">{{ $r['school']['name'] }}</a>, {{ $r['school']['city'] }}</td><td class="num">{{ $pct($r['school']['motor']['AVD']['pass']) }}</td><td class="num">{{ $r['school']['motor']['AVD']['exams'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="guide-note">Alle cijfers per provincie op <a href="{{ route('guides.passrates') }}">slagingspercentages motorrijscholen</a>. Volgorde op percentage, nooit te koop.</p>
        </div>
    </section>

    @include('partials.rijschool-lead', ['source' => 'motorrijbewijs/lessen', 'title' => 'Proefles? Wij zoeken een motorrijschool bij jou in de buurt'])

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Motorrijles: vragen', 'lead' => 'Over aantal lessen, leeftijd en kiezen.'])
@endsection
