@extends('layouts.app')

@php
    $verified = \App\Support\VerifiedShops::has($shop);
    $isPartner = \App\Support\VerifiedShops::isPremium($shop);
    $testRide = \App\Http\Controllers\TestRideController::offers($shop);
    /*
     * Pagina per motorzaak (7-12-2026). Doel: gevonden worden op de naam van de zaak ("{naam}
     * openingstijden", "{naam} {plaats}") en de bezoeker verder helpen: route, website, zaken in de
     * buurt, de dichtstbijzijnde officiële dealer per merk en het circuit in de buurt.
     *
     * Alleen feiten uit de bron: dealerzoeker van het merk, RDW-erkenning of OpenStreetMap. Geen
     * beoordelingen of verzonnen omschrijvingen.
     */
    $d = $shop;
    $P = \App\Support\PlatformData::PROVINCES;
    $site = ! empty($d['website']) ? (str_starts_with($d['website'], 'http') ? $d['website'] : 'https://' . $d['website']) : null;
    $siteOut = $site ? $site . (str_contains($site, '?') ? '&' : '?') . 'utm_source=rev-race.nl&utm_medium=referral&utm_campaign=motorzaken' : null;
    $route = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($d['name'] . ', ' . ($d['street'] ?? '') . ', ' . ($d['postcode'] ?? '') . ' ' . $d['city']);
    $brands = array_values(array_filter($d['brands'] ?? []));
    $kindWord = $d['official'] ? 'officiële ' . (count($brands) ? implode('- en ', $brands) . '-dealer' : 'dealer') : (($d['type'] ?? '') === 'werkplaats' ? 'motorwerkplaats' : 'motorzaak');
    $hours = ! empty($d['opening_hours']) ? $d['opening_hours'] : null;
    $dayNames = ['Mo' => 'maandag', 'Tu' => 'dinsdag', 'We' => 'woensdag', 'Th' => 'donderdag', 'Fr' => 'vrijdag', 'Sa' => 'zaterdag', 'Su' => 'zondag', 'PH' => 'feestdagen'];
    // Ook "Tu-Fr 08:30-17:30, Sa 08:30-17:00" (komma tussen dagregels) splitsen, anders bleef "Sa" onvertaald.
    $hoursRows = $hours ? collect(preg_split('/;|,\s*(?=(?:Mo|Tu|We|Th|Fr|Sa|Su|PH)\b)/', $hours))->map(fn ($r) => trim($r))->filter()->map(function ($r) use ($dayNames) {
        if (! preg_match('/^([A-Za-z,\- ]+?)\s+(.+)$/', $r, $m)) {
            return [null, $r];
        }
        $days = preg_replace_callback('/\b(Mo|Tu|We|Th|Fr|Sa|Su|PH)\b/', fn ($x) => $dayNames[$x[1]], $m[1]);

        return [str_replace(['-', ','], [' t/m ', ', '], $days), $m[2] === 'off' ? 'gesloten' : str_replace(['-', ','], [' tot ', ', '], $m[2])];
    })->values() : collect();
    $within10 = $nearby->where('km', '<=', 10)->count();

    // Eigen feiten per zaak (9-12-2026): de pagina's leken voor de helft op elkaar. Alles uit de data die er
    // al is: openingsdagen, aantal zaken in de plaats, de dichtstbijzijnde andere dealer van hetzelfde merk.
    $openDays = [];
    foreach ($hours ? preg_split('/;|,\s*(?=(?:Mo|Tu|We|Th|Fr|Sa|Su|PH)\b)/', $hours) : [] as $rule) {
        if (! preg_match('/^\s*([A-Za-z,\- ]+?)\s+(\S.*)$/', trim($rule), $m) || str_contains($m[2], 'off')) {
            continue;
        }
        $order = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
        foreach (explode(',', $m[1]) as $part) {
            $range = array_map('trim', explode('-', trim($part)));
            $from = array_search($range[0], $order, true);
            $to = array_search($range[1] ?? $range[0], $order, true);
            if ($from !== false && $to !== false) {
                for ($i = $from; $i <= $to; $i++) {
                    $openDays[$order[$i]] = true;
                }
            }
        }
    }
    $inCity = \App\Support\PlatformData::shopsInCity($d['province_slug'], $d['city_slug'])->count();
    $sameBrand = null;
    if ($d['official'] && $brands) {
        $sameBrand = \App\Support\PlatformData::allShops()
            ->filter(fn ($o) => $o['official'] && in_array($brands[0], $o['brands'] ?? [], true) && \App\Support\ShopStats::key($o) !== \App\Support\ShopStats::key($d))
            ->map(fn ($o) => $o + ['km' => \App\Support\PlatformData::km($d, $o)])
            ->sortBy('km')->first();
    }
    $facts = array_values(array_filter([
        $inCity > 1 ? $d['name'] . ' is een van de ' . $inCity . ' motorzaken in ' . $d['city'] . '.' : 'Het is de enige motorzaak in ' . $d['city'] . ' op onze kaart.',
        $openDays ? 'Volgens OpenStreetMap is de zaak ' . count($openDays) . ' dagen per week open' . (isset($openDays['Sa']) ? ', ook op zaterdag' : ', niet op zaterdag') . (isset($openDays['Su']) ? ' en zelfs op zondag' : '') . '.' : null,
        $sameBrand ? 'De dichtstbijzijnde andere ' . $brands[0] . '-dealer is ' . $sameBrand['name'] . ' in ' . $sameBrand['city'] . ', op ongeveer ' . max(1, round($sameBrand['km'])) . ' kilometer.' : null,
        ($d['source'] ?? '') === 'rdw' ? 'De zaak staat bij de RDW geregistreerd als erkend bedrijf in de motorhandel.' : null,
    ]));
    $source = match ($d['source'] ?? '') {
        'merk' => 'Officiële dealer volgens de dealerzoeker van ' . (count($brands) ? implode(' en ', $brands) : 'het merk') . '.',
        'rdw' => 'Door de RDW erkend voor de handel in voertuigen (erkenning bedrijfsvoorraad). Bron: RDW open data.',
        default => 'Bron: OpenStreetMap-bijdragers (ODbL).',
    };
    $schemaType = $d['official'] || ($d['source'] ?? '') === 'rdw' ? 'MotorcycleDealer' : (($d['type'] ?? '') === 'werkplaats' ? 'MotorcycleRepair' : 'MotorcycleDealer');
    $schema = array_filter([
        '@'.'context' => 'https://schema.org',
        '@type' => $schemaType,
        'name' => $d['name'],
        'url' => \App\Support\PlatformData::shopUrl($d),
        'sameAs' => $site,
        'telephone' => $d['phone'] ?? null,
        'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $d['street'] ?? null, 'postalCode' => $d['postcode'] ?? null, 'addressLocality' => $d['city'], 'addressRegion' => $province, 'addressCountry' => 'NL']),
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $d['lat'], 'longitude' => $d['lon']],
        'openingHours' => $hours && preg_match('/^[A-Za-z, \-:0-9;]+$/', $hours) ? array_map('trim', explode(';', $hours)) : null,
        'brand' => $brands ? array_map(fn ($b) => ['@type' => 'Brand', 'name' => $b], $brands) : null,
    ]);
