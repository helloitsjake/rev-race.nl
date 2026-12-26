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
    // Leesbare tijd: vandaag en gisteren bij naam, het jaar alleen als het een ander jaar is.
    $when = function ($at) {
        if (! $at) {
            return '';
        }
        $c = \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Amsterdam')->locale('nl');
        $now = now('Europe/Amsterdam');

        return $c->isSameDay($now) ? 'vandaag ' . $c->format('H:i') : ($c->isSameDay($now->copy()->subDay()) ? 'gisteren ' . $c->format('H:i') : $c->translatedFormat($c->year === $now->year ? 'j M' : 'j M Y'));
    };
    $tel = fn ($nr) => preg_replace('/[^0-9+]/', '', (string) $nr);
@endphp

@section('body')
<header class="bh-top">
    <div class="bh-top__in">
        <div class="bh-top__row">
            <a class="bh-brand" href="{{ route('beheer.app') }}">@include('partials.brand-icon', ['dark' => true])Rev<span>Race</span><small>beheer</small></a>
            @if($tab !== 'overzicht')<span class="bh-title">{{ $tab === 'meer' ? 'Meer' : ($tabs[$tab] ?? '') }}</span>@endif
            <a class="bh-burger" href="{{ route('beheer.index', ['tab' => 'meer']) }}" role="button" data-menu-btn aria-label="Menu openen{{ $waiting + $partnersPending + $messagesOpen ? ', er staat iets te doen' : '' }}" aria-expanded="false" aria-controls="bh-menu"><span></span><span></span><span></span>@if($waiting + $partnersPending + $messagesOpen)<i class="bh-burger__dot"></i>@endif</a>
            <div class="bh-user">
                <span>{{ $beheerUser['name'] ?? $beheerUser['email'] }}</span>
                <a href="{{ route('home') }}" style="color:var(--paper-60)">Naar de site</a>
                <form method="post" action="{{ route('beheer.logout') }}">@csrf<button type="submit">Uitloggen</button></form>
            </div>
        </div>
        <nav class="bh-tabs" aria-label="Onderdelen">
            @foreach($tabs as $key => $label)
                <a class="bh-tab" href="{{ route('beheer.index', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}@if($key === 'claims' && $waiting)<span class="bh-count" aria-label="{{ $waiting }} te beoordelen">{{ $waiting }}</span>@endif @if($key === 'leads' && $leadsNew)<span class="bh-count" aria-label="{{ $leadsNew }} nieuwe leads">{{ $leadsNew }}</span>@endif @if($key === 'reacties' && $tiktokDrafts)<span class="bh-count" aria-label="{{ $tiktokDrafts }} te doen">{{ $tiktokDrafts }}</span>@endif @if($key === 'rijscholen' && $partnersPending)<span class="bh-count" aria-label="{{ $partnersPending }} aanmeldingen">{{ $partnersPending }}</span>@endif @if($key === 'berichten' && $messagesOpen)<span class="bh-count" aria-label="{{ $messagesOpen }} open">{{ $messagesOpen }}</span>@endif</a>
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
        @include('beheer._home')
    @endif


    @if($tab === 'leads')
        <div class="bh-head">
            <h1>Leads</h1>
            <p>Aanvragen voor een motorrijschool. Elke lead gaat naar één rijschool.</p>
            <details class="bh-how"><summary>Hoe werkt dit?</summary><p>Een losse aanvraag kost € {{ config('leads.price') }}, de eerste per rijschool is gratis. Een Rijschool Partner heeft {{ config('leads.plans.school.included') }} aanvragen per maand inbegrepen. Reageert een school niet binnen {{ config('leads.reassign_hours') }} uur, dan mag de lead naar de volgende.</p></details>
        </div>
        <section class="bh-section">
            <h2>Alle leads ({{ $leads->count() }})</h2>
            @forelse($leads as $l)
                <article class="bh-claim {{ ['new' => 'is-check', 'sent' => 'is-ok', 'nomatch' => 'is-incomplete', 'withdrawn' => ''][$l['status']] ?? '' }}">
                    <div class="bh-claim__top">
                        <div>
                            <h3>{{ $l['name'] }}</h3>
                            <div class="bh-claim__meta">{{ $l['postcode'] }}{{ ! empty($l['city']) ? ' ' . $l['city'] : '' }}, {{ $when($l['created_at']) }}</div>
                        </div>
                        <span class="bh-pill is-{{ ['new' => 'check', 'sent' => 'ok', 'nomatch' => 'incomplete', 'withdrawn' => 'rejected'][$l['status']] ?? 'email' }}">{{ \App\Support\LeadBook::STATUSES[$l['status']] ?? $l['status'] }}</span>
                    </div>
                    <div class="bh-quick">
                        @if($l['phone'])<a class="bh-btn" href="tel:{{ $tel($l['phone']) }}">Bellen</a>@endif
                        <a class="bh-btn" href="mailto:{{ $l['email'] }}">Mailen</a>
                    </div>
                    <div class="bh-claim__grid">
                        <dl class="bh-dl">
                            <dt>Rijbewijs</dt><dd>{{ config('leads.licence')[$l['licence']] ?? $l['licence'] }}</dd>
                            <dt>Start</dt><dd>{{ config('leads.start')[$l['start']] ?? $l['start'] }}</dd>
                            <dt>E-mail</dt><dd>{{ $l['email'] }}</dd>
                            <dt>Telefoon</dt><dd>{{ $l['phone'] ?: '-' }}</dd>
                            <dt>Via</dt><dd>{{ $l['source'] ?: '-' }}</dd>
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
                                    <form method="post" action="{{ route('beheer.leads.send', [$l['id'], $p['id']]) }}" style="margin:0" data-confirm="Tik nogmaals om te versturen">@csrf<button class="bh-btn {{ $loop->first && $l['status'] === 'new' ? 'bh-btn--go' : '' }}" type="submit" style="width:100%;justify-content:space-between">Naar {{ $p['name'] }} <small style="opacity:.75;font-weight:500">{{ round($p['km']) }} km · {{ \App\Support\SchoolPartners::nextPrice($p) ? '€ ' . \App\Support\SchoolPartners::nextPrice($p) : 'gratis' }}{{ $p['premium'] ? ' · premium' : '' }}</small></button></form>
                                @endforeach
                            @else
                                <p style="margin:0;color:var(--ink-60);font-size:14px">Nog geen rijschoolpartner in de buurt. Benader een van deze scholen met deze lead als voorbeeld:</p>
                            @endif
                            @if($l['nearby']->isNotEmpty())
                                <ul class="bh-checks">
                                    @foreach($l['nearby'] as $n)<li class="bh-near"><span><a href="{{ $n['cbr_url'] }}" target="_blank" rel="noopener">{{ $n['name'] }}</a><small>{{ $n['city'] }}, {{ round($n['km']) }} km{{ ! empty($n['motor']['AVD']['pass']) ? ', ' . round($n['motor']['AVD']['pass'] * 100) . '% slaagt (AVD)' : '' }}</small></span>@if(! empty($n['phone']))<a class="bh-btn" href="tel:{{ $tel($n['phone']) }}" aria-label="{{ $n['name'] }} bellen">Bellen</a>@endif</li>@endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                    <div class="bh-actions">
                        @if(! empty($l['school']) && ! \App\Support\DrivingSchools::partner($l['school']))
                            @if(! \App\Support\DrivingSchools::acceptsLeads($l['school']))
                                <span class="bh-pill is-rejected">Krijgt geen aanvragen meer</span>
                            @else
                                <form method="post" action="{{ route('beheer.schools.listing', $l['school']) }}" data-confirm="Tik nogmaals: geen aanvragen meer">@csrf<input type="hidden" name="action" value="remove"><button class="bh-btn bh-btn--quiet" type="submit">Niet betaald: geen aanvragen meer</button></form>
                            @endif
                        @endif
                        @foreach(['nomatch' => 'Geen match', 'withdrawn' => 'Ingetrokken', 'new' => 'Terug naar nieuw'] as $st => $lab)
                            @if($l['status'] !== $st)<form method="post" action="{{ route('beheer.leads.status', $l['id']) }}" @if($st === 'withdrawn') data-confirm="Tik nogmaals: ingetrokken" @endif>@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="bh-btn bh-btn--quiet" type="submit">{{ $lab }}</button></form>@endif
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="bh-empty">Nog geen leads. Ze komen binnen via het formulier op onder meer /motorrijbewijs en /motorrijschool.</div>
            @endforelse
        </section>
        @if($revenue->isNotEmpty())
            <section class="bh-section">
                <h2>Opbrengst per maand</h2>
                <div class="bh-scroll"><table class="bh-table"><thead><tr><th>Maand</th><th class="num">Doorgestuurd</th><th class="num">Betaald</th><th class="num">Omzet</th></tr></thead><tbody>
                    @foreach($revenue as $m => $r)<tr><td>{{ \Illuminate\Support\Carbon::parse($m . '-01')->locale('nl')->translatedFormat('F Y') }}</td><td class="num">{{ $r['count'] }}</td><td class="num">{{ $r['paid'] }}</td><td class="num"><b>€ {{ number_format($r['sum'], 0, ',', '.') }}</b></td></tr>@endforeach
                </tbody></table></div>
            </section>
        @endif
        @if($oldLeads->isNotEmpty())
            <details class="bh-fold"><summary>{{ $oldLeads->count() }} oudere {{ $oldLeads->count() === 1 ? 'aanvraag' : 'aanvragen' }}, van voor 9 december</summary>
                <div class="bh-list">@foreach($oldLeads as $o)<div class="bh-item"><span class="bh-item__t"><b>{{ $o['name'] }}, {{ $o['postcode'] ?? '' }}</b><small><a href="mailto:{{ $o['email'] }}">{{ $o['email'] }}</a>{{ ! empty($o['phone']) ? ', ' . $o['phone'] : '' }}</small></span><small class="bh-item__at">{{ $when($o['created_at'] ?? null) }}</small></div>@endforeach</div>
            </details>
        @endif
    @endif

    @if($tab === 'meer')
        <div class="bh-head"><h1>Meer</h1></div>
        <div class="bh-more">
            <a href="{{ route('beheer.index', ['tab' => 'doorkliks']) }}">Doorkliks <small>naar andere sites</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'cijfers']) }}">AI-kosten <small>verbruik op de site</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'rijscholen']) }}">Rijscholen <small>{{ $partnersPending ? $partnersPending . ' aanmelding' . ($partnersPending === 1 ? '' : 'en') : 'partners en vinder' }}</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'claims']) }}">Claims <small>{{ $waiting ? $waiting . ' te beoordelen' : 'zaken claimen' }}</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'zaken']) }}">Motorzaken <small>{{ count($verified) }} geverifieerd</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'facturen']) }}">Facturen <small>abonnementen en aanvragen</small></a>
            <a href="{{ route('beheer.index', ['tab' => 'berichten']) }}">Berichten <small>{{ $messagesOpen }} open</small></a>
            <div class="bh-more__group">
                <a href="{{ route('home') }}">Naar de site <small>rev-race.nl</small></a>
                <form method="post" action="{{ route('beheer.logout') }}" style="margin:0">@csrf<button type="submit" class="is-out">Uitloggen <small>{{ $beheerUser['email'] ?? '' }}</small></button></form>
            </div>
        </div>
    @endif

    @if($tab === 'doorkliks')
        @include('beheer._doorkliks')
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
            <p>Rijscholen die leads willen afnemen. Controleer de gegevens voor je een school activeert.</p>
            <details class="bh-how"><summary>Hoe werkt dit?</summary><p>Aanmelden kan via <a href="{{ route('schools.join') }}" target="_blank" rel="noopener">/voor-rijscholen</a>. Rijschool Partner geeft de bovenste plek, de badge en {{ config('leads.plans.school.included') }} aanvragen per maand. De eerste {{ config('leads.plans.school.intro_slots') }} scholen betalen {{ \App\Support\Plans::eur(config('leads.plans.school.intro_price')) }} per maand (nog {{ \App\Support\Plans::introLeft('school') }} plekken), daarna {{ \App\Support\Plans::eur(config('leads.plans.school.price')) }}. Je factureert zelf; het overzicht staat onder Facturen.</p></details>
        </div>
        <section class="bh-section">
            <h2>Aangemeld ({{ count($schoolPartners) }})</h2>
            @forelse($schoolPartners as $p)
                <article class="bh-claim {{ ['active' => 'is-ok', 'pending' => 'is-check', 'paused' => ''][$p['status']] ?? '' }}">
                    <div class="bh-claim__top">
                        <div><h3>{{ $p['name'] }}</h3><div class="bh-claim__meta">{{ ! empty($p['city']) ? $p['city'] . ', ' : '' }}werkgebied {{ $p['radius_km'] ?? config('leads.default_radius_km') }} km, aangemeld {{ $when($p['created_at']) }}</div></div>
                        <span class="bh-pill is-{{ ['active' => 'ok', 'pending' => 'check', 'paused' => 'rejected'][$p['status']] ?? 'email' }}">{{ ['active' => 'Actief', 'pending' => 'Aangemeld', 'paused' => 'Gepauzeerd'][$p['status']] ?? $p['status'] }}{{ ! empty($p['premium']) ? ' · Partner ' . \App\Support\Plans::eur((int) ($p['plan_price'] ?? 0)) : ' · per aanvraag' }}</span>
                    </div>
                    <div class="bh-quick">
                        @if(! empty($p['phone']))<a class="bh-btn" href="tel:{{ $tel($p['phone']) }}">Bellen</a>@endif
                        <a class="bh-btn" href="mailto:{{ $p['email'] }}">Mailen</a>
                    </div>
                    <dl class="bh-dl">
                        <dt>Contact</dt><dd>{{ $p['contact'] ?? '-' }}</dd>
                        <dt>E-mail</dt><dd>{{ $p['email'] }}</dd>
                        <dt>Telefoon</dt><dd>{{ $p['phone'] ?? '-' }}</dd>
                        <dt>CBR-nummer</dt><dd>{{ $p['rijschoolnummer'] ?? '-' }} {!! ! empty($p['cbr_match']) ? '<span class="bh-tick">✓ gevonden bij CBR</span>' : '<b style="color:var(--bad)">niet gevonden bij CBR</b>' !!}</dd>
                        <dt>KvK</dt><dd>{{ $p['kvk'] ?? '-' }}</dd>
                        <dt>Leads</dt><dd>{{ $p['leads_received'] ?? 0 }} ontvangen, deze maand {{ \App\Support\SchoolPartners::leadsThisMonth($p) }}, volgende {{ \App\Support\SchoolPartners::nextPrice($p) ? '€ ' . \App\Support\SchoolPartners::nextPrice($p) : (! empty($p['premium']) ? 'inbegrepen' : 'gratis') }}</dd>
                        @if($p['status'] === 'active')<dt>Overzicht</dt><dd><a href="{{ \App\Support\PartnerAccess::url('school', $p['id']) }}" target="_blank" rel="noopener">privélink voor de school</a> <small style="color:var(--ink-60)">(stuur mee in je mail)</small></dd>@endif
                    </dl>
                    <div class="bh-actions">
                        @if($p['status'] !== 'active')<form method="post" action="{{ route('beheer.partners.update', $p['id']) }}">@csrf<input type="hidden" name="action" value="activate"><button class="bh-btn bh-btn--go" type="submit">Activeren</button></form>@endif
                        <form method="post" action="{{ route('beheer.partners.update', $p['id']) }}">@csrf<input type="hidden" name="action" value="premium"><button class="bh-btn" type="submit">{{ ! empty($p['premium']) ? 'Partner uitzetten' : 'Partner aanzetten (' . \App\Support\Plans::eur(\App\Support\Plans::currentPrice('school')) . '/mnd)' }}</button></form>
                        @if($p['status'] === 'active')<form method="post" action="{{ route('beheer.partners.update', $p['id']) }}">@csrf<input type="hidden" name="action" value="pause"><button class="bh-btn bh-btn--quiet" type="submit">Pauzeren</button></form>@endif
                    </div>
                </article>
            @empty
                <div class="bh-empty">Nog geen rijscholen aangemeld. Stuur rijscholen naar /voor-rijscholen.</div>
            @endforelse
        </section>
        @if($removedSchools->isNotEmpty())
            <section class="bh-section">
                <h2>Geen aanvragen meer ({{ $removedSchools->count() }})</h2>
                <p style="margin:-6px 0 0;color:var(--ink-60);font-size:14px">Deze scholen blijven op de site met hun CBR-cijfers. Aanvragen op hun pagina komen bij jou binnen, zodat je ze aan een partner in de buurt kunt geven.</p>
                <ul class="bh-checks">
                    @foreach($removedSchools as $r)<li style="grid-template-columns:minmax(0,1fr) auto"><span>{{ $r['name'] }}, {{ $r['city'] }}</span><form method="post" action="{{ route('beheer.schools.listing', $r['rijschoolnummer']) }}" style="margin:0">@csrf<input type="hidden" name="action" value="restore"><button class="bh-btn bh-btn--quiet" type="submit">Weer aanvragen sturen</button></form></li>@endforeach
                </ul>
            </section>
        @endif
    @endif

    @if($tab === 'claims')
        <div class="bh-head">
            <h1>Claims</h1>
            <p>Zaken die hun vermelding claimen. Na goedkeuren krijgt een zaak het vinkje en een welkomstmail.</p>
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
                    @if($status !== 'review')<details class="bh-fold"><summary><span class="bh-item__t"><b>{{ $c['shop_name'] }}</b><small>{{ $c['city'] }}, {{ $when($c['created_at']) }}</small></span></summary>@endif
                    @php($v = $c['status'] === 'review' || $c['status'] === 'email' ? $c['verdict'] : '')
                    <article class="bh-claim {{ $v ? 'is-' . $v : '' }}">
                        <div class="bh-claim__top">
                            <div>
                                <h3><a href="{{ $c['url'] }}" target="_blank" rel="noopener">{{ $c['shop_name'] }}</a></h3>
                                <div class="bh-claim__meta">{{ $c['official'] ? 'Officiële dealer' : 'Motorzaak' }} in {{ $c['city'] }}, {{ $when($c['created_at']) }}</div>
                            </div>
                            <span class="bh-pill is-{{ $v ?: $c['status'] }}">{{ $v ? $verdictLabel[$v] : $statusLabel[$c['status']] }}</span>
                        </div>
                        <div class="bh-quick">
                            @if($c['phone'])<a class="bh-btn" href="tel:{{ $tel($c['phone']) }}">Bellen</a>@endif
                            <a class="bh-btn" href="mailto:{{ $c['email'] }}">Mailen</a>
                        </div>
                        <div class="bh-claim__grid">
                            <dl class="bh-dl">
                                <dt>Naam</dt><dd>{{ $c['first_name'] }} {{ $c['last_name'] }}</dd>
                                <dt>Functie</dt><dd>{{ $c['role'] }}</dd>
                                <dt>E-mail</dt><dd>{{ $c['email'] }}</dd>
                                <dt>Telefoon</dt><dd>{{ $c['phone'] ?: '-' }}</dd>
                                <dt>KvK</dt><dd><a href="https://www.kvk.nl/zoeken/?source=all&q={{ $c['kvk'] }}" target="_blank" rel="noopener">{{ $c['kvk'] }}</a></dd>
                                <dt>Website zaak</dt><dd>@if($c['website'])<a href="{{ $c['website'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($c['website'], '/')) }}</a>@else - @endif</dd>
                            </dl>
                            <div style="display:grid;gap:12px;min-width:0">
                                <ul class="bh-checks" aria-label="Automatische checks">
                                    @foreach($checkLabel as $k => $label)
                                        @php($ok = ! empty($c['checks'][$k]['ok']) || ($k === 'email' && ! empty($c['email_verified_at'])))
                                        <li><i class="{{ $ok ? 'y' : 'n' }}" aria-label="{{ $ok ? 'ja' : 'nee' }}">{{ $ok ? '✓' : '–' }}</i><b>{{ $label }}</b><span>{{ $c['checks'][$k]['detail'] ?? ($k === 'email' ? ($ok ? 'Bevestigd' : 'Nog niet bevestigd') : 'Draait na e-mailbevestiging') }}</span></li>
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
                                <form method="post" action="{{ route('beheer.claims.nudge', $c['id']) }}" data-confirm="Tik nogmaals om te mailen">@csrf<button class="bh-btn" type="submit">"Bijna klaar"-mail sturen</button></form>
                            @endif
                            @if($c['status'] !== 'email')
                                <form method="post" action="{{ route('beheer.claims.recheck', $c['id']) }}">@csrf<button class="bh-btn" type="submit">Checks opnieuw</button></form>
                            @endif
                            @if($c['status'] === 'rejected')
                                <form method="post" action="{{ route('beheer.claims.approve', $c['id']) }}">@csrf<button class="bh-btn" type="submit">Toch goedkeuren</button></form>
                            @elseif($c['status'] === 'approved')
                                <a class="bh-btn" href="{{ \App\Support\PartnerAccess::url('dealer', $c['shop']) }}" target="_blank" rel="noopener">Privélink overzicht</a>
                                <form method="post" action="{{ route('beheer.claims.premium', $c['id']) }}">@csrf<button class="bh-btn" type="submit">{{ \App\Support\VerifiedShops::isPremium($c['shop']) ? 'Dealer Pro uitzetten' : 'Dealer Pro aanzetten (' . \App\Support\Plans::eur(\App\Support\Plans::currentPrice('dealer')) . '/mnd)' }}</button></form>
                                <form method="post" action="{{ route('beheer.claims.reject', $c['id']) }}" data-confirm="Tik nogmaals om in te trekken">@csrf<button class="bh-btn bh-btn--quiet" type="submit">Vinkje intrekken</button></form>
                            @else
                                <form method="post" action="{{ route('beheer.claims.reject', $c['id']) }}" data-confirm="Tik nogmaals om af te wijzen">@csrf<button class="bh-btn bh-btn--quiet" type="submit">Afwijzen</button></form>
                            @endif
                        </div>
                        @if(! empty($c['log']))
                            <details class="bh-log"><summary>Geschiedenis ({{ count($c['log']) }})</summary><ul>@foreach(array_reverse($c['log']) as $l)<li><span>{{ $l['what'] }}</span><b>{{ $when($l['at']) }}</b></li>@endforeach</ul></details>
                        @endif
                    </article>
                    @if($status !== 'review')</details>@endif
                @endforeach
            </section>
        @endforeach
    @endif

    @if($tab === 'zaken')
        @include('beheer._zaken')
    @endif

    @if($tab === 'facturen')
        @include('beheer._facturen')
    @endif

    @if($tab === 'berichten')
        @include('beheer._berichten')
    @endif

    @if($tab === 'cijfers')
        @include('beheer._ai')
    @endif
</main>
@endsection
