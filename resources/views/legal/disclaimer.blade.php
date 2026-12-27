@extends('layouts.app')

@section('title', 'Disclaimer | RevRace')
@section('description', 'Simulaties en specificaties op RevRace zijn een benadering en geen koopadvies. Gegevens van motorzaken komen van derden. Lees wat dat voor je betekent.')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap" style="max-width:640px">
            <span class="eyebrow">Disclaimer</span>
            <h1 style="font-size:clamp(2.25rem,4vw,3.5rem)">Disclaimer</h1>
            <p class="lede">RevRace helpt je verder als motorrijder, van rijschool kiezen tot motor vergelijken en het circuit op. We doen ons best om alles te laten kloppen, maar dit moet je weten.</p>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap legal">
            <h2>Simulaties zijn een benadering</h2>
            <p>Een race tussen twee motoren is een berekening op basis van specificaties, geen meting. In het echt tellen ook de rijder, de banden, het weer en het onderhoud mee.</p>

            <h2>Specificaties kunnen afwijken</h2>
            <p>Een deel komt uit openbare bronnen, een deel is met AI opgezocht. Controleer belangrijke cijfers altijd bij de fabrikant of de dealer voor je koopt. Zie je een fout? Meld het op de pagina van de motor.</p>

            <h2>Geen koopadvies</h2>
            <p>De wizard, toplijsten en kostenberekeningen helpen je oriënteren. De keuze en het risico liggen bij jou. Bedragen voor verzekering, wegenbelasting en onderhoud zijn indicaties.</p>

            <h2>Gegevens van motorzaken komen van derden</h2>
            <p>Adressen, merken en openingstijden komen van de dealerzoekers van de merken, RDW open data en OpenStreetMap. Ze kunnen verouderd zijn. Een vermelding betekent niet dat een zaak met ons samenwerkt, tenzij er "partner" bij staat. Klopt er iets niet? <a class="accent" href="{{ route('contact') }}">Laat het weten</a>, of claim als eigenaar gratis je vermelding.</p>

            <h2>Links naar andere sites</h2>
            <p>Voor de inhoud van sites van anderen zijn we niet verantwoordelijk. Partnerlinks zijn gemarkeerd; zie de <a class="accent" href="{{ route('privacy') }}">privacyverklaring</a>.</p>

            <h2>Aansprakelijkheid</h2>
            <p>{{ config('revrace.company.name') }} is niet aansprakelijk voor schade die ontstaat door het gebruik van RevRace, behalve bij opzet of grove nalatigheid.</p>

            <p class="updated">Laatst bijgewerkt: 7 december 2026</p>
        </div>
    </section>
@endsection
