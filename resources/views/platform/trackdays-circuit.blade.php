@extends('layouts.app')

@php
    $checked = \Illuminate\Support\Carbon::parse($data['checked'])->locale('nl')->translatedFormat('j F Y');
    $name = $circuit['name'];
    $prices = $organizers->pluck('price_from')->filter();
    $faq = collect(array_filter([
        [
            'q' => 'Wie organiseert motor-trackdays op ' . $name . '?',
            'a' => 'In ons overzicht organiseren ' . $organizers->count() . ' partijen motor-trackdays op ' . $name . ': ' . $organizers->pluck('name')->implode(', ') . '.',
        ],
        $prices->isNotEmpty() ? [
            'q' => 'Wat kost een trackday op ' . $name . '?',
            'a' => 'De laagste vermelde prijs per dag ligt tussen € ' . number_format($prices->min(), 0, ',', '.') . ' en € ' . number_format($prices->max(), 0, ',', '.') . ', afhankelijk van de organisator. Let op: de vanafprijs van een organisator geldt soms voor een ander circuit.',
        ] : null,
        ! empty($circuit['length_km']) ? [
            'q' => 'Hoe lang is ' . $name . '?',
            'a' => $name . ' is ' . str_replace('.', ',', $circuit['length_km']) . ' kilometer lang' . (! empty($circuit['city']) ? ' en ligt in ' . $circuit['city'] : '') . '.',
        ] : null,
    ]));
    $faq = collect($faq)->values();
@endphp

@section('title', 'Trackday ' . $name . ' met de motor: ' . $organizers->count() . ' organisatoren - RevRace')
@section('description', 'Motor-trackday op ' . $name . '? ' . $organizers->count() . ' organisatoren naast elkaar: ' . $organizers->pluck('name')->take(4)->implode(', ') . '. Prijzen, beginnersgroepen en instructie.')

@include('platform._faq-schema', ['faq' => $faq])

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Trackdays', route('platform.trackdays')], [$name, null]]])
            <h1>Trackday op {{ $name }} met de motor</h1>
            <div class="seg-hero__body">
                <div>
                    <p class="lede">{{ $organizers->count() }} organisatoren rijden met motoren op {{ $name }}. Hier staan ze naast elkaar.</p>
                </div>
                <dl class="seg-facts">
                    @if(! empty($circuit['length_km']))<div><dt>Lengte</dt><dd>{{ str_replace('.', ',', $circuit['length_km']) }} <small>km</small></dd></div>@endif
                    @if(! empty($circuit['city']))<div><dt>Plaats</dt><dd style="font-size:20px">{{ $circuit['city'] }}</dd></div>@endif
                    @if(! empty($circuit['drive_hours']))<div><dt>Vanaf Utrecht</dt><dd>± {{ str_replace('.', ',', $circuit['drive_hours']) }} <small>uur rijden</small></dd></div>@endif
                </dl>
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            @include('platform._trackday-table', ['organizers' => $organizers, 'circuits' => $allCircuits])
            <p class="cmp-note">Peildatum {{ $checked }}. Datums en beschikbaarheid staan in de agenda van de organisator.</p>
        </div>
    </section>

    @include('partials.faq', ['faq' => $faq, 'heading' => 'Trackday op ' . $name])

    @if($listed->count() > 1)
        <section class="chapter chapter--tight">
            <div class="wrap">
                <h2>Andere circuits</h2>
                <div class="chips" style="margin-top:18px">
                    @foreach($listed as $slug => $c)
                        @continue($slug === $circuit['slug'])
                        <a href="{{ route('platform.trackdays.circuit', $slug) }}">{{ $c['name'] }} <span>{{ $c['count'] }}</span></a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
