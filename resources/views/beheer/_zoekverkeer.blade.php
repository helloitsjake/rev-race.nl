@php
    use App\Support\WebStats;
    $nf = fn ($v, $dec = 0) => number_format((float) $v, $dec, ',', '.');
    $path = fn ($url) => rawurldecode(parse_url($url, PHP_URL_PATH) ?: '/');
@endphp
<div class="bh-head"><h1>Google</h1></div>
@include('beheer._delen')
@if(! $stats)
    <div class="bh-empty">Nog geen cijfers uit Search Console. De Mac van Jake stuurt ze elk uur door zolang hij aanstaat.</div>
@else
    @php
        $t = $stats['tot'];
        $p = $stats['prev'] ?? [];
    @endphp
    @if($part === 'overzicht')
        <div class="bh-stats">
            @include('beheer._cijfer', ['label' => 'Kliks', 'waarde' => $nf($t['clicks']), 'verschil' => WebStats::change($t['clicks'], $p['clicks'] ?? null)])
            @include('beheer._cijfer', ['label' => 'Vertoningen', 'waarde' => $nf($t['impressions']), 'verschil' => WebStats::change($t['impressions'], $p['impressions'] ?? null)])
            @include('beheer._cijfer', ['label' => 'Klikt door', 'waarde' => $nf($t['ctr'] * 100, 1) . '%', 'verschil' => null, 'extra' => isset($p['ctr']) ? 'was ' . $nf($p['ctr'] * 100, 1) . '%' : ''])
            @include('beheer._cijfer', ['label' => 'Gemiddelde positie', 'waarde' => $nf($t['position'], 1), 'verschil' => null, 'extra' => isset($p['position']) ? 'was ' . $nf($p['position'], 1) . ', lager is beter' : ''])
        </div>
        @include('beheer._grafiek', ['rows' => array_map(fn ($r) => [$r[0], $r[1]], $stats['daily']), 'titel' => 'Kliks per dag'])
        @include('beheer._grafiek', ['rows' => array_map(fn ($r) => [$r[0], $r[2]], $stats['daily']), 'titel' => 'Vertoningen per dag'])
    @elseif($part === 'zoekwoorden')
        <section class="bh-section"><h2>Kliks per zoekwoord</h2>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [$r[0], $r[1], $nf($r[2]) . ' keer gezien, positie ' . $nf($r[4], 1)], $stats['queries'] ?? [])])
        </section>
    @elseif($part === 'paginas')
        <section class="bh-section"><h2>Kliks per pagina</h2>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [$path($r[0]), $r[1], $nf($r[2]) . ' keer gezien, positie ' . $nf($r[4], 1), $r[0]], $stats['pages'] ?? [])])
        </section>
    @else
        <section class="bh-section"><h2>Keer gezien in Google</h2>
            <p class="bh-src">Zoekwoorden op positie 4 tot en met 20 waar minder dan 2% klikt. Namen van motorzaken zijn weggelaten. Begin bovenaan: kijk of de titel en tekst van de pagina echt antwoord geven op dat zoekwoord.</p>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [$r[0], $r[2], $nf($r[1]) . ' kliks, positie ' . $nf($r[4], 1)], $stats['chances'] ?? [])])
        </section>
    @endif
    <p class="bh-src {{ $stats['stale'] ? 'is-stale' : '' }}">Search Console, bijgewerkt {{ $stats['at']->format('j-n H:i') }}. Google loopt zelf twee dagen achter en laat zeldzame zoekwoorden weg.@if($stats['stale']) De Mac die de cijfers doorstuurt stond de laatste tijd uit.@endif</p>
@endif
