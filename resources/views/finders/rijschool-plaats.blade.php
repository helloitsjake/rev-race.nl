@extends('layouts.app')

@php
    /*
     * Motorrijschool per plaats (20-12-2026). Kaart en lijst zoals de vinder, beperkt tot de plaats plus
     * scholen tot 15 km. Elke school linkt naar zijn eigen pagina; nooit naar de site van de school.
     */
    $c = $city['city'];
    $n = $items->count();
    $schools = \App\Support\SeoText::count($n, 'rijschool', 'rijscholen');
    $withAvd = $city['schools']->filter(fn ($s) => \App\Support\DrivingSchools::exam($s, 'AVD'));
    $above = $items->where('kind', 'official')->count();
    $faqGroups = \App\Support\SchoolFaq::city($city, $nearby, $period);
    $seoTitle = \App\Support\SeoText::title([
        'Motorrijschool ' . $c . ': ' . $schools . ' met slagingspercentage',
        'Motorrijschool ' . $c . ': ' . $schools . ' vergeleken',
        'Motorrijschool ' . $c,
    ]);
    $seoDescription = \App\Support\SeoText::description([
        'Motorrijschool in ' . $c . ' zoeken? ' . $schools . ' met motorexamens' . ($nearby->count() ? ' en ' . $nearby->count() . ' in de buurt' : '') . ', met het slagingspercentage van het CBR per school. Vraag direct een proefles aan.',
        'Motorrijschool in ' . $c . ' zoeken? ' . $schools . ' met het slagingspercentage van het CBR per school. Vraag direct een proefles aan.',
        $schools . ' voor de motor in ' . $c . ', met het CBR-slagingspercentage per school.',
    ]);
@endphp

@section('title', $seoTitle)
@section('description', $seoDescription)
@section('bodyClass', 'home-photo')

@push('head')
<link rel="preconnect" href="https://tiles.openfreemap.org" crossorigin>
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => 'Motorrijscholen in ' . $c,
    'itemListElement' => $city['schools']->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $s['name'], 'url' => \App\Support\DrivingSchools::url($s)])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
@push('scripts')
<script src="{{ asset('js/motorkaart.js') }}?v={{ filemtime(public_path('js/motorkaart.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijschool zoeken', route('finders.schools')], [$c, null]],
        'title' => 'Motorrijschool ' . $c,
        'lead' => $n === 1
            ? 'De rijschool in ' . $c . ' met motorexamens, en de scholen in de buurt. Eerlijk vergeleken op de cijfers van het CBR, en wij helpen je kiezen.'
            : 'Alle ' . $n . ' rijscholen in ' . $c . ' met motorexamens, eerlijk vergeleken op het slagingspercentage van het CBR. En twijfel je, dan helpen wij je kiezen.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => array_values(array_filter([
            ['label' => 'Motorrijscholen in ' . $c, 'value' => $n],
            $nearby->count() ? ['label' => 'Binnen 15 km', 'value' => $nearby->count()] : null,
            $withAvd->count() ? ['label' => 'Boven gemiddeld', 'value' => $above] : null,
        ])),
        'note' => 'CBR-cijfers, meetperiode ' . $period,
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap">
            @include('platform._motorkaart', [
                'shops' => $items->concat($nearbyItems),
                'title' => 'Motorrijscholen in en rond ' . $c,
                'where' => 'in en rond ' . $c,
                'origin' => ['lat' => $center['lat'], 'lon' => $center['lon'], 'label' => $c],
                'fit' => true,
                'kindLabels' => ['official' => 'Boven gemiddeld', 'motorzaak' => 'Overige motorrijscholen'],
                'noun' => ['motorrijschool', 'motorrijscholen'],
                'row' => 'platform._place-row',
                'credit' => 'Rijscholen en examencijfers: <a href="https://www.cbr.nl" target="_blank" rel="noopener">CBR Rijschoolzoeker</a>, meetperiode ' . e($period) . '.',
            ])
        </div>
    </section>

    @include('partials.rijschool-lead', ['source' => 'plaats/' . $city['slug'], 'title' => 'Twijfel je welke school in ' . $c . ' bij je past?', 'text' => 'Laat je postcode en wensen achter. Wij zoeken een motorrijschool in de buurt van ' . $c . ' en geven je aanvraag door aan één school, die daarna zelf contact opneemt.'])

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Motorrijschool ' . $c, 'lead' => 'Wat je wilt weten voor je kiest.'])

    <section class="chapter chapter--tight">
        <div class="wrap guide-cta">
            <div><b>Nog geen idee wat het kost?</b><span>Examengeld, lessen en de 5 stappen naar je motorrijbewijs.</span></div>
            <a class="btn btn--primary" href="{{ route('guides.licence') }}">Motorrijbewijs halen</a>
        </div>
    </section>
@endsection
