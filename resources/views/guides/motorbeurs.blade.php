@extends('layouts.app')

@php
    /*
     * Beursgids MOTORbeurs Utrecht (9-12-2026): 8.200 zoekopdrachten per maand, KD 0, vaste datum.
     * Alleen bevestigde feiten (datum, plaats). Openingstijden en prijzen 2027 zijn nog niet officieel:
     * we verwijzen naar de organisator en noemen de vorige editie expliciet als vorige editie.
     */
    $from = \Illuminate\Support\Carbon::parse($fair['from'])->locale('nl');
    $to = \Illuminate\Support\Carbon::parse($fair['to'])->locale('nl');
    $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($from, false));
    $groups = collect([
        ['title' => 'Praktisch', 'items' => [
            ['q' => 'Wanneer is de MOTORbeurs Utrecht ' . $fair['year'] . '?', 'a' => 'Van ' . $from->translatedFormat('l j F') . ' tot en met ' . $to->translatedFormat('l j F Y') . ', in de ' . $fair['place'] . '. Dat staat op de site van de organisator.'],
            ['q' => 'Wat kost een kaartje?', 'a' => 'De prijzen voor ' . $fair['year'] . ' zijn nog niet bekend. ' . $fair['last_edition_prices'] . ' Kijk voor de actuele prijzen op motorbeursutrecht.nl.'],
            ['q' => 'Wat zijn de openingstijden?', 'a' => 'De organisator publiceert de openingstijden voor ' . $fair['year'] . ' later. Bij vorige edities waren donderdag en vrijdag tot in de avond open en het weekend tot de middag. Check motorbeursutrecht.nl voor je gaat.'],
            ['q' => 'Is de beurs geschikt voor kinderen?', 'a' => 'Ja, de beurs is voor alle leeftijden. Volgens de organisator moeten kinderen onder de 12 onder begeleiding van een volwassene zijn.'],
        ]],
        ['title' => 'Voorbereiden', 'items' => [
            ['q' => 'Hoe bereid ik me voor als ik een motor wil kopen?', 'a' => 'Bepaal vooraf je budget per maand (niet alleen de aanschaf), je rijbewijs (A2 of A) en twee of drie modellen die je wilt zitten. Op RevRace laat je ze tegen elkaar racen en zie je wat ze per maand kosten. Op de beurs kun je dan gericht vragen stellen en zelf op de motoren zitten.'],
            ['q' => 'Waar let ik op als ik op een motor ga zitten?', 'a' => 'Kom je met beide voeten (of met de bal van je voeten) bij de grond? Kun je het stuur ontspannen vasthouden zonder ver voorover te hangen? Pak de motor ook even van de standaard: dan voel je of het gewicht bij je past.'],
        ]],
    ]);
    $schema = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $fair['name'] . ' ' . $fair['year'],
        'startDate' => $fair['from'],
        'endDate' => $fair['to'],
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => ['@type' => 'Place', 'name' => $fair['place'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Utrecht', 'addressCountry' => 'NL']],
        'url' => $fair['url'],
    ];
@endphp

@section('title', 'MOTORbeurs Utrecht ' . $fair['year'] . ': datum, tickets en je beursplan | RevRace')
@section('description', 'MOTORbeurs Utrecht ' . $fair['year'] . ' is van ' . $from->translatedFormat('j') . ' tot ' . $to->translatedFormat('j F') . ' in de ' . $fair['place'] . '. Datum, tickets, openingstijden en een beursplan: welke motoren je wilt zitten, wat ze kosten en hoe ze tegen elkaar racen.')
@section('bodyClass', 'home-photo')

@push('head')
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['MOTORbeurs Utrecht ' . $fair['year'], null]],
        'title' => 'MOTORbeurs Utrecht ' . $fair['year'],
        'lead' => 'Van ' . $from->translatedFormat('j') . ' tot en met ' . $to->translatedFormat('j F') . ' in de ' . $fair['place'] . '. Maak vooraf je beursplan: welke motoren je wilt zitten, wat ze kosten en wie er wint.',
        'photo' => ['base' => 'images/pagina/vergelijken', 'widths' => [800, 1400, 2000], 'pos' => '50% 50%'],
        'stats' => array_values(array_filter([
            $daysLeft > 0 ? ['label' => 'Dagen tot de beurs', 'value' => $daysLeft] : null,
            ['label' => 'Beursdagen', 'value' => 4],
            ['label' => 'Motoren om te vergelijken', 'value' => $motorCount],
        ])),
        'note' => 'Datum en plaats volgens motorbeursutrecht.nl',
        'jump' => [['Praktisch', 'praktisch'], ['Beursplan', 'plan'], ['Na de beurs', 'na'], ['Vragen', 'faq']],
    ])

    <section class="chapter chapter--tight" id="praktisch">
        <div class="wrap guide-cards guide-cards--facts">
            <article class="guide-card"><span class="guide-card__k">Wanneer</span><h3>{{ $from->translatedFormat('j') }} tot en met {{ $to->translatedFormat('j F Y') }}</h3><p>Donderdag tot en met zondag.</p></article>
            <article class="guide-card"><span class="guide-card__k">Waar</span><h3>{{ $fair['place'] }}</h3><p>Midden in het land, naast station Utrecht Centraal.</p></article>
            <article class="guide-card"><span class="guide-card__k">Tickets</span><h3>Online goedkoper</h3><p>Prijzen {{ $fair['year'] }} volgen. {{ $fair['last_edition_prices'] }}</p><a class="btn btn--ghost" href="{{ $fair['url'] }}" target="_blank" rel="noopener">Naar motorbeursutrecht.nl</a></article>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight" id="plan">
        <div class="wrap">
            <h2>Je beursplan in vier stappen</h2>
            <ol class="guide-steps">
                <li><b>Kies je richting</b><span>Beantwoord drie vragen en zie welke motoren bij je rijstijl passen. <a href="{{ route('wizard.index') }}">Welke motor past bij mij?</a></span></li>
                <li><b>Check je rijbewijs</b><span>Rijd je A2? Dan heb je {{ $a2Count }} modellen om uit te kiezen. <a href="{{ route('a2-motoren') }}">Bekijk de A2-motoren</a>. Nog geen rijbewijs? <a href="{{ route('guides.licence') }}">Zo haal je het</a>.</span></li>
                <li><b>Laat je favorieten racen</b><span>Zet je twee favorieten tegen elkaar, droog en nat, met je eigen gewicht. <a href="{{ route('simulation.index') }}">Naar de race-simulator</a></span></li>
                <li><b>Reken de maandkosten uit</b><span>Wegenbelasting, brandstof en verzekering per model. <a href="{{ route('platform.costs') }}">Kosten per maand</a></span></li>
            </ol>
            <p class="guide-note" style="color:var(--paper-60)">Op de beurs zit je dan gericht op de modellen die ertoe doen, en weet je welke vragen je de dealer stelt.</p>
        </div>
    </section>

    <section class="chapter chapter--tight" id="na">
        <div class="wrap">
            <h2>Na de beurs</h2>
            <div class="routes">
                <a class="route" href="{{ route('simulation.index') }}"><span class="route__no">01</span><h3>Vergelijk wat je zag</h3><p>Twee motoren gezeten? Laat ze tegen elkaar racen op droog en nat asfalt.</p></a>
                <a class="route" href="{{ route('platform.dealers') }}"><span class="route__no">02</span><h3>Proefrit bij je in de buurt</h3><p>{{ $shopCount }} dealers en motorzaken op de kaart, met route en openingstijden.</p></a>
                <a class="route" href="{{ route('platform.insurance') }}"><span class="route__no">03</span><h3>Verzekering</h3><p>Wat kost de verzekering voor jouw nieuwe motor?</p></a>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'MOTORbeurs Utrecht: vragen', 'lead' => 'Praktisch en voorbereiden.'])
@endsection
