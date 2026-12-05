{{--
    Circuits als timinglijst op asfalt (5-12-2026). Per circuit: land, lengte, rijtijd vanaf Utrecht
    als balk die vol loopt als de lijst in beeld komt, en het aantal organisatoren.
    Sorteren op organisatoren of rijtijd (platform.js). $listed (slug => circuit met count), $current (optioneel)
--}}
@php $maxH = 5; @endphp
<div class="tracklist" data-tracklist>
    <div class="tracklist__head">
        <h2>{{ empty($current) ? 'Kies je circuit' : 'Andere circuits' }}</h2>
        <div class="filter filter--small filter--dark" role="group" aria-label="Sorteer circuits" data-tracklist-sort>
            <div class="filter__base">
                <button type="button" data-value="count" aria-pressed="true">Meeste organisatoren</button>
                <button type="button" data-value="drive" aria-pressed="false">Dichtstbij</button>
            </div>
            <div class="filter__pill" aria-hidden="true"></div>
        </div>
    </div>
    <ol class="tracklist__rows" data-inview>
        @foreach($listed as $slug => $c)
            @continue(! empty($current) && $slug === $current)
            @php $h = $c['drive_hours'] ?? null; @endphp
            <li data-tracklist-item data-orgs="{{ $c['count'] }}" data-drive="{{ $h ?? 99 }}" style="--i: {{ min($loop->index, 9) }}">
                <a href="{{ route('platform.trackdays.circuit', $slug) }}">
                    <span class="tracklist__name"><b>{{ $c['name'] }}</b><small>{{ $c['country'] ?? '' }}{{ ! empty($c['length_km']) ? ' · ' . str_replace('.', ',', $c['length_km']) . ' km' : '' }}</small></span>
                    <span class="tracklist__drive">
                        @if($h)
                            <span class="tracklist__bar" aria-hidden="true"><i style="--w: {{ round(min($h, $maxH) / $maxH, 3) }}"></i></span>
                            <span class="tracklist__time">± {{ str_replace('.', ',', $h) }} uur</span>
                        @else
                            <span class="tracklist__time is-far">Meerdaagse reis</span>
                        @endif
                    </span>
                    <span class="tracklist__count"><b>{{ $c['count'] }}</b> <small>organisatoren</small></span>
                    <svg class="tracklist__go" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h10M10 5l4 4-4 4"/></svg>
                </a>
            </li>
        @endforeach
    </ol>
    <p class="tracklist__note">Rijtijd met de auto vanaf Utrecht, zonder file. Circuits in Spanje en Portugal rijd je meestal in een meerdaagse trip met motortransport.</p>
</div>
