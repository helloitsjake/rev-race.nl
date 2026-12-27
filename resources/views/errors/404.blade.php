@extends('layouts.app')

{{-- Eigen 404 (9-12-2026): eerder de kale Laravel-pagina. Stuurt door naar de drie meest gebruikte ingangen. --}}
@section('title', 'Pagina niet gevonden | RevRace')
@section('robots', 'noindex, follow')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap" style="max-width:760px">
            <span class="eyebrow">404 · van de baan geraakt, je pitcrew helpt je terug</span>
            <h1 style="font-size:clamp(2.2rem,4vw,3.4rem);text-wrap:balance">Deze pagina bestaat niet (meer)</h1>
            <p class="lede" style="margin-top:16px">Misschien is de link oud of zat er een tikfout in. Zoek een motor, of kies hieronder waar je verder wilt.</p>
            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:28px">
                <a class="btn btn--primary" href="{{ route('wizard.index') }}">Welke motor past bij mij?</a>
                <a class="btn btn--ghost" href="{{ route('guides.licence') }}">Motorrijbewijs halen</a>
                <a class="btn btn--ghost" href="{{ route('platform.trackdays') }}">Trackdays</a>
                <a class="btn btn--ghost" href="{{ route('platform.dealers') }}">Motorzaak zoeken</a>
                <button type="button" class="btn btn--ghost" data-search-open>Zoeken</button>
            </div>
        </div>
    </header>
@endsection
