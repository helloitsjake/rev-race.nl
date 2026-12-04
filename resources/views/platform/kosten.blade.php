@extends('layouts.app')

@php
    /*
     * Kosten per maand (4-12-2026). Wegenbelasting is exact (Belastingdienst, per provincie; bij
     * motoren niet afhankelijk van gewicht). Brandstof is een vuistregel op cilinderinhoud
     * (PlatformData::fuelRule), zichtbaar als schatting die je zelf aanpast. Verzekering laten
     * we bewust buiten de som: die verschilt per persoon te veel om eerlijk te schatten.
     * Rekenen gebeurt in de browser (js/kosten.js); zonder JS staat er de standaardsom.
     */
    $fuel = $mrb['fuel'];
    $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $min = $provinces->min(); $max = $provinces->max();
    $cheap = $provinces->search($min); $dear = $provinces->search($max);
    $P = \App\Support\PlatformData::PROVINCES;
    $motorJson = $motors->map(fn ($m) => [$m->id, $m->brand . ' ' . $m->model . ' ' . $m->year, (int) $m->displacement_cc])->values();
    $default = $selected;
    $defLitres = \App\Support\PlatformData::fuelRule($default?->displacement_cc);
    $defProvince = 'utrecht';
    $defKm = 500;
    $defTotal = $provinces[$defProvince] / 3 + $defKm / 100 * $defLitres * $fuel['price'];

    $faq = collect([
        [
            'q' => 'Hoeveel wegenbelasting betaal je voor een motor?',
            'a' => 'Voor een motor betaal je in ' . $mrb['year'] . ' tussen € ' . $fmt($min, 0) . ' (' . $P[$cheap] . ') en € ' . $fmt($max, 0) . ' (' . $P[$dear] . ') per kwartaal. Het bedrag hangt alleen af van je provincie, niet van het gewicht of vermogen van de motor.',
        ],
        [
            'q' => 'Betaal je wegenbelasting voor een oude motor?',
            'a' => collect($mrb['rules'] ?? [])->first(fn ($r) => str_contains(Str::lower($r), '40')) ?? 'Motoren van 40 jaar en ouder zijn vrijgesteld van motorrijtuigenbelasting.',
        ],
        [
            'q' => 'Hoeveel verbruikt een motor?',
            'a' => 'Als vuistregel: een lichte motor tot 400 cc rijdt rond 3,5 liter per 100 km, een middenklasser tot 1.000 cc 4,5 tot 5,5 liter en een zware motor 6 tot 6,5 liter. Je rijstijl maakt meer verschil dan het model. Vul in de calculator je eigen verbruik in als je dat weet.',
        ],
        [
            'q' => 'Waarom staat de verzekering niet in de som?',
            'a' => 'Omdat de premie per persoon te veel verschilt: leeftijd, postcode, schadevrije jaren en de dekking die je kiest. Een gemiddelde zou je op het verkeerde been zetten. Op de pagina motorverzekering staan de aanbieders naast elkaar.',
        ],
    ]);
@endphp

@section('title', 'Wat kost een motor per maand? Wegenbelasting en brandstof berekenen - RevRace')
@section('description', 'Bereken wat een motor per maand kost: wegenbelasting per provincie (€ ' . $fmt($min) . ' tot € ' . $fmt($max) . ' per kwartaal in ' . $mrb['year'] . ') en brandstof voor elk model. Kies je motor en je provincie.')

@include('platform._faq-schema', ['faq' => $faq])

