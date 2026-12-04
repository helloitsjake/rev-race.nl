@extends('layouts.app')

@php
    /*
     * Trackdays vergelijken (4-12-2026). Organisatoren voor Nederlandse rijders, uit hun eigen
     * sites en agenda's (resources/data/trackdays.json). Volgorde op alfabet, geen ranglijst.
     * Trackdays4all is partner; dat staat erbij, het verandert de volgorde niet.
     */
    $checked = \Illuminate\Support\Carbon::parse($data['checked'])->locale('nl')->translatedFormat('j F Y');
    $prices = $organizers->pluck('price_from')->filter();
    $faq = collect([
        [
            'q' => 'Wat kost een trackday met de motor?',
            'a' => $prices->isNotEmpty()
                ? 'De laagste vermelde prijs ligt bij de organisatoren in ons overzicht tussen € ' . number_format($prices->min(), 0, ',', '.') . ' (een halve dag of vroegboekprijs) en € ' . number_format($prices->max(), 0, ',', '.') . '. Een hele dag op TT Circuit Assen of Zandvoort kost rond € 265 tot € 320. Het verschil zit vooral in het circuit, het aantal rijders per groep en of er instructie of catering bij zit.'
                : 'De prijs verschilt per circuit en organisator.',
        ],
        [
            'q' => 'Kan ik als beginner een trackday rijden?',
            'a' => 'Ja. ' . $organizers->where('beginners', true)->count() . ' organisatoren in dit overzicht noemen expliciet een groep of programma voor beginners. Je rijdt dan in een langzame groep, vaak met instructeurs die voorrijden.',
        ],
        [
            'q' => 'Ben ik verzekerd op het circuit?',
            'a' => 'Meestal niet: bijna elke motorverzekering sluit circuitgebruik uit. Lees je polisvoorwaarden of sluit een aparte circuitverzekering af. Op onze pagina motorverzekering staat welke aanbieders wat dekken.',
        ],
        [
            'q' => 'Wat heb ik nodig voor een trackday?',
            'a' => 'Een motorrijbewijs, een technisch goede motor (banden, remmen, geen lekkage), een helm en een leren pak of tweedelig pak dat aan elkaar ritst, handschoenen, laarzen en rugbescherming. Veel organisatoren vragen ook om geluidsmeting: check de geluidslimiet van het circuit.',
        ],
    ]);
@endphp

@section('title', 'Trackday motor: ' . $organizers->count() . ' organisatoren vergeleken - RevRace')
@section('description', 'Alle ' . $organizers->count() . ' organisatoren van motor-trackdays voor Nederlandse rijders naast elkaar: circuits, prijzen, beginnersgroepen, instructie en huurmotoren. Assen, Zandvoort, Zolder, Spa en meer.')

@include('platform._faq-schema', ['faq' => $faq])

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Trackdays', null]]])
            <h1>Trackdays met de motor: alle organisatoren vergeleken</h1>
            <div class="seg-hero__body">
                <div>
                    <p class="lede">Waar rijd je je eerste of volgende circuitdag? {{ $organizers->count() }} organisatoren voor Nederlandse rijders naast elkaar, op circuit, prijs en wat je erbij krijgt.</p>
                    <p class="seg-hero__intro">We reden zelf op TT Circuit Assen met <a class="accent" href="{{ route('partners.show', 'trackdays4all') }}">Trackdays4all</a>, onze partner. De volgorde hieronder is alfabetisch.</p>
                </div>
                <dl class="seg-facts">
                    <div><dt>Organisatoren</dt><dd>{{ $organizers->count() }}</dd></div>
                    @if($prices->isNotEmpty())<div><dt>Laagste prijs</dt><dd>€ {{ number_format($prices->min(), 0, ',', '.') }}</dd></div>@endif
                    <div><dt>Peildatum</dt><dd style="font-size:20px">{{ $checked }}</dd></div>
                </dl>
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            @include('platform._trackday-table', ['organizers' => $organizers, 'circuits' => $circuits])
            <p class="cmp-note">Prijzen zoals vermeld op de site van de organisator, peildatum {{ $checked }}. "Niet vermeld" betekent dat we het niet konden vinden. Organiseer je zelf trackdays en sta je er niet tussen? <a class="accent" href="{{ route('partners.apply') }}">Meld je aan</a>.</p>
        </div>
    </section>

    @if($listed->isNotEmpty())
        <section class="chapter chapter--tight">
            <div class="wrap">
                <h2>Trackday per circuit</h2>
                <div class="seg-cards" style="margin-top:18px">
                    @foreach($listed as $slug => $c)
                        <a class="seg-card" href="{{ route('platform.trackdays.circuit', $slug) }}" data-reveal style="--d: {{ min($loop->index, 8) * 40 }}ms">
                            <span class="seg-card__count">{{ $c['count'] }}</span>
                            <h3>{{ $c['name'] }}</h3>
                            <p>{{ $c['city'] ?? '' }}{{ ! empty($c['country']) ? ', ' . $c['country'] : '' }}{{ ! empty($c['length_km']) ? ' · ' . str_replace('.', ',', $c['length_km']) . ' km' : '' }}</p>
                            <span class="seg-card__go">{{ $c['count'] }} organisatoren</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="chapter chapter--tight">
        <div class="wrap">
            <div class="callout">
                <span class="callout__flag" aria-hidden="true"></span>
                <div>
                    <h2>Check je verzekering voor je gaat</h2>
                    <p>Bijna elke motorverzekering sluit schade op het circuit uit. Een val op een trackday betaal je dan zelf.</p>
                    <p style="margin-top:14px"><a class="btn btn--primary" href="{{ route('platform.insurance') }}">Bekijk wat verzekeraars dekken</a></p>
                </div>
            </div>
        </div>
    </section>

    @include('partials.faq', ['faq' => $faq, 'heading' => 'Over trackdays'])
@endsection
