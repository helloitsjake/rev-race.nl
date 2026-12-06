{{--
    Vergelijking in één oogopslag (6-12-2026): tegels met de uitslag, de kerncijfers als balken en
    de volgende stap (kosten per maand, dealers, verzekering, trackdays). Waarom: de vergelijkings-
    pagina's krijgen het meeste zoekverkeer, maar stuurden niemand door naar de platformpagina's.
    $motorA, $motorB, $results
--}}
@php
    use App\Support\PlatformData;
    $P = ['a' => $motorA, 'b' => $motorB];
    $eur = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
    $cost = collect($P)->map(fn ($m) => PlatformData::monthlyCost($m));
    $dealerBrands = PlatformData::dealerBrands();
    $dealers = collect($P)->map(fn ($m) => $dealerBrands->has($m->brand) ? ['n' => $dealerBrands[$m->brand], 'url' => route('platform.dealers.brand', \Illuminate\Support\Str::slug($m->brand))] : null);
    $rows = [
        ['Vermogen', 'power_hp', ' pk', true],
        ['Gewicht', 'weight_kg', ' kg', false],
        ['Pk per kg', null, '', true],
    ];
    $hasTorque = $motorA->torque_nm && $motorB->torque_nm;
    if ($hasTorque) {
        $rows[] = ['Koppel', 'torque_nm', ' Nm', true];
    }
    $val = fn ($m, $field) => $field ? $m->{$field} : round($m->powerToWeight(), 2);
    $fmtVal = fn ($v, $field) => $field ? $v : number_format($v, 2, ',', '.');
    $dry = $results['dry']['result'];
    $dryWinner = $dry['winner'] === 'A' ? $motorA : $motorB;
@endphp
<section class="chapter chapter--tight bento-sec" id="in-het-kort" aria-labelledby="bento-title">
    <div class="wrap">
        <div class="pf-head">
            <h2 id="bento-title">In één oogopslag</h2>
            <p>De uitslag, de cijfers en wat ze je per maand kosten.</p>
        </div>
        <div class="bento">
            <article class="bento__tile bento__tile--win" data-reveal>
                <span class="bento__k">Uitslag over 500 meter</span>
                <b class="bento__big">{{ $dryWinner->shortLabel() }}</b>
                <span class="bento__sub">wint op droog asfalt met {{ number_format($dry['delta_s'], 2, ',', '.') }} s voorsprong</span>
                <ul class="bento__conds">
                    @foreach($results as $key => $data)
                        @php $w = $data['result']['winner'] === 'A' ? 'a' : 'b'; @endphp
                        <li><span>{{ $data['label'] }}</span><i class="dot dot--{{ $w }}"></i>{{ $P[$w]->shortLabel() }}</li>
                    @endforeach
                </ul>
            </article>

            @foreach($rows as $i => [$label, $field, $unit, $higher])
                @php
                    $va = $val($motorA, $field); $vb = $val($motorB, $field); $max = max($va, $vb, 0.01);
                    $best = $va == $vb ? null : (($higher ? $va > $vb : $va < $vb) ? 'a' : 'b');
                @endphp
                <article class="bento__tile bento__tile--bar" data-reveal style="--d: {{ ($i + 1) * 60 }}ms">
                    <span class="bento__k">{{ $label }}</span>
                    @foreach(['a' => $va, 'b' => $vb] as $s => $v)
                        <div class="bento__bar bento__bar--{{ $s }}{{ $best === $s ? ' is-best' : '' }}">
                            <span class="bento__bar-n">{{ $fmtVal($v, $field) }}{{ $unit }}</span>
                            <span class="bento__bar-t" aria-hidden="true"><i style="--w: {{ round($v / $max, 3) }}"></i></span>
                        </div>
                    @endforeach
                </article>
            @endforeach

            @unless($hasTorque)
                <article class="bento__tile" data-reveal style="--d: 240ms">
                    <span class="bento__k">A2-rijbewijs</span>
                    @foreach($P as $s => $m)
                        <p class="bento__a2"><i class="dot dot--{{ $s }}"></i>{{ $m->shortLabel() }}: <b>{{ $m->isA2Eligible() ? 'mag met A2' : 'niet met A2' }}</b></p>
                    @endforeach
                </article>
            @endunless

            @if($cost['a'] && $cost['b'])
                <a class="bento__tile bento__tile--cost" href="{{ route('platform.costs', ['motor' => $motorA->id]) }}" data-reveal style="--d: 240ms">
                    <span class="bento__k">Per maand, bij 500 km</span>
                    <div class="bento__pair">
                        @foreach($P as $s => $m)
                            <div><i class="dot dot--{{ $s }}"></i><b>± {{ $eur(($cost[$s]['total_min'] + $cost[$s]['total_max']) / 2) }}</b><small>{{ $m->shortLabel() }}</small></div>
                        @endforeach
                    </div>
                    <span class="bento__go">Reken het uit voor jouw provincie</span>
                </a>
            @endif

            @if($dealers['a'] || $dealers['b'])
                <div class="bento__tile bento__tile--dealer" data-reveal style="--d: 300ms">
                    <span class="bento__k">Proefrit maken</span>
                    <div class="bento__links">
                        @foreach($P as $s => $m)
                            @continue(! $dealers[$s] || ($s === 'b' && $motorA->brand === $motorB->brand))
                            <a href="{{ $dealers[$s]['url'] }}"><b>{{ $dealers[$s]['n'] }}</b> {{ $m->brand }}-dealers</a>
                        @endforeach
                    </div>
                    <a class="bento__go" href="{{ route('platform.dealers') }}">Motorzaak bij jou in de buurt</a>
                </div>
            @endif

            <a class="bento__tile bento__tile--ins" href="{{ route('platform.insurance') }}" data-reveal style="--d: 360ms">
                <span class="bento__k">Verzekeren</span>
                <b>WA, WA+ of all-risk?</b>
                <span class="bento__sub">6 verzekeraars naast elkaar, en of je op het circuit gedekt bent.</span>
                <span class="bento__go">Vergelijk verzekeraars</span>
            </a>

            <a class="bento__tile bento__tile--track" href="{{ route('platform.trackdays') }}" data-reveal style="--d: 420ms">
                <span class="bento__k">Het circuit op</span>
                <b>Rijd ze zelf op het circuit</b>
                <span class="bento__sub">19 organisatoren, ook voor beginners en met huurmotor.</span>
                <span class="bento__go">Bekijk trackdays</span>
            </a>
        </div>
    </div>
</section>
