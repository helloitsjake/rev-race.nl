{{--
    Eén vestiging (nieuwe opzet 5-12-2026, zelfde taal als de trackdaykaarten).
    $d: dealer uit PlatformData; $showBrands: merken tonen; $showPlace: plaats als label.
    data-search voor het zoekveld, data-brands en data-province voor de filters (platform.js).
--}}
@php
    $site = ! empty($d['website']) ? (str_starts_with($d['website'], 'http') ? $d['website'] : 'https://' . $d['website']) : null;
    $brands = $d['brands'] ?? [$d['brand'] ?? ''];
    $route = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($d['name'] . ' ' . ($d['street'] ?? '') . ' ' . $d['city']);
    $official = $d['official'] ?? ! empty($d['brand']);
    $kind = $official ? 'Officiële dealer' : (($d['type'] ?? '') === 'werkplaats' ? 'Werkplaats' : 'Motorzaak');
    // Openingstijden uit OpenStreetMap ("Mo-Fr 09:00-18:00; Sa 09:00-17:00") leesbaar in het Nederlands.
    // Dealer Pro (26-12-2026): partnerlabel en uitgelicht, altijd zichtbaar als betaalde plek.
    $partner = ! empty($d['slug']) && \App\Support\VerifiedShops::isPremium($d);
    $hours = ! empty($d['opening_hours']) ? strtr($d['opening_hours'], ['Mo' => 'ma', 'Tu' => 'di', 'We' => 'wo', 'Th' => 'do', 'Fr' => 'vr', 'Sa' => 'za', 'Su' => 'zo', 'PH' => 'feestdagen', 'off' => 'dicht', ';' => ' ·', ',' => ', ']) : null;
@endphp
<article class="dir-card{{ $official ? ' is-official' : '' }}{{ $partner ? ' is-premium' : '' }}" data-dir-item @if(! empty($d['lat'])) data-lat="{{ $d['lat'] }}" data-lon="{{ $d['lon'] }}" @endif data-official="{{ $official ? '1' : '0' }}" data-province="{{ $d['province_slug'] }}" data-brands="{{ implode('|', array_filter($brands)) }}"
         data-search="{{ mb_strtolower($d['name'] . ' ' . $d['city'] . ' ' . ($d['postcode'] ?? '') . ' ' . implode(' ', array_filter($brands))) }}">
    <div class="dir-card__head">
        <h3>{{ $d['name'] }}</h3>
        @if($showPlace ?? true)<span class="dir-card__place">{{ $d['city'] }}</span>@endif
    </div>
    <div class="dir-card__meta">
        <span class="dir-card__kind{{ $official ? ' is-official' : '' }}"@if($partner) title="Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk."@endif>{{ $partner ? 'RevRace-partner · ' : '' }}{{ $kind }}</span>
        <span class="dir-card__dist" data-dist hidden></span>
    </div>
    @if(! empty($d['street']))<address>{{ $d['street'] }}@if(! empty($d['postcode'])), {{ $d['postcode'] }}@endif {{ $d['city'] }}</address>@endif
    @if(($showBrands ?? false) && array_filter($brands))
        <div class="dir-card__brands">@foreach($brands as $b)<span>{{ $b }}</span>@endforeach</div>
    @endif
    @if(($d['type'] ?? null) === 'service')<span class="dir-card__service">Servicepunt</span>@endif
    @if($hours)<p class="dir-card__hours"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ $hours }}</p>@endif
    <div class="dir-card__foot">
        @if($site)
            <a class="btn btn--primary dir-card__go" href="{{ $site }}{{ str_contains($site, '?') ? '&' : '?' }}utm_source=rev-race.nl&utm_medium=referral&utm_campaign=motorzaken" target="_blank" rel="noopener">Website <svg width="14" height="14" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13L13 5M6 5h7v7"/></svg></a>
        @else
            <a class="btn btn--primary dir-card__go" href="{{ $route }}" target="_blank" rel="noopener">Route plannen</a>
        @endif
        <div class="dir-card__links">
            @if(! empty($d['phone']))<a href="tel:{{ preg_replace('/[^0-9+]/', '', $d['phone']) }}">Bellen</a>@endif
            @if($site)<a href="{{ $route }}" target="_blank" rel="noopener">Route</a>@endif
        </div>
    </div>
</article>
