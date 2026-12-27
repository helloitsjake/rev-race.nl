{{--
    Compacte rij voor de motorkaart (7-12-2026). Hele kaart klikbaar naar de pagina van de zaak.
    $d: vestiging uit PlatformData::allShops(), optioneel met 'km' (vaste afstand, bijvoorbeeld tot het centrum).
    De data-attributen voeden motorkaart.js: positie, soort, merken, openingstijden en zoektekst.
--}}
@php
    $kind = $d['official'] ? 'official' : (($d['type'] ?? '') === 'werkplaats' ? 'werkplaats' : 'motorzaak');
    $brands = array_values(array_filter($d['brands'] ?? []));
    $premium = \App\Support\VerifiedShops::isPremium($d);
@endphp
<article class="mx-card is-{{ $kind }}{{ $premium ? ' is-premium' : '' }}" data-mx-item @if($premium) data-premium="1" @endif @if(! empty($d['lat'])) data-lat="{{ $d['lat'] }}" data-lon="{{ $d['lon'] }}" @endif data-kind="{{ $kind }}"
         data-brands="{{ implode('|', $brands) }}" @if(! empty($d['opening_hours'])) data-hours="{{ $d['opening_hours'] }}" @endif
         data-search="{{ mb_strtolower($d['name'] . ' ' . $d['city'] . ' ' . ($d['postcode'] ?? '') . ' ' . implode(' ', $brands)) }}"
         @isset($d['km']) data-km0="{{ round($d['km'], 2) }}" @endisset>
    <div class="mx-card__top">
        <span class="mx-card__kind"@if($premium) title="Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk."@endif>{{ $premium ? 'RevRace-partner · ' : '' }}{{ $d['kind_label'] }}</span>
        <span class="mx-card__open" data-mx-open hidden></span>
        <span class="mx-card__dist" data-mx-dist @unless(isset($d['km'])) hidden @endunless>@isset($d['km']){{ $d['km'] < 10 ? number_format($d['km'], 1, ',', '') : round($d['km']) }} km @endisset</span>
    </div>
    <h3><a href="{{ \App\Support\PlatformData::shopUrl($d) }}">{{ $d['name'] }}@if(\App\Support\VerifiedShops::has($d))<span class="mx-card__ok" title="Geverifieerd">@include('platform._verified-icon')<span class="sr-only">Geverifieerd</span></span>@endif</a></h3>
    <p class="mx-card__addr">{{ $d['street'] ?? '' }}@if(! empty($d['street'])), @endif{{ $d['city'] }}</p>
    @if($brands)
        <p class="mx-card__brands">@foreach(array_slice($brands, 0, 4) as $b)<span>{{ $b }}</span>@endforeach @if(count($brands) > 4)<span>+{{ count($brands) - 4 }}</span>@endif</p>
    @endif
</article>
