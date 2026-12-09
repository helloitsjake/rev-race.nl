@extends('beheer.layout')
@section('title', $tabs[$tab])

@php
    $verdictLabel = ['ok' => 'Klopt', 'check' => 'Handmatig checken', 'incomplete' => 'Niet compleet'];
    $statusLabel = ['email' => 'Wacht op e-mailbevestiging', 'review' => 'Te beoordelen', 'approved' => 'Geverifieerd', 'rejected' => 'Afgewezen'];
    $checkLabel = ['email' => 'E-mail', 'domain' => 'Maildomein', 'kvk' => 'KvK op site', 'rdw' => 'RDW'];
    $groups = [
        'review' => ['Te beoordelen', 'E-mail bevestigd en gecheckt. Klopt het groen, dan kun je meteen goedkeuren.'],
        'email' => ['Wacht op e-mailbevestiging', 'De aanvrager heeft nog niet op de link in de mail geklikt.'],
        'approved' => ['Geverifieerd', 'Deze zaken hebben het vinkje en de badge.'],
        'rejected' => ['Afgewezen', ''],
    ];
    $date = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->timezone('Europe/Amsterdam')->format('j-n-Y H:i') : '';
    $messageCount = $messages->count() + $partners->count() + $reports->count();
@endphp

@section('body')
<header class="bh-top">
    <div class="bh-top__in">
        <div class="bh-top__row">
            <a class="bh-brand" href="{{ route('beheer.index') }}">@include('partials.brand-icon', ['dark' => true])Rev<span>Race</span><small>beheer</small></a>
            <div class="bh-user">
                <span>{{ $beheerUser['name'] ?? $beheerUser['email'] }}</span>
                <a href="{{ route('home') }}" style="color:var(--paper-60)">Naar de site</a>
                <form method="post" action="{{ route('beheer.logout') }}">@csrf<button type="submit">Uitloggen</button></form>
            </div>
        </div>
        <nav class="bh-tabs" aria-label="Onderdelen">
            @foreach($tabs as $key => $label)
                <a class="bh-tab" href="{{ route('beheer.index', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}@if($key === 'claims' && $waiting)<span class="bh-count" aria-label="{{ $waiting }} te beoordelen">{{ $waiting }}</span>@endif</a>
            @endforeach
        </nav>
    </div>
</header>

