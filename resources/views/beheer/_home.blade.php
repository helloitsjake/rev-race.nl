{{-- Home (17-12-2026): eerst wat op je wacht, dan de cijfers van 28 dagen, dan of alles draait. --}}
@php
    $h = (int) now('Europe/Amsterdam')->format('G');
    $nf = fn ($v) => number_format((float) $v, 0, ',', '.');
    $t = fn ($tab, $deel = null) => route('beheer.index', array_filter(['tab' => $tab, 'deel' => $deel, 'periode' => in_array($tab, ['doorkliks', 'bezoekers', 'zoekverkeer'], true) ? 28 : null]));
    $todo = array_filter([
        [$leadsNew, $leadsNew === 1 ? 'Nieuwe lead opvolgen' : 'Nieuwe leads opvolgen', 'Rijschoolaanvragen', $t('leads')],
        [$waiting, $waiting === 1 ? 'Claim beoordelen' : 'Claims beoordelen', 'Motorzaken die hun vermelding claimen', $t('claims')],
        [$partnersPending, $partnersPending === 1 ? 'Rijschool controleren' : 'Rijscholen controleren', 'Aangemeld als partner', $t('rijscholen')],
        [$tiktokDrafts, $tiktokDrafts === 1 ? 'Reactie plaatsen' : 'Reacties plaatsen', 'Voorstellen voor TikTok en YouTube', $t('reacties')],
        [$messagesOpen, $messagesOpen === 1 ? 'Bericht beantwoorden' : 'Berichten beantwoorden', ($lost = $messages->where('done', false)->where('mailed', false)->count()) ? $lost . ' niet in je mailbox, mailen mislukte' : 'Contact, partners en meldingen', $t('berichten')],
        [$report['todo']->count(), $report['todo']->count() === 1 ? 'Maandrapport versturen' : 'Maandrapporten versturen', 'Cijfers over ' . $report['label'] . ' voor motorzaken', $t('zaken')],
    ], fn ($r) => $r[0] > 0);
    $max = max(1, ...array_column($doorkliks['daily'], 1));
    $up = fn ($now, $prev) => \App\Support\WebStats::change($now, $prev);
    $delta = fn ($c) => $c === null ? '' : ($c > 0 ? '+' : '') . $c . '% t.o.v. ervoor';
@endphp
<div class="bh-head">
    <h1>{{ $h < 12 ? 'Goedemorgen' : ($h < 18 ? 'Goedemiddag' : 'Goedenavond') }}{{ ! empty($beheerUser['name']) ? ', ' . explode(' ', $beheerUser['name'])[0] : '' }}</h1>
</div>

<section class="bh-section">
    <h2>Te doen</h2>
    @if($todo)
        <div class="bh-list">
            @foreach($todo as [$n, $what, $sub, $href])
                <a class="bh-item" href="{{ $href }}"><span class="bh-count">{{ $n }}</span><span class="bh-item__t"><b>{{ $what }}</b><small>{{ $sub }}</small></span><svg class="bh-chev" viewBox="0 0 18 18" aria-hidden="true"><path d="M7 4l5 5-5 5"/></svg></a>
            @endforeach
        </div>
    @else
        <div class="bh-empty">Niets te doen. Nieuwe leads, claims en voorstellen verschijnen hier.</div>
    @endif
</section>

