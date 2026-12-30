{{-- De rijen van het pitbord: stand en de eerste twee geplande dingen. --}}
@php
    $km = $bike->currentKm();
    $next = $bike->planned()->take($max ?? 2);
    $nf = fn ($n) => number_format(abs($n), 0, ',', '.');
@endphp
<dl class="pitb__rows">
    <div class="pitb__row"><dt>Stand</dt><dd>{{ $km !== null ? $nf($km) . ' km' : 'Nog leeg' }}@if($km !== null)<small>Op {{ $bike->lastReading()->read_on->locale('nl')->translatedFormat('j F Y') }}</small>@endif</dd></div>
    @forelse($next as $e)
        @php
            // Groot op het bord: wat het eerst komt, kilometers of dagen.
            $k = $e->kmLeft(); $d = $e->daysLeft();
            $byKm = $k !== null && ($d === null || $k / 10000 <= $d / 365);
            $big = $byKm ? ($k > 0 ? $nf($k) . ' km' : 'Nu') : ($d !== null ? ($d > 0 ? $nf($d) . ($d === 1 ? ' dag' : ' dagen') : ($d === 0 ? 'Vandaag' : 'Nu')) : 'Bij ' . $nf($e->due_km) . ' km');
        @endphp
        <div @class(['pitb__row', 'is-' . $e->state()])><dt>{{ $loop->first ? 'Eerst' : 'Daarna' }}</dt><dd>{{ $big }}<small>{{ $e->label() }}{{ $e->state() === 'over' ? ', ' . $e->dueText() : '' }}</small></dd></div>
    @empty
        <div class="pitb__row"><dt>Eerst</dt><dd style="color:var(--paper-60)">Niets gepland</dd></div>
    @endforelse
</dl>
