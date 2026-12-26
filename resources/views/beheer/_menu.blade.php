{{--
    Hoofdmenu op de telefoon (17-12-2026): zelfde doorklikmenu als op de mobiele site. Een kopje schuift
    de onderdelen van rechts in, Terug schuift ze weer weg. Zonder JavaScript opent de knop ?tab=meer.
--}}
@php
    $u = fn ($t, $d = null) => route('beheer.index', array_filter(['tab' => $t, 'deel' => $d]));
    $menu = [
        'doorkliks' => ['Doorkliks', 'Naar Marktplaats, partners en zaken', [
            [$u('doorkliks', 'overzicht'), 'Overzicht', 'Waarheen en vanaf welke plek', 'doorkliks.overzicht'],
            [$u('doorkliks', 'motoren'), 'Per motor', 'Welke motor, naar welk platform', 'doorkliks.motoren'],
            [$u('doorkliks', 'partners'), 'Partners en motorzaken', 'Wat je ze oplevert', 'doorkliks.partners'],
        ], 0],
        'website' => ['Website', 'Bezoekers, races en accounts', [
            [$u('bezoekers', 'overzicht'), 'Bezoekers', 'Per dag en per apparaat', 'bezoekers.overzicht'],
            [$u('bezoekers', 'paginas'), "Bekeken pagina's", 'Wat mensen bekijken', 'bezoekers.paginas'],
            [$u('bezoekers', 'herkomst'), 'Herkomst', 'Waar bezoekers vandaan komen', 'bezoekers.herkomst'],
            [$u('bezoekers', 'acties'), 'Acties', 'Races, motortest, kliks en leads', 'bezoekers.acties'],
            [$u('bezoekers', 'races'), 'Races en accounts', 'Welke motoren tegen elkaar rijden', 'bezoekers.races'],
        ], 0],
        'google' => ['Google', 'Zoekverkeer uit Search Console', [
            [$u('zoekverkeer', 'overzicht'), 'Kliks en vertoningen', 'Per dag, met positie', 'zoekverkeer.overzicht'],
            [$u('zoekverkeer', 'zoekwoorden'), 'Zoekwoorden', 'Waarop mensen je vinden', 'zoekverkeer.zoekwoorden'],
            [$u('zoekverkeer', 'paginas'), "Pagina's in Google", 'Welke kliks opleveren', 'zoekverkeer.paginas'],
            [$u('zoekverkeer', 'kansen'), 'Kansen', 'Veel gezien, weinig geklikt', 'zoekverkeer.kansen'],
        ], 0],
        'socials' => ['Socials', 'Reacties van de agent', [
            [$u('reacties', 'voorstellen'), 'Voorstellen', $tiktokDrafts . ' te doen', 'reacties.voorstellen'],
            [$u('reacties', 'resultaten'), 'Resultaten', "Van gevonden video tot reactie", 'reacties.resultaten'],
            [$u('reacties', 'afgekeurd'), "Afgekeurde video's", 'Met de reden van Claude', 'reacties.afgekeurd'],
            [$u('reacties', 'status'), 'Status en tegoed', 'Draait hij, en wat kost het', 'reacties.status'],
        ], $tiktokDrafts],
        'partners' => ['Leads en partners', 'Alles wat binnenkomt', [
            [$u('leads'), 'Leads', $leadsNew . ' nieuw', 'leads.'],
            [$u('rijscholen'), 'Rijscholen', $partnersPending . ($partnersPending === 1 ? ' aanmelding' : ' aanmeldingen'), 'rijscholen.'],
            [$u('claims'), 'Claims', $waiting . ' te beoordelen', 'claims.'],
            [$u('zaken'), 'Motorzaken', 'Bezoek, proefritten en maandrapporten', 'zaken.'],
            [$u('facturen'), 'Facturen', 'Abonnementen en aanvragen per maand', 'facturen.'],
            [$u('berichten'), 'Berichten', $messagesOpen . ' open', 'berichten.'],
        ], $leadsNew + $partnersPending + $waiting + $messagesOpen],
    ];
    $here = $tab . '.' . ($part ?? '');
    $chev = '<svg class="bm-chev" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4l5 5-5 5"/></svg>';
