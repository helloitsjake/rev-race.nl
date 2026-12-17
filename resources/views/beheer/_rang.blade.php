{{-- Ranglijst (17-12-2026). $items = [[naam, waarde, toelichting, link|null, tweede regel|null], ...]; balk = aandeel van de hoogste. --}}
@php($top = max(1, ...(array_map(fn ($r) => (float) $r[1], $items) ?: [0])))
@if($items)
<ol class="bh-rank">
    @foreach($items as $r)
        <li style="--w:{{ round($r[1] / $top * 100, 1) }}%">
            <span class="bh-rank__n">@if(! empty($r[3]))<a href="{{ $r[3] }}" target="_blank" rel="noopener">{{ $r[0] }}</a>@else{{ $r[0] }}@endif @if(! empty($r[2]))<small>{{ $r[2] }}</small>@endif @if(! empty($r[4]))<small>{{ $r[4] }}</small>@endif</span>
            <b>{{ number_format($r[1], 0, ',', '.') }}</b>
        </li>
    @endforeach
</ol>
@else
<div class="bh-empty">{{ $leeg ?? 'Geen cijfers in deze periode.' }}</div>
@endif
