/* ==========================================================================
   Platformpagina's (5-12-2026): trackdays, verzekering, motorzaken.
   - pole: startlichten als de partnerkaart in beeld komt, aanbod als tabs
   - lijsten: filteren en sorteren met teller, kaarten schuiven naar hun plek (FLIP)
   - tracklist: sorteren op organisatoren of rijtijd
   Leunt op window.RR uit site.js (veer-filter, RUST = reduced motion).
   ========================================================================== */
(() => {
  const EASE = 'cubic-bezier(.22, 1, .36, 1)';

  // Schuif elementen van hun oude naar hun nieuwe plek. change() doet de DOM-wijziging.
  const flip = (items, change, RUST) => {
    const before = new Map(items.map((el) => [el, el.getBoundingClientRect()]));
    change();
    if (RUST) return;
    items.forEach((el) => {
      if (el.hidden) return;
      const a = before.get(el), b = el.getBoundingClientRect();
      if (!a || a.width === 0) {
        el.animate([{ opacity: 0, transform: 'translateY(12px)' }, { opacity: 1, transform: 'none' }], { duration: 300, easing: EASE });
        return;
      }
      const dx = a.left - b.left, dy = a.top - b.top;
      if (dx || dy) el.animate([{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }], { duration: 420, easing: EASE });
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    const RR = window.RR;
    if (!RR) return;
    const RUST = RR.RUST;

    // Partnerkaart: aanbod als tabs, startlichten bij binnenkomst.
    document.querySelectorAll('[data-pole]').forEach((pole) => {
      const tabs = pole.querySelector('[data-pole-tabs]');
      const offers = [...pole.querySelectorAll('[data-pole-offer]')];
      if (tabs && offers.length > 1) {
        tabs.hidden = false;
        const show = (i) => offers.forEach((o) => { o.hidden = o.dataset.poleOffer !== String(i); });
        show(0);
        RR.bindFilter(tabs.querySelector('.filter'), (v) => {
          tabs.querySelectorAll('[role="tab"]').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.value === v)));
          show(v);
          const shown = offers.find((o) => !o.hidden);
          if (!RUST && shown) shown.animate([{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 240, easing: EASE });
        });
      }
      const lights = [...pole.querySelectorAll('.lights i')];
      if (!lights.length || RUST) return;
      const io = new IntersectionObserver((entries) => {
        if (!entries[0].isIntersecting) return;
        io.disconnect();
        lights.forEach((l, i) => setTimeout(() => l.classList.add('on'), 200 + i * 220));
        setTimeout(() => { lights.forEach((l) => l.classList.remove('on')); pole.classList.add('is-go'); }, 200 + lights.length * 220 + 380);
      }, { threshold: 0.5 });
      io.observe(pole);
    });

    // Organisatorenlijst.
    document.querySelectorAll('[data-tdl]').forEach((box) => {
      const grid = box.querySelector('.tdl__grid');
      const items = [...box.querySelectorAll('[data-tdl-item]')];
      const count = box.querySelector('[data-tdl-count]');
      const noun = box.querySelector('[data-tdl-noun]');
      const empty = box.querySelector('[data-tdl-empty]');
      const state = { filter: 'all', sort: 'name' };
      const num = (v, fallback) => (v === '' ? fallback : Number(v));
      const sorters = {
        name: (a, b) => a.dataset.name.localeCompare(b.dataset.name, 'nl'),
        price: (a, b) => num(a.dataset.price, 1e9) - num(b.dataset.price, 1e9) || sorters.name(a, b),
        circuits: (a, b) => Number(b.dataset.circuits) - Number(a.dataset.circuits) || sorters.name(a, b),
      };
      const apply = () => flip(items, () => {
        let n = 0;
        items.forEach((el) => {
          el.classList.add('is-in'); // reveal niet opnieuw laten spelen
          el.hidden = state.filter !== 'all' && el.dataset[state.filter] !== '1';
          if (!el.hidden) n++;
        });
        [...items].sort(sorters[state.sort]).forEach((el) => grid.appendChild(el));
        count.textContent = n;
        noun.textContent = n === 1 ? (box.dataset.one || 'organisator') : (box.dataset.many || 'organisatoren');
        empty.hidden = n > 0;
      }, RUST);
      const f = box.querySelector('[data-tdl-filter]');
      const s = box.querySelector('[data-tdl-sort]');
      if (f) RR.bindFilter(f, (v) => { state.filter = v; apply(); if (window.rrTrack) window.rrTrack('list_filter', { list: box.dataset.list || 'trackdays', value: v }); });
      if (s) RR.bindFilter(s, (v) => { state.sort = v; apply(); });
    });

    // Kaarten of tabel.
    document.querySelectorAll('[data-view-toggle]').forEach((t) => {
      const scope = t.closest('[data-views]');
      const views = [...scope.querySelectorAll('[data-view]')];
      const show = (v) => views.forEach((el) => { el.hidden = el.dataset.view !== v; });
      t.hidden = false;
      show('cards');
      RR.bindFilter(t.querySelector('.filter'), (v) => {
        show(v);
        const shown = views.find((el) => !el.hidden);
        if (!RUST && shown) shown.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 220, easing: EASE });
      });
    });

    // Dealerlijsten: zoeken (plaats, postcode, naam), filter op merk of provincie (tegelkaart),
    // en op het overzicht eerst een beperkt aantal met "Toon alle".
    document.querySelectorAll('[data-dirlist]').forEach((box) => {
      const key = box.dataset.key;
      const limit = Number(box.dataset.limit || 0);
      const items = [...box.querySelectorAll('[data-dir-item]')];
      const groups = [...box.querySelectorAll('[data-dir-group]')];
      const count = box.querySelector('[data-dir-count]');
      const noun = box.querySelector('[data-dir-noun]');
      const where = box.querySelector('[data-dir-where]');
      const empty = box.querySelector('[data-dir-empty]');
      const reset = box.querySelector('[data-dir-reset]');
      const more = box.querySelector('[data-dir-more]');
      const search = box.querySelector('[data-dir-search]');
      const tiles = [...box.querySelectorAll('[data-tilemap-filter] button')];
      const many = noun ? noun.textContent.trim() : '';
      const one = many === 'dealers' ? 'dealer' : 'vestiging';
      const baseWhere = where ? where.textContent : '';
      const state = { filter: 'all', q: '', open: !limit, label: '', origin: null };
      const flat = box.querySelector('.dir--all');
      const groupWrap = box.querySelector('.dir-groups');
      const locate = box.querySelector('[data-dir-locate]');
      const PC = /^\s*([1-9]\d{3})\s?([a-zA-Z]{2})?\s*$/;
      const km = (a, b) => { const R = 6371, r = Math.PI / 180, dLa = (b.lat - a.lat) * r, dLo = (b.lon - a.lon) * r; const h = Math.sin(dLa / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin(dLo / 2) ** 2; return 2 * R * Math.asin(Math.sqrt(h)); };
      const setOrigin = (o, label) => {
        state.origin = o; state.label = o ? label : '';
        items.forEach((el) => {
          const d = el.querySelector('[data-dist]');
          if (!o || !el.dataset.lat) { el.dataset.km = 9999; if (d) d.hidden = true; return; }
          const k = km(o, { lat: +el.dataset.lat, lon: +el.dataset.lon });
          el.dataset.km = k.toFixed(2);
          if (d) { d.hidden = false; d.textContent = (k < 10 ? k.toFixed(1).replace('.', ',') : Math.round(k)) + ' km'; }
        });
        if (o) {
          const byKm = (a, b) => a.dataset.km - b.dataset.km;
          items.sort(byKm);
          if (flat) items.forEach((el) => flat.appendChild(el));
          if (groupWrap) {
            groups.forEach((g) => { const list = g.querySelector('.dir'); [...g.querySelectorAll('[data-dir-item]')].sort(byKm).forEach((el) => list.appendChild(el)); g.dataset.km = Math.min(...[...g.querySelectorAll('[data-dir-item]')].map((el) => +el.dataset.km)); });
            [...groups].sort((a, b) => a.dataset.km - b.dataset.km).forEach((g) => groupWrap.appendChild(g));
          }
        }
        apply();
        if (o && window.rrTrack) window.rrTrack('dealer_near', { via: label === 'jouw locatie' ? 'locatie' : 'postcode' });
      };
      if (locate && 'geolocation' in navigator) {
        locate.addEventListener('click', () => {
          locate.classList.add('is-busy');
          navigator.geolocation.getCurrentPosition((p) => { locate.classList.remove('is-busy'); if (search) search.value = ''; state.q = ''; setOrigin({ lat: p.coords.latitude, lon: p.coords.longitude }, 'jouw locatie'); },
            () => { locate.classList.remove('is-busy'); locate.textContent = 'Locatie niet beschikbaar, typ je postcode'; }, { timeout: 8000, maximumAge: 600000 });
        });
      } else if (locate) { locate.hidden = true; }
      const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim();
      const apply = (animate = true) => {
        const q = state.origin ? '' : norm(state.q);
        const hits = items.filter((el) => {
          const f = state.filter === 'all' || (key === 'brands' ? el.dataset.brands.split('|').includes(state.filter) : el.dataset.province === state.filter);
          return f && (!q || norm(el.dataset.search).includes(q));
        });
        const capped = !state.open && !q && (state.filter === 'all' || state.origin);
        items.forEach((el) => { el.hidden = true; });
        hits.forEach((el, i) => { el.hidden = capped && i >= limit; });
        groups.forEach((g) => { g.hidden = !g.querySelector('[data-dir-item]:not([hidden])'); });
        count.textContent = hits.length;
        if (noun) noun.textContent = hits.length === 1 ? one : many;
        if (where) where.textContent = state.origin ? 'op afstand vanaf ' + state.label : (state.label ? 'in ' + state.label : baseWhere);
        if (empty) empty.hidden = hits.length > 0;
        if (reset) reset.hidden = state.filter === 'all';
        if (more) {
          more.hidden = !(capped && hits.length > limit);
          const n = more.querySelector('[data-dir-more-n]');
          if (n) n.textContent = hits.length;
        }
        if (animate && !RUST) {
          items.filter((el) => !el.hidden).slice(0, 12).forEach((el, i) => el.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 260, delay: i * 30, easing: EASE }));
        }
      };
      const f = box.querySelector('[data-dirlist-filter]');
      if (f) RR.bindFilter(f, (v) => { state.filter = v; apply(); if (window.rrTrack) window.rrTrack('list_filter', { list: 'motorzaken', value: v }); });
      tiles.forEach((t) => t.addEventListener('click', () => {
        const on = t.getAttribute('aria-pressed') !== 'true';
        tiles.forEach((x) => x.setAttribute('aria-pressed', String(on && x === t)));
        state.filter = on ? t.dataset.value : 'all';
        state.label = on ? t.querySelector('.tilemap__name').textContent : '';
        apply();
      }));
      if (reset) reset.addEventListener('click', () => { tiles.forEach((x) => x.setAttribute('aria-pressed', 'false')); state.filter = 'all'; state.label = ''; apply(); });
      let timer;
      if (search) search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
          const m = search.value.match(PC);
          if (m) {
            const pc = (m[1] + (m[2] || '')).toUpperCase();
            try {
              const r = await fetch('/postcode/' + pc, { headers: { Accept: 'application/json' } });
              if (r.ok) { const o = await r.json(); setOrigin(o, m[1] + (m[2] ? ' ' + m[2].toUpperCase() : '') + (o.place ? ' (' + o.place + ')' : '')); return; }
            } catch (e) { /* offline */ }
          }
          if (state.origin) { state.origin = null; state.label = ''; items.forEach((el) => { const d = el.querySelector('[data-dist]'); if (d) d.hidden = true; }); }
          state.q = search.value; apply(false);
        }, m_delay(search.value));
      });
      function m_delay(v) { return PC.test(v) ? 350 : 120; }
      if (more) more.querySelector('button').addEventListener('click', () => { state.open = true; apply(false); });
      apply(false);
    });

    // Checklist: afvinken, onthouden in deze browser (alleen gemak, mag leeg terugkomen).
    document.querySelectorAll('[data-checklist]').forEach((box) => {
      const boxes = [...box.querySelectorAll('[data-check]')];
      const done = box.querySelector('[data-check-done]');
      const bar = box.querySelector('[data-check-bar]');
      const KEY = 'rr_trackday_checklist';
      let saved = {};
      try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { saved = {}; }
      const update = () => {
        const n = boxes.filter((b) => b.checked).length;
        done.textContent = n;
        bar.style.transform = `scaleX(${n / boxes.length})`;
        box.classList.toggle('is-done', n === boxes.length);
      };
      boxes.forEach((b) => {
        b.checked = !!saved[b.dataset.check];
        b.addEventListener('change', () => {
          saved[b.dataset.check] = b.checked;
          try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch (e) { /* privévenster */ }
          update();
        });
      });
      update();
    });

    // Circuits sorteren.
    document.querySelectorAll('[data-tracklist]').forEach((box) => {
      const list = box.querySelector('.tracklist__rows');
      const items = [...box.querySelectorAll('[data-tracklist-item]')];
      const s = box.querySelector('[data-tracklist-sort]');
      if (!s) return;
      RR.bindFilter(s, (v) => flip(items, () => {
        const by = v === 'drive'
          ? (a, b) => Number(a.dataset.drive) - Number(b.dataset.drive)
          : (a, b) => Number(b.dataset.orgs) - Number(a.dataset.orgs);
        [...items].sort(by).forEach((el) => list.appendChild(el));
      }, RUST));
    });
  });
})();
