@php
    use App\Support\WebStats;
    $nf = fn ($v, $dec = 0) => number_format((float) $v, $dec, ',', '.');
@endphp
<div class="bh-head"><h1>Bezoekers</h1></div>
@include('beheer._delen')
@if($part === 'races')
    @include('beheer._races')
@elseif(! $stats)
    <div class="bh-empty">Nog geen cijfers uit Analytics. De Mac van Jake stuurt ze elk uur door zolang hij aanstaat.</div>
@else
    @php
        $t = $stats['tot'];
        $p = WebStats::gaComparable($days) ? ($stats['prev'] ?? []) : [];
    @endphp
    @if($part === 'overzicht')
        <div class="bh-stats">
            @include('beheer._cijfer', ['label' => 'Bezoekers', 'waarde' => $nf($t['users']), 'verschil' => WebStats::change($t['users'], $p['users'] ?? null)])
            @include('beheer._cijfer', ['label' => 'Bezoeken', 'waarde' => $nf($t['sessions']), 'verschil' => WebStats::change($t['sessions'], $p['sessions'] ?? null)])
            @include('beheer._cijfer', ['label' => "Bekeken pagina's", 'waarde' => $nf($t['views']), 'verschil' => WebStats::change($t['views'], $p['views'] ?? null)])
            @include('beheer._cijfer', ['label' => 'Tijd per bezoek', 'waarde' => intdiv((int) $t['duration'], 60) . ' min ' . ((int) $t['duration'] % 60) . ' s', 'verschil' => null, 'extra' => 'gemiddeld'])
        </div>
        @include('beheer._grafiek', ['rows' => array_map(fn ($r) => [$r[0], $r[1]], $stats['daily']), 'titel' => 'Bezoekers per dag', 'compleet' => [WebStats::GA_COMPLETE_FROM, 'Licht: alleen bezoekers die toestemming gaven. Sinds 8 december telt iedereen mee.']])
        <section class="bh-section"><h2>Apparaat</h2>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [['mobile' => 'Telefoon', 'desktop' => 'Computer', 'tablet' => 'Tablet'][$r[0]] ?? $r[0], $r[1], null], $stats['devices'] ?? [])])
        </section>
    @elseif($part === 'paginas')
        <section class="bh-section"><h2>Keer bekeken</h2>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [$r[0], $r[1], $nf($r[2]) . ' bezoekers', url($r[0])], $stats['pages'] ?? [])])
        </section>
    @elseif($part === 'herkomst')
        <section class="bh-section"><h2>Bezoeken per kanaal</h2>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [WebStats::CHANNELS[$r[0]] ?? $r[0], $r[1], null], $stats['channels'] ?? [])])
        </section>
        <section class="bh-section"><h2>Bezoeken per bron</h2>
            @include('beheer._rang', ['items' => array_map(fn ($r) => [$r[0] === '(direct) / (none)' ? 'Direct ingetypt of onbekend' : $r[0], $r[1], null], $stats['sources'] ?? [])])
        </section>
    @else
        <section class="bh-section"><h2>Wat bezoekers doen</h2>
            @include('beheer._rang', ['items' => collect($stats['events'] ?? [])->filter(fn ($r) => isset(WebStats::EVENTS[$r[0]]))->map(fn ($r) => [WebStats::EVENTS[$r[0]], $r[1], $nf($r[2]) . ' bezoekers'])->values()->all()])
        </section>
    @endif
    <p class="bh-src {{ $stats['stale'] ? 'is-stale' : '' }}">Google Analytics, bijgewerkt {{ $when($stats['at']) }}.@if($stats['stale']) De Mac die de cijfers doorstuurt stond de laatste tijd uit.@endif @if(! WebStats::gaComparable($days)) Groeicijfers verschijnen zodra beide periodes compleet gemeten zijn.@endif</p>
@endif