@push('scripts')
<script src="{{ asset('js/kosten.js') }}?v={{ filemtime(public_path('js/kosten.js')) }}" defer></script>
@endpush

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Kosten per maand', null]]])
            <h1>Wat kost {{ $default ? 'de ' . $default->brand . ' ' . $default->model : 'een motor' }} per maand?</h1>
            <p class="lede">Kies je motor, je provincie en hoeveel je rijdt. De wegenbelasting rekenen we uit met de tarieven van {{ $mrb['year'] }}, de brandstof rekenen we uit op basis van de cilinderinhoud.</p>
        </div>
    </header>

    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            <div class="calc" data-calc
                 data-mrb='@json($provinces)'
                 data-fuel="{{ $fuel['price'] }}"
                 data-motors='@json($motorJson)'>
                <form class="form-card" onsubmit="return false">
                    <div class="form-row">
                        <label for="calc-motor">Motor</label>
                        <select id="calc-motor" name="motor" data-calc-motor>
                            <option value="">Kies een model (optioneel)</option>
                            @foreach($motors->groupBy('brand') as $brand => $group)
                                <optgroup label="{{ $brand }}">
                                    @foreach($group as $m)
                                        <option value="{{ $m->id }}" data-cc="{{ $m->displacement_cc }}" @selected($default && $default->id === $m->id)>{{ $m->model }} {{ $m->year }}{{ $m->displacement_cc ? ' (' . $m->displacement_cc . ' cc)' : '' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="calc-province">Provincie</label>
                            <select id="calc-province" name="provincie" data-calc-province>
                                @foreach($provinces as $slug => $amount)
                                    <option value="{{ $slug }}" @selected($slug === $defProvince)>{{ $P[$slug] }} (€ {{ $fmt($amount, 2) }} per kwartaal)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-row">
                            <label for="calc-litres">Verbruik <span class="form-optional">(liter per 100 km)</span></label>
                            <input id="calc-litres" name="verbruik" type="number" inputmode="decimal" min="2" max="12" step="0.1" value="{{ $defLitres }}" data-calc-litres>
                        </div>
                    </div>
                    <div class="form-row">
                        <label for="calc-km">Kilometers per maand: <span class="calc__val" data-calc-km-out>{{ $defKm }}</span></label>
                        <input id="calc-km" name="km" type="range" min="0" max="3000" step="50" value="{{ $defKm }}" data-calc-km>
                        <div class="calc__range"><span>0</span><span>1.500</span><span>3.000</span></div>
                    </div>
                    <p class="form-note">Het verbruik vullen we in met een vuistregel op cilinderinhoud. Weet je je eigen verbruik? Pas het aan.</p>
                </form>
                <div class="calc__out" aria-live="polite">
                    <span class="calc__label">Per maand, zonder verzekering</span>
                    <div class="calc__total" data-calc-total>€ {{ $fmt($defTotal) }}<small>per maand</small></div>
                    <dl class="calc__rows">
                        <div><dt>Wegenbelasting</dt><dd data-calc-mrb>€ {{ $fmt($provinces[$defProvince] / 3, 2) }}</dd></div>
                        <div><dt>Brandstof</dt><dd data-calc-fuel>€ {{ $fmt($defKm / 100 * $defLitres * $fuel['price'], 2) }}</dd></div>
                        <div><dt>Verzekering</dt><dd><a href="{{ route('platform.insurance') }}">Verschilt per persoon</a></dd></div>
                        <div><dt>Per jaar</dt><dd data-calc-year>€ {{ $fmt($defTotal * 12) }}</dd></div>
                    </dl>
                    <p class="calc__foot">Euro 95 € {{ $fmt($fuel['price'], 3) }} per liter ({{ $fuel['date_label'] ?? $fuel['date'] }}). Wegenbelasting {{ $mrb['year'] }} per kwartaal gedeeld door drie.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <div class="kb-head">
                <div>
                    <h2>Wegenbelasting voor een motor per provincie ({{ $mrb['year'] }})</h2>
                    <p class="lede">Bij een motor hangt de wegenbelasting alleen af van je provincie, en het verschil is klein: € {{ $fmt($min) }} tot € {{ $fmt($max) }} per kwartaal. {{ $P[$dear] }} is het duurst.</p>
                </div>
            </div>
            @php $maxAmt = $max; @endphp
            <div class="bars">
                @foreach($provinces->sortDesc() as $slug => $amount)
                    <div class="bar-row">
                        <span class="bar-row__label">{{ $P[$slug] }}</span>
                        <div class="bar"><span style="width: {{ round($amount / $maxAmt * 100, 1) }}%"></span></div>
                        <span class="bar-row__value">€ {{ $fmt($amount, 2) }}</span>
                    </div>
                @endforeach
            </div>
            <p class="cmp-note">Bedragen per kwartaal. {{ $mrb['method'] ?? '' }} Bronnen: <a class="accent" href="{{ $mrb['sources'][0] }}" rel="noopener" target="_blank">Wet motorrijtuigenbelasting</a>@isset($mrb['sources'][1]) en <a class="accent" href="{{ $mrb['sources'][1] }}" rel="noopener" target="_blank">CBS</a>@endisset. Je exacte bedrag zie je op belastingdienst.nl.@if(! empty($mrb['rules'])) {{ implode(' ', $mrb['rules']) }}@endif</p>
        </div>
    </section>

    @include('partials.faq', ['faq' => $faq, 'heading' => 'Over de kosten van een motor'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Nog geen motor gekozen?</h2>
            <p class="lede">De wizard zet de motoren neer die passen bij hoe jij rijdt.</p>
            <a class="btn btn--primary" href="{{ route('wizard.index') }}">Doe de wizard</a>
        </div>
    </section>
@endsection
