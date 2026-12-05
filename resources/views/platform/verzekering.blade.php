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

    $faqGroups = \App\Support\InsuranceFaq::groups($data);
    $has = fn ($i, $re, $field) => (bool) preg_match($re, is_array($i[$field] ?? null) ? implode(' ', $i[$field]) : ($i[$field] ?? ''));
    $filters = [
        'abroad' => ['Pechhulp buitenland', fn ($i) => $has($i, '/buitenland/i', 'pechhulp')],
        'norisk' => ['Zonder eigen risico', fn ($i) => $has($i, '/geen eigen risico|€ 0/i', 'eigen_risico')],
        'winter' => ['Winterkorting of opzegbaar', fn ($i) => $has($i, '/winter|opzegbaar/i', 'notes')],
        'newvalue' => ['Aanschafwaarde', fn ($i) => $has($i, '/waarde/i', 'notes')],
    ];
@endphp

@section('title', 'Motorverzekering vergelijken: ' . $insurers->count() . ' aanbieders op een rij - RevRace')
@section('description', 'Motorverzekering vergelijken: ' . $insurers->count() . ' aanbieders naast elkaar op WA, WA+ en all-risk, pechhulp, eigen risico, helm en kleding, winterstop en circuitdekking. Plus wat je premie bepaalt en welk slot je nodig hebt.')

