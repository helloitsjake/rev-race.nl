@extends('layouts.app')

@section('title', 'Garage Plus: verkoopdossier, kosten en circuitlogboek | RevRace')
@section('description', 'Binnenkort: Garage Plus breidt je gratis onderhoudslogboek uit met onderhoudsadvies per model, een verkoopdossier als pdf, kosten per kilometer en een circuitlogboek.')
@php($p = config('revrace.garage_plus'))

@section('content')
<div class="wrap gar">
    <div class="gar__narrow">
        <h1>Garage Plus <span class="gplus gplus--soon">Binnenkort</span></h1>
        <p class="lede" style="margin-top:.6em">Plus komt eraan. Verkoop je je motor ooit, dan laat je straks in één pdf zien dat je er goed voor gezorgd hebt. En tot die tijd weet je precies wat hij je kost.</p>
        <div class="gcard" style="margin:28px 0 40px">
            <p class="gcost__tot">€ {{ $p['month'] }} <small>per maand, elke maand opzegbaar</small></p>
            <p style="margin-top:8px"><b>Of kies de jaarprijs: €&nbsp;{{ $p['year'] }}.</b> Dat scheelt €&nbsp;{{ $p['year_saving'] }}. Je betaalt in één keer voor 12 maanden, daarna kun je elke maand opzeggen.</p>
            <p style="margin:14px 0 18px">Garage Plus is nog niet beschikbaar. Zet jezelf op de lijst, dan mailen we je één keer zodra het zover is. Aanmelden voor de lijst verplicht je tot niets. De gratis garage kun je nu al gebruiken.</p>
            @if($user?->isPremium())
                <p><b>Garage Plus staat aan voor jouw account.</b></p>
            @elseif($user?->plus_interest_at)
                <p><b>Je staat op de lijst.</b> We mailen je naar {{ $user->email }}.</p>
            @elseif($user)
                <form method="post" action="{{ route('garage.plus.interest') }}">@csrf<button class="btn btn--primary" type="submit">Laat me weten wanneer Plus er is</button></form>
            @else
                <a class="btn btn--primary" href="{{ route('garage.start') }}">Begin met de gratis garage</a>
            @endif
        </div>
        @include('garage._compare')
    </div>
</div>
@endsection
