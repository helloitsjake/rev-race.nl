{{--
    Affiliateblok (24-11-2026), zie config/affiliates.php. Rendert niets zolang er voor deze plek
    geen blok met een ingevulde url is. Zelfde vorm als de partnerplek (pspot), zonder beeld.
    - $place: model | compare | alternatives
    - $motor: optioneel, voor :motor in de tekst
--}}
@php
    $offer = collect(config('affiliates.offers', []))
        ->map(fn ($o, $key) => $o + ['key' => $key])
        ->first(fn ($o) => ! empty($o['url']) && in_array($place, $o['places'] ?? [], true));
    $fill = fn (string $text) => str_replace(':motor', isset($motor) ? $motor->shortLabel() : 'je motor', $text);
@endphp
@if($offer)
    <section class="chapter chapter--tight">
        <div class="wrap">
            <aside class="pspot pspot--plain" aria-label="Partner{{ $offer['partner'] ? ': ' . $offer['partner'] : '' }}">
                <div class="pspot__body">
                    <p class="pspot__tag">Partner{{ $offer['partner'] ? ' · ' . $offer['partner'] : '' }}</p>
                    <h3 class="pspot__title">{{ $fill($offer['title']) }}</h3>
                    <p class="pspot__text">{{ $fill($offer['text']) }}</p>
                    <div class="pspot__actions">
                        <a class="btn btn--primary" href="{{ $offer['url'] }}" rel="sponsored nofollow noopener" target="_blank" data-affiliate="{{ $offer['key'] }}" data-affiliate-partner="{{ $offer['partner'] }}">{{ $offer['cta'] }} <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13L13 5M6 5h7v7"/></svg></a>
                    </div>
                </div>
            </aside>
        </div>
    </section>
@endif