@endphp

@php
    // 20-12-2026: titles waren 69-84 tekens (afgekapt) en eindigden altijd op "adres, route en motorzaken
    // in de buurt". Nu: wat de zaak is (dealer van welk merk) of wat we weten (openingstijden), passend.
    $place = mb_stripos($d['name'], $d['city']) !== false ? $d['name'] : $d['name'] . ' ' . $d['city'];
    $seoTitle = \App\Support\SeoText::title(array_filter([
        $d['official'] && $brands ? $place . ': ' . $brands[0] . '-dealer, adres en route' : null,
        $d['official'] && $brands ? $place . ': ' . $brands[0] . '-dealer' : null,
        $hours ? $place . ': openingstijden, adres en route' : null,
        $hours ? $place . ': openingstijden en adres' : null,
        $place . ': adres, route en zaken in de buurt',
        $place . ': adres en route',
        $place,
    ]));
    $near = $within10 ? $within10 . ' andere motorzaken binnen 10 km' : 'motorzaken in de buurt';
    $seoDescription = \App\Support\SeoText::description([
        $d['name'] . ' is een ' . $kindWord . ' in ' . $d['city'] . (! empty($d['street']) ? ', ' . $d['street'] : '') . '. ' . ($hours ? 'Openingstijden, adres' : 'Adres') . ', route en ' . $near . ' op de kaart.',
        $d['name'] . ' is een ' . $kindWord . ' in ' . $d['city'] . '. ' . ($hours ? 'Openingstijden, adres' : 'Adres') . ', route en ' . $near . ' op de kaart.',
        $d['name'] . ' in ' . $d['city'] . ': ' . ($hours ? 'openingstijden, adres' : 'adres') . ', route en ' . $near . '.',
    ]);
    $faqGroups = \App\Support\DealerFaq::shop($d, $province, $nearby, $hoursRows->all(), $sameBrand, $circuit, $verified, route('platform.dealers.claim', [$d['province_slug'], $d['city_slug'], $d['slug']]));
