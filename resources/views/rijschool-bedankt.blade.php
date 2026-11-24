@extends('layouts.app')

@section('title', 'Aanvraag ontvangen - RevRace')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter">
        <div class="wrap" style="max-width: 760px">
            <p class="eyebrow">Aanvraag ontvangen</p>
            <h1>{{ $name ? 'Bedankt, ' . $name . '.' : 'Bedankt voor je aanvraag.' }}</h1>
            <p class="lede">We zoeken een motorrijschool bij jou in de buurt en geven je aanvraag door. De rijschool neemt daarna zelf contact met je op. Je krijgt ook een bevestiging per mail; staat die er niet, kijk dan even bij je ongewenste mail.</p>
            <div class="inline-cta">
                <div><b>Alvast kijken welke motor bij je past?</b><span>Drie vragen, en je ziet welke A2-motoren bij jouw rijstijl passen.</span></div>
                <a class="btn btn--primary" href="{{ route('wizard.index', ['ervaring' => 'beginner']) }}">Start het advies</a>
            </div>
            <div class="browse-more">
                <a class="btn btn--ghost" href="{{ route('a2-motoren') }}">Alle A2-motoren</a>
                <a class="btn btn--ghost" href="{{ route('kennis.index') }}">Kennisbank</a>
            </div>
        </div>
    </section>
@endsection
