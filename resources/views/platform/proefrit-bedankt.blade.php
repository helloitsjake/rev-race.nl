@extends('layouts.app')

@section('title', 'Proefrit aangevraagd | RevRace')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter">
        <div class="wrap" style="max-width: 760px">
            <p class="eyebrow">Aanvraag ontvangen</p>
            <h1>{{ $name ? 'Bedankt, ' . $name . '.' : 'Bedankt voor je aanvraag.' }}</h1>
            <p class="lede">We geven je aanvraag door aan {{ $shop ?: 'de zaak' }}. Die neemt daarna zelf contact met je op om een proefrit af te spreken. Je krijgt ook een bevestiging per mail; staat die er niet, kijk dan even bij je ongewenste mail.</p>
            <div class="inline-cta">
                <div><b>Nog aan het twijfelen?</b><span>Drie vragen over je ervaring en hoe je rijdt, en je ziet welke motoren bij je passen.</span></div>
                <a class="btn btn--primary" href="{{ route('wizard.index') }}">Welke motor past bij mij?</a>
            </div>
            <div class="browse-more">
                <a class="btn btn--ghost" href="{{ route('platform.costs') }}">Kosten per maand</a>
                <a class="btn btn--ghost" href="{{ route('platform.insurance') }}">Motorverzekering</a>
            </div>
        </div>
    </section>
@endsection
