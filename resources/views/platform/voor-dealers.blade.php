@extends('layouts.app')

@php
    /*
     * Voor dealers en motorzaken (plan 2027, 26-12-2026). Gratis vermelding (claimen), proefritaanvragen
     * altijd per stuk (eerste gratis), en los daarvan Dealer Pro: een prominente plek, geen garantie op
     * aanvragen. Prijzen uit config/leads.php.
     * Data en rangorde zijn nooit te koop: partners staan hoger, altijd met label.
     */
    $plan = \App\Support\Plans::get('dealer');
    $now = \App\Support\Plans::currentPrice('dealer');
    $isIntro = $now < $plan['price'];
    $eur = fn ($n) => \App\Support\Plans::eur($n);
    $shops = \App\Support\PlatformData::allShops();
    $groups = collect([
        ['title' => 'Vermelding', 'items' => [
            ['q' => 'Staat mijn zaak al op RevRace?', 'a' => 'Waarschijnlijk wel. Op RevRace staan ' . $shops->count() . ' motorzaken en dealers, uit de dealerzoekers van de merken, de RDW-erkenning en OpenStreetMap. Zoek je zaak in de motorzakenvinder. Staat hij er niet tussen, mail dan naar hello@rev-race.nl.'],
            ['q' => 'Wat levert claimen op?', 'a' => 'Claimen is gratis. Je zaak krijgt het vinkje Geverifieerd, je kunt je gegevens laten aanpassen en je krijgt elke maand een overzicht van hoe vaak je pagina bekeken is en hoe vaak bezoekers op route, website of bellen klikten.'],
        ]],
        ['title' => 'Proefritten en Dealer Pro', 'items' => [
            ['q' => 'Hoe werkt een proefritaanvraag?', 'a' => 'Op de pagina van je zaak kan een bezoeker een proefrit aanvragen, met naam, telefoon, het model en het rijbewijs. Wij sturen de aanvraag alleen naar jouw zaak. De eerste is gratis, daarna ' . $eur($plan['lead_price']) . ' per aanvraag, exclusief btw.'],
            ['q' => 'Wat krijg ik met Dealer Pro?', 'a' => 'De bovenste plek in jouw plaats en regio en op de merkpagina\'s van je merken, een opvallende kaart met het label RevRace-partner en een eigen overzicht met bezoek, kliks en aanvragen. Het kost ' . $eur($now) . ' per maand, maandelijks opzegbaar. Het is een advertentieplek: we garanderen geen aanvragen, en proefritaanvragen betaal je los, ' . $eur($plan['lead_price']) . ' per stuk.'],
            ['q' => 'Kan ik een andere zaak lager laten zetten?', 'a' => 'Nee. Partners staan hoger en hebben een label, maar we halen geen andere zaken weg en passen geen gegevens van anderen aan. De cijfers en de volgorde op basis van cijfers blijven gelijk. Bezoekers moeten op RevRace kunnen vertrouwen.'],
        ]],
    ]);
    $plans = [
        ['k' => 'Voor elke zaak', 'name' => 'Gratis vermelding', 'price' => 0, 'unit' => 'altijd', 'points' => ['Eigen pagina met adres, merken en openingstijden', 'Vinkje Geverifieerd na claimen', 'Elke maand je bezoek en kliks'], 'cta' => [route('platform.dealers'), 'Zoek je zaak en claim']],
        ['k' => 'Alleen betalen voor resultaat', 'name' => 'Proefritaanvragen', 'price' => $plan['lead_price'], 'unit' => 'per aanvraag', 'note' => 'De eerste aanvraag is gratis.', 'points' => ['Aanvragen van bezoekers die jouw zaak kozen', 'Met model, rijbewijs en telefoonnummer', 'Klopt een aanvraag niet, dan vervalt hij'], 'cta' => [route('platform.dealers'), 'Zoek je zaak']],
        ['k' => 'Opvallen in je regio', 'name' => $plan['name'], 'price' => $now, 'was' => $isIntro ? $plan['price'] : null, 'unit' => 'per maand', 'note' => 'Een plek op de site, geen garantie op aanvragen. Maandelijks opzegbaar.', 'hot' => true, 'flag' => $isIntro ? 'Introductie' : null, 'points' => ['Bovenaan in je plaats, je regio en op je merkpagina\'s', 'Opvallende kaart met het label RevRace-partner', 'Je eigen overzicht: bezoek, kliks, aanvragen', 'Los van aanvragen: die blijven ' . $eur($plan['lead_price']) . ' per stuk'], 'cta' => ['mailto:hello@rev-race.nl?subject=' . rawurlencode('Dealer Pro'), 'Mail ons over Dealer Pro'], 'slots' => $isIntro ? [\App\Support\Plans::introTaken('dealer'), $plan['intro_slots']] : null],
    ];
@endphp

@section('title', 'Meer klanten voor je motorzaak of dealer | RevRace')
@section('description', 'Proefritaanvragen en een plek bovenaan voor motorzaken en dealers. Gratis vermelding, ' . \App\Support\Plans::eur($plan['lead_price']) . ' per proefritaanvraag of Dealer Pro.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorzaken', route('platform.dealers')], ['Voor dealers', null]],
        'title' => 'Meer motorrijders in je zaak',
        'lead' => 'Motorrijders gebruiken RevRace van hun eerste les tot hun snelste ronde: rijschool, motorkeuze, kosten, kopen en het circuit. Wie een motor zoekt, vindt hier jouw zaak. Met proefritaanvragen en een plek bovenaan maak je daar klanten van.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400], 'pos' => '50% 50%'],
        'stats' => [
            ['label' => 'Motorzaken en dealers', 'value' => $shops->count()],
            ['label' => 'Officiële dealers', 'value' => $shops->where('official', true)->count()],
            ['label' => 'Eerste aanvraag', 'value' => 'gratis'],
        ],
        'jump' => [['Pakketten', 'pakketten'], ['Hoe het werkt', 'werkt'], ['Vragen', 'faq']],
    ])

    <section class="chapter chapter--tight" id="pakketten">
        <div class="wrap">
            <h2>Kies hoe je meedoet</h2>
            <p class="lede">Elke zaak staat gratis op RevRace. Proefritaanvragen betaal je per stuk; bovenaan staan met Dealer Pro is een losse keuze. Bedragen exclusief btw.</p>
            @include('partials.plan-cards', ['plans' => $plans])
        </div>
    </section>

    <section class="chapter chapter--tight" id="werkt">
        <div class="wrap">
            <h2>Zo werkt het</h2>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">1 · Claimen</span><h3>Zoek je zaak</h3><p>Zoek je zaak in de motorzakenvinder en klik op Zaak claimen. We controleren dat de aanvraag van de zaak zelf komt.</p></article>
                <article class="guide-card is-hot"><span class="guide-card__k">2 · Aanvragen</span><h3>Bezoekers vragen een proefrit aan</h3><p>Op je pagina staat een formulier voor een proefrit. De aanvraag gaat alleen naar jouw zaak, jij belt de klant.</p></article>
                <article class="guide-card"><span class="guide-card__k">3 · Inzicht</span><h3>Je ziet wat het oplevert</h3><p>Elke maand je bezoek, kliks op route, website en bellen, en je aanvragen. Met Dealer Pro altijd actueel in je eigen overzicht.</p></article>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Voor dealers en motorzaken', 'lead' => 'Over claimen, proefritten en Dealer Pro.'])
@endsection
