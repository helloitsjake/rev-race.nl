@extends('layouts.app')

@php
    $new = ! $session->exists;
    $title = $new ? 'Circuitdag toevoegen' : 'Circuitdag wijzigen';
    $bar = fn ($v) => $v === null ? null : str_replace('.', ',', (string) $v);
    $prev = $bike->trackSessions->first(fn ($s) => $s->id !== $session->id && $s->pressure());
@endphp
@section('title', $title . ' | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="wrap gar">
    <div class="gar__narrow">
        <nav class="crumb" aria-label="Broodkruimel"><a href="{{ route('garage.index') }}">Mijn garage</a> <span class="sep">&rarr;</span> <a href="{{ route('garage.show', $bike) }}">{{ $bike->name() }}</a></nav>
        <h1 style="margin-bottom:28px">{{ $title }}</h1>
        @if($new && $prev)<div class="gnote"><p><b>Vorige keer op {{ $prev->circuit }}:</b> {{ $prev->pressure() }}{{ $prev->tyres ? ', ' . $prev->tyres : '' }}{{ $prev->best_lap ? ', beste ronde ' . $prev->best_lap : '' }}.</p></div>@endif
        <form class="gform" method="post" action="{{ $new ? route('garage.session.store', $bike) : route('garage.session.update', [$bike, $session]) }}">
            @csrf @unless($new) @method('PUT') @endunless
            <div class="g2">
                <div><label class="glab" for="ridden_on">Datum</label><input class="gin" type="date" id="ridden_on" name="ridden_on" max="{{ today()->toDateString() }}" value="{{ old('ridden_on', $session->ridden_on?->toDateString()) }}" required>@error('ridden_on')<p class="gerr">{{ $message }}</p>@enderror</div>
                <div><label class="glab" for="circuit">Circuit</label><input class="gin" id="circuit" name="circuit" list="circuits" maxlength="80" placeholder="TT Circuit Assen" value="{{ old('circuit', $session->circuit) }}" required>
                    <datalist id="circuits">@foreach(\App\Support\PlatformData::circuits()->pluck('name')->filter() as $c)<option value="{{ $c }}">@endforeach</datalist>@error('circuit')<p class="gerr">{{ $message }}</p>@enderror</div>
                @foreach([['front_bar', 'Voorband koud (bar)', '2,1', $bar($session->front_bar)], ['rear_bar', 'Achterband koud (bar)', '1,7', $bar($session->rear_bar)], ['tyres', 'Banden', 'Pirelli Diablo Rosso IV', $session->tyres], ['brakes', 'Remmen', 'Blokken nog 4 mm', $session->brakes], ['best_lap', 'Beste ronde', '1:58,4', $session->best_lap], ['sessions', 'Aantal sessies', '5', $session->sessions]] as [$f, $label, $ph, $val])
                    <div><label class="glab" for="{{ $f }}">{{ $label }} <span class="opt">(optioneel)</span></label><input class="gin" id="{{ $f }}" name="{{ $f }}" placeholder="{{ $ph }}" value="{{ old($f, $val) }}" @if(in_array($f, ['front_bar', 'rear_bar', 'sessions'])) inputmode="decimal" @endif @error($f) aria-invalid="true" @enderror>@error($f)<p class="gerr">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
            <div><label class="glab" for="notes">Notities <span class="opt">(optioneel)</span></label><textarea class="gin" id="notes" name="notes" maxlength="2000">{{ old('notes', $session->notes) }}</textarea></div>
            <div class="gform__foot"><button class="btn btn--primary" type="submit">Circuitdag opslaan</button><a class="btn btn--ghost" href="{{ route('garage.show', $bike) }}">Annuleren</a></div>
        </form>
        @unless($new)<details class="gdel"><summary>Circuitdag verwijderen</summary><p>Deze dag verdwijnt uit je circuitlogboek. Dit kun je niet ongedaan maken.</p><form method="post" action="{{ route('garage.session.destroy', [$bike, $session]) }}">@csrf @method('DELETE')<button class="btn btn--primary" type="submit">Verwijder circuitdag</button></form></details>@endunless
    </div>
</div>
@endsection
