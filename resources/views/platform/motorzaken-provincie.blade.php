@extends('layouts.app')

@php
    /*
     * Motorzaken per provincie (4-12-2026, nieuwe opzet 5-12-2026). Vestigingen gegroepeerd per
     * plaats (plaatsnamen zijn zoektermen: "motorzaak zwolle"), filter op merk in de browser.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $brandCounts = $shops->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc();
    $cities = $shops->pluck('city')->unique()->sort()->values();
    $faqGroups = \App\Support\DealerFaq::province($province, $shops);
@endphp

@section('title', 'Motorzaak ' . $province . ': ' . $shops->count() . ' motordealers in ' . $cities->take(3)->implode(', ') . ' en meer - RevRace')
@section('description', 'Alle ' . $shops->count() . ' motorzaken in ' . $province . ', waarvan ' . $shops->where('official', true)->count() . ' officiële dealers, in ' . $cities->take(5)->implode(', ') . ' en meer. Dealers van ' . $brandCounts->keys()->take(6)->implode(', ') . ', met adres, website en route.')
@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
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
        <div class="wrap" data-dirlist data-key="brands">
            @include('platform._finder', [
                'title' => 'Zoek in ' . $province,
                'text' => 'Typ je postcode of plaats, of kies een merk. Woon je op de grens? Tik op de provincie ernaast.',
                'search' => true,
                'brands' => $brandCounts,
                'counts' => $provinces->all(),
                'current' => $slug,
                'total' => $shops->count(),
                'where' => 'in ' . $province,
            ])
            <div class="dir-groups">
            @foreach($shops->groupBy('city')->sortKeys() as $city => $group)
                <div class="dir-group" data-dir-group id="plaats-{{ \Illuminate\Support\Str::slug($city) }}">
                    <h3>Motorzaak {{ $city }} <span>{{ $group->count() }}</span></h3>
                    <div class="dir">
                        @foreach($group as $d)
                            @include('platform._dealer-card', ['d' => $d, 'showBrands' => true, 'showPlace' => false])
                        @endforeach
                    </div>
                </div>
            @endforeach
            </div>
            <p class="tdl__empty" hidden data-dir-empty>Geen vestigingen van dit merk in {{ $province }}.</p>
            <p class="cmp-note" style="margin-top:28px">Officiële dealers uit de dealerzoekers van de merken; vrije motorzaken en werkplaatsen: © <a class="accent" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap-bijdragers</a> (ODbL). Klopt er iets niet of mis je een zaak? <a class="accent" href="{{ route('contact') }}">Laat het weten</a>.</p>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Motorzaken in ' . $province])
@endsection
