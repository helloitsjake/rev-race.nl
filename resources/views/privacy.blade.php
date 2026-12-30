@extends('layouts.app')

@php
    /* Privacyverklaring, herschreven 7-12-2026 (RevRace onder ZKDN). De Google Analytics-tekst
       volgt config('revrace.analytics_consentless'): met of zonder toestemming vooraf. */
    $co = config('revrace.company');
    $ga4Free = config('revrace.analytics_consentless');
@endphp

@section('title', 'Privacy | RevRace')
@section('description', 'Hoe RevRace omgaat met je gegevens: wat we bewaren bij een account, een simulatie, een formulier of een claim van een motorzaak, waarom, hoe lang, en wat je rechten zijn.')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap" style="max-width:640px">
            <span class="eyebrow">Privacy</span>
            <h1 style="font-size:clamp(2.25rem,4vw,3.5rem)">Privacy</h1>
            <p class="lede">Wat RevRace bijhoudt, waarom, hoe lang, en wat je rechten zijn.</p>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap legal">
            <h2>Wie is verantwoordelijk?</h2>
            <p>@include('legal._company') {{ $co['name'] }} is verantwoordelijk voor de gegevens die via rev-race.nl verwerkt worden. Vragen? Mail naar <a class="accent" href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a>.</p>

            <h2>Welke gegevens, waarvoor en hoe lang</h2>
            <div class="legal__table">
                <table>
                    <thead><tr><th>Wat</th><th>Welke gegevens</th><th>Waarvoor</th><th>Hoe lang</th></tr></thead>
                    <tbody>
                        <tr><td>Account</td><td>Naam, e-mailadres, versleuteld wachtwoord. Optioneel: lengte, gewicht, rijstijl, rijervaring, rijbewijscategorie en hoe je RevRace vond.</td><td>Inloggen, je garage, simulaties op maat.</td><td>Tot je je account verwijdert.</td></tr>
                        <tr><td>Simulaties</td><td>Account of IP-adres.</td><td>Misbruik en overbelasting voorkomen.</td><td>25 uur.</td></tr>
                        <tr><td>AI-zoekfunctie</td><td>Je zoekopdracht, account of IP-adres.</td><td>Kosten bewaken en misbruik voorkomen.</td><td>IP-adres 30 dagen. De zoekopdracht zelf langer, zonder IP-adres.</td></tr>
                        <tr><td>Contactformulier en meldingen over een motor</td><td>Naam, e-mailadres, je bericht.</td><td>Je vraag beantwoorden.</td><td>Tot je vraag is afgehandeld, maximaal 12 maanden.</td></tr>
                        <tr><td>Partner worden of je zaak claimen</td><td>Naam, rol, zakelijk e-mailadres, telefoonnummer, je bericht. Bij claimen ook het KvK-nummer van de zaak.</td><td>Je aanvraag afhandelen. Bij claimen controleren we automatisch of je e-mailadres bij de website van de zaak hoort, of het KvK-nummer op die website staat en of de zaak in de open data van de RDW voorkomt. Daarna, als je dat aanvinkt, je elke maand de cijfers van je pagina sturen of je informeren over een partnerplek.</td><td>Zolang we contact hebben, en daarna maximaal 24 maanden.</td></tr>
                        <tr id="rijschool"><td>Rijschool zoeken</td><td>Naam, e-mailadres, telefoonnummer (als je dat invult), postcode, welk rijbewijs en wanneer je wilt beginnen.</td><td>Met je toestemming geven we je aanvraag door aan één motorrijschool in je regio, die contact met je opneemt over lessen. Reageert die niet, dan geven we hem door aan een volgende. De rijschool betaalt ons voor de aanvraag en mag je gegevens alleen gebruiken om contact met je op te nemen over lessen. Wordt het niets, dan verwijdert de rijschool je gegevens.</td><td>Bij ons maximaal 12 maanden. Intrekken kan altijd via hello@rev-race.nl.</td></tr>
                        <tr id="garage"><td>Mijn garage</td><td>Je kenteken (versleuteld), de voertuiggegevens van de RDW, kilometerstanden, je onderhoudslogboek en hoe je de motor gebruikt. Bij Garage Plus ook je kosten, bonnen, foto's en circuitdagen.</td><td>Je onderhoud bijhouden. Is je e-mailadres bevestigd, dan mailen we je over gepland onderhoud, je kilometerstand en terugroepacties; uitzetten kan in je garage en onderaan elke mail. Sta je op de lijst voor Garage Plus, dan mailen we je één keer als het er is.</td><td>Tot je de motor of je account verwijdert.</td></tr>
                        <tr><td>Gedeelde uitslag of garage</td><td>De motoren en instellingen. Bij een gedeelde garage ook je voornaam en bijnamen, nooit je kenteken, kilometerstand of logboek.</td><td>De link laten werken.</td><td>Tot je hem verwijdert.</td></tr>
                    </tbody>
                </table>
            </div>
            <p>We verkopen geen gegevens en gebruiken ze niet voor advertenties. Je account verwijderen kan zelf, onderaan je <a class="accent" href="{{ route('profile.edit') }}">profiel</a>.</p>

            <h2 id="meten">Meten</h2>
            @if($ga4Free)
                <p><strong>Google Analytics.</strong> Privacyvriendelijk ingesteld volgens de handleiding van de Autoriteit Persoonsgegevens: met een verwerkersovereenkomst, zonder het delen van gegevens met Google, zonder Google Signals of advertentiefuncties, zonder opslag van IP-adressen en met een bewaartermijn van 14 maanden. Omdat dit weinig gevolgen heeft voor je privacy, vragen we vooraf geen toestemming. Afmelden kan altijd via <button type="button" class="accent legal__btn" data-consent-open>cookie-instellingen</button>; daarna plaatst Google Analytics geen cookies meer en stuurt het niets door.</p>
            @else
                <p><strong>Google Analytics, alleen met je toestemming.</strong> Daarmee zien we welke pagina's en tools gebruikt worden. Zonder toestemming plaatst Google Analytics geen cookies en stuurt het niets door. Je keuze aanpassen kan via <button type="button" class="accent legal__btn" data-consent-open>cookie-instellingen</button>.</p>
            @endif
            <p><strong>Ahrefs Web Analytics.</strong> Telt bezoek zonder cookies en zonder gegevens waarmee je herkenbaar bent.</p>
            <p><strong>Eigen tellers.</strong> We tellen zelf klikken naar partners en hoe vaak de pagina van een motorzaak bekeken of aangeklikt wordt. Per dag opgeteld, zonder IP-adres of cookies. Zodat een weergave niet dubbel telt als je herlaadt, onthoudt je browser dat tot je het tabblad sluit.</p>

            <h2>Cookies</h2>
            <p><strong>Functioneel, altijd aan:</strong> inloggen en beveiliging. <strong>Analytisch:</strong> Google Analytics, zoals hierboven beschreven. Er zijn geen advertentiecookies.</p>

            <h2>Diensten die we gebruiken</h2>
            <ul class="legal__list">
                <li><strong>Hostnet</strong>: hosting van de site en de database, in Nederland.</li>
                <li><strong>Google</strong>: Tag Manager en Analytics.</li>
                <li><strong>Ahrefs</strong>: bezoekstatistiek zonder cookies.</li>
                <li><strong>OpenAI</strong>: specificaties van een motor opzoeken en nieuws herschrijven. Alleen de zoekopdracht gaat mee, nooit je naam of e-mailadres.</li>
                <li><strong>OpenFreeMap en Cloudflare (cdnjs)</strong>: de motorkaart. Je browser haalt de kaarttegels en de kaartsoftware bij hen op; zij zien daarbij je IP-adres.</li>
                <li><strong>PDOK</strong> (overheid): een postcode omzetten naar een locatie. Dat loopt via onze server, dus je IP-adres gaat niet naar PDOK.</li>
                <li><strong>RDW open data</strong> (overheid): bij de kentekencheck vraagt onze server de voertuiggegevens op bij de RDW. Je IP-adres gaat niet naar de RDW. Bij de losse check bewaren we het kenteken niet: alleen het antwoord van de RDW staat een dag in de cache. Staat je motor in Mijn garage, dan vragen we elke week op of er een terugroepactie is.</li>
            </ul>
            <p>Een deel van deze diensten zit buiten de EU, in de Verenigde Staten. Daarvoor gelden het EU-US Data Privacy Framework of standaardcontractbepalingen van de Europese Commissie.</p>

            <h2>Partner- en affiliatelinks</h2>
            <p>Sommige links gaan naar partners, zoals een verzekeraar of trackdayorganisator. Die zijn gemarkeerd als partner. Sluit je via zo'n link iets af, dan kan RevRace daar een vergoeding voor krijgen. Je betaalt niets extra, en we geven geen persoonsgegevens door: de partner ziet alleen dat je via RevRace kwam.</p>

            <h2>Je rechten</h2>
            <p>Je mag je gegevens inzien, laten aanpassen of laten verwijderen, en je mag bezwaar maken tegen het gebruik ervan. Mail naar <a class="accent" href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a>; je krijgt binnen een maand antwoord. Ben je niet tevreden over hoe we ermee omgaan, dan kun je een klacht indienen bij de <a class="accent" href="https://www.autoriteitpersoonsgegevens.nl" target="_blank" rel="noopener">Autoriteit Persoonsgegevens</a>.</p>

            <p class="updated">Laatst bijgewerkt: 29 december 2026</p>
        </div>
    </section>
@endsection
