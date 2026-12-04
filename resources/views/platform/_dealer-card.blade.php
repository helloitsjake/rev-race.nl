{{-- Eén vestiging. $d: dealer uit PlatformData; $showBrands: merken tonen (provinciepagina). --}}
@php $site = ! empty($d['website']) ? (str_starts_with($d['website'], 'http') ? $d['website'] : 'https://' . $d['website']) : null; @endphp
<article class="dir-card" data-province="{{ $d['province_slug'] }}">
    @if($showPlace ?? true)<span class="dir-card__place">{{ $d['city'] }}</span>@endif
    <h3>{{ $d['name'] }}</h3>
    @if(! empty($d['street']))<address>{{ $d['street'] }}@if(! empty($d['postcode'])), {{ $d['postcode'] }}@endif {{ $d['city'] }}</address>@endif
    @if(($showBrands ?? false) && ! empty($d['brands']))
        <div class="dir-card__brands">@foreach($d['brands'] as $b)<span>{{ $b }}</span>@endforeach</div>
    @endif
    @if(($d['type'] ?? null) === 'service')<span class="form-optional" style="font-size:13px">Servicepunt</span>@endif
    <div class="dir-card__links">
        @if($site)<a href="{{ $site }}{{ str_contains($site, '?') ? '&' : '?' }}utm_source=rev-race.nl&utm_medium=referral&utm_campaign=motorzaken" target="_blank" rel="noopener">Website</a>@endif
        @if(! empty($d['phone']))<a href="tel:{{ preg_replace('/[^0-9+]/', '', $d['phone']) }}">{{ $d['phone'] }}</a>@endif
        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($d['name'] . ' ' . ($d['street'] ?? '') . ' ' . $d['city']) }}" target="_blank" rel="noopener">Route</a>
    </div>
</article>