@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorverzekering', null]],
        'title' => 'Motorverzekering vergelijken',
        'lead' => 'De ' . $insurers->count() . ' bekendste aanbieders naast elkaar, op de punten die voor motorrijders verschil maken. Inclusief de vraag die bijna niemand stelt: ben je verzekerd op het circuit?',
        'intro' => 'Geen persoonlijk advies en geen premie: die bereken je bij de aanbieder zelf. Wij krijgen geen vergoeding voor deze links.',
        'photo' => ['base' => 'images/pagina/verzekering', 'widths' => [800, 1430], 'pos' => '30% 60%', 'ratio' => 1.083],
        'stats' => array_values(array_filter([
            ['label' => 'Aanbieders', 'value' => $insurers->count()],
            $circuitKnown ? ['label' => 'Circuit uitgesloten', 'value' => $circuitExcluded, 'post' => ' van ' . $insurers->count()] : null,
            ['label' => 'Met all-risk', 'value' => $insurers->where('coverage.allrisk', true)->count()],
        ])),
        'note' => 'Peildatum ' . $checked,
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section" id="vergelijk" data-views>
        <div class="wrap">
            <div class="tdl" data-tdl data-list="verzekering" data-one="aanbieder" data-many="aanbieders">
                <div class="finder">
                    <div class="finder__main">
                        <h2>Vergelijk op wat jij belangrijk vindt</h2>
                        <p>Filter de {{ $insurers->count() }} aanbieders op pechhulp, eigen risico, winterkorting of aanschafwaarde. Of zet ze in een tabel naast elkaar.</p>
                        <div class="filter-scroll">
                            <div class="filter filter--small" role="group" aria-label="Filter aanbieders" data-tdl-filter>
                                <div class="filter__base">
                                    <button type="button" data-value="all" aria-pressed="true">Alle</button>
                                    @foreach($filters as $k => [$label, $test])
                                        @if($insurers->filter($test)->isNotEmpty())<button type="button" data-value="{{ $k }}" aria-pressed="false">{{ $label }}</button>@endif
                                    @endforeach
                                </div>
                                <div class="filter__pill" aria-hidden="true"></div>
                            </div>
                        </div>
                        <div class="finder__row">
                            <p class="finder__count" aria-live="polite"><b data-tdl-count>{{ $insurers->count() }}</b> <span data-tdl-noun>aanbieders</span></p>
                            <div class="filter-scroll" hidden data-view-toggle>
                                <div class="filter filter--small" role="group" aria-label="Weergave">
                                    <div class="filter__base">
                                        <button type="button" data-value="cards" aria-pressed="true">Kaarten</button>
                                        <button type="button" data-value="table" aria-pressed="false">Tabel</button>
                                    </div>
                                    <div class="filter__pill" aria-hidden="true"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a class="finder__alert" href="#circuit">
                        <span class="finder__alert-k">Op het circuit</span>
                        <b>{{ $circuitExcluded }} <small>van {{ $insurers->count() }}</small></b>
                        <span>aanbieders sluiten het circuit letterlijk uit. De rest sluit snelheidsritten uit.</span>
                        <span class="finder__alert-go">Wat betekent dat voor een trackday</span>
                    </a>
                </div>
                <div data-view="cards">
                <ol class="tdl__grid">
                    @foreach($insurers as $ins)
                        @php $cs = $ins['circuit']['status'] ?? null; @endphp
                        <li class="tdl-card ins-card" data-tdl-item data-name="{{ $ins['name'] }}" @foreach($filters as $k => [$label, $test]) data-{{ $k }}="{{ $test($ins) ? '1' : '0' }}" @endforeach data-reveal style="--d: {{ $loop->index * 60 }}ms">
                            <div class="tdl-card__head">
                                <h3>{{ $ins['name'] }}</h3>
                            </div>
                            @if(! empty($ins['notes']))<ul class="tdl-card__tracks">@foreach(array_slice($ins['notes'], 0, 3) as $n)<li>{{ $n }}</li>@endforeach</ul>@endif
                            <ul class="ins-card__cov" aria-label="Dekkingen">
                                @foreach(['wa' => 'WA', 'beperkt' => 'WA+', 'allrisk' => 'All-risk'] as $c => $label)
                                    @php $v = $ins['coverage'][$c] ?? null; @endphp
                                    <li class="{{ $v ? 'is-yes' : 'is-no' }}">{{ $label }}<span class="sr-only">: {{ $v ? 'ja' : 'nee' }}</span></li>
                                @endforeach
                            </ul>
                            <dl class="ins-card__rows">
                                <div><dt>Pechhulp</dt><dd>{{ $ins['pechhulp'] ?: 'Niet vermeld' }}</dd></div>
                                <div><dt>Eigen risico</dt><dd>{{ $ins['eigen_risico'] ?: 'Niet vermeld' }}</dd></div>
                                @if(! empty($ins['accessoires']))<div><dt>Accessoires, helm en kleding</dt><dd class="is-long">{{ $ins['accessoires'] }}</dd></div>@endif
                                <div><dt>Circuit</dt><dd><span class="ins-badge ins-badge--{{ $dot($cs) ?? 'maybe' }}">{{ $ins['circuit']['label'] ?? 'Niet gevonden' }}</span></dd></div>
                            </dl>
                            <div class="tdl-card__foot">
                                <span class="ins-card__src">Voorwaarden nagelezen</span>
                                @include('platform._out', ['url' => $ins['url'], 'label' => 'Naar ' . $ins['name'], 'campaign' => 'motorverzekering', 'class' => 'btn btn--primary tdl-card__go'])
                            </div>
                        </li>
                    @endforeach
                </ol>
                <p class="tdl__empty" hidden data-tdl-empty>Geen aanbieders met deze combinatie.</p>
                </div>

            <div class="cmp-scroll" data-view="table">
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
            </div>
            <p class="cmp-note">Volgorde op alfabet, geen ranglijst. "Niet vermeld" betekent dat we het op de site of in de voorwaarden niet konden vinden, niet dat het ontbreekt. Peildatum {{ $checked }}; de voorwaarden bij de aanbieder zijn leidend.</p>
        </div>
    </section>

    @include('platform._insurance-guide', ['insurers' => $insurers])

    <section class="chapter chapter--tight" id="circuit">
        <div class="wrap circuit-split">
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
            @if($circuitInsurers->isNotEmpty())
                <div class="circuit-split__side">
                    <h3>Verzekeren voor een trackday</h3>
                    <p>Een losse dagverzekering voor schade aan je motor op het circuit hebben we bij geen enkele Nederlandse aanbieder gevonden. Wat wel bestaat: een ongevallenverzekering voor jezelf als rijder.</p>
                    @foreach($circuitInsurers as $ci)
                        <div class="circuit-split__card">
                            <b>{{ $ci['name'] }}</b>
                            <p>{{ $ci['text'] }}</p>
                            @if(! empty($ci['price']))<p class="circuit-split__price">{{ $ci['price'] }}</p>@endif
                            @include('platform._out', ['url' => $ci['url'], 'label' => 'Bekijk ' . $ci['name'], 'class' => 'pole__more', 'campaign' => 'circuitverzekering'])
                        </div>
                    @endforeach
                    <a class="btn btn--ghost" href="{{ route('platform.trackdays') }}">Alle trackday-organisatoren</a>
                </div>
            @endif
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over motorverzekeringen', 'lead' => 'Over dekking, premie, winterstop, sloten en het circuit.'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Wat kost je motor per maand?</h2>
            <p class="lede">Wegenbelasting per provincie en brandstof, voor elk model in onze database.</p>
            <a class="btn btn--primary" href="{{ route('platform.costs') }}">Bereken het</a>
        </div>
    </section>
@endsection
