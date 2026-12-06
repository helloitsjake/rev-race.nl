@extends('layouts.app')

@php
    /*
     * Motorzaken (4-12-2026). Officiële dealers per merk uit de dealerlocators van de importeurs
     * (resources/data/dealers.json). Wat Google Maps niet doet: de koppeling met de motoren. Elke
     * modelpagina linkt naar de dealers van dat merk.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $checked = \Illuminate\Support\Carbon::parse(\App\Support\PlatformData::load('dealers')['generated'] ?? now())->locale('nl')->translatedFormat('j F Y');
    $faqGroups = \App\Support\DealerFaq::overview($brands, $provinces, $shops);
    $maxBrand = $brands->max();
@endphp

@section('title', 'Motorzaak in de buurt: ' . $shops . ' motorzaken en dealers op afstand | RevRace')
@section('description', 'Vind een motorzaak bij jou in de buurt: ' . $shops . ' motorzaken, waarvan ' . $officialCount . ' officiële dealers van ' . $brands->count() . ' merken. Typ je postcode en zie de dichtstbijzijnde, met adres, website en route.')

@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorzaken', null]],
        'title' => 'Motorzaak bij jou in de buurt',
        'lead' => $shops . ' motorzaken in Nederland: officiële dealers van ' . $brands->count() . ' merken plus vrije motorzaken en werkplaatsen. Typ je postcode en zie welke het dichtstbij zit.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400, 2000], 'pos' => '40% 40%', 'ratio' => .893],
        'stats' => [
            ['label' => 'Vestigingen', 'value' => $shops],
            ['label' => 'Officiële dealers', 'value' => $officialCount],
            ['label' => 'Merken', 'value' => $brands->count()],
        ],
        'note' => 'Peildatum ' . $checked,
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section" id="provincie">
        <div class="wrap" data-dirlist data-key="brands" data-limit="12">
            @include('platform._finder', [
                'title' => 'Zoek een motorzaak',
                'text' => 'Typ je postcode voor de dichtstbijzijnde zaken, of zoek op plaats en merk.',
                'search' => true,
                'brands' => $allShops->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc(),
                'counts' => $provinces->all(),
                'total' => $allShops->count(),
                'where' => 'in Nederland',
                'recent' => true,
            ])
            <div class="dir dir--all">
                @foreach($allShops as $d)
                    @include('platform._dealer-card', ['d' => $d, 'showBrands' => true])
                @endforeach
            </div>
            <p class="tdl__empty" hidden data-dir-empty>Geen motorzaak gevonden. Probeer een plaats in de buurt, of kies je provincie op de kaart.</p>
            <div class="dir-more" hidden data-dir-more><button type="button" class="btn btn--ghost"><span>Toon alle <span data-dir-more-n></span> motorzaken</span></button></div>
            <p class="cmp-note" style="margin-top:18px">Officiële dealers uit de dealerzoekers van de merken. Vrije motorzaken en werkplaatsen: © <a class="accent" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap-bijdragers</a> (ODbL). Mis je een zaak of klopt er iets niet? <a class="accent" href="{{ route('contact') }}">Laat het weten</a>.</p>
            <nav class="dir-provs" aria-label="Motorzaken per provincie">
                @foreach($provinces->sortDesc() as $slug => $n)
                    <a href="{{ route('platform.dealers.province', $slug) }}">Motorzaak {{ $P[$slug] }} <span>{{ $n }}</span></a>
                @endforeach
            </nav>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight" id="merk">
        <div class="wrap">
            <div class="tracklist">
                <div class="tracklist__head">
                    <h2>Dealer per merk</h2>
                    <p class="mrb-sub">Officiële dealers volgens de dealerzoeker van elk merk.</p>
                </div>
                <ol class="tracklist__rows" data-inview>
                    @foreach($brands->sortDesc() as $brand => $n)
                        @php $prov = \App\Support\PlatformData::dealersForBrand($brand)->pluck('province_slug')->unique()->count(); @endphp
                        <li style="--i: {{ min($loop->index, 11) }}">
                            <a href="{{ route('platform.dealers.brand', Str::slug($brand)) }}">
                                <span class="tracklist__name"><b>{{ $brand }}-dealer</b><small>in {{ $prov }} van de 12 provincies</small></span>
                                <span class="tracklist__drive"><span class="tracklist__bar" aria-hidden="true"><i style="--w: {{ round($n / $maxBrand, 3) }}"></i></span></span>
                                <span class="tracklist__count"><b>{{ $n }}</b> <small>vestigingen</small></span>
                                <svg class="tracklist__go" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h10M10 5l4 4-4 4"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ol>
                <p class="tracklist__note">Ducati, Triumph, Aprilia, Moto Guzzi en Indian volgen zodra we hun dealerlijst kunnen controleren.</p>
            </div>
        </div>
    </section>

    @include('platform._dealer-guide')

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over motorzaken', 'lead' => 'Over dealers, proefritten, onderhoud en inruilen.'])

    <section class="chapter chapter--dark chapter--tight">
        <div class="wrap cta-line">
            <h2>Eerst weten welke motor je wilt?</h2>
            <p class="lede">Vergelijk twee motoren en race ze tegen elkaar, voordat je naar de dealer gaat.</p>
            <a class="btn btn--primary" href="{{ route('simulation.index') }}">Start de vergelijking</a>
        </div>
    </section>
@endsection
