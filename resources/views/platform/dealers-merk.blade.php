@extends('layouts.app')

@php
    $P = \App\Support\PlatformData::PROVINCES;
    $byProvince = $dealers->groupBy('province_slug')->sortKeys();
    $topModels = $motors->sortByDesc('year')->unique('model')->take(8);
    $faq = collect([
        [
            'q' => 'Hoeveel ' . $brand . '-dealers zijn er in Nederland?',
            'a' => 'In de dealerzoeker van ' . $brand . ' staan ' . $dealers->count() . ' vestigingen in Nederland, verdeeld over ' . $byProvince->count() . ' provincies.',
        ],
        [
            'q' => 'Waar vind ik een ' . $brand . '-dealer bij mij in de buurt?',
            'a' => 'Kies hierboven je provincie. De meeste ' . $brand . '-dealers zitten in ' . $byProvince->map->count()->sortDesc()->keys()->take(3)->map(fn ($s) => $P[$s])->implode(', ') . '.',
        ],
    ]);
@endphp

@section('title', $brand . ' dealer in de buurt: alle ' . $dealers->count() . ' ' . $brand . '-dealers in Nederland - RevRace')
@section('description', 'Alle ' . $dealers->count() . ' officiële ' . $brand . '-motordealers in Nederland per provincie, met adres, website en telefoon. Vergelijk ook alle ' . $motors->count() . ' ' . $brand . '-modellen.')

@include('platform._faq-schema', ['faq' => $faq])

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var chips = document.querySelectorAll('[data-dir-filter] button');
  chips.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var v = btn.dataset.value;
      chips.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
      document.querySelectorAll('[data-dir-group]').forEach(function (g) { g.hidden = v !== 'all' && g.dataset.dirGroup !== v; });
    });
  });
});
</script>
@endpush

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Merken', route('brands.index')], [$brand, route('brands.show', $slug)], ['Dealers', null]]])
            <h1>{{ $brand }}-dealers in Nederland</h1>
            <p class="lede">Alle {{ $dealers->count() }} officiële {{ $brand }}-dealers per provincie. Voor een proefrit, een nieuwe motor of onderhoud volgens de fabrieksvoorschriften.</p>
            <div class="chips" role="group" aria-label="Provincie" data-dir-filter style="margin-top:22px">
                <button type="button" data-value="all" aria-pressed="true">Heel Nederland <span>{{ $dealers->count() }}</span></button>
                @foreach($byProvince as $s => $group)
                    <button type="button" data-value="{{ $s }}" aria-pressed="false">{{ $P[$s] }} <span>{{ $group->count() }}</span></button>
                @endforeach
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            @foreach($byProvince as $s => $group)
                <div class="dir-group" data-dir-group="{{ $s }}">
                    <h3>{{ $P[$s] }}</h3>
                    <div class="dir">
                        @foreach($group as $d)
                            @include('platform._dealer-card', ['d' => $d])
                        @endforeach
                    </div>
                </div>
            @endforeach
            <p class="cmp-note" style="margin-top:28px">Bron: @if($source)<a class="accent" href="{{ $source }}" target="_blank" rel="noopener">dealerzoeker van {{ $brand }}</a>@else de dealerzoeker van {{ $brand }}@endif. Bel vooraf voor een proefrit: niet elke vestiging heeft elk model staan.</p>
        </div>
    </section>

    @if($topModels->isNotEmpty())
        <section class="chapter chapter--tight">
            <div class="wrap">
                <h2>Eerst vergelijken? {{ $brand }}-modellen</h2>
                <div class="chips" style="margin-top:18px">
                    @foreach($topModels as $m)
                        <a href="{{ route('brands.model', [$slug, $m->slug()]) }}">{{ $m->model }} <span>{{ $m->year }}</span></a>
                    @endforeach
                    <a href="{{ route('brands.show', $slug) }}">Alle {{ $motors->count() }} modellen</a>
                </div>
            </div>
        </section>
    @endif

    @include('partials.faq', ['faq' => $faq, 'heading' => $brand . '-dealers'])
@endsection
