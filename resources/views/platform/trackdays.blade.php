@extends('layouts.app')

@php
    /*
     * Trackdays vergelijken (4-12-2026). Organisatoren voor Nederlandse rijders, uit hun eigen
     * sites en agenda's (resources/data/trackdays.json). Volgorde op alfabet, geen ranglijst.
     * Trackdays4all is partner: een eigen, gemarkeerde plek boven de lijst (_pole); de lijst zelf blijft
     * alfabetisch en onbetaald.
     */
    $checked = \Illuminate\Support\Carbon::parse($data['checked'])->locale('nl')->translatedFormat('j F Y');
    $prices = $organizers->pluck('price_from')->filter();
    $faqGroups = \App\Support\TrackdayFaq::overview($organizers, $circuits);
@endphp

@section('title', 'Trackday en circuittraining motor: ' . $organizers->count() . ' organisatoren vergeleken | RevRace')
@section('description', 'Trackday of motor circuit training? ' . $organizers->count() . ' organisatoren naast elkaar op prijs, beginnersgroepen, instructie en huurmotor. TT Circuit Assen, Zandvoort, Mettet en Spanje, plus checklist, kosten en tips voor gevorderden.')

@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Trackdays', null]],
        'title' => 'Trackdays met de motor',
        'lead' => 'Van je eerste beginnersgroep tot de snelle groep, vrij rijden of een motor circuit training. Alle ' . $organizers->count() . ' organisatoren voor Nederlandse rijders naast elkaar, op circuit, prijs en wat je erbij krijgt.',
        'photo' => ['base' => 'images/hero/bocht', 'widths' => [800, 1400, 2000], 'pos' => '24% 45%'],
        'stats' => array_values(array_filter([
            ['label' => 'Organisatoren', 'value' => $organizers->count()],
            ['label' => 'Circuits', 'value' => $organizers->flatMap(fn ($o) => $o['circuits'] ?? [])->unique()->count()],
            $prices->isNotEmpty() ? ['label' => 'Laagste prijs', 'value' => (int) $prices->min(), 'pre' => '€ '] : null,
        ])),
        'note' => 'Peildatum ' . $checked,
        'pull' => (bool) $partner,
    ])

    @if($partner)
        <div class="wrap pole-wrap">
            @include('platform._pole', ['partner' => $partner, 'circuits' => $circuits])
        </div>
    @endif

    <section class="chapter chapter--tight" id="organisatoren">
        <div class="wrap">
            <div class="pf-head">
                <h2>Alle organisatoren</h2>
                <p>Op alfabet, niet betaald. Filter op wat je zoekt of sorteer op prijs.</p>
            </div>
            @include('platform._trackday-list', ['organizers' => $organizers, 'circuits' => $circuits, 'partnerSlug' => $partner ? $partner['data']['slug'] : null])
            <p class="cmp-note">Prijzen zoals vermeld op de site van de organisator, peildatum {{ $checked }}. Organiseer je zelf trackdays en sta je er niet tussen? <a class="accent" href="{{ route('partners.apply') }}">Meld je aan</a>.</p>
        </div>
    </section>

    @if($listed->isNotEmpty())
        <section class="chapter chapter--dark chapter--tight" id="circuits">
            <div class="wrap">
                @include('platform._tracklist', ['listed' => $listed])
            </div>
        </section>
    @endif

    @include('platform._trackday-guide', ['organizers' => $organizers, 'insurance' => $insurance])

    <section class="chapter chapter--tight guide-teaser">
        <div class="wrap">
            <div class="guide-teaser__box">
                <div>
                    <h2>Al vaker op het circuit?</h2>
                    <p>Doorschuiven naar een snellere groep, trackbanden, tijdwaarneming en de stap naar clubraces. Wat er verandert als je sneller wordt.</p>
                </div>
                <div class="guide-teaser__links">
                    <a href="{{ route('guides.trackdayAdvanced') }}">Trackdays voor gevorderden</a>
                    <a href="{{ route('platform.trackdays.circuit', 'assen') }}#rondetijden">Rondetijden Assen</a>
                </div>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over trackdays', 'lead' => 'Voor je eerste dag op het circuit, en voor als je al in de snelle groep rijdt.'])
@endsection
