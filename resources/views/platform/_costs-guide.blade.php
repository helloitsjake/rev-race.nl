{{--
    Gids onder de kostencalculator (5-12-2026).
    1. Alle kosten van een motor in vier groepen, met bedragen uit de data waar die hard zijn.
    2. Brandstof per 100 km voor licht, midden en zwaar (vuistregel x CBS-pompprijs).
    3. Wegenbelasting per provincie als timinglijst op asfalt; goedkoopste in paars (beste waarde).
    4. Schorsen in de winter: wat het oplevert tegen wat het kost (CostsFaq::SCHORSEN_JAAR).
    $mrb, $provinces
--}}
@php
    $P = \App\Support\PlatformData::PROVINCES;
    $eur = fn ($n, $d = 0) => '€ ' . number_format($n, $d, ',', '.');
    $price = $mrb['fuel']['price'];
    $min = $provinces->min(); $max = $provinces->max();
    $classes = [['Licht', 'tot 400 cc', 3.5], ['Midden', '700 tot 1.000 cc', 5.5], ['Zwaar', 'vanaf 1.300 cc', 6.5]];
    $maxCost = 6.5 * $price;
    $groups = [
        ['Vast per maand', [
            ['Wegenbelasting', $eur($min / 3, 2) . ' tot ' . $eur($max / 3, 2)],
            ['Verzekering', 'Verschilt per persoon'],
        ]],
        ['Per kilometer', [
            ['Brandstof', $eur(3.5 * $price / 100, 3) . ' tot ' . $eur(6.5 * $price / 100, 3)],
            ['Banden en ketting', 'Slijtage, per seizoen'],
        ]],
        ['Per jaar', [
            ['Onderhoudsbeurt', 'Volgens onderhoudsboekje'],
            ['APK', 'Niet verplicht voor motoren'],
        ]],
        ['Eenmalig', [
            ['Theorie-examen CBR', $eur(\App\Support\CostsFaq::CBR_THEORIE, 2)],
            ['Uitrusting', 'Helm, pak, handschoenen, laarzen'],
        ]],
    ];
    $save = [$min / 3 * 4, $max / 3 * 4];
@endphp

<section class="chapter chapter--tight" id="alle-kosten">
    <div class="wrap">
        <div class="pf-head">
            <h2>Alle kosten van een motor</h2>
            <p>Wat je vast, per kilometer, per jaar en eenmalig betaalt.</p>
        </div>
        <div class="costgrid">
            @foreach($groups as $i => [$title, $rows])
                <article class="costgrid__card{{ $i === 0 ? ' is-dark' : '' }}" data-reveal style="--d: {{ $i * 60 }}ms">
                    <h3>{{ $title }}</h3>
                    <dl>
                        @foreach($rows as [$k, $v])<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endforeach
                    </dl>
                </article>
            @endforeach
        </div>

        <div class="fuel" data-inview>
            <div class="fuel__head">
                <h3>Brandstof per 100 kilometer</h3>
                <p>Vuistregel op cilinderinhoud, Euro 95 {{ $eur($price, 3) }} per liter ({{ $mrb['fuel']['date_label'] ?? $mrb['fuel']['date'] }}).</p>
            </div>
            @foreach($classes as $i => [$name, $cc, $l])
                <div class="fuel__row" style="--i: {{ $i }}">
                    <span class="fuel__name"><b>{{ $name }}</b><small>{{ $cc }}, ± {{ str_replace('.', ',', $l) }} l</small></span>
                    <span class="fuel__bar" aria-hidden="true"><i style="--w: {{ round($l * $price / $maxCost, 3) }}"></i></span>
                    <span class="fuel__val">{{ $eur($l * $price, 2) }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="chapter chapter--dark chapter--tight" id="wegenbelasting">
    <div class="wrap">
        <div class="tracklist">
            <div class="tracklist__head">
                <h2>Wegenbelasting motor per provincie</h2>
                <p class="mrb-sub">{{ $mrb['year'] }}, per kwartaal. Alleen je provincie telt, niet je motor.</p>
            </div>
            <ol class="tracklist__rows" data-inview>
                @foreach($provinces->sort() as $slug => $amount)
                    <li style="--i: {{ min($loop->index, 11) }}">
                        <div class="mrb-row">
                            <span class="tracklist__name"><b>{{ $P[$slug] }}</b><small>± {{ $eur($amount / 3, 2) }} per maand</small></span>
                            <span class="tracklist__drive"><span class="tracklist__bar" aria-hidden="true"><i class="{{ $amount == $min ? 'is-best' : '' }}" style="--w: {{ round($amount / $max, 3) }}"></i></span></span>
                            <span class="tracklist__count"><b>{{ $eur($amount) }}</b> <small>per kwartaal</small></span>
                        </div>
                    </li>
                @endforeach
            </ol>
            <p class="tracklist__note">{{ $mrb['method'] ?? '' }} Bronnen: <a href="{{ $mrb['sources'][0] }}" rel="noopener" target="_blank">Wet motorrijtuigenbelasting</a>@isset($mrb['sources'][1]) en <a href="{{ $mrb['sources'][1] }}" rel="noopener" target="_blank">CBS</a>@endisset. Je exacte bedrag zie je op belastingdienst.nl.@if(! empty($mrb['rules'])) {{ implode(' ', $mrb['rules']) }}@endif</p>
        </div>
    </div>
</section>

<section class="chapter chapter--tight" id="schorsen">
    <div class="wrap">
        <div class="winter">
            <div class="winter__text">
                <h2>Motor schorsen in de winter: loont het?</h2>
                <p>Schors je je motor bij de RDW, dan betaal je geen wegenbelasting en hoeft hij niet verzekerd te zijn. Je mag dan niet de openbare weg op, ook niet even. Zo ziet de rekensom eruit bij vier maanden stilstand.</p>
                <p class="winter__src">Schorsingstarief motor 2026: {{ $eur(\App\Support\CostsFaq::SCHORSEN_JAAR, 2) }} voor een jaar, volgens Univé. Check het actuele tarief op rdw.nl.</p>
            </div>
            <div class="winter__sum">
                <div class="winter__line"><span>Bespaarde wegenbelasting, 4 maanden</span><b class="is-plus">+ {{ $eur($save[0]) }}{{ round($save[0]) != round($save[1]) ? ' tot ' . $eur($save[1]) : '' }}</b></div>
                <div class="winter__line"><span>Schorsingskosten RDW</span><b class="is-min">− {{ $eur(\App\Support\CostsFaq::SCHORSEN_JAAR, 2) }}</b></div>
                <div class="winter__line"><span>Verzekering</span><b>Geen WA nodig</b></div>
                <div class="winter__total"><span>Netto wegenbelasting</span><b>+ {{ $eur($save[0] - \App\Support\CostsFaq::SCHORSEN_JAAR) }}{{ round($save[0]) != round($save[1]) ? ' tot ' . $eur($save[1] - \App\Support\CostsFaq::SCHORSEN_JAAR) : '' }}</b></div>
                <p>Plus wat je bespaart op je verzekeringspremie. Rijd je af en toe op een zonnige winterdag? Kijk dan liever naar een polis met winterkorting.</p>
                <a class="pole__more" href="{{ route('platform.insurance') }}#vergelijk">Welke verzekeraars hebben winterkorting</a>
            </div>
        </div>
    </div>
</section>
