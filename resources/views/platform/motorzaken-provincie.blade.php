@extends('layouts.app')

@php
    $P = \App\Support\PlatformData::PROVINCES;
    $brandCounts = $shops->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc();
    $cities = $shops->pluck('city')->unique()->sort()->values();
    $faq = collect([
        [
            'q' => 'Hoeveel motordealers zijn er in ' . $province . '?',
            'a' => 'In onze lijst staan ' . $shops->count() . ' vestigingen van officiële motordealers in ' . $province . ', in ' . $cities->count() . ' plaatsen. Samen vertegenwoordigen ze ' . $brandCounts->count() . ' merken.',
        ],
        [
            'q' => 'Welke merken zijn het best vertegenwoordigd in ' . $province . '?',
            'a' => $brandCounts->take(3)->map(fn ($n, $b) => $b . ' (' . $n . ')')->implode(', ') . '.',
        ],
    ]);
@endphp

@section('title', 'Motorzaak in ' . $province . ': ' . $shops->count() . ' motordealers - RevRace')
@section('description', 'Alle ' . $shops->count() . ' officiële motordealers in ' . $province . ', in ' . $cities->take(4)->implode(', ') . ' en meer. ' . $brandCounts->keys()->take(5)->implode(', ') . '.')

@include('platform._faq-schema', ['faq' => $faq])

@section('content')
    <header class="chapter chapter--tight seg-hero">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Motorzaken', route('platform.dealers')], [$province, null]]])
            <h1>Motorzaken in {{ $province }}</h1>
            <p class="lede">{{ $shops->count() }} officiële motordealers in {{ $cities->count() }} plaatsen in {{ $province }}, met de merken die ze verkopen.</p>
            <div class="chips" style="margin-top:22px">
                @foreach($provinces as $s => $n)
                    <a href="{{ route('platform.dealers.province', $s) }}" class="{{ $s === $slug ? 'is-active' : '' }}" @if($s === $slug) aria-current="page" @endif>{{ $P[$s] }} <span>{{ $n }}</span></a>
                @endforeach
            </div>
        </div>
    </header>

    <section class="chapter chapter--tight" style="padding-top:0">
        <div class="wrap">
            @foreach($shops->groupBy('city') as $city => $group)
                <div class="dir-group">
                    <h3>{{ $city }}</h3>
                    <div class="dir">
                        @foreach($group as $d)
                            @include('platform._dealer-card', ['d' => $d, 'showBrands' => true, 'showPlace' => false])
                        @endforeach
                    </div>
                </div>
            @endforeach
            <p class="cmp-note" style="margin-top:28px">Uit de dealerzoekers van de merken. Klopt er iets niet of mis je een zaak? <a class="accent" href="{{ route('contact') }}">Laat het weten</a>.</p>
        </div>
    </section>

    @include('partials.faq', ['faq' => $faq, 'heading' => 'Motorzaken in ' . $province])
@endsection
