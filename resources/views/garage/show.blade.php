@extends('layouts.app')

@section('title', $bike->name() . ' in mijn garage | RevRace')
@section('robots', 'noindex, nofollow')

@php
    $eur = fn ($n, $d = 2) => '€ ' . number_format($n, $d, ',', '.');
    $nf = fn ($n) => number_format($n, 0, ',', '.');
    $day = fn ($d) => $d->locale('nl')->translatedFormat('j M Y');
    $m = $bike->motor;
@endphp

@section('content')
<div class="wrap gar">
    <nav class="crumb" aria-label="Broodkruimel"><a href="{{ route('garage.index') }}">Mijn garage</a> <span class="sep">&rarr;</span> {{ $bike->name() }}</nav>
    <div class="gar__head">
        <div>
            <h1>{{ $bike->name() }}</h1>
            <p class="gar__muted" style="margin-top:8px">{{ implode(', ', array_filter([$bike->nickname ? $bike->title() : null, $bike->buildYear(), \App\Models\GarageMotor::USAGES[$bike->usage][0] ?? null])) }}</p>
        </div>
        <a class="btn btn--ghost" href="{{ route('garage.edit', $bike) }}">Instellingen</a>
    </div>

    @if($bike->hasRecall())
        <div class="gnote gnote--alert"><p><b>Openstaande terugroepactie.</b> Dat meldt de RDW voor deze motor. Bel een dealer van je merk, herstel is gratis.</p><a class="btn btn--ghost btn--sm" href="{{ route('platform.dealers') }}">Zoek een dealer</a></div>
    @endif

    @unless($bike->plate)
        <div class="gnote"><p><b>Nog geen kenteken.</b> Voeg het toe, dan waarschuwen we je bij een terugroepactie.</p><a class="btn btn--ghost btn--sm" href="{{ route('garage.edit', $bike) }}#kenteken-motor">Kenteken toevoegen</a></div>
    @endunless

    <div class="gmain">
        <div class="pitb pitb--in">
            <div class="pitb__top"><span class="pitb__id">@include('garage._plate', ['plate' => $bike->prettyPlate()])@if($plus && $bike->start_number)<span class="gnum" title="Startnummer">{{ $bike->start_number }}</span>@endif</span>@if($plus)<span class="gplus">Plus</span>@endif</div>
            @include('garage._board-rows', ['max' => 2])
            <div class="pitb__foot">
                <a class="btn btn--primary" href="{{ route('garage.entry.create', $bike) }}">Onderhoud toevoegen</a>
                <a class="btn btn--paper" href="{{ route('garage.entry.create', [$bike, 'status' => 'gepland']) }}">Beurt plannen</a>
            </div>
        </div>
        <div class="gside">
            <form class="gcard gform" style="gap:14px" method="post" action="{{ route('garage.km', $bike) }}">
                @csrf
                <div>
                    <label class="glab" for="km">Kilometerstand bijwerken</label>
                    <input class="gin gin--km" id="km" name="km" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="{{ $bike->currentKm() ?? 18420 }}" value="{{ old('km') }}" required @error('km') aria-invalid="true" @enderror>
                    @error('km')<p class="gerr">{{ $message }}</p>@enderror
                    @if($bike->kmPerDay())<p class="ghint">Je rijdt ongeveer {{ $nf(round($bike->kmPerDay() * 30.4)) }} km per maand.</p>@endif
                </div>
                <button class="btn btn--ghost" type="submit">Stand opslaan</button>
            </form>
            @if($bike->specs() || $m)
            <div class="gcard">
                <h3>Specificaties</h3>
                <dl>@foreach($bike->specs() as $k => $val)<div style="display:flex;justify-content:space-between;padding:7px 0;font-size:15px"><dt style="color:var(--ink-60)">{{ $k }}</dt><dd style="font-weight:600">{{ $val }}</dd></div>@endforeach</dl>
                @if($m)<p style="margin-top:12px"><a class="btn btn--ghost btn--sm" href="{{ route('simulation.index', ['motor_a' => $m->id]) }}">Laat hem racen</a></p>@endif
            </div>
            @endif
        </div>
    </div>

    @if($plus || $advice)
        @include('garage._advice')
    @endif

    <section class="gar__sec">
        <div class="gar__sechead"><h2>Gepland</h2></div>
        @if($planned->isEmpty())
            <div class="gempty"><b>Nog niets gepland</b><p>Zet je volgende beurt erin op datum, op kilometerstand of allebei. Je krijgt een mail als het bijna zover is.</p><a class="btn btn--ghost" href="{{ route('garage.entry.create', [$bike, 'status' => 'gepland']) }}">Beurt plannen</a></div>
        @else
            <div class="glist">
                @foreach($planned as $e)
                    <div @class(['grow', 'is-' . $e->state()])>
                        <span class="grow__when">{{ $e->due_on ? $day($e->due_on) : $nf($e->due_km) . ' km' }}</span>
                        <div><b>{{ $e->label() }}</b><p><span class="grow__state">{{ ucfirst($e->dueText()) }}</span>@if($e->due_on && $e->due_km), bij {{ $nf($e->due_km) }} km @endif</p>@if($e->notes)<p class="grow__note">{{ $e->notes }}</p>@endif</div>
                        <div class="grow__act"><a class="btn {{ $loop->first && $e->state() !== 'ok' ? 'btn--primary' : 'btn--ghost' }} btn--sm" href="{{ route('garage.entry.edit', [$bike, $e, 'klaar' => 1]) }}" aria-label="{{ $e->label() }} afronden">Afronden</a><a class="btn btn--ghost btn--sm" href="{{ route('garage.entry.edit', [$bike, $e]) }}" aria-label="{{ $e->label() }} wijzigen">Wijzig</a></div>
                    </div>
                @endforeach
            </div>
            @if(in_array($planned->first()->state(), ['over', 'soon'], true))
                <p style="margin-top:16px" class="gar__muted">Laat je het doen? <a class="accent" href="{{ route('platform.dealers') }}">Zoek een motorzaak in de buurt</a>.</p>
            @endif
        @endif
    </section>

    <section class="gar__sec" id="logboek">
        <div class="gar__sechead"><h2>Logboek</h2>@if($done->isNotEmpty())<a class="btn btn--ghost btn--sm" href="{{ route('garage.entry.create', $bike) }}">Onderhoud toevoegen</a>@endif</div>
        @if($done->isEmpty())
            <div class="gempty"><b>Je logboek is nog leeg</b><p>Begin met de laatste beurt die je je herinnert. Een globale datum is genoeg, aanpassen kan altijd.</p><a class="btn btn--ghost" href="{{ route('garage.entry.create', $bike) }}">Laatste beurt toevoegen</a></div>
        @else
            <div class="glist">
                @foreach($done as $e)
                    <div class="grow">
                        <span class="grow__when">{{ $day($e->happened_on) }}</span>
                        <div><b>{{ $e->label() }}</b>
                            <p>{{ implode(', ', array_filter([$e->km !== null ? $nf($e->km) . ' km' : null, $e->done_by === 'self' ? 'zelf gedaan' : ($e->done_by === 'shop' ? ($e->shop_name ?: 'motorzaak') : null), $e->cost_cents !== null ? $eur($e->cost_cents / 100) : null])) ?: 'Geen details' }}</p>
                            @if($e->notes)<p class="grow__note">{{ $e->notes }}</p>@endif
                            @if($e->photos->isNotEmpty())<div class="gphotos">@foreach($e->photos as $ph)<a href="{{ route('garage.photo', [$bike, $ph]) }}" target="_blank" rel="noopener" aria-label="Bon of foto {{ $loop->iteration }} openen">@if($ph->mime === 'application/pdf')pdf @else<img src="{{ route('garage.photo', [$bike, $ph]) }}" alt="" loading="lazy">@endif</a>@endforeach</div>@endif
                        </div>
                        <div class="grow__act"><a class="btn btn--ghost btn--sm" href="{{ route('garage.entry.edit', [$bike, $e]) }}" aria-label="{{ $e->label() }} van {{ $day($e->happened_on) }} wijzigen">Wijzig</a></div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if($plus)
        <section class="gar__sec" id="kosten">
            <div class="gar__sechead"><h2>Kosten</h2><a class="btn btn--ghost btn--sm" href="{{ route('garage.edit', $bike) }}#kosten">Vaste kosten invullen</a></div>
            <div class="gcard gcost">
                <div class="gcost__tot">{{ $eur($costs['month'], 0) }} <small>per maand{{ $costs['per_km'] ? ', ' . $eur($costs['per_km']) . ' per kilometer' : '' }}</small></div>
                @php($top = max(1, ...array_values($costs['rows'])))
                <div style="display:grid;gap:10px">@foreach($costs['rows'] as $k => $val)<div class="gcost__r"><span>{{ $k }}</span><i style="--w:{{ round($val / $top * 100) }}%"></i><span>{{ $eur($val, 0) }}</span></div>@endforeach</div>
                <p class="gar__muted">Onderhoud is wat je de laatste 12 maanden hebt ingevuld, gedeeld door 12.@if($costs['fuel_label']) Brandstof: {{ $costs['fuel_label'] }}.@endif @unless($costs['km_year']) Per kilometer rekenen we zodra er minstens 30 dagen tussen twee kilometerstanden zit.@endunless</p>
            </div>
        </section>
    @endif

    @if($plus || $bike->trackSessions->isNotEmpty())
        <section class="gar__sec" id="circuit">
            <div class="gar__sechead"><h2>Circuit</h2>@if($plus && $bike->trackSessions->isNotEmpty())<a class="btn btn--ghost btn--sm" href="{{ route('garage.session.create', $bike) }}">Circuitdag toevoegen</a>@endif</div>
            @if($bike->trackSessions->isEmpty())
                <div class="gempty"><b>Nog geen circuitdagen</b><p>Schrijf je bandenspanning en rondetijden op. De volgende keer op hetzelfde circuit zie je waar je gebleven was.</p><a class="btn btn--ghost" href="{{ route('garage.session.create', $bike) }}">Circuitdag toevoegen</a></div>
            @else
                <div class="glist">
                    @foreach($bike->trackSessions as $s)
                        <div class="grow">
                            <span class="grow__when">{{ $day($s->ridden_on) }}</span>
                            <div><b>{{ $s->circuit }}</b><p>{{ implode('. ', array_filter([$s->best_lap ? 'Beste ronde ' . $s->best_lap : null, $s->pressure() ? 'Druk ' . $s->pressure() : null, $s->tyres, $s->brakes, $s->sessions ? $s->sessions . ($s->sessions === 1 ? ' sessie' : ' sessies') : null])) }}</p>@if($s->notes)<p class="grow__note">{{ $s->notes }}</p>@endif</div>
                            <div class="grow__act">@if($plus)<a class="btn btn--ghost btn--sm" href="{{ route('garage.session.edit', [$bike, $s]) }}" aria-label="{{ $s->circuit }} van {{ $day($s->ridden_on) }} wijzigen">Wijzig</a>@else<form method="post" action="{{ route('garage.session.destroy', [$bike, $s]) }}">@csrf @method('DELETE')<button class="btn btn--ghost btn--sm" type="submit">Verwijder</button></form>@endif</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="gar__sec" id="dossier">
        @if($plus)
            <div class="gcard" style="display:flex;flex-wrap:wrap;gap:16px 32px;align-items:center;justify-content:space-between">
                <div style="flex:1 1 320px"><h2>Verkoopdossier</h2><p class="gar__muted" style="margin-top:6px">Je hele onderhoudshistorie in één pdf, met kenteken en kilometerstanden. Je notities staan er ook in.</p></div>
                <div class="gform__foot">
                    <a class="btn btn--primary" href="{{ route('garage.dossier', $bike) }}">Download de pdf</a>
                    <a class="btn btn--ghost" href="{{ route('garage.dossier', [$bike, 'kosten' => 1]) }}">Met bedragen</a>
                </div>
            </div>
        @else
            <div class="gcard" style="display:flex;flex-wrap:wrap;gap:16px 32px;align-items:center;justify-content:space-between">
                <div style="flex:1 1 320px"><h2>Meer uit je logboek met Plus <span class="gplus gplus--soon">Binnenkort</span></h2><p class="gar__muted" style="margin-top:6px">Een verkoopdossier als pdf, je kosten per kilometer, bonnen bij elke beurt en een circuitlogboek. Nog niet beschikbaar, we werken eraan.</p></div>
                <a class="btn btn--ghost" href="{{ route('garage.plus') }}">Bekijk Garage Plus</a>
            </div>
        @endif
    </section>
</div>
@endsection
