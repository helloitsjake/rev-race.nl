@extends('layouts.app')

@php
    /* Proefles aanvragen bij één rijschool (9-12-2026, leadmachine). Noindex: dunne pagina per school. */
    $avd = $school['motor']['AVD'] ?? null;
    $avb = $school['motor']['AVB'] ?? null;
    $ok = fn ($x) => $x && ($x['exams'] ?? 0) >= 10 && $x['pass'] !== null;
    $pct = fn ($x) => round($x * 100) . '%';
    $period = json_decode(file_get_contents(resource_path('data/rijscholen.json')), true)['period'] ?? '';
@endphp

@section('title', 'Proefles aanvragen bij ' . $school['name'] . ' | RevRace')
@section('description', 'Vraag gratis en vrijblijvend een proefles motor aan bij ' . $school['name'] . ' in ' . $school['city'] . '.')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter chapter--tight" style="padding-bottom:0">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Motorrijschool vinden', route('finders.schools')], ['Proefles bij ' . $school['name'], null]]])

        </div>
    </section>
    @include('partials.rijschool-lead', [
        'school' => $school,
        'source' => 'proefles/' . $school['rijschoolnummer'],
        'title' => 'Proefles aanvragen bij ' . $school['name'],
        'heading' => 'h1',
        'text' => 'Laat je gegevens achter. Wij sturen je aanvraag door naar ' . $school['name'] . ', die daarna zelf contact met je opneemt.',
    ])
    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            <div class="guide-cards guide-cards--facts" style="margin-top:22px">
                <article class="guide-card"><span class="guide-card__k">Adres</span><h3>{{ $school['city'] }}</h3><p>{{ $school['street'] ?? '' }}{{ ! empty($school['postcode']) ? ', ' . $school['postcode'] : '' }}</p></article>
                <article class="guide-card"><span class="guide-card__k">Praktijkexamen (AVD)</span>@if($ok($avd))<h3>{{ $pct($avd['pass']) }} geslaagd</h3><p>{{ $avd['exams'] }} examens; gemiddeld op hun examenlocatie {{ $pct($avd['loc_avg']) }}.</p>@else<h3>Te weinig examens</h3><p>Minder dan 10 motorexamens in de meetperiode, daarom geen percentage.</p>@endif</article>
                <article class="guide-card"><span class="guide-card__k">Voertuigbeheersing (AVB)</span>@if($ok($avb))<h3>{{ $pct($avb['pass']) }} geslaagd</h3><p>{{ $avb['exams'] }} examens.</p>@else<h3>Te weinig examens</h3><p>Minder dan 10 examens in de meetperiode.</p>@endif</article>
            </div>
            <p class="guide-note">Examencijfers motor van het CBR, {{ $period }}.</p>
        </div>
    </section>
@endsection
