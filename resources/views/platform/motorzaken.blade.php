@extends('layouts.app')

@php
    /*
     * Motorzaken (4-12-2026). Officiële dealers per merk uit de dealerlocators van de importeurs
     * (resources/data/dealers.json). Wat Google Maps niet doet: de koppeling met de motoren. Elke
     * modelpagina linkt naar de dealers van dat merk.
     *
     * 7-12-2026: motorkaart (zoeken op de kaart), plus vrije zaken uit RDW open data, een pagina per
     * plaats en per zaak.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $checked = \Illuminate\Support\Carbon::parse(\App\Support\PlatformData::load('dealers')['generated'] ?? now())->locale('nl')->translatedFormat('j F Y');
    $faqGroups = \App\Support\DealerFaq::overview($brands, $provinces, $shops);
    $maxBrand = $brands->max();
@endphp

@section('title', \App\Support\SeoText::title(['Motorzaak in de buurt: ' . $shops . ' motorzaken en dealers op de kaart', 'Motorzaak in de buurt: ' . $shops . ' zaken op de kaart']))
@section('description', \App\Support\SeoText::description([
    'Zoek een motorzaak op de kaart: ' . $shops . ' motorzaken, occasionhandelaren en werkplaatsen, waarvan ' . $officialCount . ' officiële dealers. Typ je postcode en zie wat het dichtst bij zit.',
    'Zoek een motorzaak op de kaart: ' . $shops . ' motorzaken, waarvan ' . $officialCount . ' officiële dealers. Typ je postcode en zie wat het dichtst bij zit.',
]))

@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush
@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorzaken', null]],
        'title' => 'Motorzaak bij jou in de buurt',
        'lead' => $shops . ' motorzaken in Nederland op één kaart: officiële dealers van ' . $brands->count() . ' merken, occasionhandelaren en werkplaatsen. Schuif over de kaart of typ je postcode.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400, 2000], 'pos' => '40% 40%', 'ratio' => .893],
        'stats' => [
            ['label' => 'Vestigingen', 'value' => $shops],
            ['label' => 'Officiële dealers', 'value' => $officialCount],
            ['label' => 'Plaatsen', 'value' => $cities->count()],
        ],
        'note' => 'Peildatum ' . $checked,
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section" id="kaart">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $allShops,
                'title' => 'Zoek op de kaart',
                'where' => 'in Nederland',
            ])
            <nav class="dir-provs" aria-label="Motorzaken per provincie">
                @foreach($provinces->sortDesc() as $slug => $n)
                    <a href="{{ route('platform.dealers.province', $slug) }}">Motorzaak {{ $P[$slug] }} <span>{{ $n }}</span></a>
                @endforeach
            </nav>
            <div class="citygrid__head" id="plaats">
                <h2>Motorzaak per plaats</h2>
                <p class="mrb-sub">De {{ $cities->count() }} plaatsen met twee of meer motorzaken. Per plaats zie je ook de zaken in de buurt.</p>
            </div>
            <ul class="citygrid">
                @foreach($cities->sortBy('city', SORT_NATURAL | SORT_FLAG_CASE) as $c)
                    <li><a href="{{ route('platform.dealers.city', [$c['province_slug'], $c['slug']]) }}"><span>Motorzaak {{ $c['city'] }}</span><b>{{ $c['count'] }}</b></a></li>
                @endforeach
            </ul>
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
            <p class="lede">Drie vragen over je ervaring en hoe je rijdt, en je ziet welke motoren bij je passen. Zo weet je waar je naar vraagt als je bij de dealer binnenloopt.</p>
            <a class="btn btn--primary" href="{{ route('wizard.index') }}">Start het advies</a>
        </div>
    </section>
@endsection
