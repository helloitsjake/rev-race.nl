@extends('layouts.app')

@php
    /* Partneroverzicht via privélink (26-12-2026), zie PartnerDashboardController. */
    $nl = ['01' => 'januari', '02' => 'februari', '03' => 'maart', '04' => 'april', '05' => 'mei', '06' => 'juni', '07' => 'juli', '08' => 'augustus', '09' => 'september', '10' => 'oktober', '11' => 'november', '12' => 'december'];
    $mName = fn ($m) => $nl[substr($m, 5, 2)] . ' ' . substr($m, 0, 4);
    $cur = $rows[0];
    $pct = fn ($x) => round($x * 100) . '%';
    $clickLabel = $kind === 'school' ? 'Klik op proefles' : 'Kliks op website, route en bellen';
    $clicks = fn ($r) => $kind === 'school' ? ($r['proefles'] ?? 0) : ($r['clicks'] ?? 0);
    $views = fn ($r) => ($r['view'] ?? 0) + ($r['map'] ?? 0);
@endphp

@section('title', 'Overzicht ' . $name . ' | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="chapter chapter--tight pdash">
        <div class="wrap">
            <p class="eyebrow">Jouw overzicht op RevRace</p>
            @if($partner)<span class="partner-badge">@include('platform._verified-icon')RevRace-partner</span>@endif
            <h1 class="pdash__title">{{ $name }}</h1>
            <p class="lede">{{ $place }} · <a class="accent" href="{{ $url }}">Bekijk je pagina</a></p>

            <h2 class="pdash__h">Deze maand, {{ $mName($cur['month']) }}</h2>
            <div class="pdash__tiles">
                <div class="pdash__tile"><span>Weergaven van je pagina</span><b>{{ number_format($views($cur), 0, ',', '.') }}</b></div>
                <div class="pdash__tile"><span>{{ $clickLabel }}</span><b>{{ number_format($clicks($cur), 0, ',', '.') }}</b></div>
                <div class="pdash__tile is-hot"><span>{{ $kind === 'school' ? 'Proeflesaanvragen' : 'Proefritaanvragen' }}</span><b>{{ $cur['leads'] }}@if($included)<small> van {{ $included }} inbegrepen</small>@endif</b></div>
            </div>

            <div class="guide-table-wrap">
                <table class="guide-table">
                    <thead><tr><th>Maand</th><th class="num">Weergaven</th><th class="num">{{ $kind === 'school' ? 'Klik op proefles' : 'Kliks' }}</th><th class="num">Aanvragen</th></tr></thead>
                    <tbody>
                        @foreach($rows as $r)
                            <tr><td>{{ ucfirst($mName($r['month'])) }}</td><td class="num">{{ number_format($views($r), 0, ',', '.') }}</td><td class="num">{{ $clicks($r) }}</td><td class="num">{{ $r['leads'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="guide-note">Weergaven tellen we zelf, zonder cookies: één keer per bezoeker per sessie. Aanvragen zijn alle aanvragen die we naar jullie doorstuurden.</p>

            @if($kind === 'school' && ! empty($avd))
                <h2 class="pdash__h">Jullie examencijfers</h2>
                <div class="guide-cards guide-cards--facts">
                    <article class="guide-card"><span class="guide-card__k">Praktijkexamen (AVD)</span><h3>{{ $pct($avd['pass']) }} geslaagd</h3><p>{{ $avd['exams'] }} examens{{ $avd['loc_avg'] !== null ? '; gemiddeld op jullie examenlocaties ' . $pct($avd['loc_avg']) : '' }}.</p></article>
                    <article class="guide-card"><span class="guide-card__k">Landelijk</span><h3>{{ $pct($national) }} geslaagd</h3><p>Alle motorrijscholen samen, gewogen naar het aantal examens.</p></article>
                    @if($rank)<article class="guide-card"><span class="guide-card__k">In {{ $province }}</span><h3>Nummer {{ $rank['rank'] }} van {{ $rank['of'] }}</h3><p>Op slagingspercentage, van de scholen met minstens 10 examens.</p></article>@endif
                </div>
            @endif

            <div class="guide-cta">
                <div><b>Vragen of iets aanpassen?</b><span>Mail naar hello@rev-race.nl, dan helpen we je verder.</span></div>
                @if(! $partner)<a class="btn btn--red" href="{{ $kind === 'school' ? route('schools.join', ['pakket' => 'partner']) . '#aanmelden' : route('shops.join') }}">Bekijk de pakketten</a>@endif
            </div>
        </div>
    </section>
@endsection
