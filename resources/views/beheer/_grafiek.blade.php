{{-- Dagcijfers als staafjes, één reeks (17-12-2026). $rows = [[datum, waarde], ...], $titel. --}}
@php
    $vals = array_map(fn ($r) => (float) $r[1], $rows);
    $max = max(1, ...($vals ?: [0]));
    $n = max(1, count($rows));
    $d = fn ($iso, $f = 'j M') => \Illuminate\Support\Carbon::parse($iso)->locale('nl')->translatedFormat($f);
@endphp
@if($rows)
<figure class="bh-chart" data-chart>
    <figcaption><b>{{ $titel }}</b><span data-read aria-live="polite">Hoogste dag: {{ number_format($max, 0, ',', '.') }}</span></figcaption>
    <div class="bh-chart__plot" style="--n:{{ $n }}">
        @foreach($rows as [$day, $v])
            <i data-label="{{ $d($day, 'D j M') }}: {{ number_format($v, 0, ',', '.') }}"><u style="height:{{ round($v / $max * 100, 1) }}%"></u></i>
        @endforeach
    </div>
    <div class="bh-chart__axis"><span>{{ $d($rows[0][0]) }}</span><span>{{ $d($rows[$n - 1][0]) }}</span></div>
    <details class="bh-log"><summary>Cijfers per dag</summary><ul>@foreach(array_reverse($rows) as [$day, $v])<li>{{ $d($day, 'D j M') }}: {{ number_format($v, 0, ',', '.') }}</li>@endforeach</ul></details>
</figure>
@endif
