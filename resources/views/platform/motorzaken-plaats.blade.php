@extends('layouts.app')

@php
    /*
     * Motorzaak per plaats (7-12-2026). Zoekterm "motorzaak {plaats}" (Ahrefs: Rotterdam, Amsterdam,
     * Groningen 250 per maand, Utrecht 200). De zaken in de plaats plus die binnen 20 km, op de kaart
     * en gesorteerd op afstand tot het centrum. Pagina alleen bij minimaal PlatformData::MIN_CITY zaken.
     */
    $c = $city['city'];
    $P = \App\Support\PlatformData::PROVINCES;
    $all = $shops->map(fn ($d) => $d + ['km' => \App\Support\PlatformData::km($city, $d)])->sortBy('km')->concat($nearby)->values();
    $brands = $all->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc();
    $official = $shops->where('official', true);
    $faqGroups = \App\Support\DealerFaq::city($city, $province, $shops, $nearby, $circuit);
    $names = $shops->pluck('name')->take(3)->implode(', ');
    // Eigen alinea per plaats (9-12-2026): plaatspagina's leken voor 60% op elkaar.
    $kindCount = $shops->countBy(fn ($d) => $d['official'] ? 'official' : (($d['type'] ?? '') === 'werkplaats' ? 'werkplaats' : 'motorzaak'));
    $saturday = $shops->filter(fn ($d) => ! empty($d['opening_hours']) && preg_match('/(Sa|Mo-Su|Fr-Sa|Th-Sa|We-Sa|Tu-Sa|Mo-Sa)\b[^;]*\d/', $d['opening_hours']) && ! preg_match('/Sa[^;]*off/', $d['opening_hours']))->count();
    $topBrand = $shops->flatMap(fn ($d) => $d['brands'] ?? [])->countBy()->sortDesc();
    $cityFacts = array_values(array_filter([
        'In ' . $c . ' zelf zitten ' . collect(['official' => 'officiële dealer', 'motorzaak' => 'motorzaak', 'werkplaats' => 'werkplaats'])
            ->filter(fn ($l, $k) => ($kindCount[$k] ?? 0) > 0)
            ->map(fn ($l, $k) => $kindCount[$k] . ' ' . ($kindCount[$k] > 1 ? ['official' => 'officiële dealers', 'motorzaak' => 'motorzaken', 'werkplaats' => 'werkplaatsen'][$k] : $l))
            ->values()->join(', ', ' en ') . '.',
        $saturday ? $saturday . ' daarvan ' . ($saturday > 1 ? 'zijn' : 'is') . ' volgens OpenStreetMap ook op zaterdag open.' : null,
        $topBrand->isNotEmpty() && $topBrand->first() > 1 ? $topBrand->keys()->first() . ' is het merk met de meeste dealers in de plaats (' . $topBrand->first() . ').' : null,
        $nearby->isNotEmpty() ? 'De dichtstbijzijnde zaak buiten ' . $c . ' is ' . $nearby->first()['name'] . ' in ' . $nearby->first()['city'] . ', op ' . max(1, round($nearby->first()['km'])) . ' kilometer.' : null,
    ]));
@endphp

@php
    // 20-12-2026: passend gemaakt (description was tot 200 tekens) en "1 zaken" gerepareerd.
    $nZaken = \App\Support\SeoText::count($shops->count(), 'zaak', 'zaken');
    $nOfficial = $official->count() ? ', waarvan ' . \App\Support\SeoText::count($official->count(), 'officiële dealer', 'officiële dealers') : '';
    $nNear = $nearby->count() ? ' en ' . $nearby->count() . ' binnen 20 km' : '';