@endphp
@section('title', $seoTitle)
@section('description', $seoDescription)

@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@push('scripts')
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush

@section('bodyClass', 'home-photo')

@section('content')
    <header class="shophero on-dark" data-shop-stat="{{ \App\Support\ShopStats::key($d) }}">
        <div class="wrap shophero__inner">
            <div class="shophero__text">
                @include('platform._breadcrumb', ['crumbs' => array_values(array_filter([
                    ['Motorzaken', route('platform.dealers')],
                    [$province, route('platform.dealers.province', $d['province_slug'])],
                    $cityUrl ? [$d['city'], $cityUrl] : null,
                    [$d['name'], null],
                ]))])
                <span class="shophero__kind is-{{ $d['official'] ? 'official' : ($d['type'] ?? 'motorzaak') }}">{{ $d['kind_label'] }}@if($brands) · {{ implode(', ', $brands) }}@endif</span>
                <h1>{{ $d['name'] }}</h1>
                @if($isPartner)<span class="partner-badge" title="Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk.">@include('platform._verified-icon')RevRace-partner</span>@endif
                @if($verified)<span class="shop-verified" title="Deze zaak heeft zijn vermelding geclaimd en is door RevRace gecontroleerd">@include('platform._verified-icon')Geverifieerd</span>@endif
                <address class="shophero__addr">{{ $d['street'] ?? '' }}@if(! empty($d['street']))<br>@endif{{ $d['postcode'] ?? '' }} {{ $d['city'] }}</address>
                <div class="shophero__actions">
                    @if($testRide)<a class="btn btn--red" href="#proefrit" data-cta="proefrit" data-stat="proefrit">Proefrit aanvragen</a>@endif
                    @if($siteOut)
                        <a class="btn {{ $testRide ? 'btn--ghost' : 'btn--primary' }}" href="{{ $siteOut }}" target="_blank" rel="noopener" data-stat="website">Naar de website <svg width="14" height="14" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13L13 5M6 5h7v7"/></svg></a>
                        <a class="btn btn--ghost" href="{{ $route }}" target="_blank" rel="noopener" data-stat="route">Route plannen</a>
                    @else
                        <a class="btn {{ $testRide ? 'btn--ghost' : 'btn--primary' }}" href="{{ $route }}" target="_blank" rel="noopener" data-stat="route">Route plannen</a>
                    @endif
                    @if(! empty($d['phone']))<a class="btn btn--ghost" href="tel:{{ preg_replace('/[^0-9+]/', '', $d['phone']) }}" data-stat="phone">Bellen</a>@endif
                </div>
            </div>
            <div class="shophero__map" data-mini-map data-lat="{{ $d['lat'] }}" data-lon="{{ $d['lon'] }}" data-kind="{{ $d['official'] ? 'official' : ($d['type'] ?? 'motorzaak') }}"
                 data-near="{{ $nearby->map(fn ($n) => [$n['lat'], $n['lon'], $n['official'] ? 'official' : ($n['type'] ?? 'motorzaak')])->toJson() }}" role="img" aria-label="Kaart: {{ $d['name'] }} in {{ $d['city'] }}">
                <span class="shophero__pin" aria-hidden="true"></span>
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap shopinfo">
            <div class="shopinfo__main">
                <h2>Over {{ $d['name'] }}</h2>
                <p class="lede">{{ $d['name'] }} is een {{ $kindWord }} in {{ $d['city'] }}, in de provincie {{ $province }}.@if($within10) Binnen 10 kilometer zitten nog {{ $within10 }} andere motorzaken.@endif @if($circuit) Het dichtstbijzijnde circuit is {{ $circuit['name'] }}, ongeveer {{ round($circuit['km'] / 5) * 5 }} kilometer hemelsbreed.@endif</p>
                @if($facts)<p class="shopinfo__extra">{{ implode(' ', $facts) }}</p>@endif
                <dl class="shopinfo__facts">
                    <div><dt>Soort</dt><dd>{{ $d['kind_label'] }}</dd></div>
                    <div><dt>Adres</dt><dd>{{ $d['street'] ?? '' }}@if(! empty($d['street'])), @endif{{ $d['postcode'] ?? '' }} {{ $d['city'] }}</dd></div>
                    @if($brands)<div><dt>Merken</dt><dd>@foreach($brands as $b)<a href="{{ route('platform.dealers.brand', \Illuminate\Support\Str::slug($b)) }}">{{ $b }}</a>{{ $loop->last ? '' : ', ' }}@endforeach</dd></div>@endif
                    @if($site)<div><dt>Website</dt><dd><a href="{{ $siteOut }}" target="_blank" rel="noopener" data-stat="website">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($site, '/')) }}</a></dd></div>@endif
                    @if(! empty($d['phone']))<div><dt>Telefoon</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $d['phone']) }}" data-stat="phone">{{ $d['phone'] }}</a></dd></div>@endif
                    <div><dt>Bron</dt><dd>{{ $source }}</dd></div>
                </dl>
            </div>
            <aside class="shopinfo__side">
                @if($hoursRows->isNotEmpty())
                    <div class="shophours" data-hours="{{ $hours }}">
                        <h3>Openingstijden <span class="mx-card__open" data-hours-now hidden></span></h3>
                        <dl>
                            @foreach($hoursRows as [$day, $time])
                                <div><dt>{{ $day ?? '' }}</dt><dd>{{ $time }}</dd></div>
                            @endforeach
                        </dl>
                        <p>Volgens OpenStreetMap. Rond feestdagen en in de winter kan het afwijken: check de website.</p>
                    </div>
                @endif
                @if($verified)
                    <div class="shopclaim shopclaim--verified">
                        <h3>@include('platform._verified-icon') Geverifieerde zaak</h3>
                        <p>{{ $d['name'] }} heeft deze vermelding geclaimd en wij hebben gecontroleerd dat de aanvraag van de zaak zelf komt.</p>
                    </div>
                @else
                    <div class="shopclaim">
                        <h3>Is dit jouw zaak?</h3>
                        <p>Claim gratis je vermelding: pas je gegevens aan, krijg het vinkje Geverifieerd en ontvang elke maand hoe vaak je pagina bekeken is.</p>
                        <a class="btn btn--ghost" href="{{ route('platform.dealers.claim', [$d['province_slug'], $d['city_slug'], $d['slug']]) }}">Zaak claimen</a>
                        <a class="accent" href="{{ route('shops.join') }}" style="display:inline-block;margin-top:10px">Bovenaan staan met Dealer Pro</a>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    @if($testRide)
        @include('partials.proefrit', ['shop' => $d, 'brands' => $brands])
    @endif

    @if($nearby->isNotEmpty())
        <section class="chapter chapter--tight shopnear">
            <div class="wrap">
                <div class="shopnear__head">
                    <h2>Motorzaken in de buurt van {{ $d['name'] }}</h2>
                    <a class="accent" href="{{ route('platform.dealers') }}?kaart={{ $d['lat'] }},{{ $d['lon'] }},11.5">Bekijk op de kaart</a>
                </div>
                <div class="shopnear__grid">
                    @foreach($nearby as $n)
                        @include('platform._shop-row', ['d' => $n])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap">
            @if($brandDealers->isNotEmpty())
                <div class="tracklist shop-brands">
                    <div class="tracklist__head">
                        <h2>Officiële dealers in de buurt</h2>
                        <p class="mrb-sub">Per merk de dichtstbijzijnde officiële dealer, tot 40 km van {{ $d['city'] }}.</p>
                    </div>
                    <ol class="tracklist__rows">
                        @foreach($brandDealers as $bd)
                            <li style="--i: {{ min($loop->index, 11) }}">
                                <a href="{{ \App\Support\PlatformData::shopUrl($bd['shop']) }}">
                                    <span class="tracklist__name"><b>{{ $bd['brand'] }}</b><small>{{ $bd['shop']['name'] }}, {{ $bd['shop']['city'] }}</small></span>
                                    <span class="tracklist__count"><b>{{ $bd['shop']['km'] < 10 ? number_format($bd['shop']['km'], 1, ',', '') : round($bd['shop']['km']) }}</b> <small>km</small></span>
                                    <svg class="tracklist__go" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h10M10 5l4 4-4 4"/></svg>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
            <div class="shopfacts">
                <h2>Motorrijden vanuit {{ $d['city'] }}</h2>
                <div class="shopfacts__grid">
                    @if($circuit)
                        <a class="shopfacts__cell" href="{{ $circuit['listed'] ? route('platform.trackdays.circuit', $circuit['slug']) : route('platform.trackdays') }}">
                            <span>Dichtstbijzijnde circuit</span>
                            <b>{{ $circuit['name'] }}</b>
                            <small>ongeveer {{ round($circuit['km'] / 5) * 5 }} km hemelsbreed · trackdays bekijken</small>
                        </a>
                    @endif
                    @if($mrb)
                        <a class="shopfacts__cell" href="{{ route('platform.costs') }}">
                            <span>Wegenbelasting {{ $province }}</span>
                            <b>vanaf € {{ number_format($mrb, 2, ',', '.') }}</b>
                            <small>per kwartaal · reken je motor door</small>
                        </a>
                    @endif
                    @if($motors && $brands)
                        <a class="shopfacts__cell" href="{{ route('brands.show', \Illuminate\Support\Str::slug($brands[0])) }}">
                            <span>Wat staat er in de showroom?</span>
                            <b>{{ $motors }} modellen van {{ implode(' en ', array_slice($brands, 0, 2)) }}</b>
                            <small>specs, prijzen en vergelijken</small>
                        </a>
                    @else
                        <a class="shopfacts__cell" href="{{ route('wizard.index') }}">
                            <span>Voor je langsgaat</span>
                            <b>Welke motor past bij jou?</b>
                            <small>drie vragen, eerlijk advies</small>
                        </a>
                    @endif
                </div>
                <nav class="shopfacts__cities" aria-label="Meer motorzaken">
                    <span>Meer motorzaken</span>
                    @if($cityUrl)<a href="{{ $cityUrl }}">Motorzaak {{ $d['city'] }}</a>@endif
                    <a href="{{ route('platform.dealers.province', $d['province_slug']) }}">Motorzaken {{ $province }}</a>
                    @foreach(array_slice($brands, 0, 3) as $b)<a href="{{ route('platform.dealers.brand', \Illuminate\Support\Str::slug($b)) }}">{{ $b }}-dealers</a>@endforeach
                    <a href="{{ route('platform.dealers') }}">Alle motorzaken op de kaart</a>
                </nav>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over ' . $d['name'], 'lead' => 'Kort antwoord op wat je wilt weten voor je langsgaat.'])
@endsection
