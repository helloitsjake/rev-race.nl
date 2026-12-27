@extends('layouts.app')

@section('title', 'Offerte aangevraagd | RevRace')
@section('robots', 'noindex, follow')

@section('content')
    <section class="chapter">
        <div class="wrap" style="max-width: 760px">
            <p class="eyebrow">Aanvraag ontvangen</p>
            <h1>{{ $name ? 'Bedankt, ' . $name . '.' : 'Bedankt voor je aanvraag.' }}</h1>
            <p class="lede">
                @if($detailer)
                    We geven je aanvraag door aan {{ $detailer }}. Die neemt daarna zelf contact met je op over een offerte.
                @else
                    We zoeken een motordetailer bij jou in de buurt en geven je aanvraag door aan één detailer. Die neemt daarna zelf contact met je op.
                @endif
                Je krijgt ook een bevestiging per mail; staat die er niet, kijk dan even bij je ongewenste mail.
            </p>
            <div class="inline-cta">
                <div><b>Je motor klaar voor het seizoen?</b><span>Op de motorzakenkaart vind je ook werkplaatsen voor onderhoud en de jaarlijkse beurt.</span></div>
                <a class="btn btn--primary" href="{{ route('platform.dealers') }}">Motorzaak zoeken</a>
            </div>
            <div class="browse-more">
                <a class="btn btn--ghost" href="{{ route('platform.trackdays') }}">Trackdays</a>
                <a class="btn btn--ghost" href="{{ route('platform.costs') }}">Kosten per maand</a>
            </div>
        </div>
    </section>
@endsection
