{{--
    Rij voor de andere vinders (rijscholen, theoriecursussen, 9-12-2026), zelfde opbouw en klassen als
    _shop-row zodat motorkaart.js er ongewijzigd mee werkt.
    $d: ['kind', 'kind_label', 'name', 'street', 'city', 'postcode', 'lat', 'lon', 'url' (optioneel), 'extra' (optioneel), 'tags' (optioneel)]
--}}
<article class="mx-card is-{{ $d['kind'] }}{{ ! empty($d['partner']) ? ' is-premium' : '' }}" data-mx-item data-lat="{{ $d['lat'] }}" data-lon="{{ $d['lon'] }}" data-kind="{{ $d['kind'] }}" @if(! empty($d['partner'])) data-premium="1" @endif data-brands="{{ implode('|', $d['tags'] ?? []) }}"
         data-search="{{ mb_strtolower($d['name'] . ' ' . $d['city'] . ' ' . ($d['postcode'] ?? '')) }}">
    <div class="mx-card__top">
        <span class="mx-card__kind"@if(! empty($d['kind_title'])) title="{{ $d['kind_title'] }}"@endif>{{ $d['kind_label'] }}</span>
        <span class="mx-card__open" data-mx-open hidden></span>
        <span class="mx-card__dist" data-mx-dist hidden></span>
    </div>
    <h3>@if(! empty($d['url']))<a href="{{ $d['url'] }}" @if(! str_starts_with($d['url'], url('/'))) target="_blank" rel="noopener nofollow" data-stat-ext @endif>{{ $d['name'] }}</a>@else<a href="#">{{ $d['name'] }}</a>@endif</h3>
    <p class="mx-card__addr">{{ $d['street'] ?? '' }}@if(! empty($d['street'])), @endif{{ $d['city'] }}</p>
    @if(! empty($d['extra']))<p class="mx-card__brands"><span>{{ $d['extra'] }}</span></p>@endif
    @if(! empty($d['action']))<a class="mx-card__act" href="{{ $d['action'][0] }}" rel="nofollow" data-cta="{{ $d['action_cta'] ?? 'proefles' }}" @if(! empty($d['slug'])) data-detailer="{{ $d['slug'] }}" @endif>{{ $d['action'][1] }} <span aria-hidden="true">→</span></a>@endif
</article>
