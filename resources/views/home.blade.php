@extends('layouts.app')

@section('title', 'RevRace: jouw pitcrew in de motorwereld, van rijbewijs tot circuit')
@section('pageClass', 'page--home')
@section('bodyClass', 'home-photo')
@section('description', 'Jouw pitcrew in de motorwereld. Rijschool kiezen op CBR-cijfers, de motor die bij je rijstijl past, wat hij kost, waar je hem koopt en hoe je het circuit op gaat. Eerlijk en gratis.')

@push('head')
    <meta name="ahrefs-site-verification" content="8f2470a126e81d20eb49805c8cf579484fd2b61a109fa70e1395870349d60250">
@endpush

@php
    $arrow = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>';
    $start = $styleAdvice['beginner']['relax'] ?? [];
@endphp

@section('content')
    {{-- T0: rijstijlkiezer met startopstelling (signature-moment: eigen foto die meewisselt met de rijstijl, daarna lights out) --}}
    <div class="hero2 hero3" data-style-picker>
        <div class="hero3__media" aria-hidden="true">
            <img class="is-on" data-photo="relax" src="{{ asset('images/hero/plezier-1000.webp') }}" srcset="{{ asset('images/hero/plezier-600.webp') }} 600w, {{ asset('images/hero/plezier-1000.webp') }} 1000w, {{ asset('images/hero/plezier-1400.webp') }} 1400w" sizes="(max-width: 760px) 100vw, 62vw" alt="" width="1400" height="1867" fetchpriority="high">
            <img data-photo="snelheid" src="{{ asset('images/hero/recht-1000.webp') }}" srcset="{{ asset('images/hero/recht-600.webp') }} 600w, {{ asset('images/hero/recht-1000.webp') }} 1000w, {{ asset('images/hero/recht-1400.webp') }} 1400w" sizes="(max-width: 760px) 100vw, 62vw" alt="" width="1400" height="1867" loading="lazy">
            <img data-photo="bochten" src="{{ asset('images/hero/bocht-1400.webp') }}" srcset="{{ asset('images/hero/bocht-800.webp') }} 800w, {{ asset('images/hero/bocht-1400.webp') }} 1400w, {{ asset('images/hero/bocht-2000.webp') }} 2000w" sizes="(max-width: 760px) 100vw, 62vw" alt="" width="2000" height="1333" loading="lazy">
        </div>
        <script type="application/json">@json($styleAdvice)</script>
        <div class="wrap">
            <p class="turn"><b>T0</b> Startopstelling</p>
            <h1>Welke motor past het beste bij <span>jouw rijstijl?</span></h1>
            <p class="hero3__lead">Welkom bij RevRace, jouw pitcrew in de motorwereld. Kies hoe je rijdt, dan zetten we de drie motoren op de grid die daar het beste bij passen: op vermogen, gewicht en wat dat op de weg betekent.</p>
            <div class="hero2__row">
                <div class="sentence">
                    <span>Ik rij het liefst</span>
                    <div class="filter" role="group" aria-label="Rijstijl" data-key="voorkeur">
                        <div class="filter__base">
                            <button type="button" data-value="bochten" aria-pressed="false">door bochten</button>
                            <button type="button" data-value="snelheid" aria-pressed="false">op het rechte stuk</button>
                            <button type="button" data-value="relax" aria-pressed="true">voor het plezier</button>
                        </div>
                        <div class="filter__pill" aria-hidden="true"></div>
                    </div>
                    <span>met</span>
                    <div class="filter" role="group" aria-label="Rijbewijs" data-key="ervaring">
                        <div class="filter__base">
                            <button type="button" data-value="beginner" aria-pressed="true">een A2-rijbewijs</button>
                            <button type="button" data-value="ervaren" aria-pressed="false">een vol rijbewijs</button>
                        </div>
                        <div class="filter__pill" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </div>

        <p class="hero3__credit"><span data-for="relax" class="is-on">Jake en zijn Honda CB1300, even stil met uitzicht op zee</span><span data-for="snelheid">De CB1300 van Jake, klaar voor een rit</span><span data-for="bochten">Rory (203) op zijn KTM 1290 Super Duke, TT Circuit Assen</span></p>
        <div class="grid-panel" aria-live="polite">
            <div class="wrap">
                <div class="grid-head">
                    <div class="lights" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
                    <p class="status">Startopstelling uit <b>{{ $motors->count() }}</b> motoren</p>
                </div>
                <div class="startgrid" data-startgrid>
                    @foreach($start as $i => $m)
                        <div class="slot" style="--row:{{ $i }}">
                            <div class="slot__pos">P{{ $i + 1 }}</div>
                            <div class="slot__car">
                                <div class="slot__name"><a href="{{ $m['url'] }}">{{ $m['label'] }}</a>@if($m['a2'])<span class="a2">A2</span>@endif</div>
                                <div class="slot__specs"><span><b>{{ $m['hp'] }}</b> pk</span><span><b>{{ $m['kg'] }}</b> kg</span><span><b>{{ number_format($m['hp'] / max($m['kg'], 1), 2, ',', '') }}</b> pk/kg</span></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="grid-foot">
                    <div class="sectors">
                        <span><em>S1</em><b data-count="{{ $motors->count() }}">{{ $motors->count() }}</b> motoren</span>
                        <span><em>S2</em><b data-count="{{ $a2Count }}">{{ $a2Count }}</b> A2-modellen</span>
                        <span><em>S3</em><b data-count="{{ $segmentCount }}">{{ $segmentCount }}</b> segmenten</span>
                    </div>
                    <a class="btn btn--primary" data-advice-link href="{{ route('wizard.index', ['ervaring' => 'beginner', 'voorkeur' => 'relax']) }}#advies">Volledig advies op maat {!! $arrow !!}</a>
                </div>
            </div>
        </div>
    </div>

    {{-- T1: de hele ronde, van eerste les tot snelste ronde (rebranding 27-12-2026) --}}
    <section class="chapter">
        <div class="wrap">
            <div class="sec-head" data-reveal>
                <div><p class="turn"><b>T1</b> De hele ronde</p><h2>Van je eerste les tot je snelste ronde</h2></div>
                <p>Waar je ook staat, we helpen je de volgende stap zetten. Eerlijk, met echte cijfers en zonder verkooppraat.</p>
            </div>
            <div class="routes">
                <a class="route" href="{{ route('guides.licence') }}" data-reveal><span class="route__no">01</span><h3>Rijbewijs halen</h3><p>Wat het kost, de vijf stappen en welke rijschool het vaakst slaagt volgens het CBR.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('a2-motoren') }}" data-reveal style="--d:60ms"><span class="route__no">02</span><h3>Je eerste motor</h3><p>Alle {{ $a2Count }} A2-motoren per categorie, en welke bij jouw rijstijl past.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('platform.costs') }}" data-reveal style="--d:120ms"><span class="route__no">03</span><h3>Kopen en rijden</h3><p>Wat hij per maand kost, hoe je hem verzekert en welke zaak in de buurt zit.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('platform.trackdays') }}" data-reveal style="--d:180ms"><span class="route__no">04</span><h3>Het circuit op</h3><p>Van je eerste beginnersgroep tot de snelle groep: trackdays, rondetijden en wat je nodig hebt.</p><span class="route__go">{!! $arrow !!}</span></a>
            </div>
        </div>
    </section>

    {{-- T2: routes naar de juiste motor --}}
    <section class="chapter">
        <div class="wrap">
            <div class="sec-head" data-reveal>
                <div><p class="turn"><b>T2</b> Jouw route</p><h2>Vijf manieren om bij de juiste motor uit te komen</h2></div>
                <p>Twijfel je al tussen twee motoren? Laat ze tegen elkaar racen. Twijfel je nog over alles, begin dan bij je rijstijl.</p>
            </div>
            <div class="routes">
                <a class="route" href="{{ route('wizard.index') }}" data-reveal><span class="route__no">01</span><h3>Advies op rijstijl</h3><p>Drie vragen over je ervaring, je rijstijl en waar je rijdt.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('simulation.index') }}" data-reveal style="--d:60ms"><span class="route__no">02</span><h3>Twee motoren laten racen</h3>
                    <p>@if($heroRace){{ $heroRace['motor_a']->label() }} tegen {{ $heroRace['motor_b']->label() }}: {{ number_format($heroRace['time_a_s'], 2, ',', '') }} s tegen {{ number_format($heroRace['time_b_s'], 2, ',', '') }} s over 500 meter.@else 500 meter, droog of nat, recht of bochtig. De simulator rekent het door.@endif</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('a2-motoren') }}" data-reveal style="--d:120ms"><span class="route__no">03</span><h3>A2-motoren</h3><p>Alle {{ $a2Count }} modellen onder 35 kW en 0,2 kW per kilo, per categorie.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('segments.index') }}" data-reveal style="--d:180ms"><span class="route__no">04</span><h3>Segmenten</h3><p>Naked, sport, tourer, adventure, cruiser en retro naast elkaar.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('brands.index') }}" data-reveal style="--d:240ms"><span class="route__no">05</span><h3>Merken</h3><p>Elk merk met alle modellen en de vergelijkingen die het vaakst gemaakt worden.</p><span class="route__go">{!! $arrow !!}</span></a>
            </div>
        </div>
    </section>

    {{-- T3: live timing (alleen als er genoeg data is, zie MIN_WEEKLY_POPULAR_USES) --}}
    @if($weeklyPopular->isNotEmpty())
        @php($bestRatio = $weeklyPopular->max(fn ($row) => $row['motor']->powerToWeight()))
        <section class="chapter on-dark">
            <div class="wrap">
                <div class="sec-head" data-reveal>
                    <div><p class="turn"><b>T3</b> Live timing</p><h2>Waar anderen deze week over twijfelen</h2></div>
                    <p>De motoren die het vaakst in de simulator staan, met de cijfers die ertoe doen. Paars is de beste vermogen-gewichtverhouding in de lijst.</p>
                </div>
                <div class="timing">
                    <div class="t-row t-head"><span>POS</span><span>MOTOR</span><span class="t-num t-hide">PK</span><span class="t-num t-hide">KG</span><span class="t-num">PK/KG</span><span class="t-num t-hide">SIMULATIES</span></div>
                    @foreach($weeklyPopular as $row)
                        @php($ratio = $row['motor']->powerToWeight())
                        <a class="t-row" href="{{ route('simulation.index', ['motor_a' => $row['motor']->id]) }}" style="--d:{{ $loop->index * 120 }}ms">
                            <span class="t-pos">{{ $loop->iteration }}</span>
                            <span class="t-name">{{ $row['motor']->label() }}<small>{{ $row['motor']->categoryLabel() }}</small></span>
                            <span class="t-num t-hide">{{ $row['motor']->power_hp }}</span>
                            <span class="t-num t-hide">{{ $row['motor']->weight_kg }}</span>
                            <span class="t-num @if($ratio === $bestRatio) t-best @endif">{{ number_format($ratio, 2, ',', '') }}</span>
                            <span class="t-num t-hide">{{ $row['uses'] }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="timing-legend"><span class="live">Laatste 7 dagen</span><span><i></i>Beste pk/kg</span><a href="{{ route('most-searched.index') }}">Volledige ranglijst</a></div>
            </div>
        </section>
    @endif

    {{-- T3: na de keuze (9-12-2026). Vervangt de kennisbank op de homepage: die gaat op noindex tot hij
         herschreven is, en motorzaken, kosten, verzekering en trackdays stonden nergens op de homepage. --}}
    @php($shopCount = \App\Support\PlatformData::allShops()->count())
    <section class="chapter">
        <div class="wrap">
            <div class="sec-head" data-reveal>
                <div><p class="turn"><b>T4</b> Na de keuze</p><h2>Wat hij kost, waar je hem koopt en waar je hem rijdt</h2></div>
                <p>Van wegenbelasting per provincie tot de motorzaak om de hoek en je volgende trackday.</p>
            </div>
            <div class="routes">
                <a class="route" href="{{ route('platform.dealers') }}" data-reveal><span class="route__no">01</span><h3>Motorzaak zoeken</h3><p>{{ $shopCount }} dealers en motorzaken op de kaart, met route en openingstijden.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('platform.costs') }}" data-reveal style="--d:60ms"><span class="route__no">02</span><h3>Kosten per maand</h3><p>Wegenbelasting, brandstof en verzekering per model en per provincie.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('platform.insurance') }}" data-reveal style="--d:120ms"><span class="route__no">03</span><h3>Motorverzekering</h3><p>Aanbieders naast elkaar, en waar je op let bij WA, beperkt casco en allrisk.</p><span class="route__go">{!! $arrow !!}</span></a>
                <a class="route" href="{{ route('platform.trackdays') }}" data-reveal style="--d:180ms"><span class="route__no">04</span><h3>Trackdays</h3><p>Alle organisatoren voor Nederlandse rijders, van beginnersgroep en huurmotor tot de snelle groep.</p><span class="route__go">{!! $arrow !!}</span></a>
            </div>
        </div>
    </section>

    {{-- T5: Jake en Rory --}}
    @include('partials.riders', ['turn' => 'T5'])

    {{-- Finish (signature-moment 2) --}}
    <div class="finish on-dark">
        <span class="flag" aria-hidden="true"></span>
        <div class="wrap">
            <p class="turn"><b>FIN</b> Laatste ronde</p>
            <h2>Drie vragen, en je weet welke motor bij je past</h2>
            <p>Gratis en zonder account. Je ziet meteen je top 6, met uitleg waarom.</p>
            <div class="finish__row">
                <a class="btn btn--primary" href="{{ route('wizard.index') }}">Start het advies {!! $arrow !!}</a>
                <a class="btn btn--line" href="{{ route('partners.apply') }}">Word partner</a>
            </div>
        </div>
    </div>
@endsection
