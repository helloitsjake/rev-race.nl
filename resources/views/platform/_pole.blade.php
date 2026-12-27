{{--
    Uitgelichte partner op de trackdaypagina's (5-12-2026): "pole position". Licht vlak dat over de
    donkere hero valt, zodat het het eerste is wat je ziet (Von Restorff). Duidelijk gemarkeerd als
    partner, rel="sponsored". Aanbod uit de partnerpagina (offers), feiten uit trackdays.json.
    Signature-moment van de pagina: vijf startlichten gaan aan en uit als de kaart in beeld komt.
    Zonder JS staan alle aanbiedingen onder elkaar; met JS worden het tabs (platform.js).

    $partner ['model' => Partner, 'data' => organizer uit trackdays.json], $circuits (slug => circuit)
--}}
@php
    $p = $partner['model'];
    $o = $partner['data'];
    $offers = collect($p->offers ?? [])->values();
    $ridden = config('partners.' . $p->slug . '.ridden');
    $image = config('partners.' . $p->slug . '.spot_image') ?? $p->hero_image;
    $tracks = collect($o['circuits'] ?? [])->map(fn ($s) => $circuits[$s]['name'] ?? null)->filter();
    $fact = collect($p->facts ?? [])->first();
@endphp
<section class="pole" aria-labelledby="pole-title" data-pole>
    <div class="pole__media">
        @if($image)<img src="{{ $p->assetUrl($image) }}" alt="Motoren op TT Circuit Assen tijdens een circuitdag van {{ $p->name }}" loading="lazy" width="1200" height="800">@endif
        @if($p->logo_url)<span class="pole__logo"><img src="{{ $p->assetUrl($p->logo_url) }}" alt="{{ $p->name }}" width="132" height="52"></span>@endif
    </div>
    <div class="pole__body">
        <div class="pole__top">
            <span class="pole__tag" title="Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk.">Partner van RevRace</span>
            <span class="lights lights--small" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </div>
        <h2 id="pole-title">{{ $p->name }}: circuitdagen op {{ $tracks->first() }}</h2>
        @if($ridden)<p class="ridden__badge ridden__badge--small">{{ $ridden['short'] }}</p>@endif

        <ul class="pole__facts">
            @if(! empty($o['price_from']))<li><b>€ {{ number_format($o['price_from'], 0, ',', '.') }}</b><span>{{ $o['price_note'] ? \Illuminate\Support\Str::before($o['price_note'], ';') : 'vanaf per dag' }}</span></li>@endif
            <li><b>{{ $tracks->count() }}</b><span>{{ $tracks->implode(', ') }}</span></li>
            @if($fact)<li><b>{{ $fact['value'] }}</b><span>{{ $fact['label'] }}</span></li>@endif
        </ul>

        @if($offers->count() > 1)
            <div class="filter-scroll pole__tabs" hidden data-pole-tabs>
                <div class="filter filter--small" role="tablist" aria-label="Aanbod van {{ $p->name }}">
                    <div class="filter__base">
                        @foreach($offers as $i => $offer)
                            <button type="button" role="tab" data-value="{{ $i }}" aria-pressed="{{ $i ? 'false' : 'true' }}" aria-selected="{{ $i ? 'false' : 'true' }}">{{ $offer['tag'] ?? $offer['title'] }}</button>
                        @endforeach
                    </div>
                    <div class="filter__pill" aria-hidden="true"></div>
                </div>
            </div>
        @endif

        @foreach($offers as $i => $offer)
            <div class="pole__offer" data-pole-offer="{{ $i }}" role="tabpanel">
                <h3>{{ $offer['title'] }}</h3>
                <p>{{ $offer['text'] }}</p>
                @if(! empty($offer['points']))
                    <ul class="pole__points">@foreach($offer['points'] as $pt)<li>{{ $pt }}</li>@endforeach</ul>
                @endif
                <div class="pole__actions">
                    <a class="btn btn--primary" href="{{ $p->outboundUrl($offer['url'] ?? null, 'trackdays') }}" rel="sponsored noopener" target="_blank">Bekijk data en prijzen <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13L13 5M6 5h7v7"/></svg></a>
                    <a class="pole__more" href="{{ route('partners.show', $p) }}">Lees hoe onze dag was</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
