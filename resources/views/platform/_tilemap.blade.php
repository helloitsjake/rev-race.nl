{{--
    Nederland als tegelkaart (5-12-2026): twaalf provincies op hun ongeveer-juiste plek, kleur naar
    aantal vestigingen. Signature-moment van de dealerpagina's: de tegels vallen gestaffeld op hun plek.
    $counts  [slug => aantal]
    $mode    'link' (naar de provinciepagina) of 'filter' (knoppen die de lijst eronder filteren)
    $current optioneel, slug van de huidige provincie
    $unit    optioneel, label bij het getal ('vestigingen')
--}}
@php
    $P = \App\Support\PlatformData::PROVINCES;
    $grid = [
        'friesland' => [2, 1], 'groningen' => [3, 1],
        'noord-holland' => [1, 2], 'flevoland' => [2, 2], 'drenthe' => [3, 2],
        'zuid-holland' => [1, 3], 'utrecht' => [2, 3], 'gelderland' => [3, 3], 'overijssel' => [4, 2],
        'zeeland' => [1, 4], 'noord-brabant' => [2, 4], 'limburg' => [3, 4],
    ];
    $max = max(1, collect($counts)->max());
    $mode = $mode ?? 'link';
@endphp
<div class="tilemap" data-inview @if($mode === 'filter') role="group" aria-label="Kies een provincie" data-tilemap-filter @endif>
    @foreach($grid as $slug => [$c, $r])
        @php $n = $counts[$slug] ?? 0; $heat = $n ? round(.15 + .85 * $n / $max, 2) : 0; $hot = $heat >= .5 ? ' is-hot' : ''; @endphp
        @if($mode === 'filter')
            <button type="button" class="tilemap__tile{{ $n ? $hot : ' is-empty' }}" style="grid-column: {{ $c }}; grid-row: {{ $r }}; --heat: {{ $heat }}; --i: {{ $loop->index }}" data-value="{{ $slug }}" aria-pressed="false" @disabled(! $n)>
                <span class="tilemap__name">{{ $P[$slug] }}</span><b>{{ $n }}</b>
            </button>
        @elseif($n)
            <a class="tilemap__tile{{ $hot }}{{ ($current ?? null) === $slug ? ' is-current' : '' }}" style="grid-column: {{ $c }}; grid-row: {{ $r }}; --heat: {{ $heat }}; --i: {{ $loop->index }}" href="{{ route('platform.dealers.province', $slug) }}" @if(($current ?? null) === $slug) aria-current="page" @endif>
                <span class="tilemap__name">{{ $P[$slug] }}</span><b>{{ $n }}</b>
            </a>
        @else
            <span class="tilemap__tile is-empty" style="grid-column: {{ $c }}; grid-row: {{ $r }}; --i: {{ $loop->index }}"><span class="tilemap__name">{{ $P[$slug] }}</span><b>0</b></span>
        @endif
    @endforeach
    <p class="tilemap__legend">{{ $unit ?? 'vestigingen' }} per provincie</p>
</div>
