@extends('layouts.app')

@php
    /*
     * Motordetailer vinden (27-12-2026, Jake). Alleen echte motordetailers: bedrijven die alleen of
     * vooral motoren doen, plus motorzaken met detailing als eigen dienst. Geen autodetailers.
     * Contact via een offerte op RevRace (pay per lead), geen doorklik naar hun site.
     * Prijzen in de uitleg: zoals de motordetailers ze zelf op hun site zetten (december 2026).
     */
    $n = $detailers->count();
    $faqGroups = collect([
        [
            'title' => 'Detailing en kosten',
            'items' => [
                ['q' => 'Wat is motor detailing?', 'a' => 'Detailing is je motor grondiger schoonmaken en beschermen dan een wasbeurt: reinigen tot in de hoekjes van blok en velgen, lak en chroom polijsten tot de krasjes weg zijn, en afsluiten met wax, een keramische coating of beschermfolie. Een motor vraagt meer handwerk dan een auto, met veel losse delen, chroom, aluminium en een blok dat in het zicht zit.'],
                ['q' => 'Wat kost motor detailing?', 'a' => 'Bij de motordetailers die hun prijzen online zetten, kost wassen en poetsen ongeveer € 125 tot € 160. Poetsen met polijsten zit rond € 245 tot € 380, en polijsten met een keramische coating tussen ongeveer € 350 en € 1.000. Een tourer met koffers of een motor met veel chroom is vaak duurder. Vraag altijd een offerte voor jouw motor.'],
                ['q' => 'Wat is het verschil tussen poetsen, polijsten en coaten?', 'a' => 'Poetsen maakt je motor schoon en geeft glans, maar haalt geen krassen weg. Polijsten slijpt een heel dun laagje van de lak of het chroom, waardoor lichte krassen en doffe plekken verdwijnen. Een coating is een beschermlaag die je na het polijsten aanbrengt: vuil en water hechten minder, en schoonmaken gaat makkelijker.'],
                ['q' => 'Hoe lang gaat een keramische coating op een motor mee?', 'a' => 'Dat hangt af van de coating en van hoe je je motor gebruikt en wast. Detailers noemen vaak twee tot vijf jaar. Vraag welke coating ze gebruiken, hoeveel lagen, en wat je zelf moet doen om hem goed te houden.'],
                ['q' => 'Is beschermfolie (PPF) op een motor zinvol?', 'a' => 'Beschermfolie is een doorzichtige folie tegen steenslag en krassen, vaak op de tank, de voorkant en de plekken waar je knieën of je tas schuren. Je kunt een paar delen laten doen of de hele motor. De prijs hangt sterk af van hoeveel delen je laat beplakken: vraag een offerte.'],
            ],
        ],
        [
            'title' => 'Een detailer kiezen',
            'items' => [
                ['q' => 'Waarom staan er alleen motordetailers in dit overzicht?', 'a' => 'Een motor is geen kleine auto. Veel losse delen, chroom en aluminium, een blok in het zicht en elektronica die niet tegen een hogedrukspuit kan. Daarom tonen we alleen bedrijven die alleen of vooral motoren doen, en motorzaken met detailing als eigen dienst. Autodetailers die er af en toe een motor tussendoor doen, staan er niet in.'],
                ['q' => 'Waar let ik op bij een motordetailer?', 'a' => 'Vraag wat er precies in de prijs zit: hoeveel polijststappen, welke coating en hoe lang die meegaat. Vraag of je foto\'s van eerder motorwerk mag zien, en of ze je motor kunnen ophalen. Een goede detailer kijkt eerst naar je motor voordat hij een prijs noemt.'],
                ['q' => 'Komt een motordetailer ook aan huis?', 'a' => 'Sommige wel. Op de kaart herken je ze aan het label "Komt aan huis". Andere halen je motor op en brengen hem terug, dat zie je dan in hun diensten of vraag je in je aanvraag.'],
                ['q' => 'Wanneer laat je je motor het best detailen?', 'a' => 'Veel rijders doen het voor het seizoen begint, zodat de motor glanst als het weer droog is, of na het seizoen, voordat hij de stalling in gaat. Na een winter met zout op de weg is grondig schoonmaken extra belangrijk tegen roest. Detailers zijn in het voorjaar het drukst: vraag op tijd aan.'],
            ],
        ],
        [
            'title' => 'Over RevRace',
            'items' => [
                ['q' => 'Wat kost een offerteaanvraag via RevRace?', 'a' => 'Voor jou niets. De detailer betaalt RevRace een vast bedrag per aanvraag die binnenkomt. De volgorde op de kaart koop je daarmee niet: die gaat op afstand.'],
                ['q' => 'Ik ben motordetailer. Hoe kom ik in dit overzicht?', 'a' => 'Stuur ons een bericht via de contactpagina met je bedrijfsnaam, plaats en wat je doet. We nemen alleen bedrijven op die echt motoren doen. Vermelding is gratis; je betaalt alleen per aanvraag die binnenkomt, en de eerste is gratis.'],
            ],
        ],
    ]);
