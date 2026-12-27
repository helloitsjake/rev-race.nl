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
    $motorJson = $motors->map(fn ($m) => [$m->id, $m->brand . ' ' . $m->model . ' ' . $m->year, (int) $m->displacement_cc, (int) $m->power_hp, \App\Support\PlatformData::fuelEstimate($m->displacement_cc, $m->power_hp)])->values();
    $default = $selected;
    $defLitres = \App\Support\PlatformData::fuelEstimate($default?->displacement_cc, $default?->power_hp);
    $defProvince = 'utrecht';
    $defKm = 500;
    $defTotal = $provinces[$defProvince] / 3 + $defKm / 100 * $defLitres * $fuel['price'];

    $faqGroups = \App\Support\CostsFaq::groups($mrb, $provinces);
@endphp

@section('title', 'Wat kost een motor per maand? Wegenbelasting motor ' . $mrb['year'] . ' en brandstof berekenen | RevRace')
@section('description', 'Bereken wat een motor per maand kost. Wegenbelasting motor ' . $mrb['year'] . ': € ' . $fmt($min) . ' tot € ' . $fmt($max) . ' per kwartaal per provincie. Plus brandstof per model, schorsen in de winter, onderhoud en wat een motorrijbewijs kost.')

@push('scripts')
<script src="{{ asset('js/kosten.js') }}?v={{ filemtime(public_path('js/kosten.js')) }}" defer></script>
@endpush

@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Kosten per maand', null]],
        'title' => $default ? 'Wat kost de ' . $default->brand . ' ' . $default->model . ' per maand?' : 'Wat kost een motor per maand?',
        'lead' => 'Kies je motor, je provincie en hoeveel je rijdt. We rekenen de wegenbelasting uit met de tarieven van ' . $mrb['year'] . ' en de brandstof op basis van de cilinderinhoud.',
        'photo' => ['base' => 'images/hero/recht', 'widths' => [600, 1000, 1400], 'pos' => '50% 60%', 'ratio' => 1.334],
        'stats' => [
            ['label' => 'Wegenbelasting per kwartaal', 'value' => (int) $min === (int) $max ? (int) $min : (int) $min . '–' . (int) $max, 'pre' => '€ '],
            ['label' => 'Euro 95', 'value' => $fmt($fuel['price'], 2), 'pre' => '€ ', 'post' => ' /l'],
            ['label' => 'Motoren', 'value' => $motors->count()],
        ],
        'pull' => true,
    ])

    <section class="calc-wrap">
        <div class="wrap">
            <div class="calc" data-calc
                 data-mrb='@json($provinces)'
                 data-fuel="{{ $fuel['price'] }}"
                 data-motors='@json($motorJson)'>
                <form class="form-card" onsubmit="return false">
                    <div class="form-row">
                        <label for="calc-motor" data-calc-motor-label>Motor</label>
                        <p class="calc__recent" hidden data-recent-hint>Ingevuld met je laatst bekeken motor. <button type="button" data-recent-clear>Wissen</button></p>
                        <select id="calc-motor" name="motor" data-calc-motor @if($default) data-fixed @endif>
                            <option value="">Kies een model (optioneel)</option>
                            @foreach($motors->groupBy('brand') as $brand => $group)
                                <optgroup label="{{ $brand }}">
                                    @foreach($group as $m)
                                        <option value="{{ $m->id }}" data-cc="{{ $m->displacement_cc }}" data-l="{{ \App\Support\PlatformData::fuelEstimate($m->displacement_cc, $m->power_hp) }}" @selected($default && $default->id === $m->id)>{{ $m->model }} {{ $m->year }}{{ $m->displacement_cc ? ' (' . $m->displacement_cc . ' cc)' : '' }}</option>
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
                    <p class="form-note" data-calc-note>{{ $default ? 'Verbruik geschat op ' . $default->power_hp . ' pk en ' . $default->displacement_cc . ' cc.' : 'Kies je motor, dan schatten we het verbruik op vermogen en cilinderinhoud.' }} Weet je je eigen verbruik? Pas het aan.</p>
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

    @include('platform._costs-guide', ['mrb' => $mrb, 'provinces' => $provinces])

    @include('partials.rijschool-lead', ['source' => 'kosten-motor-per-maand', 'title' => 'Nog geen motorrijbewijs? Wij zoeken een rijschool bij jou in de buurt.'])

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over de kosten van een motor', 'lead' => 'Wegenbelasting, verbruik, schorsen, onderhoud en je rijbewijs.'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Nog geen motor gekozen?</h2>
            <p class="lede">Drie vragen over je ervaring en hoe je rijdt, en we zetten de motoren neer die bij je passen. Daarna reken je hier uit wat ze kosten.</p>
            <a class="btn btn--primary" href="{{ route('wizard.index') }}">Welke motor past bij jou?</a>
        </div>
    </section>
@endsection
