@extends('layouts.app')

@php
    $new = ! $entry->exists;
    $status = old('status', $entry->status);
    $finish = $entry->exists && $entry->getOriginal('status') === 'planned' && $entry->status === 'done';
    $title = $finish ? $entry->label() . ' afronden' : ($new ? ($status === 'planned' ? 'Beurt plannen' : 'Onderhoud toevoegen') : 'Onderhoud wijzigen');
    $money = fn (?int $c) => $c === null ? null : str_replace(',00', '', number_format($c / 100, 2, ',', ''));
@endphp
@section('title', $title . ' | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="wrap gar">
    <div class="gar__narrow">
        <nav class="crumb" aria-label="Broodkruimel"><a href="{{ route('garage.index') }}">Mijn garage</a> <span class="sep">&rarr;</span> <a href="{{ route('garage.show', $bike) }}">{{ $bike->name() }}</a></nav>
        <h1 style="margin-bottom:28px">{{ $title }}</h1>

        <form class="gform" method="post" enctype="multipart/form-data" action="{{ $new ? route('garage.entry.store', $bike) : route('garage.entry.update', [$bike, $entry]) }}">
            @csrf
            @unless($new) @method('PUT') @endunless
            <fieldset>
                <legend>Is het al gedaan?</legend>
                <div class="gchips">
                    <label class="gchip"><input type="radio" name="status" value="done" @checked($status === 'done')><span>Gedaan</span></label>
                    <label class="gchip"><input type="radio" name="status" value="planned" @checked($status === 'planned')><span>Gepland</span></label>
                </div>
            </fieldset>
            <fieldset>
                <legend>Wat voor onderhoud?</legend>
                <div class="gchips">
                    @foreach(\App\Models\MaintenanceEntry::TYPES as $key => $label)
                        <label class="gchip"><input type="radio" name="type" value="{{ $key }}" @checked(old('type', $entry->type) === $key) required><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('type')<p class="gerr">{{ $message }}</p>@enderror
            </fieldset>
            <div data-when="anders">
                <label class="glab" for="title">Wat precies?</label>
                <input class="gin" id="title" name="title" maxlength="120" placeholder="Koppelingskabel vervangen" value="{{ old('title', $entry->title) }}" @error('title') aria-invalid="true" @enderror>
                @error('title')<p class="gerr">{{ $message }}</p>@enderror
            </div>

            <div class="g2" data-when="planned">
                <div>
                    <label class="glab" for="due_on">Op datum <span class="opt">(of kilometers)</span></label>
                    <input class="gin" type="date" id="due_on" name="due_on" min="{{ today()->toDateString() }}" value="{{ old('due_on', $entry->due_on?->toDateString()) }}" @error('due_on') aria-invalid="true" @enderror>
                    @error('due_on')<p class="gerr">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="glab" for="due_km">Bij kilometerstand <span class="opt">(of datum)</span></label>
                    <input class="gin" id="due_km" name="due_km" inputmode="numeric" maxlength="6" placeholder="{{ $bike->currentKm() !== null ? (int) (ceil(($bike->currentKm() + 1000) / 1000) * 1000) : 24000 }}" value="{{ old('due_km', $entry->due_km) }}" @error('due_km') aria-invalid="true" @enderror>
                    @error('due_km')<p class="gerr">{{ $message }}</p>@enderror
                </div>
                <p class="ghint" style="grid-column:1/-1;margin-top:-14px">Vul er één in of allebei. We mailen je {{ \App\Models\MaintenanceEntry::SOON_DAYS }} dagen of {{ \App\Models\MaintenanceEntry::SOON_KM }} km van tevoren.</p>
            </div>

            <div class="g2" data-when="done">
                <div>
                    <label class="glab" for="happened_on">Datum</label>
                    <input class="gin" type="date" id="happened_on" name="happened_on" max="{{ today()->toDateString() }}" value="{{ old('happened_on', ($entry->happened_on ?? today())->toDateString()) }}" @error('happened_on') aria-invalid="true" @enderror>
                    @error('happened_on')<p class="gerr">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="glab" for="km">Kilometerstand toen <span class="opt">(optioneel)</span></label>
                    <input class="gin" id="km" name="km" inputmode="numeric" maxlength="6" placeholder="{{ $bike->currentKm() ?? 18420 }}" value="{{ old('km', $entry->km) }}" @error('km') aria-invalid="true" @enderror>
                    @error('km')<p class="gerr">{{ $message }}</p>@enderror
                </div>
            </div>
            <fieldset data-when="done">
                <legend>Wie deed het? <span class="opt">(optioneel)</span></legend>
                <div class="gchips">
                    <label class="gchip"><input type="radio" name="done_by" value="self" @checked(old('done_by', $entry->done_by) === 'self')><span>Ik zelf</span></label>
                    <label class="gchip"><input type="radio" name="done_by" value="shop" @checked(old('done_by', $entry->done_by) === 'shop')><span>Een motorzaak</span></label>
                </div>
                <div data-when="shop" style="margin-top:14px">
                    <label class="glab" for="shop_name">Welke zaak? <span class="opt">(optioneel)</span></label>
                    <input class="gin" id="shop_name" name="shop_name" maxlength="120" value="{{ old('shop_name', $entry->shop_name) }}">
                </div>
            </fieldset>
            <div data-when="done">
                <label class="glab" for="cost">Wat kostte het? <span class="opt">(optioneel)</span></label>
                <input class="gin" style="max-width:220px" id="cost" name="cost" inputmode="decimal" placeholder="189,50" value="{{ old('cost', $money($entry->cost_cents)) }}" @error('cost') aria-invalid="true" @enderror>
                @error('cost')<p class="gerr">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="glab" for="notes">Notities <span class="opt">(optioneel)</span></label>
                <textarea class="gin" id="notes" name="notes" maxlength="2000" placeholder="Motul 7100 10W-40, filter HF204">{{ old('notes', $entry->notes) }}</textarea>
            </div>
            <div data-when="done">
                @if($plus)
                    <label class="glab" for="photos">Bonnen en foto's <span class="opt">(optioneel)</span></label>
                    <input class="gin" type="file" id="photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf">
                    @if($errors->has('photos') || $errors->has('photos.*'))<p class="gerr">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>@endif
                    <p class="ghint">Maximaal 4 tegelijk, tot 10 MB per stuk. De locatie halen we uit je foto's.</p>
                @else
                    <p class="ghint">Bonnen en foto's bewaren kan binnenkort met <a class="accent" href="{{ route('garage.plus') }}">Garage Plus</a>.</p>
                @endif
            </div>
            @if($new || $finish)
                <fieldset data-when="done" class="gcard">
                    <legend style="float:left;width:100%">Meteen de volgende plannen? <span class="opt">(optioneel)</span></legend>
                    <div class="g2" style="clear:both">
                        <div><label class="glab" for="next_months">Over hoeveel maanden</label><input class="gin" id="next_months" name="next_months" inputmode="numeric" maxlength="2" placeholder="12" value="{{ old('next_months') }}">@error('next_months')<p class="gerr">{{ $message }}</p>@enderror</div>
                        <div><label class="glab" for="next_km">Over hoeveel kilometer</label><input class="gin" id="next_km" name="next_km" inputmode="numeric" maxlength="5" placeholder="6000" value="{{ old('next_km') }}">@error('next_km')<p class="gerr">{{ $message }}</p>@enderror</div>
                    </div>
                    <p class="ghint">De juiste termijn staat in het instructieboekje van je motor.</p>
                </fieldset>
            @endif
            <div class="gform__foot">
                <button class="btn btn--primary" type="submit">Onderhoud opslaan</button>
                <a class="btn btn--ghost" href="{{ route('garage.show', $bike) }}">Annuleren</a>
            </div>
        </form>

        @if($entry->exists && $entry->photos->isNotEmpty())
            <section class="gar__sec"><h2 style="margin-bottom:12px">Bonnen en foto's</h2>
                <div class="glist">@foreach($entry->photos as $ph)<div class="grow" style="grid-template-columns:auto 1fr auto;align-items:center"><div class="gphotos" style="margin:0"><a href="{{ route('garage.photo', [$bike, $ph]) }}" target="_blank" rel="noopener" aria-label="Bestand {{ $loop->iteration }} openen">@if($ph->mime === 'application/pdf')pdf @else<img src="{{ route('garage.photo', [$bike, $ph]) }}" alt="">@endif</a></div><span class="gar__muted">Bestand {{ $loop->iteration }}</span><form method="post" action="{{ route('garage.photo.destroy', [$bike, $ph]) }}">@csrf @method('DELETE')<button class="btn btn--ghost btn--sm" type="submit">Verwijder bestand</button></form></div>@endforeach</div>
            </section>
        @endif

        @if($entry->exists)
            <details class="gdel"><summary>{{ $entry->label() }} verwijderen</summary>
                <p>Deze regel{{ $entry->photos->isNotEmpty() ? ' en de bonnen erbij verdwijnen' : ' verdwijnt' }} uit je logboek. Dit kun je niet ongedaan maken.</p>
                <form method="post" action="{{ route('garage.entry.destroy', [$bike, $entry]) }}">@csrf @method('DELETE')<button class="btn btn--primary" type="submit">Verwijder uit logboek</button></form>
            </details>
        @endif
    </div>
</div>
@endsection
