@extends('layouts.app')

@section('title', "Garage van {$owner} | RevRace")
@section('description', "Bekijk de motorgarage van {$owner} op RevRace.")

@section('robots', 'noindex, nofollow')

@section('content')
    <header class="chapter">
        <div class="wrap">
            <p class="eyebrow">Gedeelde garage</p>
            <h1>De garage van {{ $owner }} @if($plus)<span class="gplus" style="vertical-align:middle">Plus</span>@endif</h1>
            <p class="lede">Gedeeld via RevRace, {{ \Illuminate\Support\Str::lcfirst(config('revrace.brand.slogan')) }}.</p>

            <div class="garage-grid">
                @forelse($garage as $entry)
                    <article class="garage-card">
                        <p class="garage-card__meta">{{ $entry->buildYear() }}</p>
                        <h3>@if($plus && $entry->start_number)<span class="gnum">{{ $entry->start_number }}</span> @endif{{ $entry->name() }}</h3>
                        @if($entry->nickname)<p style="color:var(--paper-60);margin:-.6em 0 1em">{{ $entry->title() }}</p>@endif
                        <div class="garage-card__specs">
                            @foreach($entry->specs() as $k => $val)<div class="row"><span>{{ $k }}</span><span>{{ $val }}</span></div>@endforeach
                        </div>
                    </article>
                @empty
                    <div class="panel" style="grid-column:1 / -1">
                        <div class="panel__head"><span>Lege garage</span></div>
                        <h3>Deze garage is nog leeg</h3>
                    </div>
                @endforelse
            </div>
        </div>
    </header>

    <section class="chapter chapter--dark" style="text-align:center">
        <div class="wrap">
            <p class="eyebrow">Jouw beurt</p>
            <h2>Welke motor past bij jou?</h2>
            <p class="lede" style="margin-inline:auto">Maak een gratis account voor je eigen garage en rijdersprofiel, of laat ons in een paar vragen uitzoeken welke motor bij je past.</p>
            <div class="hero__ctas" style="justify-content:center; margin-top:2rem;">
                <a class="btn btn--primary" href="{{ route('garage.start') }}">Start je eigen garage</a>
                <a class="btn btn--ghost" href="{{ route('wizard.index') }}">Start het advies</a>
            </div>
        </div>
    </section>
@endsection
