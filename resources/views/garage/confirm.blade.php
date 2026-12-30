@extends('layouts.app')

@section('title', 'Klopt deze motor? | RevRace')
@section('robots', 'noindex, nofollow')

@php
    $rdwName = $v ? trim($v['brand'] . ' ' . $v['model']) : null;
    $name = $sure ? $options->first()->shortLabel() : $rdwName;
    $facts = $v ? array_filter([$v['year'] ? 'Bouwjaar ' . $v['year'] : null, $v['hp'] ? $v['hp'] . ' pk' : null, $v['cc'] ? number_format($v['cc'], 0, ',', '.') . ' cc' : null, $v['mass'] ? $v['mass'] . ' kg' : null]) : [];
@endphp

@section('content')
<div class="wrap gar">
    <div class="gar__narrow">
        <h1>Klopt deze motor?</h1>
        <div class="pitb pitb--in" style="margin:26px 0 32px">
            <div class="pitb__top"><span class="pitb__id">@include('garage._plate')</span></div>
            <h2 style="font-size:clamp(1.6rem,4vw,2.4rem);overflow-wrap:anywhere">{{ $name }}</h2>
            @if($facts)<p style="color:var(--paper-60);margin-top:8px">{{ implode(', ', $facts) }}</p>@endif
            @if($v && $v['recall'])<p style="margin-top:14px;color:#FF7A5A;font-weight:600">De RDW meldt een openstaande terugroepactie. Bel een dealer van je merk, herstel is gratis.</p>@endif
        </div>

        <form class="gform" method="post" action="{{ route('garage.confirm.save') }}">
            @csrf
            @if($sure)
                <input type="hidden" name="motor_id" value="{{ $options->first()->id }}">
            @elseif($options->isNotEmpty())
                <fieldset>
                    <legend>Welk model is het?</legend>
                    <div class="gopts">
                        @foreach($options as $o)
                            <label class="choice-card"><input type="radio" name="motor_id" value="{{ $o->id }}" required @checked((string) old('motor_id') === (string) $o->id)><span><b>{{ $o->shortLabel() }}</b><small>{{ $o->power_hp }} pk, {{ $o->weight_kg }} kg</small></span></label>
                        @endforeach
                        <label class="choice-card"><input type="radio" name="motor_id" value="" @checked(old('km') !== null && ! old('motor_id'))><span><b>Geen van deze</b><small>Gebruik de naam van de RDW</small></span></label>
                    </div>
                    <p class="ghint">De RDW gebruikt vaak een fabriekscode. Deze modellen passen bij het vermogen en de motorinhoud.</p>
                </fieldset>
            @endif
            <div>
                <label class="glab" for="km">Kilometerstand nu</label>
                <input class="gin gin--km" id="km" name="km" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="18420" value="{{ old('km') }}" required @error('km') aria-invalid="true" @enderror>
                @error('km')<p class="gerr">{{ $message }}</p>@enderror
            </div>
            @include('garage._usage', ['value' => old('usage', 'toer')])
            <div>
                <label class="glab" for="nickname">Bijnaam <span class="opt">(optioneel)</span></label>
                <input class="gin" id="nickname" name="nickname" maxlength="80" placeholder="De blauwe" value="{{ old('nickname') }}">
            </div>
            <div class="gform__foot">
                <button class="btn btn--primary" type="submit">Ja, zet in mijn garage</button>
                <a class="btn btn--ghost" href="{{ route('garage.start') }}">Nee, andere motor</a>
            </div>
            @guest<p class="ghint" style="margin-top:-12px">Hierna maak je een gratis account aan. We onthouden wat je hebt ingevuld.</p>@endguest
        </form>
    </div>
</div>
@endsection
