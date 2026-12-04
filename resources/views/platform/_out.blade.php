{{-- Uitgaande link naar een externe aanbieder. Geen affiliate (nog): gewone link, wel gemeten als partner_click via site.js (utm_source=rev-race.nl). --}}
@php
    $sep = str_contains($url, '?') ? '&' : '?';
    $href = $url . $sep . 'utm_source=rev-race.nl&utm_medium=referral&utm_campaign=' . ($campaign ?? 'platform');
@endphp
<a class="{{ $class ?? 'cmp__go' }}" href="{{ $href }}" target="_blank" rel="noopener">{{ $label }} <svg width="14" height="14" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13L13 5M6 5h7v7"/></svg></a>
