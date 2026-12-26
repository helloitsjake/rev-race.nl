@extends('layouts.app')

@php
    /*
     * Verkooppagina per school (plan 2027, 26-12-2026), zie SchoolPartnerController::pitch. Noindex.
     * Kern: hun eigen slagingspercentage naast het gemiddelde op hun examenlocaties en landelijk.
     */
    $s = $school;
    $short = trim(preg_replace('/^.*\bt\.?h\.?o\.?d\.?n\.?\s*/i', '', $s['name'])) ?: $s['name'];
    $pct = fn ($x) => round($x * 100) . '%';
    $bars = array_values(array_filter([
        $avd ? ['label' => $short, 'v' => $avd['pass'], 'me' => true] : null,
        $avd && $avd['loc_avg'] !== null ? ['label' => 'Gemiddeld op jullie examenlocaties', 'v' => $avd['loc_avg']] : null,
        ['label' => 'Landelijk, alle motorrijscholen', 'v' => $totals['pass']],
    ]));
    $above = $avd && $avd['pass'] >= ($avd['loc_avg'] ?? $totals['pass']);
    $join = route('schools.join', ['nr' => $s['rijschoolnummer']]);
@endphp

@section('title', $short . ' op RevRace: jullie cijfers en de pakketten | RevRace')
@section('description', 'Zo staat ' . $short . ' op RevRace: het slagingspercentage voor de motor naast het gemiddelde, en hoe je aanvragen van motorleerlingen krijgt.')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter chapter--tight">
        <div class="wrap">
            <p class="eyebrow">Voor {{ $s['name'] }}</p>
            <h1 class="spitch__title">Zo staat {{ $short }} op RevRace</h1>
            <p class="lede">
                Elke motorrijschool staat op RevRace met de examencijfers van het CBR. Motorrijders die hun rijbewijs willen halen, vergelijken daar scholen bij hen in de buurt.
                @if($nearby) Binnen {{ config('leads.default_radius_km') }} km van {{ $s['city'] }} zitten nog {{ $nearby }} andere motorrijscholen.@endif
            </p>

            @if($avd)
                <div class="spitch__compare" role="img" aria-label="Slagingspercentage praktijkexamen motor: {{ $short }} {{ $pct($avd['pass']) }}, landelijk {{ $pct($totals['pass']) }}">
                    @foreach($bars as $b)
                        <div class="spitch__row{{ ! empty($b['me']) ? ' is-me' : '' }}">
                            <span class="spitch__label">{{ $b['label'] }}</span>
                            <span class="spitch__bar"><i style="--w: {{ round($b['v'] * 100, 1) }}%"></i></span>
                            <b class="spitch__val">{{ $pct($b['v']) }}</b>
                        </div>
                    @endforeach
                </div>
                <p class="guide-note">Geslaagd in één keer voor het praktijkexamen verkeersdeelneming (AVD), {{ $avd['exams'] }} examens van jullie school. CBR, zelfde meetperiode voor alle scholen.</p>
                <div class="guide-cards guide-cards--facts" style="margin-top:20px">
                    <article class="guide-card{{ $above ? ' is-hot' : '' }}"><span class="guide-card__k">Wat bezoekers zien</span><h3>{{ $above ? 'Boven het gemiddelde' : 'Onder het gemiddelde' }}</h3><p>Op jullie pagina en in de vinder staat het percentage naast het gemiddelde op dezelfde examenlocaties.</p></article>
                    @if($rank)<article class="guide-card"><span class="guide-card__k">In {{ $s['province'] }}</span><h3>Nummer {{ $rank['rank'] }} van {{ $rank['of'] }}</h3><p>Op slagingspercentage, van de scholen met minstens 10 examens.</p></article>@endif
                    @if($avb)<article class="guide-card"><span class="guide-card__k">Voertuigbeheersing (AVB)</span><h3>{{ $pct($avb['pass']) }} geslaagd</h3><p>{{ $avb['exams'] }} examens{{ $avb['loc_avg'] !== null ? '; gemiddeld ' . $pct($avb['loc_avg']) : '' }}.</p></article>@endif
                </div>
            @else
                <p class="guide-note">Jullie hadden in de meetperiode minder dan 10 motorexamens. Dan tonen we geen percentage, want dat zegt bij zo weinig examens te weinig.</p>
            @endif

            <div class="guide-cta">
                <div><b>Bekijk jullie pagina</b><span>Zo zien motorleerlingen {{ $short }} op RevRace{{ $views ? '; deze maand ' . $views . ' keer bekeken' : '' }}.</span></div>
                <a class="btn btn--ghost" href="{{ \App\Support\DrivingSchools::url($s) }}">Naar jullie pagina</a>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight" id="pakketten">
        <div class="wrap">
            <h2>{{ $isPartner ? 'Jullie doen al mee' : 'Nieuwe motorleerlingen via RevRace' }}</h2>
            <p class="lede">Jullie pagina blijft altijd gratis. Wil je aanvragen van motorleerlingen uit jullie regio, dan betaal je per aanvraag, de eerste is gratis. Bovenaan staan in jullie regio is een losse keuze. Bedragen exclusief btw.</p>
            @include('partials.school-plans', ['join' => $join])
        </div>
    </section>
@endsection
