@extends('layouts.app')

@php
    $checked = \Illuminate\Support\Carbon::parse($data['checked'])->locale('nl')->translatedFormat('j F Y');
    $name = $circuit['name'];
    $prices = $organizers->pluck('price_from')->filter();
    $faqGroups = \App\Support\TrackdayFaq::circuit($circuit, $organizers);
@endphp

@section('title', 'Trackday en circuitdag ' . $name . ' met de motor: ' . $organizers->count() . ' organisatoren | RevRace')
@section('description', 'Motor-trackday op ' . $name . '? ' . $organizers->count() . ' organisatoren naast elkaar: ' . $organizers->pluck('name')->take(4)->implode(', ') . '. Prijzen, beginnersgroepen, circuittraining met instructie en huurmotoren.')

@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Trackdays', route('platform.trackdays')], [$name, null]],
        'title' => 'Trackday op ' . $name,
        'lead' => $organizers->count() . ' organisatoren rijden met motoren op ' . $name . '. Hier staan ze naast elkaar, op prijs en wat je erbij krijgt, of je nu voor het eerst gaat of in de snelle groep rijdt.',
        'photo' => ['base' => 'images/hero/bocht', 'widths' => [800, 1400, 2000], 'pos' => '24% 45%'],
        'stats' => array_values(array_filter([
            ['label' => 'Organisatoren', 'value' => $organizers->count()],
            ! empty($circuit['length_km']) ? ['label' => 'Lengte', 'value' => str_replace('.', ',', $circuit['length_km']), 'post' => ' km'] : null,
            ! empty($circuit['drive_hours']) ? ['label' => 'Vanaf Utrecht', 'value' => str_replace('.', ',', $circuit['drive_hours']), 'pre' => '± ', 'post' => ' uur'] : null,
        ])),
        'note' => 'Peildatum ' . $checked,
        'pull' => (bool) $partner,
    ])

    @if($partner)
        <div class="wrap pole-wrap">
            @include('platform._pole', ['partner' => $partner, 'circuits' => $allCircuits])
        </div>
    @endif

    <section class="chapter chapter--tight">
        <div class="wrap">
            <div class="pf-head">
                <h2>Organisatoren op {{ $name }}</h2>
                <p>Op alfabet, niet betaald.</p>
            </div>
            @include('platform._trackday-list', ['organizers' => $organizers, 'circuits' => $allCircuits, 'partnerSlug' => $partner ? $partner['data']['slug'] : null])
            <p class="cmp-note">Peildatum {{ $checked }}. Datums en beschikbaarheid staan in de agenda van de organisator.</p>
        </div>
    </section>

    @if($listed->count() > 1)
        <section class="chapter chapter--dark chapter--tight">
            <div class="wrap">
                @include('platform._tracklist', ['listed' => $listed, 'current' => $circuit['slug']])
            </div>
        </section>
    @endif

    @if(\App\Support\LapTimes::has($circuit['slug']))
        @include('platform._laptimes', ['slug' => $circuit['slug'], 'name' => $name])
    @endif

    <section class="chapter chapter--tight guide-teaser">
        <div class="wrap">
            <div class="guide-teaser__box">
                <div>
                    <h2>Eerste keer, of al gevorderd?</h2>
                    <p>Het verschil tussen een trackday en een motor circuit training, hoe de dag verloopt en wat je meeneemt. En wat er verandert als je sneller wordt.</p>
                </div>
                <div class="guide-teaser__links">
                    <a href="{{ route('platform.trackdays') }}#trackday-of-training">Trackday of training</a>
                    <a href="{{ route('platform.trackdays') }}#zo-verloopt-een-trackday">Zo verloopt je dag</a>
                    <a href="{{ route('platform.trackdays') }}#checklist-trackday">Checklist</a>
                    <a href="{{ route('guides.trackdayAdvanced') }}">Voor gevorderden</a>
                </div>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Trackday op ' . $name])
@endsection
