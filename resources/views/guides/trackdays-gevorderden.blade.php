@extends('layouts.app')

@php
    /*
     * Trackdays voor gevorderden (rebranding 27-12-2026): de circuitrijder voorbij de eerste trackday.
     * Feiten nagelezen op 27-12-2026 bij de bronnen onderaan (FAQ Trackdays4all, KNMV sportlicentie,
     * KNMV wegracecursus, KNMV technisch reglement wegrace 2026). Regels verschillen per organisator en
     * per dag: daarom voorzichtig geformuleerd. Geen bedragen of tijden die we niet kunnen onderbouwen.
     */
    $sources = [
        ['Trackdays4all, veelgestelde vragen (groepen, transponder, geluid, keuring, kleding)', 'https://www.trackdays4all.nl/faq'],
        ['KNMV, sportlicentie aanvragen', 'https://knmv.nl/motorsport/sportlicentie-aanvragen/'],
        ['KNMV, wegracecursus', 'https://knmv.nl/wegrace/wegracecursus/'],
        ['KNMV, technisch reglement wegrace 2026', 'https://knmv.nl/wp-content/uploads/2026/03/KNMV-Wegrace-Technisch-Reglement-2026-versie-25.03.2026.pdf'],
    ];
    $groups = collect([['title' => 'Trackdays voor gevorderden', 'items' => [
        ['q' => 'Wanneer ben je klaar voor een snellere groep?', 'a' => 'Als je in je eigen groep steeds moet wachten om in te halen en je rondetijden stabiel zijn. Bij de meeste organisatoren geef je bij het boeken je ervaring en je beste rondetijd op. Trackdays4all kijkt tijdens de dag naar de rondetijden en kan je naar een andere groep verplaatsen. Twijfel je, blijf dan een groep lager: daar leer je meer dan wanneer je de hele dag wordt ingehaald.'],
        ['q' => 'Heb je slicks nodig op een trackday?', 'a' => 'Nee. Bij de meeste trackdays zijn goede straatbanden genoeg, zeker in de langzamere groepen. In de snelle groepen rijden veel mensen op trackbanden of slicks, met bandenwarmers omdat die banden pas op temperatuur goed werken. Vraag de juiste bandenspanning voor het circuit na bij de fabrikant of de bandenservice ter plaatse.'],
        ['q' => 'Hoe werkt tijdwaarneming op een trackday?', 'a' => 'Met een transponder op je motor die bij elke ronde een signaal geeft. Bij Trackdays4all is tijdwaarneming gratis en krijg je bij je eerste inschrijving een transponder. Bij andere organisatoren huur je er een of is er geen tijdwaarneming: check het bij het boeken.'],
        ['q' => 'Wat is het verschil tussen een Basis Sportlicentie en een Startlicentie?', 'a' => 'Volgens de KNMV is de Basis Sportlicentie een jaarlicentie per discipline voor trainen en clubwedstrijden in Nederland. De Startlicentie is voor officiële, Europese en internationale wedstrijden. Wil je eerst proeven, dan is er een Dagpas per datum en discipline.'],
        ['q' => 'Moet je een cursus volgen voor een wegracelicentie?', 'a' => 'Voor een KNMV-startlicentie wegrace wel: die cursus is daarvoor verplicht. Je krijgt een certificaat dat drie jaar geldig is, de licentie zelf vraag je daarna los aan. Volgens de KNMV kan de cursus bij verschillende aanbieders, zoals Trackdays4all, CRT, Racing School Europe en Toms/RSZ.'],
    ]]]);
@endphp

