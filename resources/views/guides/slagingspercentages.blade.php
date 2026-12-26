@extends('layouts.app')

@php
    /*
     * Datapagina slagingspercentages motorrijscholen (plan 2027, 26-12-2026): eigen analyse van de
     * CBR-examencijfers per provincie, voor bezoekers, pers en links. Gewogen naar aantal examens.
     */
    $pct = fn ($x, $d = 0) => number_format($x * 100, $d, ',', '') . '%';
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $rows = collect($avd['provinces'])->map(fn ($p, $name) => $p + ['name' => $name, 'avb' => $avb['provinces'][$name]['pass'] ?? null])->sortByDesc('pass')->values();
    $best = $rows->first();
    $worst = $rows->last();
    $max = $rows->max('pass');
    $year = substr($period, -4) ?: '2026';
    $groups = collect([['title' => 'Slagingspercentages', 'items' => [
        ['q' => 'Hoeveel procent slaagt in één keer voor het motorexamen?', 'a' => 'Van de ' . $num($avd['exams']) . ' praktijkexamens verkeersdeelneming (AVD) bij motorrijscholen slaagde ' . $pct($avd['pass'], 1) . ' in één keer. Voor de voertuigbeheersing (AVB) was dat ' . $pct($avb['pass'], 1) . '. Cijfers van het CBR, ' . $period . '.'],
        ['q' => 'In welke provincie slagen de meeste motorrijders?', 'a' => 'In ' . $best['name'] . ': ' . $pct($best['pass'], 1) . ' slaagde in één keer voor de AVD. Het laagste percentage had ' . $worst['name'] . ' met ' . $pct($worst['pass'], 1) . '.'],
        ['q' => 'Hoe zijn deze cijfers berekend?', 'a' => 'We tellen per provincie alle AVD-examens van motorrijscholen op en wegen het slagingspercentage van elke school naar zijn aantal examens. De provincie is die van het adres van de rijschool, niet die van het examencentrum.'],
        ['q' => 'Mag ik deze cijfers gebruiken?', 'a' => 'Ja, met bronvermelding: RevRace, op basis van CBR-examencijfers (' . $period . '), met een link naar deze pagina.'],
    ]]]);
@endphp

@section('title', 'Slagingspercentage motorrijscholen ' . $year . ' per provincie | RevRace')
@section('description', 'Landelijk slaagt ' . $pct($avd['pass']) . ' in één keer voor het motorexamen (AVD). Per provincie van ' . $pct($worst['pass']) . ' tot ' . $pct($best['pass']) . ', uit ' . $num($avd['exams']) . ' CBR-examens.')
@section('bodyClass', 'home-photo')

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'Dataset',
        'name' => 'Slagingspercentage motorrijscholen per provincie ' . $year,
        'description' => 'Slagingspercentages voor het praktijkexamen motor (AVD en AVB) per provincie, gewogen naar aantal examens, op basis van CBR-examencijfers ' . $period . '.',
        'url' => route('guides.passrates'), 'creator' => ['@type' => 'Organization', 'name' => 'RevRace', 'url' => url('/')],
        'isBasedOn' => 'https://www.cbr.nl', 'temporalCoverage' => $period, 'spatialCoverage' => 'Nederland', 'inLanguage' => 'nl',
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', route('guides.licence')], ['Slagingspercentages', null]],
        'title' => 'Slagingspercentage motorrijscholen ' . $year,
        'lead' => 'Hoeveel motorrijders slagen in één keer, per provincie. Onze analyse van ' . $num($avd['exams']) . ' praktijkexamens bij het CBR.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Slaagt landelijk (AVD)', 'value' => $pct($avd['pass'], 1)],
            ['label' => 'Slaagt landelijk (AVB)', 'value' => $pct($avb['pass'], 1)],
            ['label' => 'Motorrijscholen', 'value' => $avd['schools']],
        ],
        'note' => 'CBR-examencijfers, ' . $period . '. Analyse RevRace.',
        'jump' => [['Per provincie', 'provincies'], ['Werkwijze', 'faq']],
    ])

    @include('guides._licence-nav', ['current' => 'cijfers'])

    <section class="chapter chapter--tight" id="provincies">
        <div class="wrap">
            <h2>Per provincie</h2>
            <p class="lede">{{ $best['name'] }} scoort het hoogst met {{ $pct($best['pass'], 1) }}, {{ $worst['name'] }} het laagst met {{ $pct($worst['pass'], 1) }}. Het verschil is {{ number_format(($best['pass'] - $worst['pass']) * 100, 1, ',', '') }} procentpunt.</p>
            <div class="spitch__compare" style="background:var(--asphalt)">
                @foreach($rows as $r)
                    <div class="spitch__row{{ $loop->first ? ' is-me' : '' }}">
                        <span class="spitch__label">{{ $r['name'] }}</span>
                        <span class="spitch__bar"><i style="--w: {{ round($r['pass'] / $max * 100, 1) }}%"></i></span>
                        <b class="spitch__val">{{ $pct($r['pass']) }}</b>
                    </div>
                @endforeach
            </div>
            <div class="guide-table-wrap">
                <table class="guide-table">
                    <thead><tr><th>Provincie</th><th class="num">AVD geslaagd</th><th class="num">AVB geslaagd</th><th class="num">AVD-examens</th><th class="num">Scholen</th></tr></thead>
                    <tbody>
                        @foreach($rows as $r)
                            <tr><td>{{ $r['name'] }}</td><td class="num">{{ $pct($r['pass'], 1) }}</td><td class="num">{{ $r['avb'] !== null ? $pct($r['avb'], 1) : '-' }}</td><td class="num">{{ $num($r['exams']) }}</td><td class="num">{{ $r['schools'] }}</td></tr>
                        @endforeach
                        <tr><td><b>Nederland</b></td><td class="num"><b>{{ $pct($avd['pass'], 1) }}</b></td><td class="num"><b>{{ $pct($avb['pass'], 1) }}</b></td><td class="num"><b>{{ $num($avd['exams']) }}</b></td><td class="num"><b>{{ $avd['schools'] }}</b></td></tr>
                    </tbody>
                </table>
            </div>
            <p class="guide-note">Geslaagd in één keer, gewogen naar aantal examens per school. Provincie van de rijschool. Bron: CBR-examencijfers {{ $period }}; analyse RevRace.</p>
            <div class="guide-cta">
                <div><b>De cijfers van jouw rijschool?</b><span>Elke motorrijschool heeft een eigen pagina met haar percentages.</span></div>
                <a class="btn btn--red" href="{{ route('finders.schools') }}">Zoek een motorrijschool</a>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Over deze cijfers', 'lead' => 'Werkwijze en gebruik.'])
@endsection
