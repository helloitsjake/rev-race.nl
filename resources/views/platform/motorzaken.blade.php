@extends('layouts.app')

@php
    /*
     * Motorzaken (4-12-2026). Officiële dealers per merk uit de dealerlocators van de importeurs
     * (resources/data/dealers.json). Wat Google Maps niet doet: de koppeling met de motoren. Elke
     * modelpagina linkt naar de dealers van dat merk.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $checked = \Illuminate\Support\Carbon::parse(\App\Support\PlatformData::load('dealers')['generated'] ?? now())->locale('nl')->translatedFormat('j F Y');
    $faq = collect([
        [
            'q' => 'Waar vind ik een officiële motordealer bij mij in de buurt?',
            'a' => 'Kies hierboven je provincie voor alle motorzaken bij jou in de buurt, of je merk voor alle officiële dealers van dat merk in Nederland. We halen de lijsten uit de dealerzoekers van de merken zelf.',
        ],
        [
            'q' => 'Wat is het verschil tussen een officiële dealer en een andere motorzaak?',
            'a' => 'Een officiële dealer heeft een contract met het merk of de importeur: nieuwe motoren, proefritten op de nieuwste modellen, fabrieksgarantie en onderhoud volgens de voorschriften van het merk. Andere motorzaken kunnen voor occasions en onderhoud net zo goed zijn, maar staan niet in deze lijsten.',
        ],
        [
            'q' => 'Kan ik bij een dealer een proefrit maken?',
            'a' => 'Bij de meeste officiële dealers wel, vaak op afspraak en met een geldig motorrijbewijs. Bel of mail de dealer vooraf: niet elke vestiging heeft elk model als demomotor staan.',
        ],
    ]);
@endphp

@section('title', 'Motorzaken en motordealers in Nederland: ' . $shops . ' vestigingen per provincie en merk - RevRace')
@section('description', 'Alle officiële motordealers in Nederland op een rij: ' . $brands->count() . ' merken, per provincie. Vind een Honda-, Yamaha-, BMW- of Ducati-dealer bij jou in de buurt.')

@include('platform._faq-schema', ['faq' => $faq])

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Motorzaken', null]]])
            <h1>Motorzaken en dealers in Nederland</h1>
            <div class="seg-hero__body">
                <div>
                    <p class="lede">Alle officiële motordealers van {{ $brands->count() }} merken, per provincie en per merk. Rechtstreeks uit de dealerzoekers van de merken zelf.</p>
                    <p class="seg-hero__intro">Weet je al welke motor je wilt? Op elke <a class="accent" href="{{ route('brands.index') }}">modelpagina</a> staan de dealers van dat merk.</p>
                </div>
                <dl class="seg-facts">
                    <div><dt>Vestigingen</dt><dd>{{ $shops }}</dd></div>
                    <div><dt>Merken</dt><dd>{{ $brands->count() }}</dd></div>
                    <div><dt>Peildatum</dt><dd style="font-size:20px">{{ $checked }}</dd></div>
                </dl>
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <h2>Motorzaak per provincie</h2>
            <div class="chips" style="margin-top:18px">
                @foreach($provinces as $slug => $n)
                    <a href="{{ route('platform.dealers.province', $slug) }}">{{ $P[$slug] }} <span>{{ $n }}</span></a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <h2>Dealers per merk</h2>
            <div class="seg-cards" style="margin-top:18px">
                @foreach($brands as $brand => $n)
                    <a class="seg-card" href="{{ route('platform.dealers.brand', Str::slug($brand)) }}" data-reveal style="--d: {{ min($loop->index, 8) * 40 }}ms">
                        <span class="seg-card__count">{{ $n }}</span>
                        <h3>{{ $brand }}-dealers</h3>
                        <span class="seg-card__go">Bekijk alle {{ $n }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.faq', ['faq' => $faq, 'heading' => 'Over motorzaken'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Eerst weten welke motor je wilt?</h2>
            <p class="lede">Vergelijk twee motoren en race ze tegen elkaar, voordat je naar de dealer gaat.</p>
            <a class="btn btn--primary" href="{{ route('simulation.index') }}">Start de vergelijking</a>
        </div>
    </section>
@endsection
