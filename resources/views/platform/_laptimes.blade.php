{{--
    Rondetijden per motor op dit circuit (9-12-2026), zie LapTimes en config/circuits.php. Berekend op een
    vereenvoudigde layout met een rijder van 75 kg op droog asfalt: om motoren te vergelijken, geen echte tijd.
    $slug, $name
--}}
@php
    $all = \App\Support\LapTimes::board($slug);
    $a2 = $all->filter(fn ($r) => $r['motor']->isA2Eligible())->values();
    $pickId = request()->integer('motor');
    $pick = $pickId ? \App\Models\Motor::query()->find($pickId) : null;
    $pickLap = $pick ? \App\Support\LapTimes::for($pick, $slug) : null;
    $pickPos = $pickLap ? $all->filter(fn ($r) => $r['time'] < $pickLap[0])->count() + 1 : null;
    $fmt = fn ($s) => \App\Support\LapTimes::format($s);
    $model = fn ($m) => route('brands.model', [\Illuminate\Support\Str::slug($m->brand), $m->slug()]);
    $motors = \App\Models\Motor::query()->orderBy('brand')->orderBy('model')->orderByDesc('year')->get(['id', 'brand', 'model', 'year'])->groupBy('brand');
@endphp
@if($all->isNotEmpty())
<section class="chapter chapter--dark chapter--tight" id="rondetijden">
    <div class="wrap laps">
        <div class="laps__head">
            <span class="eyebrow">Berekend · {{ $all->count() }} motoren</span>
            <h2>Rondetijden op {{ $name }}</h2>
            <p>Welke motor is het snelst rond? We rekenen elke motor door op een vereenvoudigde layout van {{ $name }}, met een rijder van 75 kg op droog asfalt. Goed om motoren te vergelijken, geen voorspelling van jouw echte tijd.</p>
            <form class="laps__pick" method="get" action="#rondetijden">
                <label for="lap-motor">Hoe snel is jouw motor?</label>
                <div><select id="lap-motor" name="motor" onchange="this.form.submit()">
                    <option value="">Kies je motor</option>
                    @foreach($motors as $brand => $list)<optgroup label="{{ $brand }}">@foreach($list as $m)<option value="{{ $m->id }}" @selected($pickId === $m->id)>{{ $m->model }} {{ $m->year }}</option>@endforeach</optgroup>@endforeach
                </select><noscript><button class="btn btn--primary" type="submit">Toon</button></noscript></div>
            </form>
            @if($pick && $pickLap)
                <div class="laps__you" role="status">
                    <span>{{ $pick->label() }}</span>
                    <b>{{ $fmt($pickLap[0]) }}</b>
                    <small>Plek {{ $pickPos }} van {{ $all->count() }} · topsnelheid {{ $pickLap[1] }} km/u</small>
                    <a href="{{ route('simulation.index', ['motor_a' => $pick->id]) }}">Race hem tegen een andere motor</a>
                </div>
            @endif
        </div>
        <div class="laps__boards">
            @foreach(['Snelste 10' => $all->take(10), 'Snelste A2-motoren' => $a2->take(5)] as $title => $rows)
                <div class="laps__board">
                    <h3>{{ $title }}</h3>
                    <ol>
                        @foreach($rows as $r)
                            <li @if($pick && $r['motor']->id === $pick->id) class="is-you" @endif><span class="laps__pos">{{ $loop->iteration }}</span><a href="{{ $model($r['motor']) }}">{{ $r['motor']->label() }}</a><b>{{ $fmt($r['time']) }}</b></li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
