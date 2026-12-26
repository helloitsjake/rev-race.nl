@extends('layouts.app')

@php
    /*
     * Dealers van één merk (4-12-2026, nieuwe opzet 5-12-2026). De tegelkaart filtert de lijst op
     * provincie; zonder JS staan alle provincies onder elkaar.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    // Binnen een provincie staan partners (Dealer Pro) bovenaan, met label (26-12-2026).
    $byProvince = $dealers->sortBy(fn ($d) => (! empty($d['slug']) && \App\Support\VerifiedShops::isPremium($d) ? '0' : '1') . $d['city'])->groupBy('province_slug')->sortKeys();
    $topModels = $motors->sortByDesc('year')->unique('model')->take(10);
    $faqGroups = \App\Support\DealerFaq::brand($brand, $dealers, $motors);
@endphp

@section('title', \App\Support\SeoText::title([
    $brand . ' dealer in de buurt: alle ' . $dealers->count() . ' ' . $brand . '-dealers in Nederland',
    $brand . ' dealer in de buurt: alle ' . $dealers->count() . ' dealers in Nederland',
    $brand . ' dealer in de buurt: alle ' . $dealers->count() . ' dealers',
], ' - '))
@section('description', \App\Support\SeoText::description([
    'Vind een ' . $brand . '-dealer bij jou in de buurt: alle ' . $dealers->count() . ' officiële ' . $brand . '-dealers in Nederland per provincie, met adres, telefoon en route.',
    'Alle ' . $dealers->count() . ' officiële ' . $brand . '-dealers in Nederland per provincie, met adres, telefoon en route.',
]))
@section('bodyClass', 'home-photo')

@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
@endpush

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Merken', route('brands.index')], [$brand, route('brands.show', $slug)], ['Dealers', null]],
        'title' => $brand . '-dealer in de buurt',
        'lead' => 'Alle ' . $dealers->count() . ' officiële ' . $brand . '-dealers in Nederland, per provincie. Voor een proefrit, een nieuwe motor of onderhoud volgens de fabrieksvoorschriften.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400, 2000], 'pos' => '40% 40%', 'ratio' => .893],
        'stats' => array_values(array_filter([
            ['label' => 'Dealers', 'value' => $dealers->count()],
            ['label' => 'Provincies', 'value' => $byProvince->count()],
            $motors->isNotEmpty() ? ['label' => 'Modellen', 'value' => $motors->count()] : null,
        ])),
        'pull' => true,
    ])

    <section class="chapter chapter--tight pull-section">
        <div class="wrap" data-dirlist data-key="province">
            @include('platform._finder', [
                'title' => 'Kies je provincie',
                'text' => 'Tik op je provincie voor de ' . $brand . '-dealers daar, of zoek op plaats.',
                'search' => true,
                'counts' => $byProvince->map->count()->all(),
                'mode' => 'filter',
                'unit' => $brand . '-dealers',
                'total' => $dealers->count(),
                'noun' => 'dealers',
                'where' => 'in heel Nederland',
            ])
            <div class="dir-groups dir-groups--wide">
                @foreach($byProvince as $s => $group)
                    <div class="dir-group" data-dir-group>
                        <h3>{{ $brand }}-dealer {{ $P[$s] }} <span>{{ $group->count() }}</span></h3>
                        <div class="dir">
                            @foreach($group as $d)
                                @include('platform._dealer-card', ['d' => $d])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="tdl__empty" hidden data-dir-empty>Geen {{ $brand }}-dealer gevonden. Probeer een plaats in de buurt.</p>
            <p class="cmp-note" style="margin-top:28px">Bron: @if($source)<a class="accent" href="{{ $source }}" target="_blank" rel="noopener">dealerzoeker van {{ $brand }}</a>@else de dealerzoeker van {{ $brand }}@endif. Bel vooraf voor een proefrit: niet elke vestiging heeft elk model staan.</p>
        </div>
    </section>

    @if($topModels->isNotEmpty())
        <section class="chapter chapter--dark chapter--tight">
            <div class="wrap">
                <div class="pf-head pf-head--dark">
                    <h2>Eerst vergelijken? {{ $brand }}-modellen</h2>
                    <p>Vermogen, gewicht en pk per kg, en race ze tegen elkaar.</p>
                </div>
                <div class="modelchips">
                    @foreach($topModels as $m)
                        <a href="{{ route('brands.model', [$slug, $m->slug()]) }}"><b>{{ $m->model }}</b><small>{{ $m->year }} · {{ $m->power_hp }} pk · {{ $m->weight_kg }} kg</small></a>
                    @endforeach
                    <a class="is-all" href="{{ route('brands.show', $slug) }}"><b>Alle {{ $motors->count() }} modellen</b><small>{{ $brand }} vergelijken</small></a>
                </div>
            </div>
        </section>
    @endif

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => $brand . '-dealers'])
@endsection
