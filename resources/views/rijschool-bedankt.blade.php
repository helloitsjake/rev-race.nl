@extends('layouts.app')

@section('title', 'Aanvraag ontvangen | RevRace')
@section('description', 'We hebben je aanvraag voor een motorrijschool ontvangen. Je krijgt een bevestiging per mail en de rijschool neemt zelf contact met je op.')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter">
        <div class="wrap" style="max-width: 760px">
            <p class="eyebrow">Aanvraag ontvangen</p>
            <h1>{{ $name ? 'Bedankt, ' . $name . '.' : 'Bedankt voor je aanvraag.' }}</h1>
            @if(! empty($school))
                <p class="lede">We sturen je aanvraag door naar {{ $school }}. De rijschool neemt daarna zelf contact met je op over een proefles. Je krijgt ook een bevestiging per mail; staat die er niet, kijk dan even bij je ongewenste mail.</p>
            @else
                <p class="lede">We hebben je aanvraag ontvangen en zetten hem door naar een motorrijschool bij jou in de buurt. De rijschool neemt daarna zelf contact met je op. Je krijgt ook een bevestiging per mail; staat die er niet, kijk dan even bij je ongewenste mail.</p>
            @endif
            <p>Tip voor de proefles: vraag hoeveel lessen de school voor jou verwacht en wat een les en een examenpakket kosten. Zo vergelijk je eerlijk, en een proefles verplicht je tot niets.</p>
            <div class="inline-cta">
                <div><b>Alvast kijken welke motor bij je past?</b><span>Drie vragen, en je ziet welke A2-motoren bij jouw rijstijl passen.</span></div>
                <a class="btn btn--primary" href="{{ route('wizard.index', ['ervaring' => 'beginner']) }}">Start het advies</a>
            </div>
            <div class="browse-more">
                <a class="btn btn--ghost" href="{{ route('a2-motoren') }}">Alle A2-motoren</a>
                <a class="btn btn--ghost" href="{{ route('guides.licence') }}">Gids motorrijbewijs</a>
                <a class="btn btn--ghost" href="{{ route('kennis.index') }}">Kennisbank</a>
            </div>
        </div>
    </section>
@endsection
