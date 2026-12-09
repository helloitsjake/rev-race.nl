@extends('layouts.app')

@php
    /*
     * Theorie-dagcursus motor (9-12-2026). Locaties van aanbieders (van hun eigen sites) en de CBR-
     * examencentra. Veel aanbieders noemen alleen de plaats; het exacte lesadres krijg je na boeking.
     */
    $eur = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
    $dayProviders = $providers->whereIn('type', ['dagcursus_examen', 'dagcursus'])->sortBy(fn ($p) => $p['price_from'] ?? 999)->values();
    $groups = collect([
        ['title' => 'Cursus', 'items' => [
            ['q' => 'Wat is een theorie-dagcursus motor?', 'a' => 'Je krijgt op één dag de stof voor het theorie-examen motor, vaak met oefenexamens. Bij een dagcursus met examen doe je aan het eind van dezelfde dag het theorie-examen bij het CBR. Dat is snel, maar alleen als je de basis al een beetje kent.'],
            ['q' => 'Wat kost een theorie-dagcursus?', 'a' => ($priceMin ? 'De goedkoopste dagcursus op deze kaart begint bij ' . $eur($priceMin) . ' (prijzen van 9 december 2026). ' : '') . 'Het examengeld van het CBR (€ 50,50 in 2026) komt daar bijna altijd bij. Kijk op de site van de aanbieder wat er precies inbegrepen is.'],
            ['q' => 'Waar doe ik het theorie-examen?', 'a' => 'Bij een CBR-examencentrum. Op de kaart staan ze als CBR-examencentrum. Veel dagcursussen zitten in de buurt van zo\'n centrum.'],
        ]],
        ['title' => 'Over deze kaart', 'items' => [
            ['q' => 'Waarom staat er soms geen adres bij?', 'a' => 'Veel aanbieders zetten hun lesadressen niet online: je krijgt het adres na het boeken. Dan tonen we de plaats.'],
        ]],
    ]);
@endphp

@section('title', 'Theorie dagcursus motor: ' . $dayProviders->count() . ' aanbieders in ' . $cities . ' plaatsen | RevRace')
@section('description', 'Motortheorie in 1 dag: ' . $dayProviders->count() . ' aanbieders van een theorie-dagcursus motor op de kaart, in ' . $cities . ' plaatsen' . ($priceMin ? ', vanaf ' . $eur($priceMin) : '') . '. Met de CBR-examencentra en online cursussen.')
@section('bodyClass', 'home-photo')

@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
@endpush
@push('scripts')
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', route('guides.licence')], ['Theorie dagcursus motor', null]],
        'title' => 'Theorie dagcursus motor',
        'lead' => 'Motortheorie in één dag, vaak met het examen aan het eind. Alle aanbieders en CBR-examencentra op de kaart.',
        'photo' => ['base' => 'images/pagina/kennis', 'widths' => [800, 1400, 2000], 'pos' => '50% 50%'],
        'stats' => array_values(array_filter([
            ['label' => 'Aanbieders', 'value' => $dayProviders->count()],
            ['label' => 'Plaatsen', 'value' => $cities],
            $priceMin ? ['label' => 'Vanaf', 'value' => (int) $priceMin, 'pre' => '€ '] : null,
        ])),
        'note' => 'Prijzen gecontroleerd op 9 december 2026',
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $items,
                'title' => 'Theoriecursussen en examencentra',
                'where' => 'in Nederland',
                'kindLabels' => ['official' => 'Dagcursus met examen', 'werkplaats' => 'Dagcursus', 'motorzaak' => 'CBR-examencentrum'],
                'noun' => ['locatie', 'locaties'],
                'row' => 'platform._place-row',
                'credit' => 'Locaties en prijzen van de sites van de aanbieders (9 december 2026); examencentra van cbr.nl.',
            ])
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <h2>Aanbieders naast elkaar</h2>
            <p class="lede">Gesorteerd op vanaf-prijs. Controleer wat er inbegrepen is: het CBR-examengeld komt er bijna altijd bij.</p>
            <div class="guide-table-wrap">
                <table class="guide-table">
                    <thead><tr><th>Aanbieder</th><th>Soort</th><th class="num">Locaties</th><th class="num">Vanaf</th></tr></thead>
                    <tbody>
                    @foreach($dayProviders as $p)
                        <tr><td><a href="{{ $p['website'] }}" target="_blank" rel="noopener nofollow">{{ $p['name'] }}</a></td><td>{{ $p['type'] === 'dagcursus_examen' ? 'Met examen' : 'Zonder examen' }}</td><td class="num">{{ count($p['locations'] ?? []) }}</td><td class="num">{{ $p['price_from'] ? $eur($p['price_from']) : 'op aanvraag' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($online->isNotEmpty())
                <h3 style="margin-top:28px">Liever online leren?</h3>
                <p class="guide-note">{{ $online->count() }} aanbieders van online cursussen: @foreach($online as $o)<a href="{{ $o['website'] }}" target="_blank" rel="noopener nofollow">{{ $o['name'] }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach</p>
            @endif
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap guide-cta">
            <div><b>Theorie gehaald? Dan de praktijk.</b><span>Zoek een motorrijschool bij jou in de buurt.</span></div>
            <a class="btn btn--primary" href="{{ route('finders.schools') }}">Motorrijschool zoeken</a>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Theorie dagcursus motor', 'lead' => 'Over de cursus, de prijs en het examen.'])
@endsection
