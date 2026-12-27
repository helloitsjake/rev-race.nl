{{--
    Gids onder de trackdaylijst (5-12-2026): de tekst die zoekers en AI-antwoorden zoeken, in de
    vorm van de site in plaats van een lap tekst.
    1. Trackday of circuittraining: twee kaarten naast elkaar (zoekwoord "motor circuit training").
    2. Zo verloopt je dag: vijf sectoren langs een circuitlijn, op asfalt.
    3. Checklist om af te vinken (onthouden in de browser) en de kosten van een dag.
    Feiten uit trackdays.json en verzekeraars.json; algemene kennis voorzichtig geformuleerd.

    $organizers, $insurance (circuit_insurers uit verzekeraars.json)
--}}
@php
    $euro = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
    $instruction = $organizers->where('instruction', true)->count();
    $beginners = $organizers->where('beginners', true)->count();
    $rental = $organizers->where('rental', true)->count();
    $prices = $organizers->pluck('price_from')->filter();
    $speed = collect($insurance)->first();
    $steps = [
        ['t' => 'Aanmelden en keuring', 'time' => 'Ochtend', 'text' => 'Je meldt je bij het secretariaat met je rijbewijs en krijgt een polsbandje en een groepsindeling. Daarna gaat je motor door de technische keuring: banden, remmen, lekkage en vaak een geluidsmeting.'],
        ['t' => 'Briefing', 'time' => 'Voor de eerste sessie', 'text' => 'Een verplichte uitleg over de vlaggen, de pitstraat, inhaalregels per groep en wat je doet bij een val of pech. Beginnersgroepen krijgen vaak een extra uitleg over de ideale lijn.'],
        ['t' => 'Sessies in je groep', 'time' => 'De hele dag', 'text' => 'Je rijdt meerdere sessies van meestal vijftien tot vijfentwintig minuten, ingedeeld op ervaring of rondetijd. De eerste rondes zijn om in te rijden; daarna bouw je tempo op.'],
        ['t' => 'Tussen de sessies', 'time' => 'In de pits', 'text' => 'Drinken, bandenspanning controleren en de vorige sessie bespreken. Met instructie krijg je hier je feedback: rempunten, lijnen en kijkrichting.'],
        ['t' => 'Laatste sessie', 'time' => 'Middag', 'text' => 'De laatste sessie is vaak de snelste, omdat je de baan dan kent. Veel organisatoren geven je rondetijden mee via een transponder, zodat je ziet hoeveel je die dag sneller werd.'],
    ];
    $checklist = [
        'Uitrusting' => ['Integraalhelm', 'Leren pak, of tweedelig met rits rondom', 'Leren handschoenen', 'Motorlaarzen', 'Rugprotector'],
        'Motor' => ['Banden met profiel en juiste spanning', 'Remblokken en remvloeistof in orde', 'Geen lekkage van olie of koelvloeistof', 'Spiegels en lampen afgeplakt', 'Uitlaat binnen de geluidslimiet'],
        'Mee in de tas' => ['Rijbewijs en inschrijfbevestiging', 'Bandenspanningsmeter', 'Basisgereedschap en tape', 'Genoeg drinken en eten', 'Regenkleding voor in de pits'],
    ];
@endphp

