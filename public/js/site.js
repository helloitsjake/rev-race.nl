// Meting, zie MEETPLAN.md. GTM en Ahrefs (cookieloos) laden altijd vanuit de layout; de
// consent-standaard staat daar ook. Hier alleen de keuze van de bezoeker en de events.
window.dataLayer = window.dataLayer || [];
window.rrTrack = (event, params = {}) => {
  // 'rr' eerst leegmaken: GTM voegt dataLayer-objecten samen, anders blijven velden van een
  // vorig event (zoals motor) aan het volgende hangen.
  window.dataLayer.push({ rr: null });
  window.dataLayer.push({ event, rr: { event, ...params } });
};

(() => {
  const STORAGE_KEY = 'revrace_consent';

  const getConsent = () => {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  };

  const setConsent = (analytics) => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify({ analytics, decidedAt: new Date().toISOString() }));
    } catch (e) {
      // localStorage kan geblokkeerd zijn (privémodus); de keuze geldt dan alleen deze pagina.
    }
    const gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    gtag('consent', 'update', { analytics_storage: analytics ? 'granted' : 'denied' });
    window.dataLayer.push({ event: analytics ? 'consent_granted' : 'consent_denied' });
  };

  document.addEventListener('DOMContentLoaded', () => {
    const banner = document.getElementById('consent-banner');
    // Banner vooraf alleen als GA4 toestemming nodig heeft (data-consent-ask, zie config/revrace.php).
    // Zonder toestemming vooraf (ANALYTICS_CONSENTLESS) afmelden via Cookie-instellingen.
    if (!getConsent() && banner && banner.hasAttribute('data-consent-ask')) banner.hidden = false;

    if (banner) {
      banner.addEventListener('click', (event) => {
        const action = event.target.closest('[data-consent-action]');
        if (!action) return;
        setConsent(action.dataset.consentAction === 'accept');
        banner.hidden = true;
      });
    }

    document.querySelectorAll('[data-consent-open]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (banner) banner.hidden = false;
      });
    });

    // Zwevende knop "Direct simuleren" (9-12-2026): na 500 px scrollen, niet zolang de cookiebanner open is.
    const fab = document.querySelector('[data-sim-fab]');
    if (fab) {
      const bannerEl = document.getElementById('consent-banner');
      const syncFab = () => { fab.hidden = window.scrollY < 500 || (bannerEl && !bannerEl.hidden); };
      window.addEventListener('scroll', syncFab, { passive: true });
      syncFab();
      fab.addEventListener('click', () => window.rrTrack('cta_click', { cta: 'fab' }));
    }

    // Wizard gestart: de eerste keuze in het formulier (9-12-2026), tegenover wizard_complete.
    const wiz = document.querySelector('[data-wizard-form]');
    if (wiz) wiz.addEventListener('change', () => window.rrTrack('wizard_start', {}), { once: true });

    // CTA in beeld (9-12-2026): data-cta-view="naam" telt één keer per pagina als de knop half zichtbaar is.
    if ('IntersectionObserver' in window) {
      const seen = new IntersectionObserver((entries) => entries.forEach((en) => {
        if (!en.isIntersecting) return;
        seen.unobserve(en.target);
        window.rrTrack('cta_view', { cta: en.target.dataset.ctaView });
      }), { threshold: 0.5 });
      document.querySelectorAll('[data-cta-view]').forEach((el) => seen.observe(el));
    }

    // Klik op een CTA met data-cta="naam" (9-12-2026, o.a. proefles per rijschool): cta_click.
    document.addEventListener('click', (e) => {
      const a = e.target.closest('[data-cta]');
      if (a) window.rrTrack('cta_click', { cta: a.dataset.cta });
    });

    // Events die al in de HTML staan (bijvoorbeeld een wizard-uitslag): data-track-view.
    document.querySelectorAll('[data-track-view]').forEach((el) => {
      let params = {};
      try { params = JSON.parse(el.dataset.trackParams || '{}'); } catch (e) { /* leeg laten */ }
      window.rrTrack(el.dataset.trackView, params);
    });
  });

  // Bezoek en kliks per motorzaak (7-12-2026), zelf geteld zonder cookies: App\Support\ShopStats.
  // Een weergave telt één keer per zaak per sessie (sessionStorage, geen identificatie), zodat
  // herladen de cijfers niet opblaast. window.rrShopStat gebruikt motorkaart.js ook.
  window.rrShopStat = (zaak, actie) => {
    if (!zaak) return;
    try {
      const body = new URLSearchParams({ z: zaak, a: actie });
      if (!(navigator.sendBeacon && navigator.sendBeacon('/zaak-stat', body))) fetch('/zaak-stat', { method: 'POST', body, keepalive: true });
    } catch (e) { /* niet erg */ }
  };
  document.addEventListener('DOMContentLoaded', () => {
    const shop = document.querySelector('[data-shop-stat]');
    if (!shop) return;
    const zaak = shop.dataset.shopStat;
    let seen = false;
    try { seen = sessionStorage.getItem('rr-zaak:' + zaak) === '1'; sessionStorage.setItem('rr-zaak:' + zaak, '1'); } catch (e) { /* privémodus: gewoon tellen */ }
    if (!seen) window.rrShopStat(zaak, 'view');
  });
  document.addEventListener('click', (ev) => {
    const a = ev.target.closest('[data-stat]');
    const shop = a && document.querySelector('[data-shop-stat]');
    if (!shop) return;
    window.rrShopStat(shop.dataset.shopStat, a.dataset.stat);
    if (shop.dataset.shopStat.indexOf('motorrijschool/') !== 0) window.rrTrack('shop_click', { action: a.dataset.stat, shop: shop.dataset.shopStat });
  });

  // Kliks, gedelegeerd zodat ook later ingevoegde knoppen (simulatie-uitslag) meetellen.
  document.addEventListener('click', (ev) => {
    const a = ev.target.closest('a[href]');
    if (a) {
      let url;
      try { url = new URL(a.href, location.href); } catch (e) { url = null; }
      if (url) {
        const naar = url.host === location.host && url.pathname.match(/^\/naar\/([^/]+)\/([^/]+)/);
        if (naar) {
          window.rrTrack('offer_click', { motor: naar[1], destination: naar[2], source: url.searchParams.get('van') || 'onbekend' });
          // Zelf tellen vanuit de browser (20-12-2026): de /naar/-link alleen werd vooral door bots gevolgd.
          try {
            const body = new URLSearchParams({ m: naar[1], d: naar[2], s: url.searchParams.get('van') || '' });
            if (!(navigator.sendBeacon && navigator.sendBeacon('/naar-klik', body))) fetch('/naar-klik', { method: 'POST', body, keepalive: true });
          } catch (e) { /* niet erg */ }
        } else if (url.searchParams.get('utm_source') === 'rev-race.nl') {
          window.rrTrack('partner_click', { partner: url.hostname.replace(/^www\./, ''), link_url: url.origin + url.pathname });
          // Ook zelf tellen, zonder cookies: alleen domein en campagne (App\Support\ClickStore).
          try {
            const body = new URLSearchParams({ u: url.origin, c: url.searchParams.get('utm_campaign') || url.searchParams.get('utm_content') || '' });
            if (!(navigator.sendBeacon && navigator.sendBeacon('/klik', body))) fetch('/klik', { method: 'POST', body, keepalive: true });
          } catch (e) { /* niet erg */ }
        }
      }
    }
    const aff = ev.target.closest('[data-affiliate]');
    if (aff) window.rrTrack('affiliate_click', { offer: aff.dataset.affiliate, partner: aff.dataset.affiliatePartner || 'onbekend' });
    const share = ev.target.closest('[data-share-social], [data-share-copy]');
    if (share) window.rrTrack('share', { method: share.dataset.shareSocial || 'kopieer' });
  });
})();

