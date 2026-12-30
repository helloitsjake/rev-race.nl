@extends('layouts.app')

@section('title', 'Mijn garage | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="wrap gar">
    <div class="gar__head">
        <div>
            <h1>Mijn garage @if($user->isPremium())<span class="gplus" style="vertical-align:middle">Plus</span>@endif</h1>
            @if($garage->isNotEmpty())<p class="gar__muted" style="margin-top:8px">{{ $garage->count() === 1 ? '1 motor' : $garage->count() . ' motoren' }}, {{ $user->isPremium() ? 'met Garage Plus' : 'gratis account' }}</p>@endif
        </div>
        @if($garage->isNotEmpty())<a class="btn btn--primary" href="{{ route('garage.start') }}">Motor toevoegen</a>@endif
    </div>

    @if($garage->isNotEmpty() && ! $user->email_verified_at)
        <div class="gnote">
            <p><b>Bevestig je e-mailadres.</b> Dan kunnen we je mailen als er onderhoud aankomt of als er een terugroepactie is.</p>
            <form method="post" action="{{ route('garage.email.send') }}">@csrf<button class="btn btn--ghost btn--sm" type="submit">Stuur de link</button></form>
        </div>
    @endif

    @if($garage->isEmpty())
        <div class="gstart" style="margin-top:8px">
            <div>
                <p class="lede">Je garage is nog leeg. Vul het kenteken van je motor in, dan zetten we hem erin.</p>
                @include('garage._plate-form')
            </div>
        </div>
    @else
        <div class="gboxes">
            @foreach($garage as $bike)
                <article class="pitb gbox">
                    <div class="pitb__top"><span class="pitb__id">@include('garage._plate', ['plate' => $bike->prettyPlate()])@if($user->isPremium() && $bike->start_number)<span class="gnum" title="Startnummer">{{ $bike->start_number }}</span>@endif</span><span style="color:var(--paper-60);font-size:14px">Box {{ $loop->iteration }}</span></div>
                    <h2><a href="{{ route('garage.show', $bike) }}">{{ $bike->name() }}</a></h2>
                    <p class="gbox__sub">{{ $bike->nickname ? $bike->title() . ', ' : '' }}{{ $bike->buildYear() }}@if($bike->hasRecall())<br><span style="color:#FF7A5A">Openstaande terugroepactie</span>@endif</p>
                    @include('garage._board-rows', ['max' => 1])
                </article>
            @endforeach
        </div>

        <section class="gar__sec gar__narrow">
            <h2 style="margin-bottom:8px">Delen en herinneringen</h2>
            <div class="gnote" style="margin:16px 0 0">
                <p>@if($user->garage_token)<b>Je garage is deelbaar.</b> Zonder kenteken, kilometerstand en logboek.<br><a class="accent" style="overflow-wrap:anywhere" href="{{ route('garage.public', $user->garage_token) }}">{{ route('garage.public', $user->garage_token) }}</a>@else<b>Laat je motoren zien.</b> Je krijgt een link zonder kenteken, kilometerstand en logboek.@endif</p>
                <form method="post" action="{{ $user->garage_token ? route('garage.unshare') : route('garage.share') }}">@csrf @if($user->garage_token)@method('DELETE')@endif<button class="btn btn--ghost btn--sm" type="submit">{{ $user->garage_token ? 'Stop met delen' : 'Maak een link' }}</button></form>
            </div>
            @if($user->email_verified_at)
                <div class="gnote" style="margin:12px 0 0">
                    <p><b>Herinneringen staan {{ $user->garage_mail ? 'aan' : 'uit' }}.</b> We mailen naar {{ $user->email }}.</p>
                    <form method="post" action="{{ route('garage.mail') }}">@csrf<button class="btn btn--ghost btn--sm" type="submit">{{ $user->garage_mail ? 'Zet uit' : 'Zet aan' }}</button></form>
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
