{{-- Onderdelen en periode bovenaan een tab (17-12-2026). $periode = false laat de periode weg. --}}
<div class="bh-filter">
    <nav class="bh-parts" aria-label="Onderdelen van {{ $tabs[$tab] }}">
        @foreach($parts as $k => $l)<a href="{{ route('beheer.index', ['tab' => $tab, 'deel' => $k, 'periode' => $days]) }}" @if($part === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach
    </nav>
    @if($periode ?? true)
        <nav class="bh-seg" aria-label="Periode">
            @foreach(\App\Support\WebStats::PERIODS as $d => $l)<a href="{{ route('beheer.index', ['tab' => $tab, 'deel' => $part, 'periode' => $d]) }}" @if($days === $d) aria-current="true" @endif>{{ $l }}</a>@endforeach
        </nav>
    @endif
</div>