@endphp

@section('title', \App\Support\SeoText::title(['Motordetailer bij jou in de buurt: motor detailing, coating en PPF', 'Motordetailer in de buurt: detailing, coating en PPF']))
@section('description', 'Vind een motordetailer bij jou in de buurt: ' . $n . ' bedrijven die echt motoren doen, op de kaart. Wat poetsen, polijsten, keramische coating en PPF kosten, en gratis een offerte aanvragen.')

@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush
@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motordetailers', null]],
        'title' => 'Motordetailer bij jou in de buurt',
        'lead' => 'Alleen bedrijven die echt motoren doen: poetsen, polijsten, keramische coating en beschermfolie. Typ je postcode, kies een detailer en vraag gratis een offerte aan.',
        'photo' => ['base' => 'images/pagina/detailers', 'widths' => [800, 1400], 'pos' => '40% 50%', 'ratio' => .667],
        'stats' => [
            ['label' => 'Motordetailers', 'value' => $n],
            ['label' => 'Provincies', 'value' => $provinces],
            ['label' => 'Offerte aanvragen', 'value' => 'Gratis'],
        ],
        'note' => 'Peildatum ' . $checked,
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section" id="kaart">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $items,
                'title' => 'Zoek een motordetailer',
                'where' => 'in Nederland',
                'kindLabels' => \App\Support\Detailers::KINDS,
                'noun' => ['motordetailer', 'motordetailers'],
                'row' => 'platform._place-row',
                'credit' => 'Alleen bedrijven die alleen of vooral motoren doen, en motorzaken met detailing als eigen dienst. Samengesteld uit de eigen sites van de bedrijven.',
            ])
        </div>
    </section>

    @include('partials.detailer-lead', ['detailers' => $detailers])

    <section class="chapter chapter--dark chapter--tight" id="kosten">
        <div class="wrap">
            <h2>Wat kost motor detailing?</h2>
            <p class="lede" style="color:var(--paper-60)">Zo rekenen de motordetailers die hun prijzen online zetten. Je betaalt meer voor een tourer met koffers, veel chroom of een motor die er lang niet schoon is geweest.</p>
            <ol class="guide-steps">
                <li><b>Wassen en poetsen: ongeveer € 125 tot € 160</b><span>Grondig reinigen, ook blok, velgen en ketting, en afwerken met wax of sealant. Krasjes blijven zitten, maar je motor glanst weer.</span></li>
                <li><b>Poetsen en polijsten: ongeveer € 245 tot € 380</b><span>Machinaal polijsten van lak en chroom haalt lichte krassen, waas en doffe plekken weg. Het verschil zie je vooral op een donkere tank.</span></li>
                <li><b>Polijsten en keramische coating: ongeveer € 350 tot € 1.000</b><span>Na het polijsten een coating die twee tot vijf jaar meegaat, volgens de detailers. Vuil en water hechten minder, dus schoonmaken gaat sneller.</span></li>
                <li><b>Beschermfolie (PPF): op offerte</b><span>Doorzichtige folie tegen steenslag en krassen, vaak op de tank en de voorkant. Hoeveel het kost, hangt af van het aantal delen.</span></li>
            </ol>
            <p class="guide-note" style="color:var(--paper-60)">Bron: de prijzen op de eigen sites van motordetailers in dit overzicht, december 2026. Een detailer kan pas een echte prijs noemen als hij je motor heeft gezien.</p>
        </div>
    </section>

    <section class="chapter chapter--tight" id="kiezen">
        <div class="wrap">
            <h2>Waarom alleen motordetailers?</h2>
            <p class="lede">Een motor is geen kleine auto. Daarom tonen we alleen bedrijven die er echt verstand van hebben.</p>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">Materiaal</span><h3>Chroom, aluminium en carbon</h3><p>Elk materiaal vraagt een eigen middel en een eigen aanpak. Wat lak mooi maakt, kan aluminium dof maken.</p></article>
                <article class="guide-card"><span class="guide-card__k">Techniek</span><h3>Blok en elektronica in het zicht</h3><p>Geen hogedrukspuit op stekkers, lagers en het dashboard. Een motordetailer weet waar water niet mag komen.</p></article>
                <article class="guide-card is-hot"><span class="guide-card__k">Jouw aanvraag</span><h3>Eén detailer, geen spam</h3><p>Je aanvraag gaat naar één detailer. Kies er zelf een op de kaart, of laat ons er een zoeken bij jou in de buurt.</p></article>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over motor detailing', 'lead' => 'Over kosten, coating, beschermfolie en een detailer kiezen.'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Ben je motordetailer?</h2>
            <p class="lede">Doe je echt motoren en sta je er nog niet tussen? Vermelding is gratis. Je betaalt alleen per aanvraag die binnenkomt, en de eerste is gratis.</p>
            <a class="btn btn--primary" href="{{ route('contact') }}">Meld je aan</a>
        </div>
    </section>
@endsection
