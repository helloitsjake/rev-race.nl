@php($nf = fn ($v, $dec = 0) => number_format((float) $v, $dec, ',', '.'))
<div class="bh-head"><h1>Socials</h1></div>
@include('beheer._delen', ['periode' => $part === 'resultaten'])
@if($part === 'resultaten')
    @php($posted = $tkPosted->filter(fn ($i) => \Illuminate\Support\Carbon::parse($i['posted_at'])->gte(now()->subDays($days)))->count())
    <section class="bh-section"><h2>Van video naar reactie</h2>
        @include('beheer._rang', ['items' => [
            ["Video's gevonden", $rounds->sum('found'), $rounds->count() . ' zoekrondes'],
            ['Door Claude beoordeeld', $rounds->sum('judged'), 'Nederlands, nieuw en groot genoeg'],
            ['Voorgesteld', $rounds->sum('proposed'), 'Met een reactie en link'],
            ['Geplaatst', $posted, 'Door jou goedgekeurd'],
        ]])
        @if($rounds->isEmpty())<p class="bh-src">De telling van gevonden en beoordeelde video's begint bij de eerstvolgende zoekronde.</p>@endif
    </section>
    <section class="bh-section"><h2>Bezoeken via social</h2>
        @if($socialVisits->isEmpty())<div class="bh-empty">Nog geen bezoeken die Analytics aan TikTok, YouTube of Instagram koppelt.</div>
        @else @include('beheer._rang', ['items' => $socialVisits->map(fn ($r) => [$r[0], $r[1], null])->values()->all()]) @endif
        <p class="bh-src">Wie de link uit een reactie overtypt, telt in Analytics als direct bezoek. Het echte aantal ligt dus hoger.</p>
    </section>
@elseif($part === 'afgekeurd')
    <section class="bh-section"><h2>Laatste {{ $rejected->count() }} afgekeurde video's</h2>
        @forelse($rejected->take(100) as $r)
            <article class="ap-card">
                <div class="ap-card__head"><a class="ap-card__who" href="{{ $r['url'] }}" target="_blank" rel="noopener">{{ '@' . $r['author'] }}</a><span class="ap-card__meta">{{ \Illuminate\Support\Carbon::parse($r['at'])->locale('nl')->diffForHumans(short: true) }}@if(! empty($r['views'])) · {{ $nf($r['views']) }} views @endif</span></div>
                @if(! empty($r['caption']))<p class="ap-card__cap">{{ $r['caption'] }}</p>@endif
                <p class="ap-card__why"><b>Waarom niet:</b> {{ $r['reason'] ?: 'geen reden opgegeven' }}</p>
            </article>
        @empty
            <div class="bh-empty">Nog niets. Vanaf de eerstvolgende zoekronde staat hier elke video die Claude oversloeg, met de reden.</div>
        @endforelse
    </section>
@else
    @if($socialError)
        <div class="bh-flash bh-flash--warn" role="alert"><b>De agent kan niet zoeken.</b> {{ str_contains($socialError['error'], '402') ? 'Het Apify-tegoed voor deze maand is op.' : $socialError['error'] }}</div>
    @endif
    <div class="bh-stats">
        @include('beheer._cijfer', ['label' => 'Agent', 'waarde' => $agent['label'], 'extra' => $agent['detail']])
        @if($apify)
            @include('beheer._cijfer', ['label' => 'Apify-tegoed over', 'waarde' => '$' . $nf(max(0, $apify['limit'] - $apify['used']), 2), 'extra' => 'van $' . $nf($apify['limit'], 2) . ', nieuw tegoed na ' . \Illuminate\Support\Carbon::parse($apify['until'])->timezone('Europe/Amsterdam')->format('j-n')])
        @endif
    </div>
    <section class="bh-section"><h2>Laatste zoekrondes</h2>
        @if($rounds->isNotEmpty())<div class="bh-list">@endif
        @forelse($rounds->take(20) as $r)
            <div class="bh-item"><span class="bh-item__t">@if(! empty($r['error']))<b class="is-bad">Mislukt: {{ \Illuminate\Support\Str::limit(str_contains($r['error'], '402') ? 'tegoed op' : $r['error'], 90) }}</b>@else<b>{{ $r['proposed'] ?? 0 }} voorgesteld</b><small>{{ $r['found'] ?? 0 }} gevonden, {{ $r['judged'] ?? 0 }} beoordeeld</small>@endif</span><small class="bh-item__at">{{ $when($r['at']) }}</small></div>
        @empty
            <div class="bh-empty">Nog geen zoekrondes vastgelegd.</div>
        @endforelse
        @if($rounds->isNotEmpty())</div>@endif
    </section>
@endif
