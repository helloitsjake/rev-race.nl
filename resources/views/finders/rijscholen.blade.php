@extends('layouts.app')

@php
    /*
     * Motorrijschool zoeken (9-12-2026). Kaart en lijst zoals de motorzaken. Rijscholen en examencijfers uit
     * de Rijschoolzoeker van het CBR (alleen scholen met motorexamens in de meetperiode), elk kwartaal te verversen.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $groups = collect([
        ['title' => 'Kiezen', 'items' => [
            ['q' => 'Hoe kies ik een motorrijschool?', 'a' => 'Kijk naar de lesmotoren (rijd je op een A2-motor als je A2 haalt?), het oefenterrein voor de voertuigbeheersing, of je in een vaste groep of alleen les krijgt, en de pakketprijs inclusief examens. Vraag bij twee of drie rijscholen een offerte en een proefles.'],
            ['q' => 'Wat betekenen AVB en AVD bij een rijschool?', 'a' => 'AVB is het examen voertuigbeheersing, AVD het examen verkeersdeelneming. Bij elke school tonen we hoeveel procent van de kandidaten het AVD-examen in één keer haalde, en het gemiddelde van de examenlocaties waar die school examens afneemt. "Boven gemiddeld" betekent dat de school het minstens zo goed doet als dat gemiddelde.'],
            ['q' => 'Zegt het slagingspercentage alles?', 'a' => 'Nee. Bij weinig examens zegt het weinig, daarom tonen we het pas vanaf ' . \App\Http\Controllers\FinderController::MIN_EXAMS . ' examens. Een school die vooral mensen opleidt die al jaren autorijden, haalt makkelijker een hoog percentage. Gebruik het als één van de dingen waar je op let, naast de lesmotoren, de prijs en een proefles.'],
            ['q' => 'Wat kost een motorrijbewijs?', 'a' => 'Het examengeld bij het CBR is in 2026 € 280,50 (theorie, AVB en AVD). Daar komen de lessen bij. Reken het uit op onze pagina over het motorrijbewijs.'],
        ]],
        ['title' => 'Over deze kaart', 'items' => [
            ['q' => 'Waar komen deze rijscholen en cijfers vandaan?', 'a' => 'Uit de Rijschoolzoeker van het CBR, meetperiode ' . $period . '. We tonen alleen rijscholen die in die periode motorexamens hadden. Het CBR ververst de cijfers elk kwartaal, wij daarna ook. Een deel van de scholen toont geen straatadres; die staan op de kaart in het midden van hun woonplaats.'],
        ]],
    ]);
@endphp

@section('title', 'Motorrijschool zoeken: ' . $items->count() . ' motorrijscholen op de kaart | RevRace')
@section('description', 'Zoek een motorrijschool bij jou in de buurt: ' . $items->count() . ' rijscholen met motorexamens op de kaart, met het actuele slagingspercentage van het CBR per school. Typ je postcode en zie de dichtstbijzijnde.')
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
        'lead' => 'Alle rijscholen voor het motorrijbewijs op de kaart, eerlijk vergeleken op de cijfers van het CBR. Typ je postcode en zie welke het dichtstbij zit. Twijfel je, dan helpen wij je kiezen.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Motorrijscholen', 'value' => $items->count()],
            ['label' => 'Boven gemiddeld', 'value' => $above],
            ['label' => 'AVD-examens', 'value' => number_format($exams, 0, ',', '.')],
        ],
        'note' => 'CBR-cijfers, meetperiode ' . $period,
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $items,
                'title' => 'Motorrijscholen in Nederland',
                'where' => 'in Nederland',
                'kindLabels' => ['official' => 'Boven gemiddeld', 'motorzaak' => 'Overige motorrijscholen'],
                'noun' => ['motorrijschool', 'motorrijscholen'],
                'row' => 'platform._place-row',
                'credit' => 'Rijscholen en examencijfers: <a href="https://www.cbr.nl" target="_blank" rel="noopener">CBR Rijschoolzoeker</a>, meetperiode ' . e($period) . '.',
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

    <section class="chapter chapter--tight">
        <div class="wrap guide-cta">
            <div><b>Heb je een motorrijschool?</b><span>Ontvang exclusieve aanvragen van motorleerlingen uit jouw regio. De eerste is gratis, daarna € {{ config('leads.price') }} per aanvraag.</span></div>
            <a class="btn btn--ghost" href="{{ route('schools.join') }}">Voor rijscholen</a>
        </div>
    </section>

    {{-- 20-12-2026: elke plaats met een motorrijschool heeft een eigen pagina. --}}
    <section class="chapter chapter--tight" id="plaatsen">
        <div class="wrap">
            <h2>Motorrijschool per plaats</h2>
            <p class="lede">{{ $cities->count() }} plaatsen met een rijschool die motorexamens afneemt.</p>
            <ul class="city-index">
                @foreach($cities as $c)
                    <li><a href="{{ route('schools.city', $c['slug']) }}">{{ $c['city'] }}</a> <span>{{ $c['schools']->count() }}</span></li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Motorrijschool kiezen', 'lead' => 'Waar je op let, en waar de cijfers vandaan komen.'])
@endsection
