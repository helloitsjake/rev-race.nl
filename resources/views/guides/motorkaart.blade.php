@extends('layouts.app')

@php
    /*
     * Motorkaart van Nederland (9-12-2026). Data-PR: cijfers die regionale media en motormedia kunnen
     * overnemen, met bronvermelding naar RevRace. Data in resources/data/motorkaart.json (CBS en RDW),
     * handmatig te verversen. Grafieken als SVG op de server: zichtbaar zonder JavaScript en deelbaar.
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $n = fn ($x) => number_format($x, 0, ',', '.');
    $prov = collect($d['provinces'])->sortByDesc('per1000');
    $top = $prov->keys()->first();
    $bottom = $prov->keys()->last();
    $trend = collect($d['trend']);
    $growth = round(($trend->last()['n'] / $trend->first()['n'] - 1) * 100, 1);
    $over40 = round($d['over40'] / $d['over40_base'] * 100);
    $cfPos = collect($d['new_brands'])->search(fn ($b) => $b['brand'] === 'CFMoto');
    $bar = function (array $rows, string $label, string $value, string $id, ?string $highlight = null, string $unit = '') {
        $max = max(array_column($rows, $value));
        $h = 34; $gap = 8; $left = 170; $w = 760 - $left - 70;
        $out = '<svg class="mk-chart" viewBox="0 0 760 ' . (count($rows) * ($h + $gap)) . '" role="img" aria-labelledby="' . $id . '">';
        foreach (array_values($rows) as $i => $r) {
            $y = $i * ($h + $gap);
            $bw = max(2, $r[$value] / $max * $w);
            $hot = $highlight !== null && $r[$label] === $highlight;
            $out .= '<text x="' . ($left - 12) . '" y="' . ($y + 22) . '" text-anchor="end" class="mk-l">' . e($r['_label'] ?? $r[$label]) . '</text>';
            $out .= '<rect x="' . $left . '" y="' . ($y + 4) . '" width="' . round($bw) . '" height="' . ($h - 8) . '" rx="3" class="' . ($hot ? 'mk-b is-hot' : 'mk-b') . '"><title>' . e(($r['_label'] ?? $r[$label]) . ': ' . str_replace('.', ',', (string) $r[$value]) . $unit) . '</title></rect>';
            $out .= '<text x="' . ($left + round($bw) + 8) . '" y="' . ($y + 22) . '" class="mk-v">' . e(is_float($r[$value]) ? number_format($r[$value], 1, ',', '.') : number_format($r[$value], 0, ',', '.')) . e($unit) . '</text>';
        }

        return $out . '</svg>';
    };
    $provRows = $prov->map(fn ($v, $k) => $v + ['key' => $k, '_label' => $P[$k] ?? $k])->values()->all();
@endphp

@section('title', 'Motorkaart van Nederland ' . substr($d['updated'], 0, 4) . ': waar rijden de meeste motoren? | RevRace')
@section('description', 'In ' . ($P[$top] ?? $top) . ' rijden de meeste motoren per inwoner (' . number_format($d['provinces'][$top]['per1000'], 0) . ' per 1.000), in ' . ($P[$bottom] ?? $bottom) . ' de minste. Het aantal motoren groeide sinds ' . $trend->first()['year'] . ' met ' . str_replace('.', ',', (string) $growth) . '%. De cijfers van CBS en RDW op een rij.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorkaart van Nederland', null]],
        'title' => 'Motorkaart van Nederland',
        'lead' => 'Waar rijden de meeste motoren, welke merken rijden er, en hoe oud is het Nederlandse motorpark? De cijfers van CBS en RDW op een rij.',
        'photo' => ['base' => 'images/pagina/motorzaken', 'widths' => [800, 1400, 2000], 'pos' => '40% 40%', 'ratio' => .893],
        'stats' => [
            ['label' => 'Actieve motoren (CBS)', 'value' => $n($trend->last()['n'])],
            ['label' => 'Groei sinds ' . $trend->first()['year'], 'value' => str_replace('.', ',', (string) $growth), 'post' => '%'],
            ['label' => 'Mediaan bouwjaar', 'value' => (string) $d['median_year']],
        ],
        'note' => 'Stand ' . \Illuminate\Support\Carbon::parse($d['updated'])->locale('nl')->translatedFormat('j F Y'),
        'jump' => [['Per provincie', 'provincies'], ['Merken', 'merken'], ['Groei en leeftijd', 'groei'], ['Voor de pers', 'pers']],
    ])

    <section class="chapter chapter--tight" id="provincies">
        <div class="wrap mk">
            <div class="mk__text">
                <span class="eyebrow">Per 1.000 inwoners</span>
                <h2>{{ $P[$top] ?? $top }} is de motorprovincie van Nederland</h2>
                <p class="lede">In {{ $P[$top] ?? $top }} rijden {{ number_format($d['provinces'][$top]['per1000'], 0) }} motoren per 1.000 inwoners, bijna twee keer zoveel als in {{ $P[$bottom] ?? $bottom }} ({{ number_format($d['provinces'][$bottom]['per1000'], 0) }}). In absolute aantallen staan de meeste motoren in Zuid-Holland: {{ $n($d['provinces']['zuid-holland']['motors']) }}.</p>
            </div>
            <figure class="mk__fig">
                <figcaption id="mk-prov">Motoren per 1.000 inwoners, per provincie</figcaption>
                {!! $bar($provRows, 'key', 'per1000', 'mk-prov', $top) !!}
                <p class="mk__src">Bron: {{ $d['sources']['cbs_motors'][0] }}; {{ $d['sources']['cbs_pop'][0] }}.</p>
            </figure>
        </div>
    </section>

    <section class="chapter chapter--tight" id="merken">
        <div class="wrap mk mk--two">
            <figure class="mk__fig">
                <span class="eyebrow">Alle motoren in het kentekenregister</span>
                <h2 id="mk-brands">Honda is het meest gereden merk</h2>
                {!! $bar($d['brands'], 'brand', 'n', 'mk-brands', 'Honda') !!}
                <p class="mk__src">{{ $n($d['register_total']) }} motoren in het kentekenregister, niet geëxporteerd. Bron: {{ $d['sources']['rdw'][0] }}.</p>
            </figure>
            <figure class="mk__fig">
                <span class="eyebrow">Eerste toelating sinds 1 januari {{ substr($d['new_since'], 0, 4) }}</span>
                <h2 id="mk-new">Kawasaki verkoopt het vaakst, CFMoto staat {{ $cfPos !== false ? 'op plek ' . ($cfPos + 1) : 'in de top' }}</h2>
                {!! $bar($d['new_brands'], 'brand', 'n', 'mk-new', 'CFMoto') !!}
                <p class="mk__src">Motoren met een eerste toelating sinds {{ \Illuminate\Support\Carbon::parse($d['new_since'])->locale('nl')->translatedFormat('j F Y') }}, inclusief geïmporteerde. Bron: RDW open data.</p>
            </figure>
        </div>
    </section>

    <section class="chapter chapter--dark chapter--tight" id="groei">
        <div class="wrap mk mk--two">
            <div>
                <span class="eyebrow">Groei</span>
                <h2>Elk jaar meer motoren</h2>
                <p class="lede" style="color:var(--paper-60)">Van {{ $n($trend->first()['n']) }} actieve motoren in {{ $trend->first()['year'] }} naar {{ $n($trend->last()['n']) }} in {{ $trend->last()['year'] }}: {{ str_replace('.', ',', (string) $growth) }}% meer, zonder één jaar daling.</p>
                <ol class="mk-years">
                    @foreach($trend as $t)<li><span>{{ $t['year'] }}</span><i style="--w: {{ round($t['n'] / $trend->max('n') * 100) }}%"></i><b>{{ $n($t['n']) }}</b></li>@endforeach
                </ol>
                <p class="mk__src" style="color:var(--paper-60)">Bron: {{ $d['sources']['cbs_motors'][0] }}, 1 januari van elk jaar.</p>
            </div>
            <div>
                <span class="eyebrow">Leeftijd</span>
                <h2>De helft is van {{ $d['median_year'] }} of ouder</h2>
                <p class="lede" style="color:var(--paper-60)">Het mediane bouwjaar van de motoren in het register is {{ $d['median_year'] }}. {{ $over40 }}% is 40 jaar of ouder ({{ $n($d['over40']) }} motoren): die zijn vrijgesteld van <a href="{{ route('guides.roadtax') }}" style="color:var(--paper)">wegenbelasting</a>.</p>
                <div class="mk-big"><b>{{ $over40 }}%</b><span>van alle motoren is een oldtimer van 40 jaar of ouder</span></div>
                <p class="mk__src" style="color:var(--paper-60)">Op basis van de datum van eerste toelating. Bron: RDW open data.</p>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight" id="pers">
        <div class="wrap mk-press">
            <div>
                <span class="eyebrow">Voor journalisten en websites</span>
                <h2>Gebruik deze cijfers vrij</h2>
                <p class="lede">Je mag de cijfers en grafieken op deze pagina overnemen, met een vermelding van RevRace en een link naar deze pagina. Vragen of een eigen uitsplitsing nodig, bijvoorbeeld per gemeente? Mail <b>hello@rev-race.nl</b>.</p>
            </div>
            <div class="mk-press__box">
                <span class="guide-calc__hint" style="color:var(--ink-60)">Bronvermelding om te kopiëren</span>
                <pre data-copy-src>Bron: RevRace, Motorkaart van Nederland ({{ route('guides.map') }}), op basis van CBS en RDW.</pre>
                <button type="button" class="btn btn--primary" data-copy-btn>Kopieer bronvermelding</button>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight">
        <div class="wrap">
            <div class="routes">
                <a class="route" href="{{ route('kenteken.index') }}"><span class="route__no">01</span><h3>Kenteken check motor</h3><p>Bouwjaar, vermogen en of hij A2-geschikt is, voor elke motor.</p></a>
                <a class="route" href="{{ route('platform.dealers') }}"><span class="route__no">02</span><h3>Motorzaken op de kaart</h3><p>Dealers en motorzaken in jouw provincie.</p></a>
                <a class="route" href="{{ route('guides.roadtax') }}"><span class="route__no">03</span><h3>Wegenbelasting per provincie</h3><p>Wat een motor per kwartaal kost in jouw provincie.</p></a>
            </div>
        </div>
    </section>

    <script>
        (function () {
            var b = document.querySelector('[data-copy-btn]'), src = document.querySelector('[data-copy-src]'); if (!b || !src) return;
            b.addEventListener('click', function () {
                var t = src.textContent.trim();
                var ok = function () { b.textContent = 'Gekopieerd'; setTimeout(function () { b.textContent = 'Kopieer bronvermelding'; }, 1800); };
                if (navigator.clipboard) navigator.clipboard.writeText(t).then(ok, function () {}); 
            });
        })();
    </script>
@endsection
