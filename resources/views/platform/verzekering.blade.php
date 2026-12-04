@extends('layouts.app')

@php
    /*
     * Motorverzekering (4-12-2026). Gewone links naar de aanbieders, geen advies en geen
     * premieberekening: adviseren valt onder de Wft. Daarom feiten naast elkaar en de kop
     * "op een rij", niet "passend". Data en bronnen: resources/data/verzekeraars.json.
     * Zodra er een affiliatelink is, kan die in 'url' van de aanbieder; de pagina blijft gelijk.
     */
    $insurers = collect($data['insurers']);
    $checked = \Illuminate\Support\Carbon::parse($data['checked'])->locale('nl')->translatedFormat('j F Y');
    $circuitExcluded = $insurers->where('circuit.status', 'uitgesloten')->count();
    $circuitKnown = $insurers->filter(fn ($i) => ! empty($i['circuit']['status']))->count();
    $dot = fn ($v) => match ($v) { true, 'ja', 'inbegrepen', 'gedekt' => 'yes', false, 'nee', 'uitgesloten' => 'no', null, '' => null, default => 'maybe' };
    // Uitgelicht citaat: liefst een actuele voorwaardentekst die het woord circuit letterlijk noemt.
    $quote = $insurers->firstWhere('slug', 'centraal-beheer') ?? $insurers->first(fn ($i) => ($i['circuit']['status'] ?? null) === 'uitgesloten' && ! empty($i['circuit']['quote']));
    $circuitInsurers = collect($data['circuit_insurers'] ?? []);

    $faq = collect([
        [
            'q' => 'Ben ik met mijn motorverzekering verzekerd op het circuit?',
            'a' => $circuitKnown
                ? 'Meestal niet. Van de ' . $insurers->count() . ' aanbieders die we nalazen, sluiten er ' . $circuitExcluded . ' het circuit letterlijk uit; de andere sluiten schade bij activiteiten waarbij snelheid belangrijk is uit. Rijd je een trackday, dan heb je een aparte circuitverzekering nodig of rijd je op eigen risico. Lees altijd je eigen polisvoorwaarden.'
                : 'Meestal niet: de meeste polissen sluiten circuitgebruik en snelheidsritten uit. Lees je eigen polisvoorwaarden.',
        ],
        [
            'q' => 'Wat is het verschil tussen WA, beperkt casco en all-risk?',
            'a' => 'WA dekt alleen schade die jij een ander toebrengt. Beperkt casco (ook WA+) dekt daarnaast schade aan je eigen motor door bijvoorbeeld diefstal, brand, storm en ruitschade. All-risk (volledig casco) dekt ook schade aan je eigen motor als je zelf valt of een aanrijding veroorzaakt.',
        ],
        [
            'q' => 'Welke motorverzekering heb ik nodig?',
            'a' => 'Dat hangt af van de waarde van je motor en hoeveel risico je zelf wilt dragen. Een vuistregel die veel verzekeraars noemen: all-risk voor nieuwe en jonge motoren, beperkt casco voor motoren van een paar jaar oud, WA voor oudere motoren met een lage dagwaarde. Wij geven geen persoonlijk advies; vergelijk de voorwaarden bij de aanbieder zelf.',
        ],
        [
            'q' => 'Hoe weet RevRace dit?',
            'a' => 'We hebben de productpagina\'s en polisvoorwaarden van elke aanbieder zelf nagelezen, peildatum ' . $checked . '. Voorwaarden veranderen: wat bij de aanbieder staat, is leidend. RevRace krijgt geen vergoeding voor deze links.',
        ],
    ]);
@endphp

@section('title', 'Motorverzekering afsluiten: ' . $insurers->count() . ' aanbieders op een rij - RevRace')
@section('description', 'De ' . $insurers->count() . ' bekendste motorverzekeraars naast elkaar: WA, beperkt casco, all-risk, pechhulp, eigen risico en of je op het circuit verzekerd bent. Peildatum ' . $checked . '.')

