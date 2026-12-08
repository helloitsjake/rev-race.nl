@extends('layouts.app')

@php
    // Landingspagina van de bevestigingslink uit de claimmail (8-12-2026), zie ShopClaimController::verify.
    $d = $shop;
    $ok = ($claim['verdict'] ?? '') === 'ok';
@endphp

@section('title', 'E-mailadres bevestigd | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap claim claim--single">
            <div class="claim__intro">
                <span class="eyebrow">{{ $d['name'] }}</span>
                <h1>Bedankt, je e-mailadres is bevestigd</h1>
                <p class="lede">We controleren je aanvraag zo snel mogelijk, meestal binnen een paar werkdagen.@if($ok) Het ziet er goed uit.@endif Daarna krijgt {{ $d['name'] }} het vinkje Geverifieerd op RevRace en sturen we je de badge voor je eigen website.</p>
                @unless($ok)
                    <p>Wil je het sneller rond hebben? Mail ons vanaf een e-mailadres van de zaak, of zet het KvK-nummer op jullie website. Dan kunnen we het direct controleren.</p>
                @endunless
                <div class="claim__shop">
                    <span>{{ $d['kind_label'] }}</span>
                    <b>{{ $d['name'] }}</b>
                    <small>{{ $d['street'] ?? '' }}@if(! empty($d['street'])), @endif{{ $d['postcode'] ?? '' }} {{ $d['city'] }}</small>
                </div>
                <p><a class="btn btn--ghost" href="{{ \App\Support\PlatformData::shopUrl($d) }}">Naar de pagina van {{ $d['name'] }}</a></p>
            </div>
        </div>
    </header>
@endsection
