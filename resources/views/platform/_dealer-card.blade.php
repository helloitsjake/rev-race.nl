{{--
    Eén vestiging (nieuwe opzet 5-12-2026, zelfde taal als de trackdaykaarten).
    $d: dealer uit PlatformData; $showBrands: merken tonen; $showPlace: plaats als label.
    data-search voor het zoekveld, data-brands en data-province voor de filters (platform.js).
--}}
@php
    $site = ! empty($d['website']) ? (str_starts_with($d['website'], 'http') ? $d['website'] : 'https://' . $d['website']) : null;
    $brands = $d['brands'] ?? [$d['brand'] ?? ''];
    $route = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($d['name'] . ' ' . ($d['street'] ?? '') . ' ' . $d['city']);
@endphp
<article class="dir-card" data-dir-item data-province="{{ $d['province_slug'] }}" data-brands="{{ implode('|', $brands) }}"
         data-search="{{ mb_strtolower($d['name'] . ' ' . $d['city'] . ' ' . ($d['postcode'] ?? '') . ' ' . implode(' ', $brands)) }}">
    <div class="dir-card__head">
        <h3>{{ $d['name'] }}</h3>
        @if($showPlace ?? true)<span class="dir-card__place">{{ $d['city'] }}</span>@endif
    </div>
    @if(! empty($d['street']))<address>{{ $d['street'] }}@if(! empty($d['postcode'])), {{ $d['postcode'] }}@endif {{ $d['city'] }}</address>@endif
    @if(($showBrands ?? false) && array_filter($brands))
        <div class="dir-card__brands">@foreach($brands as $b)<span>{{ $b }}</span>@endforeach</div>
    @endif
    @if(($d['type'] ?? null) === 'service')<span class="dir-card__service">Servicepunt</span>@endif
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
