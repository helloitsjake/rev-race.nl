@extends('layouts.app')

@php
    $P = \App\Support\PlatformData::PROVINCES;
    $pretty = preg_replace('/^(..)(..)(..)$/', '$1-$2-$3', $plate);
    $ok = $v && empty($v['error']);
    $name = $ok ? trim($v['brand'] . ' ' . $v['model']) : $pretty;
    $d = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->locale('nl')->translatedFormat('j F Y') : null;
    $eur = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
@endphp

@section('title', 'Kenteken ' . $pretty . ($ok ? ': ' . $name : '') . ' | RevRace')
@section('description', 'Kenteken ' . $pretty . ($ok ? ' (' . $name . ')' : '') . ': bouwjaar, vermogen, of hij A2-geschikt is, terugroepacties en wegenbelasting. Gratis, uit de open data van de RDW.')
@section('robots', 'noindex, follow')
@section('bodyClass', 'home-photo')

@section('content')
    <header class="kenteken-hero">
        <div class="wrap kenteken-hero__inner">
            <nav class="crumb" aria-label="Broodkruimel"><a href="{{ route('home') }}">Home</a> <span class="sep">&rarr;</span> <a href="{{ route('kenteken.index') }}">Kenteken check</a> <span class="sep">&rarr;</span> {{ $pretty }}</nav>
            <p class="eyebrow" style="color:var(--paper-60)">Motorpaspoort · {{ $pretty }}</p>
            <h1>{{ $ok ? $name : 'Kenteken ' . $pretty }}</h1>
            @if(! $v)
                <p class="lede">We vinden dit kenteken niet bij de RDW. Controleer of je het goed hebt ingevuld.</p>
            @elseif(! empty($v['error']))
                <p class="lede">De RDW is nu even niet bereikbaar. Probeer het over een paar minuten opnieuw.</p>
            @elseif(! $v['motorcycle'])
                <p class="lede">Dit kenteken hoort bij een {{ mb_strtolower($v['kind'] ?? 'voertuig') }}, niet bij een motor. Het Motorpaspoort werkt alleen voor motoren.</p>
            @else
                <p class="lede">{{ $v['year'] ? 'Bouwjaar ' . $v['year'] . '. ' : '' }}@if($v['hp']){{ $v['hp'] }} pk ({{ rtrim(rtrim(number_format($v['kw'], 1, ',', ''), '0'), ',') }} kW)@endif{{ $v['mass'] ? ', ' . $v['mass'] . ' kg rijklaar' : '' }}.@if($v['a2'] !== null) {{ $v['a2'] ? 'Mag met een A2-rijbewijs.' : 'Niet A2-geschikt.' }}@endif</p>
            @endif
            @include('kenteken._form', ['value' => $pretty])
        </div>
    </header>

    @if($ok && $v['motorcycle'])
        <section class="chapter chapter--tight">
            <div class="wrap kpass">
                <div class="kpass__flags">
                    <span class="kpass__flag {{ $v['recall'] ? 'is-bad' : 'is-good' }}">{{ $v['recall'] ? 'Openstaande terugroepactie' : 'Geen openstaande terugroepactie' }}</span>
                    <span class="kpass__flag {{ $v['insured'] ? 'is-good' : 'is-bad' }}">{{ $v['insured'] ? 'WA-verzekerd' : 'Niet WA-verzekerd volgens de RDW' }}</span>
                    @if($v['a2'] !== null)<span class="kpass__flag {{ $v['a2'] ? 'is-good' : '' }}">{{ $v['a2'] ? 'A2-geschikt' : 'Niet A2-geschikt' }}</span>@endif
                    @if($v['odometer'])<span class="kpass__flag">Kilometerstand: {{ mb_strtolower($v['odometer']) }}</span>@endif
                    @if($v['exported'])<span class="kpass__flag is-bad">Geëxporteerd</span>@endif
                </div>
                <dl class="kpass__grid">
                    @foreach(array_filter([
                        'Merk en type' => $name,
                        'Eerste toelating' => $d($v['first_admission']),
                        'In Nederland sinds' => $v['first_nl'] !== $v['first_admission'] ? $d($v['first_nl']) : null,
                        'Cilinderinhoud' => $v['cc'] ? $v['cc'] . ' cc' . ($v['cylinders'] ? ', ' . $v['cylinders'] . ' cilinders' : '') : null,
                        'Vermogen' => $v['kw'] ? $v['hp'] . ' pk (' . rtrim(rtrim(number_format($v['kw'], 1, ',', ''), '0'), ',') . ' kW)' : null,
                        'Gewicht rijklaar' => $v['mass'] ? $v['mass'] . ' kg' : null,
                        'Vermogen per kilo' => $v['kw_per_kg'] ? number_format($v['kw_per_kg'], 2, ',', '') . ' kW/kg' : null,
                        'Topsnelheid (opgave)' => $v['top_speed'] ? $v['top_speed'] . ' km/u' : null,
                        'Brandstof' => $v['fuel'],
                        'Catalogusprijs (nieuw)' => $v['list_price'] ? $eur($v['list_price']) : null,
                    ]) as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p class="guide-note">Bron: RDW open data, opgevraagd op {{ now()->locale('nl')->translatedFormat('j F Y') }}. Motoren hebben in Nederland geen APK.</p>
                <div class="gnote" style="margin:26px 0 0">
                    <p><b>Is dit jouw motor?</b> Houd gratis je onderhoud en kilometerstand bij, met herinneringen op tijd.</p>
                    <form method="post" action="{{ route('garage.start.plate') }}">@csrf<input type="hidden" name="kenteken" value="{{ $plate }}"><button class="btn btn--primary" type="submit">Zet in mijn garage</button></form>
                </div>
            </div>
        </section>

        <section class="chapter chapter--tight">
            <div class="wrap guide-calc">
                <div class="guide-calc__text">
                    <h2>Wegenbelasting voor deze motor</h2>
                    @if($exempt)
                        <p class="lede">Deze motor is 40 jaar of ouder en daarom vrijgesteld van wegenbelasting.</p>
                    @else
                        <p class="lede">Voor een motor is het tarief per provincie gelijk, ongeacht gewicht of vermogen: {{ $eur($provinces->min()) }} tot {{ $eur($provinces->max()) }} per kwartaal.</p>
                        <p><a href="{{ route('guides.roadtax') }}">Bekijk het tarief per provincie</a></p>
                    @endif
                </div>
                <div class="guide-calc__box">
                    @if($match)
                        <span class="guide-calc__hint">Herkend op RevRace</span>
                        <b style="font:800 22px/1.2 var(--font-display)">{{ $match->label() }}</b>
                        <p class="guide-calc__hint">Zelfde merk, cilinderinhoud en vermogen. Controleer zelf of het om dezelfde uitvoering gaat.</p>
                        <a class="btn btn--primary" href="{{ route('brands.model', [\Illuminate\Support\Str::slug($match->brand), $match->slug()]) }}">Specs, kosten en vergelijkingen</a>
                        <a class="btn btn--ghost" style="border-color:var(--asphalt-line);color:var(--paper)" href="{{ route('simulation.index', ['motor_a' => $match->id]) }}">Laat hem racen</a>
                    @elseif($candidates->isNotEmpty())
                        <span class="guide-calc__hint">Mogelijk een van deze modellen</span>
                        <p class="guide-calc__hint">De RDW gebruikt een fabriekscode. Deze modellen op RevRace hebben dezelfde cilinderinhoud en een vergelijkbaar vermogen.</p>
                        @foreach($candidates as $c)
                            <a class="btn btn--ghost" style="border-color:var(--asphalt-line);color:var(--paper);justify-content:flex-start" href="{{ route('brands.model', [\Illuminate\Support\Str::slug($c->brand), $c->slug()]) }}">{{ $c->label() }}</a>
                        @endforeach
                    @else
                        <span class="guide-calc__hint">Verder met deze motor</span>
                        <a class="btn btn--primary" href="{{ route('platform.insurance') }}">Verzekering vergelijken</a>
                        <a class="btn btn--ghost" style="border-color:var(--asphalt-line);color:var(--paper)" href="{{ route('platform.costs') }}">Kosten per maand</a>
                    @endif
                </div>
            </div>
        </section>

        @include('partials.affiliate-slot', ['place' => 'kenteken'])
    @endif
@endsection
