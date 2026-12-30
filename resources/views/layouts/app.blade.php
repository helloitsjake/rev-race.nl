<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    {{--
        Meting (zie MEETPLAN.md): Consent Mode v2. Met ANALYTICS_CONSENTLESS=true (config/revrace.php)
        meet GA4 privacyvriendelijk ingesteld zonder toestemming vooraf (analytics_storage standaard
        'granted') met afmelden via Cookie-instellingen; anders pas na "Meetellen mag".
        Advertentiesignalen staan altijd op 'denied'. Een afmelding staat in localStorage
        'revrace_consent' (site.js) en wordt altijd gerespecteerd. Eigen events gaan via dataLayer met een
        'rr'-object (rrTrack in site.js, of 'track' in de sessie voor events na een redirect).
        ?intern=1 markeert dit apparaat als intern verkeer (?intern=0 zet het terug).
    --}}
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){ dataLayer.push(arguments); }
    (function () {
        var c = null, intern = false, m = location.search.match(/[?&]intern=([01])/);
        try { c = JSON.parse(localStorage.getItem('revrace_consent')); } catch (e) {}
        try { if (m) localStorage.setItem('revrace_intern', m[1]); intern = localStorage.getItem('revrace_intern') === '1'; } catch (e) {}
        gtag('consent', 'default', {
            analytics_storage: @if(config('revrace.analytics_consentless')) c && c.analytics === false ? 'denied' : 'granted' @else c && c.analytics ? 'granted' : 'denied' @endif,
            ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
            functionality_storage: 'granted', security_storage: 'granted'
        });
        var d = { page_type: @json(Route::currentRouteName() ?? 'overig') };
        if (intern) d.traffic_type = 'internal';
        dataLayer.push(d);
    })();
    @if (is_array(session('track')))
    dataLayer.push({ rr: null });
    dataLayer.push(@json(['event' => session('track')['event'] ?? 'rr_event', 'rr' => session('track')]));
    @endif
    </script>
    @unless($embedded ?? false)
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','GTM-NFH7Z6V5');</script>
    <script async src="https://analytics.ahrefs.com/analytics.js" data-key="x3pTCkZRmLD0nmLUPg2tpg"></script>
    @endunless
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('revrace.brand.title'))</title>
    <meta name="description" content="@yield('description', config('revrace.brand.description'))">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="128x128" href="{{ asset('images/brand/icon-128.png') }}">
    <link rel="icon" type="image/png" sizes="256x256" href="{{ asset('images/brand/icon-256.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#F2F1EC">

    <meta property="og:site_name" content="RevRace">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', config('revrace.brand.title'))">
    <meta property="og:description" content="@yield('description', config('revrace.brand.description'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('ogImage', asset('og-image.png'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', config('revrace.brand.title'))">
    <meta name="twitter:description" content="@yield('description', config('revrace.brand.description'))">
    <meta name="twitter:image" content="@yield('ogImage', asset('og-image.png'))">

    <script type="application/ld+json">
    {!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'RevRace', 'url' => 'https://www.rev-race.nl', 'logo' => asset('images/brand/icon-512.png'), 'email' => 'hello@rev-race.nl', 'slogan' => config('revrace.brand.slogan'), 'description' => config('revrace.brand.about'), 'founder' => [['@'.'type' => 'Person', 'name' => 'Jake Andreas'], ['@'.'type' => 'Person', 'name' => 'Rory Andreas']], 'parentOrganization' => ['@'.'type' => 'Organization', 'name' => 'ZKDN', 'url' => 'https://www.zkdn.nl']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <link rel="preload" href="{{ asset('fonts/inter-tight-800.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/revrace.css') }}?v={{ filemtime(public_path('css/revrace.css')) }}">
    <script>document.documentElement.classList.add('js')</script>
    @stack('head')
    {{-- Pagina's alvast ophalen zodra je een link aanwijst of aantikt (6-12-2026). Alleen prefetch,
         geen prerender: zo draait er geen meting of script voordat iemand echt klikt. Uitgaande
         kliks (/naar/), deelafbeeldingen en formulieren doen niet mee. --}}
    <script type="speculationrules">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/naar/*","/og/*","/logout","/rijschool-aanvraag*","/garage*","/profiel*","/ai-*","/api/*","/login","/register"]}}]},"eagerness":"moderate"}]}</script>
</head>
<body class="@yield('bodyClass')">
<div id="consent-banner" class="consent-banner" hidden role="region" aria-label="Cookievoorkeuren" @unless(config('revrace.analytics_consentless')) data-consent-ask @endunless>
    <div class="consent-banner__inner wrap">
        <div class="consent-banner__text">
            <p class="consent-banner__title">Meten op RevRace</p>
            @if(config('revrace.analytics_consentless'))
            <p><span class="consent-banner__long">We meten bezoek met Google Analytics, privacyvriendelijk ingesteld: zonder advertenties, zonder delen met Google voor eigen doeleinden en zonder je te volgen op andere sites. Liever niet meegeteld? Dat kan hier. </span><span class="consent-banner__short">We meten bezoek privacyvriendelijk met Google Analytics. Liever niet meegeteld? </span>Meer op de <a href="{{ route('privacy') }}">privacypagina</a>.</p>
            @else
            <p><span class="consent-banner__long">Mag je bezoek meetellen in Google Analytics? Dat helpt ons RevRace beter te maken. Zonder toestemming tellen we alleen anoniem bezoek, zonder cookies. Functionele cookies (inloggen, beveiliging) staan altijd aan. </span><span class="consent-banner__short">Mag je bezoek meetellen in Google Analytics? Zonder toestemming tellen we alleen anoniem. </span>Meer op de <a href="{{ route('privacy') }}">privacypagina</a>.</p>
            @endif
        </div>
        <div class="consent-banner__actions">
            <button type="button" class="btn btn--paper" data-consent-action="reject">Niet meetellen</button>
            <button type="button" class="btn btn--primary" data-consent-action="accept">Meetellen mag</button>
        </div>
    </div>
</div>
@unless($embedded ?? false)
    <header class="header">
        <nav class="nav wrap" aria-label="Hoofdmenu">
            <a class="nav__logo" href="{{ route('home') }}">@include('partials.brand-icon')Rev<span>Race</span></a>
            <input type="checkbox" id="nav-toggle" class="nav__toggle-input" aria-label="Menu openen">
            <label for="nav-toggle" class="nav__burger" aria-hidden="true"><span></span><span></span><span></span></label>
            <div class="nav__panel">
                <button type="button" class="nav__msearch" data-search-open><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>Zoek een motor, merk of plaats</button>
                <div class="nav__links">
                    {{-- Menu naar wie de bezoeker is (9-12-2026, met Jake): Motoren, Trackdays, Rijbewijs halen,
                         Nieuws en cijfers, Over RevRace. Rebranding 27-12-2026: de keuzehulp is het uitgelichte blok
                         onder Motoren, de simulator is een van de hulpmiddelen. Vaste opbouw: links één uitgelicht blok, rechts korte
                         kolommen van maximaal 5 links. Nieuwe pagina's passen in een van de vijf. --}}
                    @php
                        $mega = [
                            'motoren' => ['Motoren', ['wizard.*', 'how-it-works', 'brands.*', 'segments.*', 'most-searched.*', 'toplijst.*', 'simulation.*', 'compare.*', 'platform.costs', 'platform.insurance', 'platform.dealers', 'platform.dealers.*', 'detailers.*', 'guides.roadtax', 'kenteken.*', 'garage.start'],
                                ['wizard.index', 'Je pitcrew denkt mee', 'Welke motor past bij jou?', 'Vertel hoe je rijdt, dan zetten we de zes motoren die het best passen op de grid. In 2 minuten.', 'Start het advies', true],
                                ['Kiezen' => [['simulation.index', 'Race-simulator', 'Twee motoren tegen elkaar'], ['brands.index', 'Merken', 'Alle merken en modellen'], ['segments.index', 'Segmenten', 'Naked, sport, tourer en meer'], ['most-searched.index', 'Meest gezocht', 'Wat andere rijders bekijken'], [['toplijst.show', 'beste-pk-kg-verhouding'], 'Toplijsten', 'Beste pk per kg, snelste 0-100']],
                                 'Bezitten en kopen' => [['garage.start', 'Mijn garage', 'Onderhoudsboekje met herinneringen'], ['platform.costs', 'Kosten per maand', 'Belasting, brandstof, verzekering'], ['guides.roadtax', 'Wegenbelasting', 'Per provincie, per kwartaal'], ['platform.insurance', 'Motorverzekering', 'Aanbieders naast elkaar'], ['kenteken.index', 'Kenteken check', 'Bouwjaar, vermogen, A2'], ['platform.dealers', 'Motorzaak vinden', 'Dealers en zaken op de kaart'], ['detailers.index', 'Motordetailer vinden', 'Poetsen, coating en PPF']]]],
                            'trackdays' => ['Trackdays', ['platform.trackdays', 'platform.trackdays.*', 'partners.*'],
                                ['platform.trackdays', 'Het circuit op', 'Vind jouw trackday', 'Alle organisatoren voor Nederlandse rijders, van je eerste beginnersgroep tot de snelle groep.', 'Bekijk alle trackdays', true],
                                ['Circuits' => [[['platform.trackdays.circuit', 'assen'], 'TT Circuit Assen', 'Trackdays en rondetijden'], [['platform.trackdays.circuit', 'zandvoort'], 'Circuit Zandvoort', 'Trackdays en rondetijden'], ['platform.trackdays', 'Alle circuits', 'Ook België en verder', '#circuits']],
                                 'Voorbereiden' => [['platform.trackdays', 'Je eerste trackday', 'Trackday of training', '#trackday-of-training'], [['platform.trackdays.circuit', 'assen'], 'Rondetijden per motor', 'Hoe snel is jouw motor?', '#rondetijden'], ['platform.insurance', 'Verzekerd op het circuit?', 'Meestal niet', '#circuit'], ['guides.trackdayAdvanced', 'Sneller op het circuit', 'Groepen, banden, transponder'], [['partners.show', 'trackdays4all'], 'Trackdays4all', 'Onze partner']]]],
                            'rijbewijs' => ['Rijbewijs halen', ['guides.licence', 'finders.*', 'a2-motoren', 'a2-motoren.*'],
                                ['guides.licence', 'Van 0 naar motorrijbewijs', 'Motorrijbewijs halen', 'Wat het kost, de 5 stappen en of A1, A2 of A bij je past. We nemen je mee.', 'Bekijk de stappen', false],
                                ['Welk rijbewijs' => [['guides.licence', 'A1, A2 of A', 'Wat mag je met welke leeftijd', '#welk'], ['a2-motoren', 'A2-motoren', 'Tot 35 kW, per segment']],
                                 'Halen' => [['finders.theory', 'Theorie dagcursus', 'In één dag, vaak met examen'], ['finders.schools', 'Motorrijschool vinden', 'Met actuele CBR-cijfers'], ['guides.licence', 'Kosten berekenen', 'Examens plus lessen', '#kosten']]]],
                        ];
                        $href = fn ($r) => is_array($r) ? route($r[0], $r[1]) : route($r);
                    @endphp
                    @foreach($mega as $key => [$label, $active, $feat, $cols])
                        <details class="nav__dropdown nav__dropdown--mega @if(request()->routeIs(...$active)) is-active @endif">
                            <summary>{{ $label }}</summary>
                            <div class="nav__mega{{ $feat[5] ? ' nav__mega--race' : '' }}">
                                <a class="nav__feature{{ $feat[5] ? ' nav__feature--race' : '' }}" href="{{ $href($feat[0]) }}">
                                    <span class="nav__feature-k">{{ $feat[1] }}</span>
                                    <b>{{ $feat[2] }}</b>
                                    <span>{{ $feat[3] }}</span>
                                    <span class="nav__feature-go">{{ $feat[4] }}</span>
                                </a>
                                <div class="nav__cols">
                                    @foreach($cols as $colTitle => $links)
                                        <div class="nav__col">
                                            <span class="nav__col-k">{{ $colTitle }}</span>
                                            @foreach($links as $l)<a href="{{ $href($l[0]) }}{{ $l[3] ?? '' }}"><b>{{ $l[1] }}</b><small>{{ $l[2] }}</small></a>@endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </details>
                    @endforeach
                    <details class="nav__dropdown @if(request()->routeIs('kennis.*', 'guides.map', 'yearly-report.*', 'guides.fair')) is-active @endif">
                        <summary>Nieuws en cijfers</summary>
                        <div class="nav__dropdown-menu nav__list">
                            <a href="{{ route('kennis.index') }}"><span><b>Nieuws en kennis</b><small>Nieuwe modellen, uitleg en tips</small></span></a>
                            <a href="{{ route('guides.map') }}"><span><b>Motorkaart van Nederland</b><small>Motoren per provincie, merken, leeftijd</small></span></a>
                            <a href="{{ route('yearly-report.show') }}"><span><b>Staat van de motorrijder</b><small>Ons jaaroverzicht in cijfers</small></span></a>
                            <a href="{{ route('guides.fair') }}"><span><b>MOTORbeurs Utrecht</b><small>18 tot 21 februari 2027</small></span></a>
                        </div>
                    </details>
                    <details class="nav__dropdown nav__dropdown--end @if(request()->routeIs('about', 'contact', 'partners.index', 'partners.apply', 'badge')) is-active @endif">
                        <summary>Over RevRace</summary>
                        <div class="nav__dropdown-menu nav__list">
                            <a href="{{ route('about') }}"><span><b>Over ons</b><small>Wie je pitcrew is, en waarom</small></span></a>
                            <a href="{{ route('partners.index') }}"><span><b>Partners</b><small>Met wie we samenwerken</small></span></a>
                            <a href="{{ route('partners.apply') }}"><span><b>Partner worden</b><small>Voor trackdays, rijscholen en dealers</small></span></a>
                            <a href="{{ route('contact') }}"><span><b>Contact</b><small>Vraag, tip of fout gezien?</small></span></a>
                        </div>
                    </details>
                    @auth
                        <a href="{{ route('garage.index') }}" class="@if(request()->routeIs('garage.*')) is-active @endif">Garage</a>
                        <a href="{{ route('profile.edit') }}" class="@if(request()->routeIs('profile.*')) is-active @endif">Mijn account</a>
                    @endauth
                </div>
                <div class="nav__actions">
                    <button type="button" class="nav__search" data-search-open aria-label="Zoeken (sneltoets /)"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg><span>Zoeken</span></button>
                    @auth
                        <span class="nav__user">{{ Str::limit(auth()->user()->name, 16) }}</span>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn--ghost" type="submit">Uitloggen</button>
                        </form>
                    @else
                        <a class="nav__login" href="{{ route('login') }}">Inloggen</a>
                        <a class="btn btn--primary" href="{{ route('garage.start') }}">Start je garage</a>
                    @endauth
                </div>
            </div>
        </nav>
        <span class="header__progress" aria-hidden="true"></span>
    </header>
@endunless

<main class="page @yield('pageClass')">
    @if (session('status'))
        <div class="notice" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="errors" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

@unless($embedded ?? false)
    {{-- Zoeken (6-12-2026): motoren, merken, circuits, motorzaken per plaats, pagina's. Zie SearchController. --}}
    <div class="search" hidden data-site-search role="dialog" aria-modal="true" aria-label="Zoeken op RevRace">
        <div class="search__backdrop" data-search-close></div>
        <div class="search__panel">
            <div class="search__bar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <input type="search" placeholder="Zoek een motor, merk, circuit of plaats" autocomplete="off" spellcheck="false" aria-label="Zoeken" aria-controls="search-results" data-search-input>
                <button type="button" class="search__close" data-search-close aria-label="Sluiten"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <ul class="search__results" id="search-results" role="listbox" data-search-results></ul>
            <div class="search__empty" data-search-empty>
                <span class="search__k">Populair</span>
                <div class="search__chips">
                    <a href="{{ route('brands.model', ['yamaha', 'yamaha-mt-07-2021']) }}">Yamaha MT-07</a>
                    <a href="{{ route('a2-motoren') }}">A2-motoren</a>
                <a href="{{ route('guides.licence') }}">Motorrijbewijs halen</a>
                <a href="{{ route('guides.roadtax') }}">Wegenbelasting motor</a>
                <a href="{{ route('kenteken.index') }}">Kenteken check motor</a>
                <a href="{{ route('finders.schools') }}">Motorrijschool zoeken</a>
                <a href="{{ route('finders.theory') }}">Theorie dagcursus motor</a>
                <a href="{{ route('guides.fair') }}">MOTORbeurs Utrecht</a>
                <a href="{{ route('guides.map') }}">Motorkaart van Nederland</a>
                    <a href="{{ route('platform.trackdays.circuit', 'assen') }}">Trackday Assen</a>
                    <a href="{{ route('platform.dealers') }}">Motorzaak in de buurt</a>
                    <a href="{{ route('platform.costs') }}">Kosten per maand</a>
                </div>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="wrap footer">
            <a class="nav__logo" href="{{ route('home') }}">@include('partials.brand-icon', ['dark' => true])Rev<span>Race</span></a>
            <p class="footer__slogan"><b>{{ config('revrace.brand.slogan') }}.</b> {{ config('revrace.brand.tagline') }}.</p>
            {{-- Footer in dezelfde vijf groepen als het menu (9-12-2026). Houdt ook de toplijsten bereikbaar
                 (stonden eerder als orphan in Ahrefs). --}}
            <div class="footer__cols">
                <div><b>Motoren</b><a href="{{ route('wizard.index') }}">Welke motor past bij mij</a><a href="{{ route('simulation.index') }}">Race-simulator</a><a href="{{ route('how-it-works') }}">Hoe de simulator rekent</a><a href="{{ route('brands.index') }}">Merken</a><a href="{{ route('garage.start') }}">Mijn garage</a><a href="{{ route('platform.costs') }}">Kosten per maand</a><a href="{{ route('guides.roadtax') }}">Wegenbelasting motor</a><a href="{{ route('platform.insurance') }}">Motorverzekering</a><a href="{{ route('kenteken.index') }}">Kenteken check motor</a><a href="{{ route('platform.dealers') }}">Motorzaak vinden</a><a href="{{ route('detailers.index') }}">Motordetailer vinden</a></div>
                <div><b>Trackdays</b><a href="{{ route('platform.trackdays') }}">Vind jouw trackday</a><a href="{{ route('platform.trackdays.circuit', 'assen') }}">TT Circuit Assen</a><a href="{{ route('platform.trackdays.circuit', 'zandvoort') }}">Circuit Zandvoort</a><a href="{{ route('guides.trackdayAdvanced') }}">Sneller op het circuit</a><a href="{{ route('partners.show', 'trackdays4all') }}">Trackdays4all</a><b class="footer__sub">Toplijsten</b><a href="{{ route('toplijst.show', 'beste-pk-kg-verhouding') }}">Beste pk/kg-verhouding</a><a href="{{ route('toplijst.show', 'hoogste-topsnelheid') }}">Hoogste topsnelheid</a><a href="{{ route('toplijst.show', 'snelste-0-100-sprint') }}">Snelste 0-100 sprint</a></div>
                <div><b>Rijbewijs halen</b><a href="{{ route('guides.licence') }}">Motorrijbewijs halen</a><a href="{{ route('a2-motoren') }}">A2-motoren</a><a href="{{ route('finders.theory') }}">Theorie dagcursus motor</a><a href="{{ route('finders.schools') }}">Motorrijschool vinden</a></div>
                <div><b>Nieuws en cijfers</b><a href="{{ route('kennis.index') }}">Nieuws en kennis</a><a href="{{ route('guides.map') }}">Motorkaart van Nederland</a><a href="{{ route('yearly-report.show') }}">Staat van de Nederlandse motorrijder</a><a href="{{ route('guides.fair') }}">MOTORbeurs Utrecht</a></div>
                <div><b>Over RevRace</b><a href="{{ route('about') }}">Over ons</a><a href="{{ route('partners.index') }}">Partners</a><a href="{{ route('partners.apply') }}">Partner worden</a><a href="{{ route('schools.join') }}">Voor rijscholen</a><a href="{{ route('shops.join') }}">Voor dealers</a><a href="{{ route('badge') }}">Badge voor je website</a><a href="{{ route('contact') }}">Contact</a></div>
            </div>
            <div class="footer__legal"><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('disclaimer') }}">Disclaimer</a><a href="{{ route('terms') }}">Voorwaarden</a><button type="button" class="footer__link-btn" data-consent-open>Cookie-instellingen</button></div>
            @php $co = config('revrace.company'); @endphp
            <small>© {{ date('Y') }} RevRace, een product van <a href="{{ $co['url'] }}" rel="noopener">{{ $co['name'] }}</a>@if($co['kvk']) · KvK {{ $co['kvk'] }}@endif · gemaakt door Jake en Rory Andreas</small>
        </div>
    </footer>

    {{-- Zwevende knop "Direct simuleren" (9-12-2026). Sinds de rebranding (27-12-2026) alleen op motorpagina's:
         de simulator is een van de hulpmiddelen, niet meer de identiteit. Verschijnt na wat scrollen. --}}
    @if(request()->routeIs('brands.*', 'segments.*', 'most-searched.*', 'toplijst.*', 'a2-motoren', 'a2-motoren.*', 'wizard.*'))
        <a class="sim-fab" href="{{ route('simulation.index') }}" data-sim-fab data-cta-view="fab" hidden aria-label="Direct simuleren: laat twee motoren tegen elkaar racen">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V4M4 4h12l-2 4 2 4H4"/></svg>
            <span class="sim-fab__long">Direct simuleren</span><span class="sim-fab__short">Race</span>
        </a>
    @endif
@endunless

<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
@stack('scripts')
</body>
</html>
