@extends('beheer.layout')
@section('title', $tabs[$tab] ?? 'Meer')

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
            <a class="bh-brand" href="{{ route('beheer.app') }}">@include('partials.brand-icon', ['dark' => true])Rev<span>Race</span><small>beheer</small></a>
            @if($tab !== 'overzicht')<span class="bh-title">{{ $tab === 'meer' ? 'Meer' : ($tabs[$tab] ?? '') }}</span>@endif
            <a class="bh-burger" href="{{ route('beheer.index', ['tab' => 'meer']) }}" role="button" data-menu-btn aria-label="Menu openen" aria-expanded="false" aria-controls="bh-menu"><span></span><span></span><span></span>@if($waiting + $partnersPending)<i class="bh-count">{{ $waiting + $partnersPending }}</i>@endif</a>
            <div class="bh-user">
                <span>{{ $beheerUser['name'] ?? $beheerUser['email'] }}</span>
                <a href="{{ route('home') }}" style="color:var(--paper-60)">Naar de site</a>
                <form method="post" action="{{ route('beheer.logout') }}">@csrf<button type="submit">Uitloggen</button></form>
            </div>
        </div>
        <nav class="bh-tabs" aria-label="Onderdelen">
            @foreach($tabs as $key => $label)
                <a class="bh-tab" href="{{ route('beheer.index', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}@if($key === 'claims' && $waiting)<span class="bh-count" aria-label="{{ $waiting }} te beoordelen">{{ $waiting }}</span>@endif @if($key === 'leads' && $leadsNew)<span class="bh-count" aria-label="{{ $leadsNew }} nieuwe leads">{{ $leadsNew }}</span>@endif @if($key === 'reacties' && $tiktokDrafts)<span class="bh-count" aria-label="{{ $tiktokDrafts }} te doen">{{ $tiktokDrafts }}</span>@endif @if($key === 'rijscholen' && $partnersPending)<span class="bh-count" aria-label="{{ $partnersPending }} aanmeldingen">{{ $partnersPending }}</span>@endif</a>
            @endforeach
        </nav>
    </div>
</header>

@include('beheer._menu')
<nav class="bh-bottom" aria-label="Snel naar">
    @php($ic = ['overzicht' => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5 10v10h14V10"/>', 'bezoekers' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', 'zoekverkeer' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>', 'reacties' => '<path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.1-4.6A8 8 0 1 1 21 12Z"/>', 'leads' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M17 11h5M19.5 8.5v5"/>'])
    @foreach(['overzicht' => 'Home', 'bezoekers' => 'Bezoekers', 'zoekverkeer' => 'Google', 'reacties' => 'Socials', 'leads' => 'Leads'] as $key => $label)
        <a href="{{ $key === 'overzicht' ? route('beheer.app') : route('beheer.index', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ic[$key] !!}</svg>
            {{ $label }}
            @if($key === 'reacties' && $tiktokDrafts)<span class="bh-count" aria-label="{{ $tiktokDrafts }} te doen">{{ $tiktokDrafts }}</span>@endif
            @if($key === 'leads' && $leadsNew)<span class="bh-count" aria-label="{{ $leadsNew }} nieuw">{{ $leadsNew }}</span>@endif
        </a>
    @endforeach
</nav>

