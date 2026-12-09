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
    <title>@yield('title', 'RevRace - Motorsimulatie')</title>
    <meta name="description" content="@yield('description', 'Vergelijk motoren met een server-side fysica-simulatie op droog, vochtig en nat asfalt.')">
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
    <meta property="og:title" content="@yield('title', 'RevRace - Motorsimulatie')">
    <meta property="og:description" content="@yield('description', 'Vergelijk motoren met een server-side fysica-simulatie op droog, vochtig en nat asfalt.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('ogImage', asset('og-image.png'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'RevRace - Motorsimulatie')">
    <meta name="twitter:description" content="@yield('description', 'Vergelijk motoren met een server-side fysica-simulatie op droog, vochtig en nat asfalt.')">
    <meta name="twitter:image" content="@yield('ogImage', asset('og-image.png'))">

    <script type="application/ld+json">
    {!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'RevRace', 'url' => 'https://www.rev-race.nl', 'logo' => asset('images/brand/icon-512.png'), 'email' => 'hello@rev-race.nl', 'description' => 'Nederlands motorplatform: motor kiezen, vergelijken en laten racen, kosten per maand, motorzaken en trackdays.', 'founder' => [['@'.'type' => 'Person', 'name' => 'Jake Andreas'], ['@'.'type' => 'Person', 'name' => 'Rory Andreas']], 'parentOrganization' => ['@'.'type' => 'Organization', 'name' => 'ZKDN', 'url' => 'https://www.zkdn.nl']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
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
                    {{-- Menu (9-12-2026): motor kiezen, de race-simulator (de kernfeature, eerder verstopt onder
                         "Vergelijken"), het circuit (trackdays, eerder "Racen"), rijden en kosten (met de kennisbank),
                         en Over RevRace. Partners en partner worden staan in de footer. --}}
                    <details class="nav__dropdown nav__dropdown--mega @if(request()->routeIs('wizard.*', 'brands.index', 'brands.show', 'brands.model', 'brands.alternatives', 'segments.*', 'a2-motoren', 'a2-motoren.*', 'most-searched.*', 'toplijst.*')) is-active @endif">
                        <summary>Motor kiezen</summary>
                        <div class="nav__mega">
                            <a class="nav__feature" href="{{ route('wizard.index') }}">
                                <span class="nav__feature-k">In 2 minuten</span>
                                <b>Welke motor past bij mij?</b>
                                <span>Vertel hoe je rijdt, wij zetten de drie beste motoren op de grid.</span>
                                <span class="nav__feature-go">Simuleer jouw nieuwe motor</span>
                            </a>
                            <div class="nav__cols">
                                <div class="nav__col">
                                    <span class="nav__col-k">Zelf zoeken</span>
                                    <a href="{{ route('brands.index') }}"><b>Merken</b><small>Alle merken en modellen</small></a>
                                    <a href="{{ route('segments.index') }}"><b>Segmenten</b><small>Naked, sport, tourer en meer</small></a>
                                    <a href="{{ route('a2-motoren') }}"><b>A2-motoren</b><small>Tot 35 kW, per segment</small></a>
                                    <a href="{{ route('guides.licence') }}"><b>Motorrijbewijs halen</b><small>Kosten, stappen, A1, A2 of A</small></a>
                                    <a href="{{ route('finders.schools') }}"><b>Motorrijschool zoeken</b><small>Rijscholen en theoriecursussen op de kaart</small></a>
                                    <a href="{{ route('kenteken.index') }}"><b>Kenteken check</b><small>Bouwjaar, vermogen, A2, terugroepacties</small></a>
                                </div>
                                <div class="nav__col">
                                    <span class="nav__col-k">Populair</span>
                                    <a href="{{ route('most-searched.index') }}"><b>Meest gezocht</b><small>Wat andere rijders bekijken</small></a>
                                    <a href="{{ route('toplijst.show', 'beste-pk-kg-verhouding') }}"><b>Beste pk per kg</b><small>Toplijst</small></a>
                                    <a href="{{ route('toplijst.show', 'snelste-0-100-sprint') }}"><b>Snelste 0-100</b><small>Toplijst</small></a>
                                </div>
                            </div>
                        </div>
                    </details>
                    <a href="{{ route('simulation.index') }}" class="@if(request()->routeIs('simulation.*', 'compare.*')) is-active @endif">Race-simulator</a>
                    <details class="nav__dropdown nav__dropdown--mega @if(request()->routeIs('platform.trackdays', 'platform.trackdays.*')) is-active @endif">
                        <summary>Circuit</summary>
                        <div class="nav__mega nav__mega--race">
                            <a class="nav__feature nav__feature--race" href="{{ route('platform.trackdays') }}">
                                <span class="nav__feature-k">Het circuit op</span>
                                <b>Trackdays vergelijken</b>
                                <span>Alle organisatoren voor Nederlandse rijders, met beginnersgroepen, instructie en huurmotoren.</span>
                                <span class="nav__feature-go">Bekijk alle trackdays</span>
                            </a>
                            <div class="nav__cols">
                                <div class="nav__col">
                                    <span class="nav__col-k">Circuits</span>
                                    <a href="{{ route('platform.trackdays.circuit', 'assen') }}"><b>TT Circuit Assen</b><small>De meeste organisatoren</small></a>
                                    <a href="{{ route('platform.trackdays.circuit', 'zandvoort') }}"><b>Circuit Zandvoort</b><small>Een uur van Utrecht</small></a>
                                    <a href="{{ route('platform.trackdays') }}#circuits"><b>Alle circuits</b><small>Ook België, Frankrijk en Spanje</small></a>
                                </div>
                                <div class="nav__col">
                                    <span class="nav__col-k">Goed voorbereid</span>
                                    <a href="{{ route('platform.trackdays') }}#trackday-of-training"><b>Je eerste trackday</b><small>Trackday of circuittraining</small></a>
                                    <a href="{{ route('platform.insurance') }}#circuit"><b>Verzekerd op het circuit?</b><small>Meestal niet, lees waarom</small></a>
                                    <a href="{{ route('partners.show', 'trackdays4all') }}"><b>Trackdays4all <i class="nav__tag">Partner</i></b><small>Waar wij zelf reden</small></a>
                                </div>
                            </div>
                        </div>
                    </details>
                    <details class="nav__dropdown @if(request()->routeIs('platform.costs', 'platform.insurance', 'platform.dealers', 'platform.dealers.*', 'kennis.*')) is-active @endif">
                        <summary>Rijden &amp; kosten</summary>
                        <div class="nav__dropdown-menu nav__list">
                            <a href="{{ route('platform.costs') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M8 7h8M8 12h2M14 12h2M8 16h2M14 16h2"/></svg><span><b>Kosten per maand</b><small>Wegenbelasting en brandstof per model</small></span></a>
                            <a href="{{ route('guides.roadtax') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/></svg><span><b>Wegenbelasting motor</b><small>Per provincie, per kwartaal</small></span></a>
                            <a href="{{ route('platform.insurance') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg><span><b>Motorverzekering</b><small>Aanbieders naast elkaar</small></span></a>
                            <a href="{{ route('platform.dealers') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6-5.6-6-11a6 6 0 0 1 12 0c0 5.4-6 11-6 11z"/><circle cx="12" cy="10" r="2.2"/></svg><span><b>Motorzaak zoeken</b><small>Dealers en motorzaken bij jou in de buurt</small></span></a>
                            <a href="{{ route('kennis.index') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5z"/><path d="M4 19a2 2 0 0 1 2-2h13"/></svg><span><b>Kennisbank</b><small>Uitleg, tips en nieuws</small></span></a>
                        </div>
                    </details>
                    <details class="nav__dropdown nav__dropdown--end @if(request()->routeIs('about', 'how-it-works', 'yearly-report.*', 'contact')) is-active @endif">
                        <summary>Over RevRace</summary>
                        <div class="nav__dropdown-menu nav__list">
                            <a href="{{ route('about') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3 2.8-5 5.5-5s4.9 2 5.5 5"/><path d="M16 5.5a3 3 0 0 1 0 5.6M18 14c1.6.6 2.6 2.4 3 5"/></svg><span><b>Over ons</b><small>Jake en Rory, en waarom we RevRace bouwen</small></span></a>
                            <a href="{{ route('how-it-works') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 16a8 8 0 1 1 16 0"/><path d="M12 16l4-5"/></svg><span><b>Hoe het werkt</b><small>Zo berekenen we een motorvergelijking</small></span></a>
                            <a href="{{ route('yearly-report.show') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg><span><b>Staat van de motorrijder</b><small>Ons jaaroverzicht in cijfers</small></span></a>
                            <a href="{{ route('guides.map') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg><span><b>Motorkaart van Nederland</b><small>Motoren per provincie, merken, leeftijd</small></span></a>
                            <a href="{{ route('contact') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5L12 13l8.5-6.5"/></svg><span><b>Contact</b><small>Vraag, tip of fout gezien?</small></span></a>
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
                        <a class="btn btn--primary" href="{{ route('register') }}">Start je garage</a>
                    @endauth
                </div>
            </div>
        </nav>
        <span class="header__progress" aria-hidden="true"></span>
    </header>
@endunless

<main class="page @yield('pageClass')">
    @if (session('status'))
        <div class="notice">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="errors">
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
            <div class="footer__links">
                {{-- Enige sitebrede plek die naar deze 3 pagina's linkt: stonden zonder deze
                     footer-links nergens bereikbaar vanuit navigatie en waren daardoor orphan
                     (Ahrefs "Orphan page", 18 aug), ondanks vermelding in de sitemap. --}}
                <a href="{{ route('simulation.index') }}">Race-simulator</a>
                <a href="{{ route('wizard.index') }}">Welke motor past bij mij</a>
                <a href="{{ route('a2-motoren') }}">A2-motoren</a>
                <a href="{{ route('platform.costs') }}">Kosten per maand</a>
                <a href="{{ route('platform.insurance') }}">Motorverzekering</a>
                <a href="{{ route('platform.dealers') }}">Motorzaken</a>
                <a href="{{ route('platform.trackdays') }}">Trackdays</a>
                <a href="{{ route('toplijst.show', 'beste-pk-kg-verhouding') }}">Beste pk/kg-verhouding</a>
                <a href="{{ route('toplijst.show', 'hoogste-topsnelheid') }}">Hoogste topsnelheid</a>
                <a href="{{ route('toplijst.show', 'snelste-0-100-sprint') }}">Snelste 0-100 sprint</a>
                <a href="{{ route('about') }}">Over RevRace</a>
                <a href="{{ route('partners.index') }}">Partners</a>
                <a href="{{ route('how-it-works') }}">Hoe het werkt</a>
                <a href="{{ route('partners.apply') }}">Partner worden</a>
                <a href="{{ route('badge') }}">Badge voor je website</a>
                <a href="{{ route('yearly-report.show') }}">Staat van de Nederlandse motorrijder</a>
                <a href="{{ route('privacy') }}">Privacy</a>
                <a href="{{ route('disclaimer') }}">Disclaimer</a>
                <a href="{{ route('terms') }}">Voorwaarden</a>
                <button type="button" class="footer__link-btn" data-consent-open>Cookie-instellingen</button>
                <a href="{{ route('contact') }}">Contact</a>
            </div>
            @php $co = config('revrace.company'); @endphp
            <small>© {{ date('Y') }} RevRace, een product van <a href="{{ $co['url'] }}" rel="noopener">{{ $co['name'] }}</a>@if($co['kvk']) · KvK {{ $co['kvk'] }}@endif · gemaakt door Jake en Rory Andreas</small>
        </div>
    </footer>
@endunless

<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
@stack('scripts')
</body>
</html>
