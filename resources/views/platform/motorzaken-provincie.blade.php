@extends('layouts.app')

@php
    /*
     * Motorzaken per provincie (4-12-2026, nieuwe opzet 5-12-2026). Vestigingen gegroepeerd per
     * plaats (plaatsnamen zijn zoektermen: "motorzaak zwolle"), filter op merk in de browser.
     * 7-12-2026: op de motorkaart, met links naar de plaatspagina's.
     */
    $cityPages = \App\Support\PlatformData::cities()->where('province_slug', $slug);
    $P = \App\Support\PlatformData::PROVINCES;
    $brandCounts = $shops->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc();
    $cities = $shops->pluck('city')->unique()->sort()->values();
    $faqGroups = \App\Support\DealerFaq::province($province, $shops);
@endphp

@section('title', \App\Support\SeoText::title([
    'Motorzaak ' . $province . ': ' . $shops->count() . ' motordealers in ' . $cities->take(3)->implode(', ') . ' en meer',
    'Motorzaak ' . $province . ': ' . $shops->count() . ' motordealers in ' . $cities->take(2)->implode(', ') . ' en meer',
    'Motorzaak ' . $province . ': ' . $shops->count() . ' motordealers en zaken',
], ' - '))
@section('description', \App\Support\SeoText::description([
    'Alle ' . $shops->count() . ' motorzaken in ' . $province . ', waarvan ' . $shops->where('official', true)->count() . ' officiële dealers, in ' . $cities->take(4)->implode(', ') . ' en meer. Met adres, website en route.',
    'Alle ' . $shops->count() . ' motorzaken in ' . $province . ', waarvan ' . $shops->where('official', true)->count() . ' officiële dealers, in ' . $cities->take(2)->implode(', ') . ' en meer. Met adres, website en route.',
    'Alle ' . $shops->count() . ' motorzaken in ' . $province . ', waarvan ' . $shops->where('official', true)->count() . ' officiële dealers. Met adres, website en route.',
]))
@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorzaken', route('platform.dealers')], [$province, null]],
        'title' => 'Motorzaken in ' . $province,
        'lead' => $shops->count() . ' motorzaken in ' . $cities->count() . ' plaatsen in ' . $province . ', waarvan ' . $shops->where('official', true)->count() . ' officiële dealers. Typ je postcode voor de dichtstbijzijnde.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400, 2000], 'pos' => '40% 40%', 'ratio' => .893],
        'stats' => [
            ['label' => 'Vestigingen', 'value' => $shops->count()],
            ['label' => 'Plaatsen', 'value' => $cities->count()],
            ['label' => 'Merken', 'value' => $brandCounts->count()],
        ],
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $shops,
                'title' => 'Zoek in ' . $province,
                'where' => 'in ' . $province,
                'fit' => true,
            ])
            @if($cityPages->isNotEmpty())
                <div class="citygrid__head" id="plaats">
                    <h2>Motorzaak per plaats in {{ $province }}</h2>
                    <p class="mrb-sub">Per plaats ook de zaken in de buurt, tot 20 kilometer.</p>
                </div>
                <ul class="citygrid">
                    @foreach($cityPages->sortBy('city', SORT_NATURAL | SORT_FLAG_CASE) as $c)
                        <li><a href="{{ route('platform.dealers.city', [$c['province_slug'], $c['slug']]) }}"><span>Motorzaak {{ $c['city'] }}</span><b>{{ $c['count'] }}</b></a></li>
                    @endforeach
                </ul>
            @endif
            <nav class="dir-provs" aria-label="Andere provincies">
                @foreach($provinces->sortDesc() as $ps => $n)
                    @if($ps !== $slug)<a href="{{ route('platform.dealers.province', $ps) }}">Motorzaak {{ $P[$ps] }} <span>{{ $n }}</span></a>@endif
                @endforeach
            </nav>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Motorzaken in ' . $province])
@endsection