{{-- 1. Trackday of circuittraining --}}
<section class="chapter chapter--tight guide-vs" id="trackday-of-training">
    <div class="wrap">
        <div class="pf-head">
            <h2>Trackday of circuittraining?</h2>
            <p>Twee manieren om met je motor het circuit op te gaan.</p>
        </div>
        <div class="guide-vs__grid">
            <article class="guide-vs__card" data-reveal>
                <span class="guide-vs__k">Vrij rijden</span>
                <h3>Trackday</h3>
                <p>Je rijdt sessies in een groep op je eigen niveau, zonder vast lesprogramma. Je bepaalt zelf je tempo en waar je aan werkt. Ideaal als je al eens op het circuit reed of vooral veel rondes wilt maken.</p>
                <ul>
                    <li>Indeling op ervaring of rondetijd</li>
                    <li>Meeste rijtijd voor je geld</li>
                    <li>Vanaf {{ $prices->isNotEmpty() ? $euro($prices->min()) : 'een paar tientjes' }} voor een halve dag</li>
                </ul>
            </article>
            <article class="guide-vs__card guide-vs__card--dark" data-reveal style="--d: 80ms">
                <span class="guide-vs__k">Met instructeur</span>
                <h3>Motor circuit training</h3>
                <p>Theorie, instructeurs die voorrijden en feedback na elke sessie, meestal in kleine groepen per instructeur. Je leert remmen, insturen en de ideale lijn in een dag. De beste start voor een eerste keer, en later een manier om gericht aan je rondetijd te werken.</p>
                <ul>
                    <li>{{ $instruction }} van de {{ $organizers->count() }} organisatoren bieden instructie</li>
                    <li>{{ $beginners }} hebben een beginnersgroep</li>
                    <li>Vaak te combineren met vrij rijden</li>
                </ul>
            </article>
        </div>
    </div>
</section>

{{-- 2. Zo verloopt je dag --}}
<section class="chapter chapter--dark chapter--tight guide-day" id="zo-verloopt-een-trackday">
    <div class="wrap">
        <div class="pf-head pf-head--dark">
            <h2>Zo verloopt een trackday</h2>
            <p>Van de keuring tot je snelste ronde, zoals het bij de meeste organisatoren gaat.</p>
        </div>
        <ol class="guide-day__lap" data-inview>
            @foreach($steps as $i => $s)
                <li style="--i: {{ $i }}">
                    <span class="guide-day__s">S{{ $i + 1 }}</span>
                    <span class="guide-day__time">{{ $s['time'] }}</span>
                    <h3>{{ $s['t'] }}</h3>
                    <p>{{ $s['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- 3. Checklist en kosten --}}
<section class="chapter chapter--tight guide-pack" id="checklist-trackday">
    <div class="wrap guide-pack__grid">
        <div class="guide-check" data-checklist>
            <div class="pf-head">
                <h2>Checklist voor je trackday</h2>
                <p><b data-check-done>0</b> van {{ collect($checklist)->flatten()->count() }} klaar</p>
            </div>
            <div class="guide-check__bar" aria-hidden="true"><i data-check-bar></i></div>
            @foreach($checklist as $group => $items)
                <fieldset class="guide-check__group">
                    <legend>{{ $group }}</legend>
                    @foreach($items as $j => $item)
                        <label><input type="checkbox" data-check="{{ \Illuminate\Support\Str::slug($group . '-' . $item) }}"><span>{{ $item }}</span></label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
        <aside class="guide-cost" aria-labelledby="kosten-titel">
            <h2 id="kosten-titel">Wat kost een dag circuit?</h2>
            <dl>
                @if($prices->isNotEmpty())<div><dt>Halve dag of vroegboek</dt><dd>vanaf {{ $euro($prices->min()) }}</dd></div>@endif
                <div><dt>Hele dag Assen of Zandvoort</dt><dd>€ 265 tot € 320</dd></div>
                @if($speed)<div><dt>Ongevallenverzekering rijder</dt><dd>{{ \Illuminate\Support\Str::after($speed['price'], 'vanaf ') }} per jaar</dd></div>@endif
                <div><dt>Huurmotor</dt><dd>bij {{ $rental }} organisatoren</dd></div>
            </dl>
            <p>Reken daarnaast op brandstof, slijtage van banden en remblokken, en de reis. Schade aan je motor op het circuit is bijna nooit verzekerd.</p>
            <a class="btn btn--paper" href="{{ route('platform.insurance') }}">Bekijk wat verzekeraars dekken</a>
        </aside>
    </div>
</section>
