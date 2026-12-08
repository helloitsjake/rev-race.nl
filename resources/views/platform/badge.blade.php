@extends('layouts.app')

@php
    /*
     * Badgepagina (8-12-2026): varianten van de "Te vinden op RevRace"-badge met kopieerbare code.
     * Met ?zaak=provincie/plaats/zaak linkt de code naar de pagina van die zaak, anders naar de homepage
     * (voor partners zoals trackday-aanbieders). Niet indexeren.
     */
    $variants = [];
    foreach (\App\Support\Badge::VARIANTS as $key => [$file, $w, $h, $alt]) {
        $variants[$key] = [
            'img' => asset('images/badge/' . $file),
            'w' => $w, 'h' => $h,
            'code' => $shop
                ? \App\Support\Badge::snippet($shop, $key)
                : '<a href="' . route('home') . '" title="RevRace"><img src="' . url('images/badge/' . $file) . '" width="' . $w . '" height="' . $h . '" alt="' . $alt . '"></a>',
        ];
    }
    $labels = ['licht' => 'Licht, voor een witte site', 'donker' => 'Donker, voor een donkere site', 'klein' => 'Klein, voor in de footer'];
@endphp

@section('title', 'Badge voor je website | RevRace')
@section('robots', 'noindex, follow')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap badgepage">
            <div>
                <span class="eyebrow">{{ $shop ? $shop['name'] : 'Voor partners en zaken' }}</span>
                <h1 style="font-size:clamp(2rem,3.6vw,3rem);text-wrap:balance">Zet de RevRace-badge op je website</h1>
                <p class="lede" style="margin-top:14px">Kies een variant en kopieer de code. Plak hem op je eigen site, bijvoorbeeld in de footer of bij je contactgegevens. Geen idee waar dat moet? Stuur de code naar degene die je website bijhoudt.</p>
            </div>
            <div class="badgepage__variants" role="group" aria-label="Kies een variant">
                @foreach($variants as $key => $v)
                    <button type="button" class="badgepage__variant {{ $key === 'donker' ? 'is-dark' : '' }}" data-badge="{{ $key }}" aria-pressed="{{ $key === 'licht' ? 'true' : 'false' }}">
                        <img src="{{ $v['img'] }}" width="{{ $v['w'] }}" height="{{ $v['h'] }}" alt="">
                        <small>{{ $labels[$key] }}</small>
                    </button>
                @endforeach
            </div>
            <div class="badgepage__code">
                <pre id="badge-code">{{ $variants['licht']['code'] }}</pre>
                <button type="button" class="btn btn--primary" id="badge-copy">Kopieer code</button>
            </div>
            @unless($shop)
                <p style="color:var(--ink-60)">Heeft je zaak een pagina op RevRace? Na het claimen en de controle krijg je een code die naar je eigen pagina linkt.</p>
            @endunless
        </div>
    </header>
    <script>
        (function () {
            var codes = @json(collect($variants)->map(fn ($v) => $v['code']));
            var pre = document.getElementById('badge-code'), btn = document.getElementById('badge-copy'), cur = 'licht';
            document.querySelectorAll('[data-badge]').forEach(function (b) {
                b.addEventListener('click', function () {
                    cur = b.dataset.badge; pre.textContent = codes[cur];
                    document.querySelectorAll('[data-badge]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
                });
            });
            btn.addEventListener('click', function () {
                var done = function () { btn.textContent = 'Gekopieerd'; setTimeout(function () { btn.textContent = 'Kopieer code'; }, 1800); };
                var select = function () { var r = document.createRange(); r.selectNodeContents(pre); var s = getSelection(); s.removeAllRanges(); s.addRange(r); btn.textContent = 'Geselecteerd, druk op Cmd+C'; };
                if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(codes[cur]).then(done, select); else select();
            });
        })();
    </script>
@endsection