<main class="bh-main" data-tab="{{ $tab }}">
    @if(session('status'))<div class="bh-flash" role="status">{{ session('status') }}</div>@endif

    @if($tab === 'overzicht')
        <div class="bh-head">
            @php($h = (int) now('Europe/Amsterdam')->format('G'))
            <h1>{{ $h < 12 ? 'Goedemorgen' : ($h < 18 ? 'Goedemiddag' : 'Goedenavond') }}{{ ! empty($beheerUser['name']) ? ', ' . explode(' ', $beheerUser['name'])[0] : '' }}</h1>
            <p>Wat er binnenkwam en wat op je wacht.</p>
        </div>
        @if($socialError)<a class="bh-flash bh-flash--warn" href="{{ route('beheer.index', ['tab' => 'reacties', 'deel' => 'status']) }}">De social-agent staat stil. Bekijk waarom</a>@endif
        <div class="bh-tiles">
            <a class="bh-tile {{ $tiktokDrafts ? 'is-hot' : '' }}" href="{{ route('beheer.index', ['tab' => 'reacties']) }}">
                <span class="bh-tile__k">Socials</span>
                <b>{{ $tiktokDrafts }}</b>
                <span>te doen · {{ \App\Support\TikTokQueue::today('posted_at') }} geplaatst vandaag</span>
                <span class="bh-tile__st"><i class="ap-dot" data-k="{{ $agent['requested'] && ! $agent['busy'] ? 'requested' : $agent['key'] }}" aria-hidden="true"></i>Agent: {{ mb_strtolower($agent['label']) }}</span>
            </a>
            <a class="bh-tile" href="{{ route('beheer.index', ['tab' => 'bezoekers']) }}">
                <span class="bh-tile__k">Bezoekers</span>
                <b>{{ $ga ? number_format($ga['tot']['users'], 0, ',', '.') : '-' }}</b>
                <span>{{ $ga ? 'in 28 dagen' : 'nog geen cijfers' }}</span>
                @if($ga)<span class="bh-tile__st">{{ number_format($ga['tot']['views'], 0, ',', '.') }} pagina's bekeken</span>@endif
            </a>
            <a class="bh-tile" href="{{ route('beheer.index', ['tab' => 'zoekverkeer']) }}">
                <span class="bh-tile__k">Google</span>
                <b>{{ $gsc ? number_format($gsc['tot']['clicks'], 0, ',', '.') : '-' }}</b>
                <span>{{ $gsc ? 'kliks in 28 dagen' : 'nog geen cijfers' }}</span>
                @if($gsc)<span class="bh-tile__st">{{ number_format($gsc['tot']['impressions'], 0, ',', '.') }} keer gezien</span>@endif
            </a>
            <a class="bh-tile {{ $leadsNew ? 'is-hot' : '' }}" href="{{ route('beheer.index', ['tab' => 'leads']) }}">
                <span class="bh-tile__k">Leads</span>
                <b>{{ $leadsNew }}</b>
                <span>nieuwe rijschoolleads</span>
                <span class="bh-tile__st">{{ $partnersPending }} partneraanmelding{{ $partnersPending === 1 ? '' : 'en' }}</span>
            </a>
        </div>
        <div class="bh-stats">
            <a class="bh-stat {{ $waiting ? 'is-hot' : '' }}" href="{{ route('beheer.index', ['tab' => 'claims']) }}"><span>Claims</span><b>{{ $waiting }}</b><span>te beoordelen</span></a>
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


    @if($tab === 'leads')
        <div class="bh-head">
            <h1>Leads</h1>
            <p>Aanvragen voor een motorrijschool. Elke lead gaat exclusief naar één rijschoolpartner, voor € {{ config('leads.price') }}; de eerste lead per rijschool is gratis. Reageert een school niet binnen {{ config('leads.reassign_hours') }} uur, dan mag de lead naar de volgende.</p>
        </div>
        @if($revenue->isNotEmpty())
            <section class="bh-section">
                <h2>Opbrengst per maand</h2>
                <div class="bh-scroll"><table class="bh-table"><thead><tr><th>Maand</th><th class="num">Doorgestuurd</th><th class="num">Betaald</th><th class="num">Omzet</th></tr></thead><tbody>
                    @foreach($revenue as $m => $r)<tr><td>{{ \Illuminate\Support\Carbon::parse($m . '-01')->locale('nl')->translatedFormat('F Y') }}</td><td class="num">{{ $r['count'] }}</td><td class="num">{{ $r['paid'] }}</td><td class="num"><b>€ {{ number_format($r['sum'], 0, ',', '.') }}</b></td></tr>@endforeach
                </tbody></table></div>
            </section>
        @endif
        <section class="bh-section">
            <h2>Alle leads ({{ $leads->count() }})</h2>
            @forelse($leads as $l)
                <article class="bh-claim {{ ['new' => 'is-check', 'sent' => 'is-ok', 'nomatch' => 'is-incomplete', 'withdrawn' => ''][$l['status']] ?? '' }}">
                    <div class="bh-claim__top">
                        <div>
                            <h3>{{ $l['name'] }} · {{ $l['postcode'] }}{{ ! empty($l['city']) ? ' ' . $l['city'] : '' }}</h3>
                            <div class="bh-claim__meta">{{ config('leads.licence')[$l['licence']] ?? $l['licence'] }} · {{ config('leads.start')[$l['start']] ?? $l['start'] }} · via {{ $l['source'] ?: '-' }} · {{ $date($l['created_at']) }}</div>
                        </div>
                        <span class="bh-pill is-{{ ['new' => 'check', 'sent' => 'ok', 'nomatch' => 'incomplete', 'withdrawn' => 'rejected'][$l['status']] ?? 'email' }}">{{ \App\Support\LeadBook::STATUSES[$l['status']] ?? $l['status'] }}</span>
                    </div>
                    <div class="bh-claim__grid">
                        <dl class="bh-dl">
                            <dt>E-mail</dt><dd><a href="mailto:{{ $l['email'] }}">{{ $l['email'] }}</a></dd>
                            <dt>Telefoon</dt><dd>{{ $l['phone'] ?: '-' }}</dd>
                            @if(! empty($l['school_name']))
                                <dt>Gekozen school</dt><dd><b>{{ $l['school_name'] }}</b>@php($nLeads = \App\Support\DrivingSchools::status($l['school'])['leads'] ?? 0)@if($nLeads) · {{ $nLeads }}e aanvraag @endif{{ \App\Support\DrivingSchools::partner($l['school']) ? ' · partner' : ' · geen partner' }}</dd>
                                <dt>Concept</dt><dd>@if(! empty($l['draft']['ok']))<span class="bh-tick">✓ klaar in Concepten</span> aan {{ $l['draft']['to'] ?: 'jezelf (geen mailadres, bellen)' }}@else<b style="color:var(--bad)">niet gelukt, mail zelf</b>@endif</dd>
                            @endif
                            @foreach($l['assignments'] ?? [] as $a)<dt>Doorgestuurd</dt><dd>{{ $a['name'] }}, {{ $date($a['at']) }}, {{ $a['price'] ? '€ ' . $a['price'] : 'gratis' }}</dd>@endforeach
                        </dl>
                        <div style="display:grid;gap:10px;min-width:0">
                            @if($l['partners']->isNotEmpty())
                                <b style="font:700 13.5px var(--font-display)">Partners in de buurt</b>
                                @foreach($l['partners'] as $p)
                                    <form method="post" action="{{ route('beheer.leads.send', [$l['id'], $p['id']]) }}" style="margin:0">@csrf<button class="bh-btn {{ $loop->first && $l['status'] === 'new' ? 'bh-btn--go' : '' }}" type="submit" style="width:100%;justify-content:space-between">Naar {{ $p['name'] }} <small style="opacity:.75;font-weight:500">{{ round($p['km']) }} km · {{ \App\Support\SchoolPartners::nextPrice($p) ? '€ ' . \App\Support\SchoolPartners::nextPrice($p) : 'gratis' }}{{ $p['premium'] ? ' · premium' : '' }}</small></button></form>
                                @endforeach
                            @else
                                <p style="margin:0;color:var(--ink-60);font-size:14px">Nog geen rijschoolpartner in de buurt. Benader een van deze scholen met deze lead als voorbeeld:</p>
                            @endif
                            @if($l['nearby']->isNotEmpty())
                                <ul class="bh-checks">
                                    @foreach($l['nearby'] as $n)<li style="grid-template-columns:minmax(0,1fr) auto"><span><a href="{{ $n['cbr_url'] }}" target="_blank" rel="noopener">{{ $n['name'] }}</a>, {{ $n['city'] }} ({{ round($n['km']) }} km){{ ! empty($n['phone']) ? ' · ' . $n['phone'] : '' }}</span><span>@if(! empty($n['motor']['AVD']['pass']))AVD {{ round($n['motor']['AVD']['pass'] * 100) }}%@endif</span></li>@endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                    <div class="bh-actions">
                        @if(! empty($l['school']) && ! \App\Support\DrivingSchools::partner($l['school']))
                            @if(\App\Support\DrivingSchools::isRemoved($l['school']))
                                <span class="bh-pill is-rejected">Van de site gehaald</span>
                            @else
                                <form method="post" action="{{ route('beheer.schools.listing', $l['school']) }}" onsubmit="return confirm('{{ addslashes($l['school_name']) }} uit de rijschoolvinder halen?')">@csrf<input type="hidden" name="action" value="remove"><button class="bh-btn bh-btn--quiet" type="submit">Niet betaald: van de site halen</button></form>
                            @endif
                        @endif
                        @foreach(['nomatch' => 'Geen match', 'withdrawn' => 'Ingetrokken', 'new' => 'Terug naar nieuw'] as $st => $lab)
                            @if($l['status'] !== $st)<form method="post" action="{{ route('beheer.leads.status', $l['id']) }}">@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="bh-btn bh-btn--quiet" type="submit">{{ $lab }}</button></form>@endif
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="bh-empty">Nog geen leads. Ze komen binnen via het formulier op onder meer /motorrijbewijs en /motorrijschool.</div>
            @endforelse
        </section>
    @endif

    @if($tab === 'meer')
        <div class="bh-head"><h1>Meer</h1></div>
        <div class="bh-more">
            <a href="{{ route('beheer.index', ['tab' => 'rijscholen']) }}">Rijscholen <small>{{ $partnersPending ? $partnersPending . ' aanmelding' . ($partnersPending === 1 ? '' : 'en') : 'partners en vinder' }}</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'claims']) }}">Claims <small>{{ $waiting ? $waiting . ' te beoordelen' : 'zaken claimen' }}</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'zaken']) }}">Zaken <small>{{ count($verified) }} geverifieerd</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'berichten']) }}">Berichten <small>{{ $messageCount }}</small></a>
            <div class="bh-more__group">
                <a href="{{ route('home') }}">Naar de site <small>rev-race.nl</small></a>
                <form method="post" action="{{ route('beheer.logout') }}" style="margin:0">@csrf<button type="submit" class="is-out">Uitloggen <small>{{ $beheerUser['email'] ?? '' }}</small></button></form>
            </div>
        </div>
    @endif

    @if($tab === 'bezoekers')
        @include('beheer._bezoekers')
    @endif

    @if($tab === 'zoekverkeer')
        @include('beheer._zoekverkeer')
    @endif

    @if($tab === 'reacties')
        @if($part === 'voorstellen')
            @include('beheer._reacties')
        @else
            @include('beheer._agentcijfers')
        @endif
    @endif

    @if($tab === 'rijscholen')
        <div class="bh-head">
            <h1>Rijscholen</h1>
            <p>Rijscholen die leads willen afnemen. Aanmelden kan via <a href="{{ route('schools.join') }}" target="_blank" rel="noopener">/voor-rijscholen</a>. Activeer een school pas als je de gegevens hebt gecontroleerd; premium geeft een uitgelichte plek in de rijschoolvinder (maandbedrag, zelf factureren).</p>
        </div>
        <section class="bh-section">
            @forelse($schoolPartners as $p)
                <article class="bh-claim {{ ['active' => 'is-ok', 'pending' => 'is-check', 'paused' => ''][$p['status']] ?? '' }}">
                    <div class="bh-claim__top">
                        <div><h3>{{ $p['name'] }}</h3><div class="bh-claim__meta">{{ ! empty($p['city']) ? $p['city'] . ' · ' : '' }}werkgebied {{ $p['radius_km'] ?? config('leads.default_radius_km') }} km · aangemeld {{ $date($p['created_at']) }}</div></div>
                        <span class="bh-pill is-{{ ['active' => 'ok', 'pending' => 'check', 'paused' => 'rejected'][$p['status']] ?? 'email' }}">{{ ['active' => 'Actief', 'pending' => 'Aangemeld', 'paused' => 'Gepauzeerd'][$p['status']] ?? $p['status'] }}{{ ! empty($p['premium']) ? ' · premium' : '' }}</span>
                    </div>
                    <dl class="bh-dl">
                        <dt>Contact</dt><dd>{{ $p['contact'] ?? '-' }} · <a href="mailto:{{ $p['email'] }}">{{ $p['email'] }}</a> · {{ $p['phone'] ?? '-' }}</dd>
                        <dt>Rijschoolnummer</dt><dd>{{ $p['rijschoolnummer'] ?? '-' }} {!! ! empty($p['cbr_match']) ? '<span class="bh-tick">✓ gevonden bij CBR</span>' : '<b style="color:var(--bad)">niet gevonden bij CBR</b>' !!}</dd>
                        <dt>KvK</dt><dd>{{ $p['kvk'] ?? '-' }}</dd>
                        <dt>Leads</dt><dd>{{ $p['leads_received'] ?? 0 }} ontvangen, volgende {{ \App\Support\SchoolPartners::nextPrice($p) ? '€ ' . \App\Support\SchoolPartners::nextPrice($p) : 'gratis' }}</dd>
                    </dl>
                    <div class="bh-actions">
                        @if($p['status'] !== 'active')<form method="post" action="{{ route('beheer.partners.update', $p['id']) }}">@csrf<input type="hidden" name="action" value="activate"><button class="bh-btn bh-btn--go" type="submit">Activeren</button></form>@endif
                        <form method="post" action="{{ route('beheer.partners.update', $p['id']) }}">@csrf<input type="hidden" name="action" value="premium"><button class="bh-btn" type="submit">{{ ! empty($p['premium']) ? 'Premium uitzetten' : 'Premium aanzetten' }}</button></form>
                        @if($p['status'] === 'active')<form method="post" action="{{ route('beheer.partners.update', $p['id']) }}">@csrf<input type="hidden" name="action" value="pause"><button class="bh-btn bh-btn--quiet" type="submit">Pauzeren</button></form>@endif
                    </div>
                </article>
            @empty
                <div class="bh-empty">Nog geen rijscholen aangemeld. Stuur rijscholen naar /voor-rijscholen.</div>
            @endforelse
        </section>
        @if($removedSchools->isNotEmpty())
            <section class="bh-section">
                <h2>Van de site gehaald ({{ $removedSchools->count() }})</h2>
                <ul class="bh-checks">
                    @foreach($removedSchools as $r)<li style="grid-template-columns:minmax(0,1fr) auto"><span>{{ $r['name'] }}, {{ $r['city'] }}</span><form method="post" action="{{ route('beheer.schools.listing', $r['rijschoolnummer']) }}" style="margin:0">@csrf<input type="hidden" name="action" value="restore"><button class="bh-btn bh-btn--quiet" type="submit">Terugzetten</button></form></li>@endforeach
                </ul>
            </section>
        @endif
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
                                <form method="post" action="{{ route('beheer.claims.premium', $c['id']) }}">@csrf<button class="bh-btn" type="submit">{{ \App\Support\VerifiedShops::isPremium($c['shop']) ? 'Premium uitzetten' : 'Premium aanzetten (€ ' . config('leads.premium_price') . '/mnd)' }}</button></form>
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