<main class="bh-main">
    @if(session('status'))<div class="bh-flash" role="status">{{ session('status') }}</div>@endif

    @if($tab === 'overzicht')
        <div class="bh-head">
            @php($h = (int) now('Europe/Amsterdam')->format('G'))
            <h1>{{ $h < 12 ? 'Goedemorgen' : ($h < 18 ? 'Goedemiddag' : 'Goedenavond') }}{{ ! empty($beheerUser['name']) ? ', ' . explode(' ', $beheerUser['name'])[0] : '' }}</h1>
            <p>Wat er binnenkwam en wat op je wacht.</p>
        </div>
        <div class="bh-stats">
            <a class="bh-stat {{ $waiting ? 'is-hot' : '' }}" href="{{ route('beheer.index', ['tab' => 'claims']) }}"><span>Claims te beoordelen</span><b>{{ $waiting }}</b><span>{{ $claims->where('status', 'email')->count() }} wachten op e-mailbevestiging</span></a>
            <a class="bh-stat" href="{{ route('beheer.index', ['tab' => 'zaken']) }}"><span>Geverifieerde zaken</span><b>{{ count($verified) }}</b><span>van {{ $shopNames->count() }} op de kaart</span></a>
            <a class="bh-stat" href="{{ route('beheer.index', ['tab' => 'zaken']) }}"><span>Bekeken zaakpagina's, 30 dagen</span><b>{{ number_format($shopStats->sum('view'), 0, ',', '.') }}</b><span>{{ $shopStats->sum('clicks') }} kliks op route, bellen of website</span></a>
            <a class="bh-stat" href="{{ route('beheer.index', ['tab' => 'berichten']) }}"><span>Berichten</span><b>{{ $messageCount }}</b><span>contact, partners en meldingen</span></a>
            <a class="bh-stat" href="{{ route('beheer.index', ['tab' => 'cijfers']) }}"><span>AI vandaag</span><b>${{ number_format($spentToday, 2) }}</b><span>van ${{ number_format($budget, 2) }} dagbudget</span></a>
        </div>

        <section class="bh-section">
            <h2>Laatste claims</h2>
            @forelse($claims->take(5) as $c)
                <div class="bh-scroll" style="padding:12px 16px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
                    <span><b>{{ $c['shop_name'] }}</b>, {{ $c['city'] }} · {{ $c['first_name'] }} {{ $c['last_name'] }} · <span style="color:var(--ink-60)">{{ $date($c['created_at']) }}</span></span>
                    <span class="bh-pill is-{{ $c['status'] === 'review' ? $c['verdict'] : $c['status'] }}">{{ $c['status'] === 'review' ? $verdictLabel[$c['verdict']] : $statusLabel[$c['status']] }}</span>
                </div>
            @empty
                <div class="bh-empty">Nog geen claims. Zodra een zaak via "Zaak claimen" een aanvraag doet en zijn e-mail bevestigt, verschijnt hij hier en krijg je een mail.</div>
            @endforelse
        </section>

        <section class="bh-section">
            <h2>Laatste berichten</h2>
            @forelse($messages->take(5) as $m)
                <div class="bh-scroll" style="padding:12px 16px">
                    <b>{{ ['contact' => 'Contact', 'partner' => 'Partner', 'zaakclaim' => 'Claim', 'melding' => 'Melding'][$m['type'] ?? ''] ?? ucfirst($m['type'] ?? 'Bericht') }}</b>
                    @if(! empty($m['name'])) van {{ $m['name'] }}@endif
                    <span style="color:var(--ink-60)">· {{ $date($m['created_at'] ?? null) }}</span>
                    @if(! empty($m['message']))<div style="color:var(--ink-60);margin-top:4px">{{ \Illuminate\Support\Str::limit($m['message'], 160) }}</div>@endif
                </div>
            @empty
                <div class="bh-empty">Nog geen berichten sinds het beheer er is.</div>
            @endforelse
        </section>
    @endif

    @if($tab === 'claims')
        <div class="bh-head">
            <h1>Claims</h1>
            <p>Zaken die hun vermelding claimen. De checks draaien vanzelf zodra de aanvrager zijn e-mail bevestigt. Na goedkeuren krijgt de zaak het vinkje en een welkomstmail met de badge.</p>
        </div>
        @if($claims->isEmpty())
            <div class="bh-empty">Nog geen claims.</div>
        @endif
        @foreach($groups as $status => [$title, $intro])
            @php($list = $claims->where('status', $status))
            @continue($list->isEmpty())
            <section class="bh-section">
                <h2>{{ $title }} ({{ $list->count() }})</h2>
                @if($intro)<p style="margin:-6px 0 0;color:var(--ink-60);font-size:14px">{{ $intro }}</p>@endif
                @foreach($list as $c)
                    @php($v = $c['status'] === 'review' || $c['status'] === 'email' ? $c['verdict'] : '')
                    <article class="bh-claim {{ $v ? 'is-' . $v : '' }}">
                        <div class="bh-claim__top">
                            <div>
                                <h3><a href="{{ $c['url'] }}" target="_blank" rel="noopener">{{ $c['shop_name'] }}</a></h3>
                                <div class="bh-claim__meta">{{ $c['city'] }} · {{ $c['official'] ? 'Officiële dealer' : 'Motorzaak' }} · aangevraagd {{ $date($c['created_at']) }}</div>
                            </div>
                            <span class="bh-pill is-{{ $v ?: $c['status'] }}">{{ $v ? $verdictLabel[$v] : $statusLabel[$c['status']] }}</span>
                        </div>
                        <div class="bh-claim__grid">
                            <dl class="bh-dl">
                                <dt>Naam</dt><dd>{{ $c['first_name'] }} {{ $c['last_name'] }}</dd>
                                <dt>Functie</dt><dd>{{ $c['role'] }}</dd>
                                <dt>E-mail</dt><dd><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></dd>
                                <dt>Telefoon</dt><dd>{{ $c['phone'] ?: '-' }}</dd>
                                <dt>KvK</dt><dd><a href="https://www.kvk.nl/zoeken/?source=all&q={{ $c['kvk'] }}" target="_blank" rel="noopener">{{ $c['kvk'] }}</a></dd>
                                <dt>Website zaak</dt><dd>@if($c['website'])<a href="{{ $c['website'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($c['website'], '/')) }}</a>@else - @endif</dd>
                            </dl>
                            <div style="display:grid;gap:12px;min-width:0">
                                <ul class="bh-checks" aria-label="Automatische checks">
                                    @foreach($checkLabel as $k => $label)
                                        @php($ok = ! empty($c['checks'][$k]['ok']) || ($k === 'email' && ! empty($c['email_verified_at'])))
                                        <li><i class="{{ $ok ? 'y' : 'n' }}" aria-label="{{ $ok ? 'ja' : 'nee' }}">{{ $ok ? '✓' : '–' }}</i><b>{{ $label }}</b><span>{{ $c['checks'][$k]['detail'] ?? ($k === 'email' ? 'Nog niet bevestigd' : 'Draait na e-mailbevestiging') }}</span></li>
                                    @endforeach
                                </ul>
                                <div class="bh-flags">
                                    <span class="bh-flag {{ $c['stats'] ? 'is-on' : '' }}">Maandcijfers {{ $c['stats'] ? 'ja' : 'nee' }}</span>
                                    <span class="bh-flag {{ $c['partner'] ? 'is-on' : '' }}">Partnerplek {{ $c['partner'] ? 'interesse' : 'nee' }}</span>
                                </div>
                            </div>
                        </div>
                        @if($c['changes'])<div class="bh-note"><b>Wil aanpassen:</b> {{ $c['changes'] }}</div>@endif
                        <div class="bh-actions">
                            @if($c['status'] === 'review')
                                <form method="post" action="{{ route('beheer.claims.approve', $c['id']) }}">@csrf<button class="bh-btn bh-btn--go" type="submit">Definitief goedkeuren</button></form>
                            @endif
                            @if(in_array($c['status'], ['email', 'review']) && $c['verdict'] !== 'ok')
                                <form method="post" action="{{ route('beheer.claims.nudge', $c['id']) }}">@csrf<button class="bh-btn" type="submit">"Bijna klaar"-mail sturen</button></form>
                            @endif
                            @if($c['status'] !== 'email')
                                <form method="post" action="{{ route('beheer.claims.recheck', $c['id']) }}">@csrf<button class="bh-btn" type="submit">Checks opnieuw</button></form>
                            @endif
                            @if($c['status'] === 'rejected')
                                <form method="post" action="{{ route('beheer.claims.approve', $c['id']) }}">@csrf<button class="bh-btn" type="submit">Toch goedkeuren</button></form>
                            @elseif($c['status'] === 'approved')
                                <form method="post" action="{{ route('beheer.claims.reject', $c['id']) }}" onsubmit="return this.dataset.ok === '1' || (this.dataset.ok = '1', this.querySelector('button').textContent = 'Klik nogmaals om in te trekken', false)">@csrf<button class="bh-btn bh-btn--quiet" type="submit">Vinkje intrekken</button></form>
                            @else
                                <form method="post" action="{{ route('beheer.claims.reject', $c['id']) }}" onsubmit="return this.dataset.ok === '1' || (this.dataset.ok = '1', this.querySelector('button').textContent = 'Klik nogmaals om af te wijzen', false)">@csrf<button class="bh-btn bh-btn--quiet" type="submit">Afwijzen</button></form>
                            @endif
                        </div>
                        @if(! empty($c['log']))
                            <details class="bh-log"><summary>Geschiedenis ({{ count($c['log']) }})</summary><ul>@foreach(array_reverse($c['log']) as $l)<li>{{ $date($l['at']) }}: {{ $l['what'] }}</li>@endforeach</ul></details>
                        @endif
                    </article>
                @endforeach
            </section>
        @endforeach
    @endif

    @if($tab === 'zaken')
        <div class="bh-head">
            <h1>Zaken</h1>
            <p>Bezoek en kliks per zaakpagina, de laatste 30 dagen. Zelf geteld, zonder cookies. Dit zijn de cijfers voor je gesprek met een zaak.</p>
        </div>
        <section class="bh-section">
            <h2>Maandrapport {{ $report['label'] }}</h2>
            <div class="bh-scroll" style="padding:16px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:center">
                <span>{{ $report['targets']->count() }} geverifieerde {{ $report['targets']->count() === 1 ? 'zaak wil' : 'zaken willen' }} maandcijfers. {{ count($report['sent']) }} al verstuurd, {{ $report['todo']->count() }} te gaan.</span>
                @if($report['todo']->isNotEmpty())
                    <form method="post" action="{{ route('beheer.reports') }}">@csrf<button class="bh-btn bh-btn--go" type="submit">Verstuur {{ $report['todo']->count() }} maandrapport{{ $report['todo']->count() === 1 ? '' : 'en' }}</button></form>
                @endif
            </div>
        </section>
        <section class="bh-section">
            <h2>Per zaak ({{ $shopStats->count() }} met bezoek)</h2>
            @if($shopStats->isEmpty())
                <div class="bh-empty">Nog geen bezoek gemeten.</div>
            @else
                <div class="bh-scroll"><table class="bh-table">
                    <thead><tr><th>Zaak</th><th class="num">Bekeken</th><th class="num">Op kaart</th><th class="num">Website</th><th class="num">Route</th><th class="num">Bellen</th><th class="num">Claims</th></tr></thead>
                    <tbody>
                    @foreach($shopStats->take(100) as $key => $r)
                        @php($s = $shopNames[$key] ?? null)
                        <tr>
                            <td>@if($s)<a href="{{ \App\Support\PlatformData::shopUrl($s) }}" target="_blank" rel="noopener">{{ $s['name'] }}</a>, {{ $s['city'] }}@else {{ $key }} @endif @if(isset($verified[$key]))<span class="bh-tick" title="Geverifieerd">✓</span>@endif</td>
                            <td class="num"><b>{{ $r['view'] }}</b></td><td class="num">{{ $r['map'] }}</td><td class="num">{{ $r['website'] }}</td><td class="num">{{ $r['route'] }}</td><td class="num">{{ $r['phone'] }}</td><td class="num">{{ $r['claim'] ?: '' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
        <section class="bh-section">
            <h2>Geverifieerd ({{ count($verified) }})</h2>
            @if(empty($verified))
                <div class="bh-empty">Nog geen geverifieerde zaken.</div>
            @else
                <div class="bh-scroll"><table class="bh-table">
                    <thead><tr><th>Zaak</th><th>Contact</th><th>Sinds</th></tr></thead>
                    <tbody>@foreach($verified as $key => $v)@php($s = $shopNames[$key] ?? null)<tr><td>{{ $s['name'] ?? $key }}</td><td>{{ $v['name'] }}</td><td>{{ $date($v['at']) }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </section>
    @endif

    @if($tab === 'berichten')
        <div class="bh-head">
            <h1>Berichten</h1>
            <p>Alles wat via de formulieren binnenkwam. Ook als de mail naar hello@ mislukte, staat het hier. Bewaard tot 12 maanden.</p>
        </div>
        <section class="bh-section">
            <h2>Contact en meldingen ({{ $messages->count() }})</h2>
            @if($messages->isEmpty())
                <div class="bh-empty">Nog geen berichten sinds het beheer er is. Oudere berichten staan in hello@rev-race.nl.</div>
            @else
                <div class="bh-scroll"><table class="bh-table">
                    <thead><tr><th>Wanneer</th><th>Soort</th><th>Van</th><th>Bericht</th><th>Mail</th></tr></thead>
                    <tbody>
                    @foreach($messages as $m)
                        <tr>
                            <td style="white-space:nowrap">{{ $date($m['created_at'] ?? null) }}</td>
                            <td>{{ ucfirst($m['type'] ?? '') }}</td>
                            <td>{{ $m['name'] ?? '' }}@if(! empty($m['email']))<br><a href="mailto:{{ $m['email'] }}">{{ $m['email'] }}</a>@endif @if(! empty($m['shop']))<br><span style="color:var(--ink-60)">{{ $m['shop'] }}</span>@endif</td>
                            <td class="msg">{{ $m['message'] ?? '' }}</td>
                            <td>{!! ($m['mailed'] ?? true) ? '<span class="bh-tick">✓</span>' : '<b style="color:var(--bad)">mislukt</b>' !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
        <section class="bh-section">
            <h2>Partneraanmeldingen ({{ $partners->count() }})</h2>
            @if($partners->isEmpty())
                <div class="bh-empty">Nog geen aanmeldingen.</div>
            @else
                <div class="bh-scroll"><table class="bh-table">
                    <thead><tr><th>Wanneer</th><th>Bedrijf</th><th>Contact</th><th>Categorie</th><th>Bericht</th></tr></thead>
                    <tbody>@foreach($partners as $p)<tr><td style="white-space:nowrap">{{ $p->created_at?->timezone('Europe/Amsterdam')->format('j-n-Y H:i') }}</td><td>{{ $p->company_name }}@if($p->website_url)<br><a href="{{ $p->website_url }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', $p->website_url) }}</a>@endif</td><td>{{ $p->contact_name }}<br><a href="mailto:{{ $p->email }}">{{ $p->email }}</a>{{ $p->phone ? ' · ' . $p->phone : '' }}</td><td>{{ $p->category }}</td><td class="msg">{{ $p->message }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </section>
        <section class="bh-section">
            <h2>Meldingen over motoren ({{ $reports->count() }})</h2>
            @if($reports->isEmpty())
                <div class="bh-empty">Geen meldingen.</div>
            @else
                <div class="bh-scroll"><table class="bh-table">
                    <thead><tr><th>Wanneer</th><th>Motor</th><th>Melding</th><th>Van</th></tr></thead>
                    <tbody>@foreach($reports as $r)<tr><td style="white-space:nowrap">{{ $r->created_at?->timezone('Europe/Amsterdam')->format('j-n-Y H:i') }}</td><td>{{ $r->motor ? $r->motor->brand . ' ' . $r->motor->model : '#' . $r->motor_id }}</td><td class="msg">{{ $r->message }}</td><td>{{ $r->reporter_email }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </section>
    @endif

    @if($tab === 'cijfers')
        <div class="bh-head">
            <h1>Cijfers en AI</h1>
            <p>Kliks naar partners, rijschoolaanvragen ({{ $leadCount }}), uitgaande kliks en het AI-verbruik. Bedragen in dollars, want OpenAI rekent in dollars.</p>
        </div>
        <div class="bh-legacy">
            @include('partials.ai-usage-body', $ai)
        </div>
    @endif
</main>
@endsection
