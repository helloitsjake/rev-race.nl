{{-- Navigatie tussen de pagina's van de gids motorrijbewijs (26-12-2026). $current: route-sleutel. --}}
@php
    $items = [
        ['halen', 'Halen', route('guides.licence')],
        ['kosten', 'Kosten', route('guides.licence.page', 'kosten')],
        ['examen', 'Examen', route('guides.licence.page', 'examen')],
        ['lessen', 'Rijschool en lessen', route('guides.licence.page', 'lessen')],
        ['cijfers', 'Slagingspercentages', route('guides.passrates')],
        ['motor', 'Je eerste motor', route('a2-motoren')],
    ];
@endphp
<nav class="licnav" aria-label="Gids motorrijbewijs">
    <div class="wrap licnav__inner">
        @foreach($items as [$k, $label, $url])
            <a href="{{ $url }}" @if($k === $current) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
</nav>
