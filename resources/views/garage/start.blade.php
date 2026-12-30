@extends('layouts.app')

@section('title', 'Mijn garage: gratis onderhoudsboekje voor je motor | RevRace')
@section('description', 'Vul je kenteken in en houd het onderhoud van je motor bij: logboek, kilometerstand, herinneringen en een melding bij een terugroepactie. Gratis, voor al je motoren.')

@section('content')
<div class="wrap gar">
    <div class="gstart">
        <div>
            <h1>Je motor verdient een pitcrew</h1>
            <p class="lede" style="margin-top:.7em">Vul je kenteken in. Wij zoeken je motor erbij, jij houdt je onderhoud bij en we herinneren je op tijd.</p>
            @include('garage._plate-form')
            <p class="ghint">Gratis, voor zoveel motoren als je hebt.</p>
        </div>
        <div class="pitb pitb--in" role="img" aria-label="Voorbeeld van een pitbord: kilometerstand 18.420, kleine beurt over 580 kilometer, ketting smeren over 12 dagen">
            <div class="pitb__top" aria-hidden="true"><span class="pitb__id">@include('garage._plate', ['plate' => 'MK-12-AB'])<span>Voorbeeld</span></span></div>
            <dl class="pitb__rows" aria-hidden="true">
                <div class="pitb__row"><dt>Stand</dt><dd>18.420 km</dd></div>
                <div class="pitb__row"><dt>Beurt</dt><dd>580 km<small>Kleine beurt, gepland bij 19.000 km</small></dd></div>
                <div class="pitb__row is-soon"><dt>Ketting</dt><dd>12 dagen<small>Smeren en spannen</small></dd></div>
            </dl>
        </div>
    </div>

    <section class="gar__sec">
        <h2>Zo werkt het</h2>
        <ol class="gsteps">
            <li><b>Kenteken invullen</b><p>We halen merk, bouwjaar en open terugroepacties op bij de RDW. Jij controleert of het klopt.</p></li>
            <li><b>Bijhouden wat je doet</b><p>Olie ververst of een beurt gehad? Zet het erin met datum, kilometerstand en wie het deed.</p></li>
            <li><b>Op tijd een seintje</b><p>Plan een beurt op datum of kilometers. Je krijgt een mail als het bijna zover is.</p></li>
        </ol>
    </section>

    <section class="gar__sec gar__narrow">
        <h2 style="margin-bottom:14px">Gratis, of met Plus</h2>
        @include('garage._compare')
        <p style="margin-top:18px"><a class="btn btn--ghost" href="{{ route('garage.plus') }}">Meer over Garage Plus</a></p>
    </section>

    <section class="gar__sec gar__narrow">
        <h2>Je kenteken blijft van jou</h2>
        <p class="gar__muted" style="margin-top:10px;font-size:16px">We bewaren het versleuteld en tonen het nooit in een gedeelde garage. Verwijder je je motor, dan zijn het kenteken en het logboek ook weg. Meer in onze <a class="accent" href="{{ route('privacy') }}">privacyverklaring</a>.</p>
    </section>
</div>
@endsection
