@extends('layouts.app')

{{-- Motorpaspoort (9-12-2026): kentekencheck motor op RDW open data, met RevRace-context erbij. --}}
@section('title', 'Kenteken check motor: gratis bouwjaar, vermogen, A2 en wegenbelasting | RevRace')
@section('description', 'Gratis kentekencheck voor je motor: bouwjaar, vermogen, gewicht, of hij A2-geschikt is, openstaande terugroepacties, verzekerd of niet en wat de wegenbelasting per provincie is. Uit de open data van de RDW.')
@section('bodyClass', 'home-photo')

@section('content')
    <header class="kenteken-hero">
        <div class="wrap kenteken-hero__inner">
            <p class="eyebrow" style="color:var(--paper-60)">Motorpaspoort</p>
            <h1>Kenteken check motor</h1>
            <p class="lede">Vul een kenteken in en zie alles over die motor: bouwjaar, vermogen, of hij A2-geschikt is, terugroepacties en wat hij aan wegenbelasting kost.</p>
            @include('kenteken._form')
            <p class="kenteken-hero__note">Gratis, uit de open data van de RDW. Voor deze check bewaren we je kenteken niet.</p>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap guide-cards">
            <article class="guide-card"><span class="guide-card__k">Kopen</span><h3>Check een occasion</h3><p>Klopt het bouwjaar met de advertentie? Staat er een terugroepactie open? Is de kilometerstand logisch volgens de RDW?</p></article>
            <article class="guide-card is-hot"><span class="guide-card__k">A2-rijbewijs</span><h3>Mag ik hierop rijden?</h3><p>We rekenen het vermogen en de verhouding tot het gewicht na tegen de A2-grens: maximaal 35 kW en 0,2 kW per kilo.</p></article>
            <article class="guide-card"><span class="guide-card__k">Kosten</span><h3>Wegenbelasting</h3><p>Wat je per kwartaal betaalt in jouw provincie, en of de motor als 40-jarige al vrijgesteld is.</p></article>
        </div>
    </section>
@endsection
