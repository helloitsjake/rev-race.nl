{{-- AI-kosten (17-12-2026). De volledige oude pagina met kliks en leads blijft op /ai-gebruik/{token}. --}}
@php
    $usd = fn ($v, $d = 2) => '$' . number_format((float) $v, $d, ',', '.');
    $out = ['success' => 'Gelukt', 'rejected' => 'Afgewezen', 'error' => 'Fout', 'blocked' => 'Geblokkeerd', 'cached' => 'Uit het geheugen'];
    $days30 = collect(range(29, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
    $cost = $ai['perDay']->keyBy('dag');
    $sum = (float) $ai['perDay']->sum('kosten');
@endphp
<div class="bh-head"><h1>AI-kosten</h1><p>Wat de AI op de site kost als bezoekers een motor laten opzoeken. In dollars, want OpenAI rekent in dollars.</p></div>
<div class="bh-stats">
    @include('beheer._cijfer', ['label' => 'Vandaag', 'waarde' => $usd($ai['spentToday']), 'extra' => 'van ' . $usd($ai['budget']) . ' dagbudget'])
    @include('beheer._cijfer', ['label' => 'Laatste 30 dagen', 'waarde' => $usd($sum), 'extra' => $ai['perDay']->sum('betaald') . ' betaalde aanroepen'])
</div>
@if($ai['spentToday'] >= $ai['budget'])<div class="bh-flash bh-flash--warn" role="alert">Het dagbudget is bereikt. Tot morgen gaan er geen aanroepen meer uit.</div>@endif
@if($sum > 0)@include('beheer._grafiek', ['rows' => $days30->map(fn ($d) => [$d, (float) ($cost[$d]->kosten ?? 0)])->all(), 'titel' => 'Kosten per dag', 'vorm' => fn ($v) => $usd($v, 4)])@endif
<section class="bh-section"><h2>Uitkomst, 30 dagen</h2>
    @include('beheer._rang', ['items' => $ai['byOutcome']->map(fn ($r) => [$out[$r->outcome] ?? $r->outcome, $r->aantal, $usd($r->kosten, 4)])->values()->all(), 'leeg' => 'Nog geen aanroepen.'])
</section>
<section class="bh-section"><h2>Wie gebruikt het meest</h2>
    @include('beheer._rang', ['items' => $ai['topUsers']->map(fn ($r) => [$r->user?->email ?? 'Account ' . $r->user_id, $r->pogingen, $usd($r->kosten, 4) . ', laatst ' . $when($r->laatst)])->concat($ai['topIps']->map(fn ($r) => [$r->ip_address, $r->pogingen, $usd($r->kosten, 4) . ', ' . $r->geblokkeerd . ' geblokkeerd, laatst ' . $when($r->laatst)]))->sortByDesc(1)->take(15)->values()->all(), 'leeg' => 'Nog niemand.'])
    <p class="bh-src">Een account mag {{ $ai['userLimit'] }} nieuwe motoren per 24 uur opzoeken.</p>
</section>
<section class="bh-section"><h2>Vaakst afgewezen zoekopdrachten</h2>
    @include('beheer._rang', ['items' => $ai['topRejections']->map(fn ($r) => [$r->original_query, $r->hits, 'Laatst ' . $when($r->last_seen_at)])->values()->all(), 'leeg' => 'Nog geen afwijzingen.'])
</section>
<details class="bh-fold"><summary>Laatste {{ $ai['recent']->count() }} aanroepen</summary>
    <div class="bh-list">
        @forelse($ai['recent'] as $r)
            <div class="bh-item"><span class="bh-item__t"><b>{{ $r->query ?? $r->purpose }}</b><small>{{ $out[$r->outcome] ?? $r->outcome }}, {{ $usd($r->cost_usd, 4) }}, {{ $r->input_tokens }} tokens in en {{ $r->output_tokens }} uit. {{ $r->user?->email ?? $r->ip_address ?? 'Onbekend' }}</small></span><small class="bh-item__at">{{ $when($r->created_at) }}</small></div>
        @empty
            <div class="bh-item"><small>Nog niets.</small></div>
        @endforelse
    </div>
</details>
