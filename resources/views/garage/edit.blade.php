@extends('layouts.app')

@section('title', 'Instellingen van ' . $bike->name() . ' | RevRace')
@section('robots', 'noindex, nofollow')
@php($money = fn (?int $c) => $c === null ? null : str_replace(',00', '', number_format($c / 100, 2, ',', '')))

@section('content')
<div class="wrap gar">
    <div class="gar__narrow">
        <nav class="crumb" aria-label="Broodkruimel"><a href="{{ route('garage.index') }}">Mijn garage</a> <span class="sep">&rarr;</span> <a href="{{ route('garage.show', $bike) }}">{{ $bike->name() }}</a></nav>
        <h1 style="margin-bottom:28px">Instellingen</h1>
        <form class="gform" method="post" action="{{ route('garage.update', $bike) }}">
            @csrf @method('PUT')
            <div>
                <label class="glab" for="nickname">Bijnaam <span class="opt">(optioneel)</span></label>
                <input class="gin" id="nickname" name="nickname" maxlength="80" placeholder="{{ $bike->title() }}" value="{{ old('nickname', $bike->nickname) }}">
            </div>
            @include('garage._usage', ['value' => old('usage', $bike->usage)])
            <fieldset>
                <legend>Herinner me aan mijn kilometerstand</legend>
                <div class="gchips">
                    @foreach(\App\Models\GarageMotor::KM_REMINDERS as $n => $label)
                        <label class="gchip"><input type="radio" name="km_reminder_months" value="{{ $n }}" @checked((int) old('km_reminder_months', $bike->km_reminder_months ?? 0) === $n)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            @if($plus)
                <h2 id="kosten" style="scroll-margin-top:90px;margin-top:12px">Plus</h2>
                <div class="g2">
                    @foreach([['insurance', 'Verzekering per maand', '32,50', $money($bike->insurance_month_cents)], ['tax', 'Wegenbelasting per kwartaal', '38', $money($bike->tax_quarter_cents)], ['fuel_per_100', 'Verbruik in liter per 100 km', '4,8', $bike->fuel_per_100 !== null ? number_format($bike->fuel_per_100, 1, ',', '') : null], ['start_number', 'Startnummer', '46', $bike->start_number]] as [$f, $label, $ph, $val])
                        <div><label class="glab" for="{{ $f }}">{{ $label }} <span class="opt">(optioneel)</span></label><input class="gin" id="{{ $f }}" name="{{ $f }}" inputmode="decimal" placeholder="{{ $ph }}" value="{{ old($f, $val) }}" @error($f) aria-invalid="true" @enderror>@error($f)<p class="gerr">{{ $message }}</p>@enderror</div>
                    @endforeach
                </div>
            @endif
            <div class="gform__foot"><button class="btn btn--primary" type="submit">Instellingen opslaan</button><a class="btn btn--ghost" href="{{ route('garage.show', $bike) }}">Annuleren</a></div>
        </form>
        <section class="gar__sec" id="kenteken-motor" style="scroll-margin-top:90px">
            <h2>{{ $bike->plate ? 'Kenteken' : 'Kenteken toevoegen' }}</h2>
            @if($bike->plate)
                <p style="margin:12px 0">@include('garage._plate', ['plate' => $bike->prettyPlate()])</p>
                <p class="gar__muted">Klopt het niet? Vul hieronder het juiste kenteken in. Je logboek blijft staan.</p>
            @else
                <p class="gar__muted" style="margin-top:8px">Dan controleren we elke week bij de RDW of er een terugroepactie is. We bewaren je kenteken versleuteld en tonen het nooit in een gedeelde garage.</p>
            @endif
            @include('garage._plate-form', ['action' => route('garage.plate', $bike), 'button' => $bike->plate ? 'Kenteken wijzigen' : 'Kenteken toevoegen'])
            @if($bike->plate)
                <form method="post" action="{{ route('garage.plate.destroy', $bike) }}" style="margin-top:14px">@csrf @method('DELETE')<button class="btn btn--ghost btn--sm" type="submit">Kenteken verwijderen</button></form>
            @endif
        </section>
        @if($bike->readings->isNotEmpty())
            <section class="gar__sec" id="standen" style="scroll-margin-top:90px">
                <h2>Kilometerstanden</h2>
                <p class="gar__muted" style="margin:8px 0 14px">Een tikfout gemaakt? Verwijder de verkeerde stand en vul hem opnieuw in.</p>
                <div class="glist">
                    @foreach($bike->readings->reverse()->take(24) as $r)
                        <div class="grow" style="grid-template-columns:1fr auto;align-items:center"><p><b>{{ number_format($r->km, 0, ',', '.') }} km</b><br><span class="gar__muted">{{ $r->read_on->locale('nl')->translatedFormat('j F Y') }}</span></p><form method="post" action="{{ route('garage.km.destroy', [$bike, $r]) }}">@csrf @method('DELETE')<button class="btn btn--ghost btn--sm" type="submit" aria-label="Verwijder de stand van {{ number_format($r->km, 0, ',', '.') }} km">Verwijder</button></form></div>
                    @endforeach
                </div>
            </section>
        @endif
        <details class="gdel"><summary>{{ $bike->name() }} verwijderen</summary>
            <p>De motor, het kenteken, alle kilometerstanden en het hele logboek worden verwijderd. Dit kun je niet ongedaan maken.</p>
            <form method="post" action="{{ route('garage.destroy', $bike) }}">@csrf @method('DELETE')<button class="btn btn--primary" type="submit">Verwijder motor en logboek</button></form>
        </details>
    </div>
</div>
@endsection