@include('platform._faq-schema', ['faq' => $faq])

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Motorverzekering', null]]])
            <h1>Motorverzekering afsluiten: de aanbieders op een rij</h1>
            <div class="seg-hero__body">
                <div>
                    <p class="lede">De {{ $insurers->count() }} bekendste aanbieders van een motorverzekering naast elkaar, op de punten die voor motorrijders verschil maken. Inclusief de vraag die bijna niemand stelt: ben je verzekerd op het circuit?</p>
                    <p class="seg-hero__intro">Geen persoonlijk advies en geen premie: die hangt af van je leeftijd, postcode en schadevrije jaren, en bereken je bij de aanbieder zelf. Wij krijgen geen vergoeding voor deze links.</p>
                </div>
                <dl class="seg-facts">
                    <div><dt>Aanbieders</dt><dd>{{ $insurers->count() }}</dd></div>
                    @if($circuitKnown)
                        <div><dt>Circuit uitgesloten</dt><dd>{{ $circuitExcluded }} <small>van {{ $insurers->count() }}</small></dd></div>
                    @endif
                    <div><dt>Peildatum</dt><dd style="font-size:20px">{{ $checked }}</dd></div>
                </dl>
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            <div class="cmp-scroll">
                <table class="cmp">
                    <thead>
                        <tr>
                            <th scope="col">Aanbieder</th>
                            <th scope="col">WA</th>
                            <th scope="col">Beperkt casco</th>
                            <th scope="col">All-risk</th>
                            <th scope="col">Pechhulp</th>
                            <th scope="col">Eigen risico</th>
                            <th scope="col">Circuit</th>
                            <th scope="col"><span class="sr-only">Afsluiten</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($insurers as $ins)
                            <tr>
                                <th scope="row">{{ $ins['name'] }}@if(! empty($ins['notes']))<small>{{ implode(' · ', array_slice($ins['notes'], 0, 2)) }}</small>@endif</th>
                                @foreach(['wa', 'beperkt', 'allrisk'] as $c)
                                    @php $v = $ins['coverage'][$c] ?? null; @endphp
                                    <td>@if($v === null)<span class="maybe">Niet vermeld</span>@else<span class="{{ $v ? 'yes' : 'no' }}">{{ $v ? 'Ja' : 'Nee' }}</span>@endif</td>
                                @endforeach
                                <td>@if($ins['pechhulp'] ?? null)<span class="{{ $dot($ins['pechhulp_status'] ?? 'optioneel') }}">{{ $ins['pechhulp'] }}</span>@else<span class="maybe">Niet vermeld</span>@endif</td>
                                <td>{{ $ins['eigen_risico'] ?: 'Niet vermeld' }}</td>
                                <td>@php $cs = $ins['circuit']['status'] ?? null; @endphp
                                    @if($cs)<span class="{{ $dot($cs) }}">{{ $ins['circuit']['label'] ?? ucfirst($cs) }}</span>@else<span class="maybe">Niet gevonden</span>@endif
                                </td>
                                <td>@include('platform._out', ['url' => $ins['url'], 'label' => 'Bekijk', 'campaign' => 'motorverzekering'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="cmp-note">Volgorde op alfabet, geen ranglijst. "Niet vermeld" betekent dat we het op de site of in de voorwaarden niet konden vinden, niet dat het ontbreekt. Peildatum {{ $checked }}; de voorwaarden bij de aanbieder zijn leidend.</p>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <div class="callout">
                <span class="callout__flag" aria-hidden="true"></span>
                <div>
                    <h2>Op het circuit ben je meestal niet verzekerd</h2>
                    <p>Bijna elke motorverzekering sluit schade uit tijdens "wedstrijden, snelheidsritten of op een circuit". Een trackday valt daar ook onder, ook als het geen wedstrijd is. Val je op het circuit, dan betaal je de schade aan je eigen motor zelf, en soms ook de schade aan andermans motor.</p>
                    @if($quote)
                        <blockquote>"{{ $quote['circuit']['quote'] }}"<cite>{{ $quote['name'] }}, polisvoorwaarden</cite></blockquote>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if($circuitInsurers->isNotEmpty())
        <section class="chapter chapter--tight">
            <div class="wrap">
                <div class="kb-head">
                    <div>
                        <h2>Verzekeren voor een trackday</h2>
                        <p class="lede">Een losse dagverzekering voor schade aan je motor op het circuit hebben we bij geen enkele Nederlandse aanbieder gevonden. Wat wel bestaat: een ongevallenverzekering voor jezelf als rijder.</p>
                    </div>
                </div>
                <div class="own">
                    @foreach($circuitInsurers as $ci)
                        <div class="own-card">
                            <span class="own-card__label">Ongevallen, rijder</span>
                            <h3>{{ $ci['name'] }}</h3>
                            <p>{{ $ci['text'] }}</p>
                            @if(! empty($ci['price']))<p><b>{{ $ci['price'] }}</b></p>@endif
                            @include('platform._out', ['url' => $ci['url'], 'label' => 'Bekijk ' . $ci['name'], 'class' => 'own-card__go', 'campaign' => 'circuitverzekering'])
                        </div>
                    @endforeach
                </div>
                <p class="cmp-note">Zelf een circuitdag zoeken? Bekijk alle <a class="accent" href="{{ route('platform.trackdays') }}">trackday-organisatoren</a>.</p>
            </div>
        </section>
    @endif

    @include('partials.faq', ['faq' => $faq, 'heading' => 'Over motorverzekeringen'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Wat kost je motor per maand?</h2>
            <p class="lede">Wegenbelasting per provincie en brandstof, voor elk model in onze database.</p>
            <a class="btn btn--primary" href="{{ route('platform.costs') }}">Bereken het</a>
        </div>
    </section>
@endsection
