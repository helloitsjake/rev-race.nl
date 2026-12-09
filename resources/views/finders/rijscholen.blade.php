@extends('layouts.app')

@php
    /*
     * Motorrijschool zoeken (9-12-2026). Kaart en lijst zoals de motorzaken. Examencijfers uit CBR
     * Opleiderresultaten 2017/2018 (de laatste open versie): oud, dus overal met jaartal en een meldknop.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $groups = collect([
        ['title' => 'Kiezen', 'items' => [
            ['q' => 'Hoe kies ik een motorrijschool?', 'a' => 'Kijk naar de lesmotoren (rijd je op een A2-motor als je A2 haalt?), het oefenterrein voor de voertuigbeheersing, of je in een vaste groep of alleen les krijgt, en de pakketprijs inclusief examens. Vraag bij twee of drie rijscholen een offerte en een proefles.'],
            ['q' => 'Zegt het slagingspercentage iets?', 'a' => 'Een beetje. Bij weinig examens zegt het percentage weinig, daarom tonen we het pas vanaf ' . \App\Http\Controllers\FinderController::MIN_EXAMS . ' examens. Let op: de cijfers zijn van het CBR over juli 2017 tot juli 2018, de nieuwste open data die er is. Een rijschool kan sindsdien veranderd zijn.'],
            ['q' => 'Wat kost een motorrijbewijs?', 'a' => 'Het examengeld bij het CBR is in 2026 € 280,50 (theorie, AVB en AVD). Daar komen de lessen bij. Reken het uit op onze pagina over het motorrijbewijs.'],
        ]],
        ['title' => 'Over deze kaart', 'items' => [
            ['q' => 'Waar komen deze rijscholen vandaan?', 'a' => 'Uit de open examendata van het CBR (rijscholen die motorexamens afnamen) en uit OpenStreetMap. Een deel van de scholen hebben we op hun eigen website gecontroleerd. Mist er een of klopt er iets niet? Laat het ons weten via het contactformulier.'],
        ]],
    ]);
@endphp

@section('title', 'Motorrijschool zoeken: ' . $items->count() . ' motorrijscholen op de kaart | RevRace')
@section('description', 'Zoek een motorrijschool bij jou in de buurt: ' . $items->count() . ' rijscholen voor het motorrijbewijs op de kaart, ' . $withCbr . ' met examencijfers van het CBR. Typ je postcode en zie de dichtstbijzijnde.')
@section('bodyClass', 'home-photo')

@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
@endpush
@push('scripts')
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijbewijs', route('guides.licence')], ['Motorrijschool zoeken', null]],
        'title' => 'Motorrijschool zoeken',
        'lead' => 'Alle rijscholen voor het motorrijbewijs op de kaart. Typ je postcode en zie welke het dichtstbij zit.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Motorrijscholen', 'value' => $items->count()],
            ['label' => 'Met CBR-cijfers', 'value' => $withCbr],
            ['label' => 'Provincies', 'value' => 12],
        ],
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $items,
                'title' => 'Motorrijscholen in Nederland',
                'where' => 'in Nederland',
                'kindLabels' => ['official' => 'Met CBR-cijfers', 'motorzaak' => 'Overige motorrijscholen'],
                'noun' => ['motorrijschool', 'motorrijscholen'],
                'row' => 'platform._place-row',
                'credit' => 'Rijscholen: © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap-bijdragers</a> (ODbL) en examencijfers <a href="https://data.overheid.nl/dataset/cbr-opleiderresultaten" target="_blank" rel="noopener">CBR Opleiderresultaten 2017/2018</a> (CC-BY 4.0).',
            ])
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap guide-cta">
            <div><b>Nog geen idee wat het kost?</b><span>Examengeld, lessen en de 5 stappen naar je motorrijbewijs.</span></div>
            <a class="btn btn--primary" href="{{ route('guides.licence') }}">Motorrijbewijs halen</a>
        </div>
    </section>

    @include('partials.rijschool-lead', ['source' => 'motorrijscholen', 'title' => 'Wil je dat wij een rijschool voor je zoeken?'])

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Motorrijschool kiezen', 'lead' => 'Waar je op let, en waar de cijfers vandaan komen.'])
@endsection