<section class="bh-section">
    <h2>Laatste 28 dagen</h2>
    <div class="bh-tiles">
        <a class="bh-tile bh-tile--wide" href="{{ $t('doorkliks') }}">
            <span class="bh-tile__k">Doorkliks</span>
            <b>{{ $nf($doorkliks['total']) }}</b>
            <span class="bh-tile__st">{{ $doorkliks['to'] ? $nf(end($doorkliks['daily'])[1]) . ' vandaag, vooral naar ' . ($doorkliks['to'][0][0] === 'Motorzaken' ? 'motorzaken' : $doorkliks['to'][0][0]) : 'Nog geen kliks naar andere sites' }}</span>
            <span class="bh-spark" aria-hidden="true">@foreach($doorkliks['daily'] as [$day, $v])<i style="height:{{ max(3, round($v / $max * 100)) }}%"></i>@endforeach</span>
        </a>
        <a class="bh-tile" href="{{ $t('bezoekers') }}">
            <span class="bh-tile__k">Bezoekers</span>
            <b>{{ $ga ? $nf($ga['tot']['users']) : '-' }}</b>
            <span class="bh-tile__st">{{ $ga ? $nf($ga['tot']['views']) . " pagina's bekeken" : 'Nog geen cijfers' }}</span>
        </a>
        <a class="bh-tile" href="{{ $t('zoekverkeer') }}">
            <span class="bh-tile__k">Kliks uit Google</span>
            <b>{{ $gsc ? $nf($gsc['tot']['clicks']) : '-' }}</b>
            <span class="bh-tile__st">{{ $gsc ? ($delta($up($gsc['tot']['clicks'], $gsc['prev']['clicks'] ?? null)) ?: $nf($gsc['tot']['impressions']) . ' keer gezien') : 'Nog geen cijfers' }}</span>
        </a>
    </div>
</section>

<section class="bh-section">
    <h2>Draait alles?</h2>
    <div class="bh-list">
        <a class="bh-item" href="{{ $t('reacties', 'status') }}"><i class="ap-dot" data-k="{{ $socialError ? 'error' : ($agent['requested'] && ! $agent['busy'] ? 'requested' : $agent['key']) }}" aria-hidden="true"></i><span class="bh-item__t"><b>Social-agent{{ $socialError ? ' staat stil' : '' }}</b><small>{{ $socialError ? (str_contains($socialError['error'], '402') ? 'Apify-tegoed is op' : 'Zoeken mislukt, bekijk waarom') : $agent['label'] . '. ' . \App\Support\TikTokQueue::today('posted_at') . ' geplaatst vandaag' }}</small></span><svg class="bh-chev" viewBox="0 0 18 18" aria-hidden="true"><path d="M7 4l5 5-5 5"/></svg></a>
        @php($stale = ($ga['stale'] ?? false) || ($gsc['stale'] ?? false))
        <a class="bh-item" href="{{ $t('bezoekers') }}"><i class="ap-dot" data-k="{{ $ga && ! $stale ? 'resting' : 'error' }}" aria-hidden="true"></i><span class="bh-item__t"><b>Cijfers van Google</b><small>{{ $ga ? 'Bijgewerkt ' . $when($ga['at']) . ($stale ? '. Staat de Mac aan?' : '') : 'Nog niet ontvangen van de Mac' }}</small></span><svg class="bh-chev" viewBox="0 0 18 18" aria-hidden="true"><path d="M7 4l5 5-5 5"/></svg></a>
        <a class="bh-item" href="{{ $t('cijfers') }}"><i class="ap-dot" data-k="{{ $spentToday >= $budget ? 'error' : 'resting' }}" aria-hidden="true"></i><span class="bh-item__t"><b>AI op de site</b><small>${{ number_format($spentToday, 2, ',', '.') }} van ${{ number_format($budget, 2, ',', '.') }} gebruikt vandaag</small></span><svg class="bh-chev" viewBox="0 0 18 18" aria-hidden="true"><path d="M7 4l5 5-5 5"/></svg></a>
    </div>
</section>

<section class="bh-section">
    <h2>Laatste berichten</h2>
    @if($messages->isEmpty())
        <div class="bh-empty">Nog geen berichten sinds het beheer er is.</div>
    @else
        <div class="bh-list">
            @foreach($messages->take(3) as $m)
                <a class="bh-item" href="{{ $t('berichten') }}"><span class="bh-item__t"><b>{{ $m['title'] ?: $m['kind'] }}</b><small class="bh-clamp">{{ $m['text'] ?: $m['kind'] }}</small></span><small class="bh-item__at">{{ $when($m['at']) }}</small></a>
            @endforeach
        </div>
    @endif
</section>