@section('title', 'Trackdays voor gevorderden: groepen, banden en licentie | RevRace')
@section('description', 'Voorbij je eerste trackday: hoe je doorschuift naar een snellere groep, trackbanden en bandenwarmers, transponder en rondetijden, je motor voorbereiden en de stap naar clubraces met een KNMV-licentie.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Trackdays', route('platform.trackdays')], ['Gevorderden', null]],
        'title' => 'Trackdays voor gevorderden',
        'lead' => 'Je eerste trackday zit erop. Wat verandert er als je sneller wordt: je groep, je banden, je rondetijden, je motor en misschien je eerste clubrace.',
        'photo' => ['base' => 'images/hero/bocht', 'widths' => [800, 1400, 2000], 'pos' => '24% 45%'],
        'jump' => [['Groepen', 'groepen'], ['Banden', 'banden'], ['Motor', 'motor'], ['Licentie', 'licentie'], ['Vragen', 'faq']],
    ])

    <section class="chapter chapter--tight" id="groepen">
        <div class="wrap">
            <h2>1. Groepsindeling en doorschuiven</h2>
            <p class="lede">Bij de meeste organisatoren word je ingedeeld op ervaring en rondetijd. Je geeft bij het boeken je beste tijd op, en tijdens de dag kijkt de organisatie mee.</p>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">Boeken</span><h3>Geef een eerlijke rondetijd op</h3><p>Weet je je tijd niet, kies dan de groep onder de groep die je denkt. Trackdays4all heeft bijvoorbeeld altijd een beginners-, een gevorderden- en een snelle groep.</p></article>
                <article class="guide-card"><span class="guide-card__k">Tijdens de dag</span><h3>Doorschuiven kan</h3><p>Past je tempo niet bij je groep, dan kan de organisatie je verplaatsen. Vind je zelf dat je verkeerd zit, meld het dan bij de organisatie in de pits.</p></article>
                <article class="guide-card"><span class="guide-card__k">Let op</span><h3>Sneller is niet altijd beter</h3><p>In een te snelle groep word je de hele dag ingehaald en leer je weinig. Wij zouden pas doorschuiven als je in je eigen groep steeds moet wachten.</p></article>
            </div>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight" id="banden">
        <div class="wrap">
            <h2>2. Banden, transponder en geluid</h2>
            <ol class="guide-steps">
                <li><b>Straatbanden zijn vaak genoeg</b><span>In de langzamere groepen rijden de meeste mensen op goede straat- of sportbanden met voldoende profiel. Versleten banden en remblokken worden bij de keuring afgekeurd.</span></li>
                <li><b>Trackbanden en slicks in de snelle groep</b><span>Die werken pas goed op temperatuur. Daarom gebruiken rijders er bandenwarmers bij. Of bandenwarmers en slicks zijn toegestaan, staat in de regels van je organisator.</span></li>
                <li><b>Bandenspanning op het circuit</b><span>Die is meestal anders dan op de weg en hangt af van band, motor en temperatuur. Vraag de waarde na bij de bandenfabrikant of de bandenservice op het circuit, en meet tussen de sessies.</span></li>
                <li><b>Transponder en rondetijden</b><span>Met een transponder op je motor zie je je tijd per ronde. Bij Trackdays4all is tijdwaarneming gratis en krijg je bij je eerste inschrijving een transponder. Andere organisatoren verhuren er een, of hebben geen tijdwaarneming.</span></li>
                <li><b>Geluidslimiet per circuit</b><span>De limiet verschilt per circuit en per dag, en met een open uitlaat zit je er sneller boven. Kijk op de <a href="{{ route('platform.trackdays') }}#circuits">circuitpagina's</a> en in de bevestiging van je organisator.</span></li>
            </ol>
        </div>
    </section>

    <section class="chapter chapter--tight" id="motor">
        <div class="wrap">
            <h2>3. Je motor en je uitrusting</h2>
            <p class="lede">Op een trackday gaat je motor door de technische keuring. Hoe sneller je rijdt, hoe meer het uitmaakt dat alles goed vastzit.</p>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">Keuring</span><h3>Spiegels en verlichting</h3><p>Afplakken of demonteren: glas kan bij een val op de baan blijven liggen. Dat vragen veel organisatoren, Trackdays4all ook.</p></article>
                <article class="guide-card"><span class="guide-card__k">Remmen</span><h3>Remblokken en remvloeistof</h3><p>Op het circuit rem je vaker en harder dan op de weg. Laat remblokken en remvloeistof voor het seizoen nakijken, en kijk tussen de sessies of er niets lekt.</p></article>
                <article class="guide-card"><span class="guide-card__k">Wedstrijden</span><h3>Borgdraad en water als koelvloeistof</h3><p>In wedstrijden vraagt het technisch reglement van de KNMV meer, zoals olieplugs en filters die met borgdraad zijn geborgd en in bepaalde klassen alleen water als koelvloeistof. Op trackdays geldt wat je organisator eist.</p></article>
                <article class="guide-card"><span class="guide-card__k">Uitrusting</span><h3>Pak, rugprotector, laarzen</h3><p>Een goedgekeurde integraalhelm, een leren pak (een- of tweedelig), handschoenen, laarzen en een rugprotector. Bij Trackdays4all mag een airbagpak ook.</p></article>
                <article class="guide-card is-hot"><span class="guide-card__k">Coaching</span><h3>Instructie op jouw niveau</h3><p>Ook als je al vaker reed, haal je met instructie sneller tijd dan alleen. Vraag de organisator of er een instructeur in jouw groep meerijdt of aparte coaching is.</p></article>
                <article class="guide-card"><span class="guide-card__k">Verzekering</span><h3>Schade op het circuit</h3><p>Bijna elke motorverzekering sluit het circuit uit. Wat er wel bestaat, staat op onze <a class="accent" href="{{ route('platform.insurance') }}#circuit">verzekeringspagina</a>.</p></article>
            </div>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight" id="licentie">
        <div class="wrap">
            <h2>4. De stap naar clubraces</h2>
            <ol class="guide-steps">
                <li><b>Licentie via de KNMV</b><span>Voor wedstrijden in Nederland heb je een sportlicentie van de KNMV nodig. De Basis Sportlicentie is een jaarlicentie per discipline voor trainen en clubwedstrijden in Nederland. De Startlicentie is voor officiële, Europese en internationale wedstrijden.</span></li>
                <li><b>Eerst proeven kan</b><span>Met een Dagpas, per datum en discipline, maak je kennis met een tak van sport zonder meteen een jaarlicentie te nemen.</span></li>
                <li><b>Wegracecursus voor een startlicentie</b><span>Voor een KNMV-startlicentie wegrace volg je eerst een cursus. Het certificaat is drie jaar geldig; de licentie vraag je daarna los aan. De cursus kan volgens de KNMV bij verschillende aanbieders, zoals Trackdays4all, CRT, Racing School Europe en Toms/RSZ.</span></li>
                <li><b>Waar je rijdt</b><span>Wegraces in Nederland worden volgens de KNMV verreden op het TT Circuit Assen en de Varsselring in Hengelo (Gelderland). Een recreatief KNMV-lidmaatschap heb je voor een licentie niet nodig.</span></li>
            </ol>
            <p class="guide-note" style="color:var(--paper-60)">De KNMV past regels per seizoen aan. Check altijd de actuele voorwaarden op <a style="color:var(--paper)" href="https://knmv.nl/motorsport/sportlicentie-aanvragen/" target="_blank" rel="noopener">knmv.nl</a> voor je een licentie aanvraagt.</p>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <div class="guide-cta">
                <div><b>Je volgende dag op het circuit</b><span>Alle organisatoren naast elkaar, op circuit, prijs en groepen.</span></div>
                <a class="btn btn--primary" href="{{ route('platform.trackdays') }}">Vergelijk trackdays</a>
            </div>
            <div class="guide-cta">
                <div><b>Welke motor is het snelst rond?</b><span>Berekende rondetijden per motor op TT Circuit Assen. Goed om motoren te vergelijken, geen voorspelling van jouw tijd.</span></div>
                <a class="btn btn--ghost" href="{{ route('platform.trackdays.circuit', 'assen') }}#rondetijden">Rondetijden Assen</a>
            </div>
            <div class="guide-cta">
                <div><b>Verzekerd op het circuit?</b><span>Wat de verzekeraars in hun voorwaarden zeggen over trackdays.</span></div>
                <a class="btn btn--ghost" href="{{ route('platform.insurance') }}#circuit">Circuit en verzekering</a>
            </div>
            <div class="guide-cta">
                <div><b>Trackdays4all</b><span>Onze partner, met beginners-, gevorderden- en snelle groepen en een wegracecursus.</span></div>
                <a class="btn btn--ghost" href="{{ route('partners.show', 'trackdays4all') }}">Bekijk Trackdays4all</a>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Vragen van gevorderden', 'lead' => 'Over groepen, banden, tijdwaarneming en licenties.'])

    <section class="chapter chapter--tight">
        <div class="wrap">
            <h2>Bronnen</h2>
            <ul class="guide-note">
                @foreach($sources as [$label, $url])
                    <li><a href="{{ $url }}" target="_blank" rel="noopener">{{ $label }}</a></li>
                @endforeach
            </ul>
            <p class="guide-note">Nagelezen op 27 december 2026. Regels verschillen per organisator, per circuit en per seizoen: wat je organisator of de KNMV zegt, is leidend.</p>
        </div>
    </section>
@endsection