document.addEventListener('DOMContentLoaded', () => {
  // Nav-uitklap (Ontdekken) en mobiel menu zijn native <details> + CSS-only
  // checkbox-hack in het redesign — geen JS meer nodig voor navigatie.

  document.querySelectorAll('[data-filter-bar]').forEach((filterBar) => {
    const grid = document.querySelector(`[data-filter-grid="${filterBar.dataset.filterBar}"]`);
    if (!grid) return;

    filterBar.addEventListener('click', (event) => {
      const button = event.target.closest('[data-filter]');
      if (!button) return;

      filterBar.querySelectorAll('[data-filter]').forEach((el) => el.classList.remove('is-active'));
      button.classList.add('is-active');

      const filter = button.dataset.filter;
      grid.querySelectorAll('[data-filter-category]').forEach((card) => {
        card.style.display = filter === 'alle' || card.dataset.filterCategory === filter ? '' : 'none';
      });
    });
  });
});

/* ==========================================================================
   RevRace 2.0: interactielaag en signature-momenten.
   Zie Website/redesign-v2/_design-system-2.md.
   ========================================================================== */
(() => {
  const RUST = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const ease = (t) => { t = Math.min(1, Math.max(0, t)); return t * t * (3 - 2 * t); };

  // Rekveer, letterlijk uit design-bibliotheek/demos/veer-tabindicator.html (zakelijk filter).
  class Rekveer {
    constructor(o, teken) { this.o = o; this.teken = teken; this.p = [0, 0]; this.v = [0, 0]; this.t = [0, 0]; this.kop = 1; this.trip = 1; this.loopt = false; }
    zet(a, b) { this.p = [a, b]; this.t = [a, b]; this.v = [0, 0]; this.teken(this); }
    naar(a, b) {
      if (RUST) return this.zet(a, b);
      const nu = (this.p[0] + this.p[1]) / 2, doel = (a + b) / 2;
      this.kop = doel >= nu ? 1 : 0; this.t = [a, b];
      this.trip = Math.max(1, Math.abs(this.t[this.kop] - this.p[this.kop]));
      if (!this.loopt) { this.loopt = true; this.vorige = performance.now(); requestAnimationFrame(this.lus); }
    }
    stap(h) {
      const { K, C, kMin, kMax, zeta } = this.o, k = this.kop, s = 1 - k;
      this.v[k] += (-K * (this.p[k] - this.t[k]) - C * this.v[k]) * h; this.p[k] += this.v[k] * h;
      const home = 1 - ease(Math.abs(this.p[k] - this.t[k]) / this.trip);
      const KB = kMin + (kMax - kMin) * home, CB = zeta * 2 * Math.sqrt(KB);
      this.v[s] += (-KB * (this.p[s] - this.t[s]) - CB * this.v[s]) * h; this.p[s] += this.v[s] * h;
    }
    rust() { return [0, 1].every((i) => Math.abs(this.v[i]) < 4 && Math.abs(this.p[i] - this.t[i]) < 0.3); }
    lus = (nu) => {
      let dt = Math.min(0.05, (nu - this.vorige) / 1000); this.vorige = nu;
      while (dt > 0) { const h = Math.min(dt, 1 / 240); this.stap(h); dt -= h; }
      if (this.rust()) { this.p = [...this.t]; this.v = [0, 0]; this.loopt = false; }
      this.teken(this);
      if (this.loopt) requestAnimationFrame(this.lus);
    };
  }
  const FILTER = { K: 320, C: 32, kMin: 150, kMax: 320, zeta: 0.95 };

  // Signature: vijf startlichten aan, uit, dan rijden de motoren de startopstelling in.
  const runs = new WeakMap();
  const lightsOut = (scope, { slow = false } = {}) => {
    const lights = [...scope.querySelectorAll('.lights i')];
    const cars = [...scope.querySelectorAll('.slot__car')];
    const run = (runs.get(scope) || 0) + 1; runs.set(scope, run);
    const live = () => runs.get(scope) === run;
    if (RUST || !lights.length) { cars.forEach((c) => c.classList.add('is-in')); return; }
    const step = slow ? 200 : 100;
    lights.forEach((l, i) => setTimeout(() => live() && l.classList.add('on'), i * step));
    setTimeout(() => {
      if (!live()) return;
      lights.forEach((l) => l.classList.remove('on'));
      cars.forEach((c, i) => setTimeout(() => live() && c.classList.add('is-in'), i * 85));
    }, lights.length * step + (slow ? 320 : 120));
  };

  // Veer-filter: de pil veert naar de gekozen knop. Ook gebruikt door de simulatiepagina.
  const bindFilter = (f, onPick) => {
    const base = f.querySelector('.filter__base'), pill = f.querySelector('.filter__pill');
    pill.innerHTML = [...base.children].map((b) => `<span>${b.textContent}</span>`).join('');
    const veer = new Rekveer(FILTER, (v) => { pill.style.setProperty('--l', v.p[0] + 'px'); pill.style.setProperty('--r', v.p[1] + 'px'); });
    const edges = (b) => [b.offsetLeft - 4, b.offsetLeft - 4 + b.offsetWidth];
    const init = () => veer.zet(...edges(base.querySelector('[aria-pressed="true"]')));
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(init);
    window.addEventListener('resize', init);
    base.querySelectorAll('button').forEach((b) => b.addEventListener('click', () => {
      if (b.getAttribute('aria-pressed') === 'true') return;
      base.querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      veer.naar(...edges(b));
      onPick(b.dataset.value);
    }));
    return { reset: init };
  };
  // Voor js/overzicht.js (merken, segmenten, A2).
  window.RR = { bindFilter, RUST };

  document.addEventListener('DOMContentLoaded', () => {
    // Header krijgt een achtergrond zodra er gescrold is.
    const header = document.querySelector('.header');
    if (header) {
      const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
      window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
      const toggle = document.getElementById('nav-toggle');
      if (toggle) toggle.addEventListener('change', () => header.classList.toggle('is-open', toggle.checked));
    }

    // Menu: één paneel tegelijk open; sluiten bij klik ernaast of Escape (6-12-2026).
    // Op mobiel (tot 1080px) is het een doorklikmenu: een kopje schuift het submenu van rechts in,
    // met Terug en de titel bovenin; het kruisje (de burger) sluit altijd alles.
    const drops = [...document.querySelectorAll('.nav__dropdown')];
    const navPanel = document.querySelector('.nav__panel');
    const navToggle = document.getElementById('nav-toggle');
    const mobileNav = window.matchMedia('(max-width: 1080px)');
    const closeSub = (d, animate = true) => {
      const sub = d.querySelector('.nav__mega, .nav__dropdown-menu');
      const done = () => { d.open = false; navPanel && navPanel.classList.remove('is-sub'); };
      if (animate && !RUST && mobileNav.matches && sub) {
        navPanel.classList.remove('is-sub');
        sub.animate([{ transform: 'none', opacity: 1 }, { transform: 'translateX(100%)', opacity: 0 }], { duration: 220, easing: 'cubic-bezier(.4, 0, 1, 1)' }).onfinish = done;
      } else done();
    };
    drops.forEach((d) => {
      const sub = d.querySelector('.nav__mega, .nav__dropdown-menu');
      const summary = d.querySelector('summary');
      if (sub && !sub.querySelector('.nav__subhead')) {
        const head = document.createElement('div');
        head.className = 'nav__subhead';
        head.innerHTML = '<button type="button" class="nav__back"><svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4L6 9l5 5"/></svg>Terug</button><span class="nav__subtitle"></span>';
        head.querySelector('.nav__subtitle').textContent = summary.textContent.trim();
        sub.prepend(head);
        head.querySelector('.nav__back').addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); closeSub(d); summary.focus({ preventScroll: true }); });
      }
      summary.addEventListener('pointerdown', () => { d.dataset.pointer = '1'; });
      summary.addEventListener('keydown', () => { delete d.dataset.pointer; });
      d.addEventListener('toggle', () => {
        if (!d.open) return;
        drops.forEach((o) => { if (o !== d) o.open = false; });
        if (mobileNav.matches && navPanel) {
          navPanel.classList.add('is-sub');
          sub.scrollTop = 0;
          if (!d.dataset.pointer) setTimeout(() => { const b = sub.querySelector('.nav__back'); if (b) b.focus({ preventScroll: true }); }, 60);
        }
      });
    });
    document.addEventListener('click', (e) => { if (!mobileNav.matches && !e.target.closest('.nav__dropdown')) drops.forEach((d) => { d.open = false; }); });
    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      const open = drops.find((d) => d.open);
      if (open) { closeSub(open, false); open.querySelector('summary').focus(); }
      else if (navToggle && navToggle.checked) { navToggle.checked = false; navToggle.dispatchEvent(new Event('change')); }
    });
    if (navToggle) navToggle.addEventListener('change', () => {
      document.documentElement.classList.toggle('nav-open', navToggle.checked && mobileNav.matches);
      if (!navToggle.checked) drops.forEach((d) => closeSub(d, false));
    });
    mobileNav.addEventListener('change', () => { drops.forEach((d) => closeSub(d, false)); document.documentElement.classList.remove('nav-open'); });

    // Zoeken (6-12-2026): overlay met live resultaten uit /zoeken.json, pijltjes en Enter, Escape sluit.
    const sBox = document.querySelector('[data-site-search]');
    if (sBox) {
      const sIn = sBox.querySelector('[data-search-input]');
      const sList = sBox.querySelector('[data-search-results]');
      const sEmpty = sBox.querySelector('[data-search-empty]');
      const TYPE = { page: 'Pagina', motor: 'Motor', brand: 'Merk', dealer: 'Motorzaak', circuit: 'Circuit', segment: 'Segment', article: 'Kennis' };
      let sTimer, sCtl, sIdx = -1, lastFocus = null;
      const esc = (t) => t.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
      const openSearch = () => {
        lastFocus = document.activeElement;
        if (navToggle && navToggle.checked) { navToggle.checked = false; navToggle.dispatchEvent(new Event('change')); }
        sBox.hidden = false; document.documentElement.classList.add('search-open');
        requestAnimationFrame(() => sIn.focus());
      };
      const closeSearch = () => { sBox.hidden = true; document.documentElement.classList.remove('search-open'); if (lastFocus) lastFocus.focus({ preventScroll: true }); };
      const mark = (i) => { const items = [...sList.querySelectorAll('a')]; sIdx = Math.max(-1, Math.min(i, items.length - 1)); items.forEach((a, n) => a.setAttribute('aria-selected', String(n === sIdx))); if (items[sIdx]) items[sIdx].scrollIntoView({ block: 'nearest' }); };
      const render = (rows, q) => {
        sEmpty.hidden = !!q;
        sList.innerHTML = rows.length ? rows.map((r) => `<li><a href="${esc(r.url)}" role="option" aria-selected="false"><span class="search__t">${esc(TYPE[r.type] || '')}</span><b>${esc(r.label)}</b><small>${esc(r.sub)}</small></a></li>`).join('')
          : (q ? `<li class="search__none">Niets gevonden voor "${esc(q)}". Probeer een merk, model of plaats.</li>` : '');
        sIdx = -1;
      };
      sIn.addEventListener('input', () => {
        clearTimeout(sTimer);
        const q = sIn.value.trim();
        if (q.length < 2) { render([], ''); return; }
        sTimer = setTimeout(async () => {
          if (sCtl) sCtl.abort();
          sCtl = new AbortController();
          try {
            const res = await fetch('/zoeken.json?q=' + encodeURIComponent(q), { signal: sCtl.signal, headers: { Accept: 'application/json' } });
            render((await res.json()).results || [], q);
          } catch (e) { /* afgebroken of offline */ }
        }, 140);
      });
      sIn.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') { e.preventDefault(); mark(sIdx + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); mark(sIdx - 1); }
        else if (e.key === 'Enter') { const a = sList.querySelectorAll('a')[sIdx < 0 ? 0 : sIdx]; if (a) { e.preventDefault(); if (window.rrTrack) window.rrTrack('search', { q: sIn.value.trim().slice(0, 40) }); location.href = a.href; } }
      });
      sList.addEventListener('click', (e) => { if (e.target.closest('a') && window.rrTrack) window.rrTrack('search', { q: sIn.value.trim().slice(0, 40) }); });
      document.querySelectorAll('[data-search-open]').forEach((b) => b.addEventListener('click', openSearch));
      sBox.querySelectorAll('[data-search-close]').forEach((b) => b.addEventListener('click', closeSearch));
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !sBox.hidden) { e.stopPropagation(); closeSearch(); }
        if (e.key === '/' && sBox.hidden && !/input|textarea|select/i.test(document.activeElement.tagName)) { e.preventDefault(); openSearch(); }
      }, true);
    }

    // Je motor reist mee (6-12-2026): model- en vergelijkingspagina's onthouden de motor in deze
    // browser (alleen gemak, geen account, mag leeg terugkomen). Kosten per maand vult hem in,
    // motorzaken wijst naar de dealers van dat merk.
    const RKEY = 'rr_recent_motors';
    let recent = [];
    try { recent = JSON.parse(localStorage.getItem(RKEY) || '[]'); } catch (e) { recent = []; }
    const remember = [...document.querySelectorAll('[data-remember-motor]')].map((el) => { try { return JSON.parse(el.dataset.rememberMotor); } catch (e) { return null; } }).filter(Boolean);
    if (remember.length) {
      remember.forEach((m) => { recent = [m, ...recent.filter((r) => r.id !== m.id)]; });
      recent = recent.slice(0, 4);
      try { localStorage.setItem(RKEY, JSON.stringify(recent)); } catch (e) { /* privévenster */ }
    }
    const last = recent[0];
    const calcSel = document.querySelector('[data-calc-motor]');
    if (calcSel && last && !calcSel.hasAttribute('data-fixed') && !calcSel.value && calcSel.querySelector(`option[value="${last.id}"]`)) {
      calcSel.value = String(last.id);
      calcSel.dispatchEvent(new Event('change'));
      const hint = document.querySelector('[data-recent-hint]');
      if (hint) {
        hint.hidden = false;
        hint.querySelector('[data-recent-clear]').addEventListener('click', () => { calcSel.value = ''; calcSel.dispatchEvent(new Event('change')); hint.hidden = true; });
      }
    }
    const recentDealer = document.querySelector('[data-recent-dealer]');
    if (recentDealer && last && last.dealer) {
      recentDealer.href = last.dealer;
      recentDealer.querySelector('[data-recent-label]').textContent = last.label;
      recentDealer.hidden = false;
    }

    // Deel de uitslag: native deelmenu op mobiel, anders de link kopiëren.
    document.querySelectorAll('[data-share]').forEach((b) => b.addEventListener('click', async () => {
      const label = b.querySelector('[data-share-label]');
      const payload = { title: b.dataset.shareTitle, text: b.dataset.shareText, url: location.href.split('#')[0] };
      try {
        if (navigator.share) { await navigator.share(payload); }
        else { await navigator.clipboard.writeText(payload.url); label.textContent = 'Link gekopieerd'; setTimeout(() => { label.textContent = 'Deel de uitslag'; }, 2200); }
        if (window.rrTrack) window.rrTrack('share', { method: navigator.share ? 'native' : 'copy' });
      } catch (e) { /* gebruiker annuleerde */ }
    }));

    // Mobiele actiebalk: verschijnt zodra de race uit beeld is gescrold.
    const mbar = document.querySelector('[data-mbar]');
    const raceEl = document.querySelector('[data-race]');
    if (mbar && raceEl && 'IntersectionObserver' in window) {
      mbar.hidden = false;
      new IntersectionObserver(([e]) => mbar.classList.toggle('is-on', !e.isIntersecting && e.boundingClientRect.top < 0)).observe(raceEl);
      const rep = mbar.querySelector('[data-mbar-replay]');
      if (rep) rep.addEventListener('click', () => setTimeout(() => raceEl.querySelector('[data-race-replay]')?.click(), 450));
    }

    // Scroll-reveal, timing-flash, finishvlag.
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
      if (!e.isIntersecting) return;
      e.target.classList.add('is-in'); io.unobserve(e.target);
    }), { threshold: 0.15 });
    document.querySelectorAll('[data-reveal], [data-inview], .timing, .finish').forEach((el) => io.observe(el));

    // Tellers die oplopen als ze in beeld komen.
    if (!RUST) {
      const counter = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (!e.isIntersecting) return;
        counter.unobserve(e.target);
        const el = e.target, end = Number(el.dataset.count), t0 = performance.now();
        const tick = (t) => { const p = Math.min((t - t0) / 900, 1); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(tick); };
        requestAnimationFrame(tick);
      }), { threshold: 0.5 });
      document.querySelectorAll('[data-count]').forEach((el) => counter.observe(el));
    }

    // Startopstelling die bij laden al resultaten heeft (wizard).
    document.querySelectorAll('[data-lights-on-load]').forEach((scope) => lightsOut(scope, { slow: true }));

    // Rijstijlkiezer op de home: veer-filters plus startopstelling uit data-advice.
    document.querySelectorAll('[data-style-picker]').forEach((picker) => {
      const data = JSON.parse(picker.querySelector('script[type="application/json"]').textContent);
      const grid = picker.querySelector('[data-startgrid]');
      const link = picker.querySelector('[data-advice-link]');
      const pressed = (key) => picker.querySelector(`[data-key="${key}"] [aria-pressed="true"]`)?.dataset.value;
      const state = { voorkeur: pressed('voorkeur') || 'relax', ervaring: pressed('ervaring') || 'beginner' };
      // Hero-foto en bijschrift volgen de rijstijl; de eerste foto zoomt bij binnenkomst in.
      const showPhoto = (key) => {
        picker.classList.add('is-ready');
        picker.querySelectorAll('[data-photo]').forEach((img) => img.classList.toggle('is-on', img.dataset.photo === key));
        picker.querySelectorAll('.hero3__credit [data-for]').forEach((c) => c.classList.toggle('is-on', c.dataset.for === key));
      };
      const fmt = (n) => n.toFixed(2).replace('.', ',');
      const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

      const render = () => {
        const rows = (data[state.ervaring] || {})[state.voorkeur] || [];
        grid.innerHTML = rows.length ? rows.map((m, i) => `
          <div class="slot" style="--row:${i}">
            <div class="slot__pos">P${i + 1}</div>
            <div class="slot__car">
              <div class="slot__name"><a href="${esc(m.url)}">${esc(m.label)}</a>${m.a2 ? '<span class="a2">A2</span>' : ''}</div>
              <div class="slot__specs"><span><b>${m.hp}</b> pk</span><span><b>${m.kg}</b> kg</span><span><b>${fmt(m.hp / m.kg)}</b> pk/kg</span></div>
            </div>
          </div>`).join('') : '<p class="grid-empty">Nog geen motoren voor deze combinatie.</p>';
        if (link) {
          const url = new URL(link.href, window.location.origin);
          url.searchParams.set('ervaring', state.ervaring); url.searchParams.set('voorkeur', state.voorkeur);
          link.href = url.pathname + url.search + '#advies';
        }
        lightsOut(picker, { slow: false });
      };

      picker.querySelectorAll('.filter').forEach((f) => bindFilter(f, (value) => {
        state[f.dataset.key] = value;
        if (f.dataset.key === 'voorkeur') showPhoto(value);
        render();
      }));
      // ?stijl=bochten|snelheid|relax opent de home op die rijstijl (te delen link).
      const stijl = new URLSearchParams(location.search).get('stijl');
      const pick = stijl && picker.querySelector(`[data-key="voorkeur"] button[data-value="${CSS.escape(stijl)}"]`);
      if (pick) pick.click();

      // Op mobiel staat de grid onder de vouw: start de lichten pas als hij in beeld komt,
      // anders is het signature-moment al voorbij voordat iemand er is.
      const start = () => (grid.querySelectorAll('.slot__car').length ? lightsOut(picker, { slow: true }) : render());
      if (window.innerWidth <= 760 && 'IntersectionObserver' in window) {
        const seen = new IntersectionObserver((es) => {
          if (!es.some((e) => e.isIntersecting)) return;
          seen.disconnect(); start();
        }, { threshold: 0.35 });
        seen.observe(grid);
      } else start();
    });

    // Inhoudsopgave volgt de sectie die in beeld is.
    const tocLinks = [...document.querySelectorAll('.toc a')];
    if (tocLinks.length) {
      const setActive = (id) => tocLinks.forEach((a) => a.classList.toggle('is-active', a.getAttribute('href') === '#' + id));
      const tocIo = new IntersectionObserver((es) => es.forEach((e) => e.isIntersecting && setActive(e.target.id)), { rootMargin: '-20% 0px -70% 0px' });
      tocLinks.forEach((a) => { const h = document.getElementById(a.getAttribute('href').slice(1)); if (h) tocIo.observe(h); });
      setActive(tocLinks[0].getAttribute('href').slice(1));
    }

    // Wizard: sectorbalk loopt vol terwijl het formulier ingevuld wordt.
    const wiz = document.querySelector('[data-wizard-form]');
    if (wiz) {
      const bars = wiz.querySelectorAll('.sectorbar span');
      const progress = () => {
        const filled = [
          wiz.querySelector('[name=ervaring]:checked'),
          wiz.querySelector('[name=voorkeur]:checked'),
          wiz.querySelector('[name="terrein[]"]:checked'),
          ['leeftijd', 'lengte', 'gewicht'].some((n) => wiz.elements[n] && wiz.elements[n].value),
        ];
        bars.forEach((b, i) => b.classList.toggle('done', Boolean(filled[i])));
      };
      wiz.addEventListener('input', progress); wiz.addEventListener('change', progress); progress();
    }
  });
  // Race over 500 meter op de vergelijkpagina (signature-moment). De samples (x in m, v in
  // km/u) worden omgerekend naar positie in de tijd en geschaald naar de echte eindtijd.
  const raceTrace = (side, distance = 500) => {
    const pts = [{ t: 0, x: 0, v: 0 }];
    side.s.forEach((p) => {
      const last = pts[pts.length - 1];
      const dx = p.x - last.x;
      if (dx <= 0) return;
      const vAvg = Math.max((p.v + last.v) / 2 / 3.6, 0.5);
      pts.push({ t: last.t + dx / vAvg, x: p.x, v: p.v });
    });
    // Het laatste sample ligt net voor de streep; trek de lijn door tot de finish.
    const last = pts[pts.length - 1];
    if (last.x < distance) pts.push({ t: last.t + (distance - last.x) / Math.max(last.v / 3.6, 0.5), x: distance, v: last.v });
    const k = pts.length > 1 ? side.t / pts[pts.length - 1].t : 1;
    pts.forEach((p) => { p.t *= k; });
    return pts;
  };
  const raceAt = (pts, t) => {
    if (t <= 0) return { x: 0, v: 0 };
    for (let i = 1; i < pts.length; i++) {
      if (pts[i].t >= t) {
        const f = (t - pts[i - 1].t) / ((pts[i].t - pts[i - 1].t) || 1);
        return { x: pts[i - 1].x + f * (pts[i].x - pts[i - 1].x), v: pts[i - 1].v + f * (pts[i].v - pts[i - 1].v) };
      }
    }
    const end = pts[pts.length - 1];
    return { x: end.x, v: end.v };
  };
  const fmtS = (n) => n.toFixed(2).replace('.', ',') + ' s';
  // Signature (6-12-2026): de eindtijd klapt om als een timingbord langs de baan. Cijfers rollen
  // kort door willekeurige waarden en vallen dan van links naar rechts op hun plek.
  const flap = (el, text) => {
    if (RUST) { el.textContent = text; return; }
    el.innerHTML = [...text].map((c, i) => `<span class="flap${/\d/.test(c) ? ' flap--d' : ''}" style="--i:${i}">${c}</span>`).join('');
    el.querySelectorAll('.flap--d').forEach((d, i) => {
      const final = d.textContent; let n = 0;
      const id = setInterval(() => {
        n++;
        if (n > 5 + i * 2) { d.textContent = final; d.classList.add('is-set'); clearInterval(id); return; }
        d.textContent = Math.floor(Math.random() * 10);
      }, 45);
    });
  };
  window.RevRace = { lightsOut, bindFilter, raceTrace, raceAt, RUST };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-race]').forEach((race) => {
      const data = JSON.parse(race.querySelector('[data-race-json]').textContent);
      const lanes = { a: race.querySelector('[data-lane="a"]'), b: race.querySelector('[data-lane="b"]') };
      const tabs = [...race.querySelectorAll('[data-race-tab]')];
      const replay = race.querySelector('[data-race-replay]');
      let key = tabs[0]?.dataset.raceTab, frame = 0, started = false;

      const draw = (sides, t, vMax) => ['a', 'b'].forEach((s) => {
        const pos = raceAt(sides[s], t), lane = lanes[s], bike = lane.querySelector('.lane__bike');
        const done = t >= data[key][s].t;
        bike.style.setProperty('--p', (pos.x / 500).toFixed(4));
        bike.style.setProperty('--v', done ? 0 : (pos.v / vMax).toFixed(3));
        lane.classList.toggle('is-done', done);
        const el = lane.querySelector('[data-lane-time]');
        if (!done) { el.textContent = Math.round(pos.v) + ' km/u'; delete el.dataset.flap; }
        else if (el.dataset.flap !== key) { el.dataset.flap = key; flap(el, fmtS(data[key][s].t)); }
      });

      const run = () => {
        cancelAnimationFrame(frame);
        const race = data[key];
        const sides = { a: raceTrace(race.a), b: raceTrace(race.b) };
        const vMax = Math.max(...race.a.s.map((p) => p.v), ...race.b.s.map((p) => p.v), 1);
        const end = Math.max(race.a.t, race.b.t);
        const winner = race.winner.toLowerCase();
        Object.entries(lanes).forEach(([s, l]) => l.classList.remove('is-winner', 'is-done'));
        replay.hidden = true;
        const finish = () => {
          draw(sides, end, vMax);
          lanes[winner].classList.add('is-winner');
          replay.hidden = false;
        };
        if (RUST) return finish();
        // De snelste doet er ongeveer 3,2 seconde over: lang genoeg om te volgen, kort genoeg
        // om niet te wachten. Het verschil tussen beide blijft op schaal.
        const speed = Math.min(race.a.t, race.b.t) / 3.2;
        const t0 = performance.now();
        const tick = (now) => {
          const t = ((now - t0) / 1000) * speed;
          if (t >= end) return finish();
          draw(sides, t, vMax);
          frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
      };

      tabs.forEach((tab) => tab.addEventListener('click', () => {
        key = tab.dataset.raceTab;
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        race.querySelectorAll('[role="tabpanel"]').forEach((p) => { p.hidden = p.id !== 'race-' + key; });
        run();
      }));
      replay.addEventListener('click', run);

      // Pas starten als de baan echt in beeld is, anders is de race voorbij voor iemand kijkt.
      const seen = new IntersectionObserver((es) => {
        if (started || !es.some((e) => e.isIntersecting)) return;
        started = true; seen.disconnect(); run();
      }, { threshold: 0.5 });
      seen.observe(race.querySelector('.track'));
    });

    // Aanbodbalk: zichtbaar zodra de keuzekaarten boven uit beeld zijn gescrold.
    const bar = document.querySelector('[data-buybar]'), pick = document.querySelector('[data-pick]');
    if (bar && pick) {
      bar.hidden = false;
      new IntersectionObserver(([e]) => {
        bar.classList.toggle('is-in', !e.isIntersecting && e.boundingClientRect.top < 0);
      }).observe(pick);
    }

    // Garageknop: werkt op publiek gecachte pagina's. Ingelogd = XSRF-cookie aanwezig.
    const xsrf = () => {
      const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
      return m ? decodeURIComponent(m[1]) : null;
    };
    // Gedelegeerd, zodat ook knoppen werken die later in de pagina komen (simulatie-uitslag).
    document.addEventListener('click', async (ev) => {
      const btn = ev.target.closest('[data-garage]');
      if (!btn) return;
      if (btn.dataset.state === 'done') return;
      if (btn.dataset.state === 'busy') { ev.preventDefault(); return; }
      if (btn.dataset.state === 'full') { ev.preventDefault(); window.location = '/garage'; return; }
      const token = xsrf();
      if (!token) return; // gast: de link zelf gaat naar registreren met ?bewaar=
      ev.preventDefault();
      btn.dataset.state = 'busy';
      const minimum = new Promise((r) => setTimeout(r, RUST ? 0 : 650));
      let state = 'added';
      try {
        for (const id of btn.dataset.garage.split(',')) {
          const res = await fetch('/garage', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token },
            body: JSON.stringify({ motor_id: Number(id) }),
          });
          if (res.status === 401 || res.status === 419) { window.location = btn.href; return; }
          if (!res.ok) throw new Error(String(res.status));
          state = (await res.json()).state;
          if (state === 'full') break;
        }
        await minimum;
        btn.dataset.state = state === 'full' ? 'full' : 'done';
        if (state !== 'full') window.rrTrack('garage_add', { motor_ids: btn.dataset.garage });
      } catch (e) {
        window.location = btn.href;
      }
    });
  });
})();
