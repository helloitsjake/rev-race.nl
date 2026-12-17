{{--
    Dagcijfers als staafjes, één reeks (17-12-2026). $rows = [[datum, waarde], ...], $titel.
    $vorm = opmaak van de waarde. $compleet = [datum, uitleg]: staven van voor die datum zijn lichter.
--}}
@php
    $vals = array_map(fn ($r) => (float) $r[1], $rows);
    $high = max($vals ?: [0]);
    $max = $high > 0 ? $high : 1;
    $n = max(1, count($rows));
    $d = fn ($iso, $f = 'j M') => \Illuminate\Support\Carbon::parse($iso)->locale('nl')->translatedFormat($f);
    $vorm = $vorm ?? fn ($v) => number_format($v, 0, ',', '.');
    $cut = $compleet[0] ?? null;
    $half = $rows && $cut && $rows[0][0] < $cut;
@endphp
@if($rows)
<figure class="bh-chart" data-chart>
    <figcaption><b>{{ $titel }}</b><span data-read aria-live="polite">Hoogste dag: {{ $vorm($high) }}</span></figcaption>
    <div class="bh-chart__plot" style="--n:{{ $n }}">
        @foreach($rows as [$day, $v])
            <i data-label="{{ $d($day, 'D j M') }}: {{ $vorm($v) }}" @if($cut && $day < $cut) class="is-part" @endif><u style="height:{{ round($v / $max * 100, 1) }}%"></u></i>
        @endforeach
    </div>
    <div class="bh-chart__axis"><span>{{ $d($rows[0][0]) }}</span><span>{{ $d($rows[$n - 1][0]) }}</span></div>
    @if($half)<p class="bh-chart__note"><i aria-hidden="true"></i>{{ $compleet[1] }}</p>@endif
    <details class="bh-log"><summary>Cijfers per dag</summary><ul>@foreach(array_reverse($rows) as [$day, $v])<li><span>{{ $d($day, 'D j M') }}</span><b>{{ $vorm($v) }}</b></li>@endforeach</ul></details>
</figure>
@endif
