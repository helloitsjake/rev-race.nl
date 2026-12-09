@extends('layouts.app')

@php
    /* Proefles aanvragen bij één rijschool (9-12-2026, leadmachine). Noindex: dunne pagina per school. */
    $avd = $school['motor']['AVD'] ?? null;
@endphp

@section('title', 'Proefles aanvragen bij ' . $school['name'] . ' | RevRace')
@section('description', 'Vraag gratis en vrijblijvend een proefles motor aan bij ' . $school['name'] . ' in ' . $school['city'] . '.')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter chapter--tight" style="padding-bottom:0">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Motorrijschool vinden', route('finders.schools')], ['Proefles bij ' . $school['name'], null]]])
            <p class="eyebrow" style="margin-top:18px">{{ $school['city'] }}@if($avd && ($avd['exams'] ?? 0) >= 10 && $avd['pass'] !== null) · AVD {{ round($avd['pass'] * 100) }}% geslaagd volgens het CBR @endif</p>
        </div>
    </section>
    @include('partials.rijschool-lead', [
        'school' => $school,
        'source' => 'proefles/' . $school['rijschoolnummer'],
        'title' => 'Proefles aanvragen bij ' . $school['name'],
        'text' => 'Laat je gegevens achter. Wij sturen je aanvraag door naar ' . $school['name'] . ', die daarna zelf contact met je opneemt.',
    ])
@endsection
