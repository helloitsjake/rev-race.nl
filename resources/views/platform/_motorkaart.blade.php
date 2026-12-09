{{--
    Motorkaart (7-12-2026): zoeken op de kaart, zoals Funda. Links de lijst, rechts de kaart; schuif
    of zoom en de lijst zoekt mee. Filters op soort, merk en "nu open", postcode of eigen locatie
    sorteert op afstand. Op mobiel wissel je met één knop tussen lijst en kaart.

    De lijst staat gewoon in de HTML (vindbaar, werkt zonder JavaScript); de kaart (MapLibre, open
    source, met kaarttegels van OpenFreeMap op basis van OpenStreetMap) laadt pas als de module in
    beeld komt. Logica in public/js/motorkaart.js.

    $shops     Collection vestigingen (eventueel met 'km')
    $title     kop boven de module
    $where     "in Nederland", "in Utrecht"
    $origin    optioneel ['lat', 'lon', 'label']: vaste oorsprong voor afstanden (plaatspagina)
    $fit       true: kaart past zich aan de zaken aan (provincie, plaats); anders heel Nederland
    Sinds 9-12-2026 ook voor andere vinders (rijscholen, theoriecursussen):
    $kindLabels [kind => label] voor de filterknoppen (kleuren: official rood, motorzaak zwart, werkplaats amber)
    $noun       [enkelvoud, meervoud]
    $row        partial per item (standaard platform._shop-row); items met 'kind' bepalen zelf hun soort
    $credit     bronregel onder de kaart (HTML, zelf escapen)
--}}
@php
    $brandCounts = $shops->flatMap(fn ($s) => $s['brands'] ?? [])->countBy()->sortDesc();
    $kinds = $shops->countBy(fn ($d) => $d['kind'] ?? ($d['official'] ? 'official' : (($d['type'] ?? '') === 'werkplaats' ? 'werkplaats' : 'motorzaak')));
    $kindLabels = $kindLabels ?? ['official' => 'Officiële dealers', 'motorzaak' => 'Motorzaken', 'werkplaats' => 'Werkplaatsen'];
    $noun = $noun ?? ['motorzaak', 'motorzaken'];
    $row = $row ?? 'platform._shop-row';
@endphp
<div class="mx" data-mx data-noun-one="{{ $noun[0] }}" data-noun-many="{{ $noun[1] }}" @if(! empty($origin)) data-origin="{{ $origin['lat'] }},{{ $origin['lon'] }}" data-origin-label="{{ $origin['label'] }}" @endif data-fit="{{ ! empty($fit) ? '1' : '0' }}">
    <div class="mx__bar">
        <div class="mx__head">
            <h2>{{ $title }}</h2>
            <p class="mx__count" aria-live="polite"><b data-mx-count>{{ $shops->count() }}</b> <span data-mx-noun>{{ $noun[1] }}</span> <span data-mx-where>{{ $where }}</span></p>
        </div>
        <div class="mx__controls">
            <label class="mx__search">
                <span class="sr-only">Zoek op postcode, plaats of naam</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <input type="search" placeholder="Postcode, plaats of naam" autocomplete="off" enterkeyhint="search" data-mx-search>
            </label>
            <button type="button" class="mx__locate" data-mx-locate><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="8"/></svg><span>Mijn locatie</span></button>
        </div>
        <div class="mx__filters">
            <div class="mx__chips" role="group" aria-label="Soort zaak">
                <button type="button" data-mx-kind="all" aria-pressed="true">Alles</button>
                @foreach($kindLabels as $k => $label)
                    @if(($kinds[$k] ?? 0) > 0)<button type="button" data-mx-kind="{{ $k }}" aria-pressed="false"><i class="mx-dot is-{{ $k }}" aria-hidden="true"></i>{{ $label }} <small>{{ $kinds[$k] }}</small></button>@endif
                @endforeach
            </div>
            @if($brandCounts->count() > 1)
                <label class="mx__select">
                    <span class="sr-only">Merk</span>
                    <select data-mx-brand>
                        <option value="">Alle merken</option>
                        @foreach($brandCounts as $b => $n)<option value="{{ $b }}">{{ $b }} ({{ $n }})</option>@endforeach
                    </select>
                </label>
            @endif
            <button type="button" class="mx__toggle-open" data-mx-opennow aria-pressed="false" hidden><i aria-hidden="true"></i>Nu open</button>
        </div>
    </div>

    <div class="mx__body">
        <div class="mx__list" data-mx-list tabindex="-1">
            @foreach($shops as $d)
                @include($row, ['d' => $d])
            @endforeach
            <button type="button" class="mx__more" data-mx-more hidden>Toon <span>30</span> meer</button>
            <p class="mx__empty" hidden data-mx-empty>Geen {{ $noun[0] }} in dit gebied. Zoom uit of <button type="button" data-mx-clear>wis de filters</button>.</p>
        </div>
        <div class="mx__map">
            <div class="mx__canvas" data-mx-map role="region" aria-label="Kaart met motorzaken"></div>
            <div class="mx__placeholder" data-mx-placeholder aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg>
                <span>Kaart laden</span>
            </div>
            <label class="mx__follow"><input type="checkbox" checked data-mx-follow> Zoek mee als ik de kaart verschuif</label>
            <button type="button" class="mx__redo" data-mx-redo hidden>Zoek in dit gebied</button>
        </div>
    </div>
    <button type="button" class="mx__switch" data-mx-switch aria-pressed="false">
        <span class="mx__switch-map"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/></svg>Kaart</span>
        <span class="mx__switch-list"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>Lijst</span>
    </button>
    <p class="mx__credit">Kaart: <a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a>, © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap-bijdragers</a>. {!! $credit ?? 'Zaken: dealerzoekers van de merken, RDW open data en OpenStreetMap (ODbL).' !!} Mis je er een? <a href="{{ route('contact') }}">Laat het weten</a>.</p>
</div>