@endphp
@section('title', \App\Support\SeoText::title([
    'Motorzaak ' . $c . ': ' . $nZaken . ($nearby->count() ? ' + ' . $nearby->count() . ' in de buurt' : '') . ' op de kaart',
    'Motorzaak ' . $c . ': ' . $nZaken . ($nearby->count() ? ' + ' . $nearby->count() . ' in de buurt' : ''),
    'Motorzaak ' . $c . ': ' . $nZaken,
]))
@section('description', \App\Support\SeoText::description([
    'Motorzaak in ' . $c . ' zoeken? ' . \App\Support\SeoText::count($shops->count(), 'motorzaak', 'motorzaken') . ' in ' . $c . $nOfficial . $nNear . '. Met adres, route en openingstijden' . ($brands->count() ? ', dealers van ' . $brands->keys()->take(3)->implode(', ') : '') . '.',
    'Motorzaak in ' . $c . ' zoeken? ' . \App\Support\SeoText::count($shops->count(), 'motorzaak', 'motorzaken') . ' in ' . $c . $nOfficial . $nNear . '. Met adres, route en openingstijden.',
    \App\Support\SeoText::count($shops->count(), 'motorzaak', 'motorzaken') . ' in ' . $c . $nNear . ', met adres, route en openingstijden.',
]))
@section('bodyClass', 'home-photo')

@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => 'Motorzaken in ' . $c,
    'numberOfItems' => $shops->count(),
    'itemListElement' => $shops->values()->map(fn ($d, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => \App\Support\PlatformData::shopUrl($d), 'name' => $d['name']])->all(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@push('scripts')
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorzaken', route('platform.dealers')], [$province, route('platform.dealers.province', $city['province_slug'])], [$c, null]],
        'title' => 'Motorzaak ' . $c,
        'lead' => $shops->count() . ' motorzaken in ' . $c . ' en nog ' . $nearby->count() . ' binnen 20 kilometer' . ($official->count() ? ', met officiële dealers van ' . $official->flatMap(fn ($s) => $s['brands'])->unique()->take(4)->implode(', ') : '') . '. Schuif over de kaart of typ je postcode.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400, 2000], 'pos' => '40% 40%', 'ratio' => .893],
        'stats' => [
            ['label' => 'In ' . (mb_strlen($c) > 12 ? 'de plaats' : $c), 'value' => $shops->count()],
            ['label' => 'Binnen 20 km', 'value' => $nearby->count()],
            ['label' => 'Merken', 'value' => $brands->count()],
        ],
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $all,
                'title' => 'Motorzaken in en rond ' . $c,
                'where' => 'in en rond ' . $c,
                'origin' => ['lat' => $city['lat'], 'lon' => $city['lon'], 'label' => 'centrum ' . $c],
                'fit' => true,
            ])
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap">
            <div class="shopfacts">
                <h2>Motorrijden vanuit {{ $c }}</h2>
                @if($cityFacts)<p class="shopfacts__lead">{{ implode(' ', $cityFacts) }}</p>@endif
                <div class="shopfacts__grid">
                    @if($circuit)
                        <a class="shopfacts__cell" href="{{ $circuit['listed'] ? route('platform.trackdays.circuit', $circuit['slug']) : route('platform.trackdays') }}">
                            <span>Dichtstbijzijnde circuit</span>
                            <b>{{ $circuit['name'] }}</b>
                            <small>ongeveer {{ round($circuit['km'] / 5) * 5 }} km hemelsbreed · trackdays bekijken</small>
                        </a>
                    @endif
                    @if($mrb)
                        <a class="shopfacts__cell" href="{{ route('platform.costs') }}">
                            <span>Wegenbelasting {{ $province }}</span>
                            <b>vanaf € {{ number_format($mrb, 2, ',', '.') }}</b>
                            <small>per kwartaal · reken je motor door</small>
                        </a>
                    @endif
                    <a class="shopfacts__cell" href="{{ route('simulation.index') }}">
                        <span>Voor je naar de zaak gaat</span>
                        <b>Vergelijk twee motoren</b>
                        <small>race ze tegen elkaar, droog en nat</small>
                    </a>
                </div>
                @if($otherCities->isNotEmpty())
                    <nav class="shopfacts__cities" aria-label="Motorzaken in plaatsen in de buurt">
                        <span>Ook in de buurt</span>
                        @foreach($otherCities as $o)
                            <a href="{{ route('platform.dealers.city', [$o['province_slug'], $o['slug']]) }}">Motorzaak {{ $o['city'] }} <small>{{ round($o['km']) }} km</small></a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Motorzaak ' . $c, 'lead' => 'Wat je wilt weten voor je langsgaat.'])
@endsection
