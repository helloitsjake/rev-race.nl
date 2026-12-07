@extends('layouts.app')

@section('title', 'Privacy - RevRace')
@section('description', 'Hoe RevRace omgaat met je gegevens: welke data er wordt opgeslagen bij een account, een simulatie of het garageprofiel, en waarom.')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap" style="max-width:640px">
            <span class="eyebrow">Privacy</span>
            <h1 style="font-size:clamp(2.25rem,4vw,3.5rem)">Privacy</h1>
            <p class="lede">Wat RevRace bijhoudt, welke cookies er zijn, en hoe je jouw keuze kunt aanpassen.</p>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap legal">
            <h2>Welke gegevens gebruikt RevRace?</h2>
            <p>Voor accounts slaan we naam, e-mailadres, gehasht wachtwoord en optionele profielwaarden op. Voor rate limiting loggen we simulaties per account of IP-adres gedurende de rolling 24-uursperiode.</p>

            <h2 id="rijschool">Rijschoolaanvragen</h2>
            <p>Vraag je via RevRace een motorrijschool aan, dan bewaren we je naam, e-mailadres, postcode, eventueel je telefoonnummer, het rijbewijs dat je wilt halen en wanneer je wilt beginnen. Met jouw toestemming geven we die gegevens door aan maximaal drie motorrijscholen in jouw regio, zodat zij contact met je kunnen opnemen. We gebruiken ze niet voor iets anders en verkopen ze niet aan andere partijen. We bewaren je aanvraag maximaal twaalf maanden. Intrekken of laten verwijderen kan altijd: mail naar <a class="accent" href="{{ route('contact') }}">ons via het contactformulier</a> of antwoord op de bevestigingsmail.</p>

            <h2 id="motorzaken">Motorzaken die hun vermelding claimen</h2>
            <p>Claim je als motorzaak je vermelding, dan bewaren we je naam, je rol, je zakelijke e-mailadres, eventueel je telefoonnummer en wat je wilt laten aanpassen. We gebruiken dat om je vermelding bij te werken, om je (als je dat aanvinkt) maandelijks de bezoekcijfers van je pagina te sturen en, alleen als je daarom vraagt, om je te informeren over een partnerplek. Afmelden of laten verwijderen kan altijd via <a class="accent" href="{{ route('contact') }}">het contactformulier</a>.</p>

            <h2>Partnerlinks</h2>
            <p>Op sommige pagina's staan links naar partners, zoals een verzekeraar. Die zijn gemarkeerd als partner. Sluit je via zo'n link iets af, dan kan RevRace daar een vergoeding voor krijgen. Voor jou verandert de prijs niet, en we geven geen persoonsgegevens door: de partner ziet alleen dat je via RevRace kwam.</p>

            <h2>Cookies</h2>
            <p>RevRace gebruikt twee soorten cookies, plus een cookieloze bezoekteller:</p>
            <ul style="margin:0.6em 0 0.6em 1.2em; color:var(--ink-60)">
                <li><strong>Functioneel, altijd aan.</strong> Sessiecookies voor inloggen en CSRF-beveiliging. Zonder deze cookies werkt inloggen niet.</li>
                <li><strong>Analytisch, privacyvriendelijk ingesteld.</strong> Google Analytics, geladen via Google Tag Manager. Daarmee zien we welke pagina's, vergelijkingen en tools gebruikt worden. We hebben het ingesteld volgens de handleiding van de Autoriteit Persoonsgegevens: er is een verwerkersovereenkomst met Google, Google mag de gegevens niet voor eigen doeleinden gebruiken, Google Signals en advertentiefuncties staan uit, en we koppelen het niet aan andere Google-diensten. Google Analytics slaat geen IP-adressen op. Gegevens worden na 14 maanden verwijderd. Omdat dit weinig gevolgen heeft voor je privacy, vragen we vooraf geen toestemming, maar je kunt je altijd afmelden.</li>
                <li><strong>Anonieme bezoekstatistiek, zonder cookies.</strong> Ahrefs Web Analytics telt bezoeken zonder cookies en zonder gegevens waarmee je herkenbaar bent. Daarvoor is geen toestemming nodig.</li>
                <li><strong>Eigen tellers, zonder cookies.</strong> We tellen zelf hoe vaak er op een partnerlink geklikt wordt en hoe vaak de pagina van een motorzaak bekeken of aangeklikt wordt. Per dag opgeteld, zonder IP-adres of iets waarmee je herkenbaar bent. Zodat een weergave niet dubbel telt als je de pagina herlaadt, onthoudt je browser dat tot je het tabblad sluit.</li>
            </ul>
            <p style="margin-top:0.6em">Liever niet meegeteld in Google Analytics? Meld je af via <button type="button" class="accent" style="background:none;border:none;padding:0;font:inherit;cursor:pointer;text-decoration:underline" data-consent-open>cookie-instellingen</button>, ook onderaan elke pagina te vinden. Daarna plaatst Google Analytics geen cookies meer en stuurt het niets door.</p>

            <h2>Externe diensten</h2>
            <p>Staat een motor niet in onze database, dan kan de site de specificaties opzoeken via OpenAI. Daarbij sturen we alleen de zoekopdracht mee (bijvoorbeeld "bmw s1000rr 2022"), geen naam, e-mailadres of andere persoonsgegevens. Ook nieuwsartikelen over nieuwe modellen worden via OpenAI naar het Nederlands herschreven. Betalingen zijn in deze MVP nog niet zichtbaar geactiveerd.</p>
        </div>
    </section>
@endsection