@endphp
<nav class="bm" id="bh-menu" aria-label="Alle onderdelen" data-menu inert>
    <div class="bm__root" data-menu-root>
        <a class="bm__row" href="{{ route('beheer.app') }}" @if($tab === 'overzicht') aria-current="page" @endif><b>Home</b></a>
        @foreach($menu as $key => [$label, $sub, $items, $count])
            <button class="bm__row" type="button" data-open="{{ $key }}" aria-expanded="false" aria-controls="bm-{{ $key }}" @if(in_array($here, array_column($items, 3), true)) data-here @endif>
                <span><b>{{ $label }}</b><small>{{ $sub }}</small></span>
                @if($count)<span class="bh-count">{{ $count }}</span>@endif{!! $chev !!}
            </button>
        @endforeach
        <a class="bm__row" href="{{ $u('cijfers') }}" @if($tab === 'cijfers') aria-current="page" @endif><span><b>AI-kosten</b><small>Verbruik van de AI op de site</small></span></a>
        <div class="bm__foot">
            <a href="{{ route('home') }}">Naar de site</a>
            <form method="post" action="{{ route('beheer.logout') }}">@csrf<button type="submit">Uitloggen</button></form>
        </div>
    </div>
    @foreach($menu as $key => [$label, $sub, $items, $count])
        <div class="bm__sub" id="bm-{{ $key }}" data-sub="{{ $key }}" inert>
            <div class="bm__head">
                <button type="button" data-back><svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4L6 9l5 5"/></svg>Terug</button>
                <span>{{ $label }}</span>
            </div>
            @foreach($items as [$href, $name, $hint, $id])
                <a class="bm__row" href="{{ $href }}" @if($here === $id) aria-current="page" @endif><span><b>{{ $name }}</b><small>{{ $hint }}</small></span></a>
            @endforeach
        </div>
    @endforeach
</nav>
<script>
(() => {
    const menu = document.querySelector('[data-menu]'), btn = document.querySelector('[data-menu-btn]');
    if (!menu || !btn) return;
    const root = menu.querySelector('[data-menu-root]');
    const behind = document.querySelectorAll('.bh-main, .bh-bottom');
    let opener = null;
    const closeSub = () => {
        menu.classList.remove('is-sub');
        menu.querySelectorAll('[data-sub]').forEach((s) => { s.classList.remove('is-open'); s.inert = true; });
        root.inert = false;
        if (opener) { opener.setAttribute('aria-expanded', 'false'); opener.focus({ preventScroll: true }); opener = null; }
    };
    const toggle = (on) => {
        if (!on) { opener = null; closeSub(); }
        menu.classList.toggle('is-open', on);
        menu.inert = !on;
        behind.forEach((el) => { el.inert = on; });
        btn.setAttribute('aria-expanded', String(on));
        btn.setAttribute('aria-label', on ? 'Menu sluiten' : 'Menu openen');
    };
    btn.addEventListener('click', (e) => { e.preventDefault(); toggle(!menu.classList.contains('is-open')); });
    menu.addEventListener('click', (e) => {
        const open = e.target.closest('[data-open]');
        if (open) {
            const sub = menu.querySelector(`[data-sub="${open.dataset.open}"]`);
            opener = open; open.setAttribute('aria-expanded', 'true');
            sub.inert = false; root.inert = true; sub.scrollTop = 0;
            sub.classList.add('is-open'); menu.classList.add('is-sub');
            sub.querySelector('[data-back]').focus({ preventScroll: true });
        } else if (e.target.closest('[data-back]')) closeSub();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !menu.classList.contains('is-open')) return;
        if (opener) closeSub(); else { toggle(false); btn.focus(); }
    });
    matchMedia('(min-width: 761px)').addEventListener('change', (e) => { if (e.matches) toggle(false); });
    addEventListener('pageshow', (e) => { if (e.persisted) toggle(false); });
})();
</script>
