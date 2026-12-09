/*
 * Motorkaart (7-12-2026): zoeken op de kaart, zoals Funda. Zie resources/views/platform/_motorkaart.blade.php.
 *
 * - De lijst staat in de HTML; dit script filtert, sorteert en koppelt hem aan de kaart.
 * - MapLibre GL (open source) laadt pas als de module in beeld komt, op mobiel pas bij "Kaart".
 * - Kaarttegels: OpenFreeMap (gratis, geen sleutel), stijl positron, bijgekleurd naar RevRace.
 * - Schuif of zoom en de lijst toont wat in beeld is, dichtstbij het midden eerst.
 * - Filters en kaartstand staan in de URL, zodat je een zoekopdracht kunt delen.
 */
(() => {
  const CDN = 'https://cdnjs.cloudflare.com/ajax/libs/maplibre-gl/5.24.1/';
  const STYLE = 'https://tiles.openfreemap.org/styles/positron';
  const NL = [[3.2, 50.72], [7.25, 53.6]];
  const RUST = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const MOBILE = () => matchMedia('(max-width: 899px)').matches;
  const COLORS = { official: '#E4431E', motorzaak: '#141518', werkplaats: '#D69A3C' };
  const PC = /^\s*([1-9]\d{3})\s?([a-zA-Z]{2})?\s*$/;

  let lib;
  const loadLib = () => lib || (lib = new Promise((resolve, reject) => {
    if (window.maplibregl) return resolve(window.maplibregl);
    const css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = CDN + 'maplibre-gl.min.css';
    document.head.appendChild(css);
    const s = document.createElement('script');
    s.src = CDN + 'maplibre-gl.min.js';
    s.onload = () => resolve(window.maplibregl);
    s.onerror = reject;
    document.head.appendChild(s);
  }));

  const km = (a, b) => {
    const r = Math.PI / 180, dLa = (b.lat - a.lat) * r, dLo = (b.lon - a.lon) * r;
    const h = Math.sin(dLa / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin(dLo / 2) ** 2;
    return 2 * 6371 * Math.asin(Math.sqrt(h));
  };
  const fmtKm = (k) => (k < 10 ? k.toFixed(1).replace('.', ',') : Math.round(k)) + ' km';
  const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim();
  const track = (name, data) => { if (window.rrTrack) window.rrTrack(name, data); };

  /*
   * Openingstijden uit OpenStreetMap, de gangbare vorm: "Mo-Fr 09:00-18:00; Sa 10:00-16:00; Su off".
   * true = nu open, false = dicht, null = niet te lezen (dan tonen we niets en telt de zaak niet mee
   * bij "Nu open"). Latere regels overschrijven eerdere voor dezelfde dag, zoals in OSM.
   */
  const DAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
  const openNow = (spec, now = new Date()) => {
    if (!spec) return null;
    if (spec.trim() === '24/7') return true;
    const ranges = {};
    for (let rule of spec.split(';')) {
      rule = rule.trim();
      if (!rule || /^PH\b/.test(rule)) continue;
      const m = rule.match(/^((?:(?:Mo|Tu|We|Th|Fr|Sa|Su)(?:-(?:Mo|Tu|We|Th|Fr|Sa|Su))?,?)+)\s+(.+)$/);
      if (!m) return null;
      const days = new Set();
      for (const part of m[1].split(',').filter(Boolean)) {
        const [a, b] = part.split('-').map((d) => DAYS.indexOf(d));
        if (b === undefined) { days.add(a); continue; }
        for (let i = a; ; i = (i + 1) % 7) { days.add(i); if (i === b) break; }
      }
      let times = [];
      if (m[2].trim() !== 'off' && m[2].trim() !== 'closed') {
        for (const t of m[2].split(',')) {
          const tm = t.trim().match(/^(\d{1,2}):(\d{2})-(\d{1,2}):(\d{2})$/);
          if (!tm) return null;
          times.push([+tm[1] * 60 + +tm[2], +tm[3] * 60 + +tm[4]]);
        }
      }
      days.forEach((d) => { ranges[d] = times; });
    }
    const today = ranges[now.getDay()];
    if (today === undefined) return Object.keys(ranges).length ? false : null;
    const min = now.getHours() * 60 + now.getMinutes();
    return today.some(([a, b]) => min >= a && min < b);
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-mx]').forEach(init);
    document.querySelectorAll('[data-mini-map]').forEach(mini);
    // Openingstijden op de pagina van een zaak: nu open of gesloten.
    document.querySelectorAll('[data-hours]').forEach((box) => {
      const b = box.querySelector('[data-hours-now]');
      const o = b && openNow(box.dataset.hours);
      if (!b || o === null) return;
      b.hidden = false;
      b.textContent = o ? 'Nu open' : 'Nu gesloten';
      b.classList.toggle('is-open', o);
    });
  });

  /* Kleine kaart op de pagina van een zaak: de zaak groot, de zaken in de buurt als kleine stippen. */
  function mini(el) {
    const go = () => loadLib().then((ml) => {
      const center = [+el.dataset.lon, +el.dataset.lat];
      const near = JSON.parse(el.dataset.near || '[]');
      const map = new ml.Map({
        container: el, style: STYLE, center, zoom: 12.6, attributionControl: { compact: true },
        cooperativeGestures: true, dragRotate: false, pitchWithRotate: false,
        locale: { 'CooperativeGesturesHandler.WindowsHelpText': 'Gebruik Ctrl + scrollen om te zoomen', 'CooperativeGesturesHandler.MacHelpText': 'Gebruik ⌘ + scrollen om te zoomen', 'CooperativeGesturesHandler.MobileHelpText': 'Gebruik twee vingers om de kaart te bewegen' },
      });
      map.on('load', () => {
        const paint = (layer, prop, val) => { if (map.getLayer(layer)) map.setPaintProperty(layer, prop, val); };
        paint('background', 'background-color', '#F2F1EC');
        paint('water', 'fill-color', '#D6DDE0');
        map.getStyle().layers.forEach((l) => {
          if (l.type === 'symbol' && /^(label_|water_name|highway-name)/.test(l.id)) map.setLayoutProperty(l.id, 'text-field', ['coalesce', ['get', 'name:nl'], ['get', 'name']]);
        });
        map.addSource('near', { type: 'geojson', data: { type: 'FeatureCollection', features: near.map(([la, lo, k]) => ({ type: 'Feature', geometry: { type: 'Point', coordinates: [lo, la] }, properties: { kind: k } })) } });
        map.addLayer({ id: 'near', type: 'circle', source: 'near', paint: { 'circle-radius': 5, 'circle-color': ['match', ['get', 'kind'], 'official', COLORS.official, 'werkplaats', COLORS.werkplaats, COLORS.motorzaak], 'circle-stroke-width': 2, 'circle-stroke-color': '#FBFAF7', 'circle-opacity': .75 } });
        el.classList.add('has-map');
      });
      const pin = document.createElement('div');
      pin.className = 'mx-pin is-' + el.dataset.kind;
      new ml.Marker({ element: pin, anchor: 'bottom' }).setLngLat(center).addTo(map);
    });
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((e) => { if (e.some((x) => x.isIntersecting)) { io.disconnect(); go(); } }, { rootMargin: '200px' });
      io.observe(el);
    } else go();
  }

  function init(box) {
    const $ = (s) => box.querySelector(s);
    const list = $('[data-mx-list]');
    const items = [...box.querySelectorAll('[data-mx-item]')].map((el, i) => ({
      el, i, id: i + 1,
      lat: el.dataset.lat ? +el.dataset.lat : NaN, lon: el.dataset.lon ? +el.dataset.lon : NaN,
      premium: el.dataset.premium === '1',
      kind: el.dataset.kind,
      brands: el.dataset.brands ? el.dataset.brands.split('|') : [],
      search: norm(el.dataset.search),
      open: openNow(el.dataset.hours),
      km0: el.dataset.km0 ? +el.dataset.km0 : null,
      dist: el.querySelector('[data-mx-dist]'),
    }));
    const byId = new Map(items.map((it) => [it.id, it]));
    const count = $('[data-mx-count]');
    const noun = $('[data-mx-noun]');
    const where = $('[data-mx-where]');
    const baseWhere = where.textContent;
    const empty = $('[data-mx-empty]');
    const search = $('[data-mx-search]');
    const brandSel = $('[data-mx-brand]');
    const openBtn = $('[data-mx-opennow]');
    const follow = $('[data-mx-follow]');
    const redo = $('[data-mx-redo]');
    const kindBtns = [...box.querySelectorAll('[data-mx-kind]')];
    const sw = $('[data-mx-switch]');
    const fixedOrigin = box.dataset.origin ? (([lat, lon]) => ({ lat: +lat, lon: +lon }))(box.dataset.origin.split(',')) : null;

    const PAGE = 30;
    const more = $('[data-mx-more]');
    const state = { limit: PAGE, q: '', kind: 'all', brand: '', open: false, origin: fixedOrigin, originLabel: box.dataset.originLabel || '', bounds: null, center: null };
    let map = null;
    let mapReady = false;
    let userMoved = false;
    let selected = null;
    let hovered = null;

    // Openingstijden: badge per kaart, en de knop "Nu open" alleen als er iets te tonen is.
    items.forEach((it) => {
      if (it.open === null) return;
      const b = it.el.querySelector('[data-mx-open]');
      b.hidden = false;
      b.textContent = it.open ? 'Nu open' : 'Gesloten';
      b.classList.toggle('is-open', it.open);
    });
    if (openBtn && items.some((it) => it.open !== null)) openBtn.hidden = false;

    // ---------- URL ----------
    const params = new URLSearchParams(location.search);
    if (params.get('q')) { state.q = params.get('q'); search.value = state.q; }
    if (params.get('soort')) state.kind = params.get('soort');
    if (params.get('merk') && brandSel) { state.brand = params.get('merk'); brandSel.value = state.brand; }
    if (params.get('open') === '1') state.open = true;
    const startView = (params.get('kaart') || '').split(',').map(Number);
    const writeUrl = () => {
      const p = new URLSearchParams(location.search);
      const set = (k, v) => (v ? p.set(k, v) : p.delete(k));
      set('q', state.q.trim());
      set('soort', state.kind !== 'all' ? state.kind : '');
      set('merk', state.brand);
      set('open', state.open ? '1' : '');
      if (map && userMoved) { const c = map.getCenter(); set('kaart', [c.lat.toFixed(4), c.lng.toFixed(4), map.getZoom().toFixed(1)].join(',')); }
      const qs = p.toString();
      history.replaceState(history.state, '', location.pathname + (qs ? '?' + qs : '') + location.hash);
    };

    // ---------- filteren ----------
    const matches = (it, withBounds) => {
      if (state.kind !== 'all' && it.kind !== state.kind) return false;
      if (state.brand && !it.brands.includes(state.brand)) return false;
      if (state.open && it.open !== true) return false;
      if (state.q && !state.originFromSearch) {
        const q = norm(state.q);
        if (!q.split(' ').every((t) => it.search.includes(t))) return false;
      }
      if (withBounds && state.bounds) {
        const b = state.bounds;
        if (it.lat < b.getSouth() || it.lat > b.getNorth() || it.lon < b.getWest() || it.lon > b.getEast()) return false;
      }
      return true;
    };

    const apply = ({ fit = false, keepLimit = false } = {}) => {
      if (!keepLimit) state.limit = PAGE;
      const base = items.filter((it) => matches(it, false));
      const hits = base.filter((it) => matches(it, true));
      const ref = state.origin || state.center;
      if (state.origin) items.forEach((it) => { it.km = km(state.origin, it); it.dist.hidden = false; it.dist.textContent = fmtKm(it.km); });
      // Premium partners (9-12-2026) binnen 25 km van het referentiepunt eerst, daarna op afstand.
      const near = (it) => it.premium && km(ref, it) <= 25 ? 0 : 1;
      const sorted = [...hits].sort(ref ? (a, b) => near(a) - near(b) || km(ref, a) - km(ref, b) : (a, b) => a.i - b.i);
      items.forEach((it) => { it.el.hidden = true; });
      sorted.forEach((it, n) => { it.el.hidden = n >= state.limit; list.insertBefore(it.el, more); });
      more.hidden = sorted.length <= state.limit;
      more.querySelector('span').textContent = Math.min(PAGE, sorted.length - state.limit);
      count.textContent = hits.length;
      noun.textContent = hits.length === 1 ? (box.dataset.nounOne || 'motorzaak') : (box.dataset.nounMany || 'motorzaken');
      where.textContent = state.origin && !fixedOrigin && state.originFromSearch ? 'dichtstbij ' + state.originLabel
        : state.q.trim() ? 'voor "' + state.q.trim() + '"'
        : state.bounds && userMoved ? 'in dit kaartgebied' : baseWhere;
      empty.hidden = hits.length > 0;
      kindBtns.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mxKind === state.kind)));
      if (openBtn) openBtn.setAttribute('aria-pressed', String(state.open));
      if (mapReady) {
        map.getSource('shops').setData(geo(base));
        if (fit && base.length) fitTo(base);
      }
      writeUrl();
    };

    const geo = (arr) => ({
      type: 'FeatureCollection',
      features: arr.filter((it) => Number.isFinite(it.lat) && it.lat).map((it) => ({ type: 'Feature', id: it.id, geometry: { type: 'Point', coordinates: [it.lon, it.lat] }, properties: { id: it.id, kind: it.kind } })),
    });

    const fitTo = (arr, maxZoom = 12) => {
      if (arr.length === 1) { map.easeTo({ center: [arr[0].lon, arr[0].lat], zoom: 13, duration: RUST ? 0 : 700 }); return; }
      arr = arr.filter((it) => Number.isFinite(it.lat));
      if (!arr.length) return;
      const lons = arr.map((it) => it.lon), lats = arr.map((it) => it.lat);
      map.fitBounds([[Math.min(...lons), Math.min(...lats)], [Math.max(...lons), Math.max(...lats)]], { padding: 48, maxZoom, duration: RUST ? 0 : 700 });
    };

    // ---------- bediening ----------
    kindBtns.forEach((b) => b.addEventListener('click', () => { state.kind = b.dataset.mxKind; apply(); track('dealer_map', { action: 'soort', value: state.kind }); }));
    if (brandSel) brandSel.addEventListener('change', () => { state.brand = brandSel.value; apply(); track('dealer_map', { action: 'merk', value: state.brand || 'alle' }); });
    if (openBtn) openBtn.addEventListener('click', () => { state.open = !state.open; apply(); track('dealer_map', { action: 'nu_open' }); });
    $('[data-mx-clear]').addEventListener('click', () => {
      Object.assign(state, { q: '', kind: 'all', brand: '', open: false, originFromSearch: false });
      search.value = '';
      if (brandSel) brandSel.value = '';
      if (mapReady) fitTo(items, 9); else apply();
    });

    const setOrigin = (o, label, via) => {
      state.origin = o; state.originLabel = label; state.originFromSearch = true;
      track('dealer_near', { via });
      if (mapReady) {
        map.flyTo({ center: [o.lon, o.lat], zoom: 11, duration: RUST ? 0 : 1100 });
        userMoved = true;
        showMe(o);
      } else apply();
    };

    let timer;
    search.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(async () => {
        const v = search.value;
        const m = v.match(PC);
        if (m) {
          const pc = (m[1] + (m[2] || '')).toUpperCase();
          try {
            const r = await fetch('/postcode/' + pc, { headers: { Accept: 'application/json' } });
            if (r.ok) { const o = await r.json(); state.q = v; setOrigin(o, m[1] + (m[2] ? ' ' + m[2].toUpperCase() : '') + (o.place ? ' (' + o.place + ')' : ''), 'postcode'); return; }
          } catch (e) { /* offline: dan gewoon als tekst zoeken */ }
        }
        state.originFromSearch = false;
        if (!fixedOrigin) { state.origin = null; items.forEach((it) => { it.dist.hidden = true; }); }
        state.q = v;
        // Bij zoeken op naam of plaats: kaartgebied loslaten en inzoomen op wat je vindt.
        state.bounds = null;
        apply({ fit: !!v.trim() });
      }, PC.test(search.value) ? 350 : 220);
    });

    const locate = $('[data-mx-locate]');
    if ('geolocation' in navigator) {
      locate.addEventListener('click', () => {
        locate.classList.add('is-busy');
        navigator.geolocation.getCurrentPosition((p) => {
          locate.classList.remove('is-busy');
          search.value = ''; state.q = '';
          setOrigin({ lat: p.coords.latitude, lon: p.coords.longitude }, 'jouw locatie', 'locatie');
        }, () => { locate.classList.remove('is-busy'); locate.querySelector('span').textContent = 'Typ je postcode'; }, { timeout: 8000, maximumAge: 600000 });
      });
    } else locate.hidden = true;

    if (follow) follow.addEventListener('change', () => {
      redo.hidden = true;
      if (follow.checked && mapReady) { state.bounds = map.getBounds(); state.center = toLL(map.getCenter()); }
      else if (!follow.checked) { state.bounds = null; state.center = null; }
      apply();
    });
    redo.addEventListener('click', () => { state.bounds = map.getBounds(); state.center = toLL(map.getCenter()); redo.hidden = true; apply(); });

    more.addEventListener('click', () => { state.limit += PAGE; apply({ keepLimit: true }); });

    // Lijst <-> kaart (mobiel).
    sw.addEventListener('click', async () => {
      const on = !box.classList.contains('is-map');
      box.classList.toggle('is-map', on);
      sw.setAttribute('aria-pressed', String(on));
      if (on) { await startMap(); map.resize(); box.scrollIntoView({ block: 'start', behavior: RUST ? 'auto' : 'smooth' }); }
      track('dealer_map', { action: on ? 'kaart' : 'lijst' });
    });

    // Kaart en lijst aan elkaar: hover in de lijst licht de stip op, en andersom.
    items.forEach((it) => {
      it.el.addEventListener('mouseenter', () => hover(it.id, false));
      it.el.addEventListener('mouseleave', () => hover(null, false));
    });

    const hover = (id, fromMap) => {
      if (hovered && mapReady) map.setFeatureState({ source: 'shops', id: hovered }, { hover: false });
      if (fromMap && hovered && byId.get(hovered)) byId.get(hovered).el.classList.remove('is-hot');
      hovered = id;
      if (!id) return;
      if (mapReady) map.setFeatureState({ source: 'shops', id }, { hover: true });
      if (fromMap) byId.get(id).el.classList.add('is-hot');
    };

    const toLL = (c) => ({ lat: c.lat, lon: c.lng });

    let popup = null;
    const select = (id) => {
      const it = byId.get(id);
      if (!it) return;
      if (selected && mapReady) map.setFeatureState({ source: 'shops', id: selected }, { selected: false });
      items.forEach((x) => x.el.classList.remove('is-selected'));
      selected = id;
      map.setFeatureState({ source: 'shops', id }, { selected: true });
      it.el.classList.add('is-selected');
      if (!it.el.hidden && !MOBILE()) list.scrollTo({ top: it.el.offsetTop - list.offsetTop - 12, behavior: RUST ? 'auto' : 'smooth' });
      const a = it.el.querySelector('h3 a');
      const html = '<div class="mx-pop is-' + it.kind + '"><span class="mx-pop__kind">' + it.el.querySelector('.mx-card__kind').textContent + '</span>'
        + '<a class="mx-pop__name" href="' + a.getAttribute('href') + '">' + a.innerHTML + '</a>'
        + '<span class="mx-pop__addr">' + it.el.querySelector('.mx-card__addr').innerHTML + '</span>'
        + '<a class="mx-pop__go" href="' + a.getAttribute('href') + '">' + (it.el.querySelector('.mx-card__act') ? 'Vraag een proefles aan' : 'Bekijk zaak') + ' <svg width="13" height="13" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h10M10 5l4 4-4 4"/></svg></a></div>';
      if (popup) popup.remove();
      popup = new window.maplibregl.Popup({ offset: 14, closeButton: true, maxWidth: '280px', className: 'mx-popup' })
        .setLngLat([it.lon, it.lat]).setHTML(html).addTo(map);
      popup.on('close', () => { if (selected === id) { map.setFeatureState({ source: 'shops', id }, { selected: false }); it.el.classList.remove('is-selected'); selected = null; } });
      track('dealer_map', { action: 'stip' });
      // Telt als "vertoond op de kaart" voor die zaak (App\Support\ShopStats, zonder cookies).
      const zaak = (a.getAttribute('href').match(/\/motorzaken\/([^/]+\/[^/]+\/[^/?#]+)/) || [])[1];
      if (window.rrShopStat && zaak) window.rrShopStat(zaak, 'map');
    };

    let meMarker = null;
    const showMe = (o, center = false) => {
      if (!mapReady) return;
      const el = document.createElement('div');
      el.className = center ? 'mx-me is-center' : 'mx-me';
      el.setAttribute('aria-hidden', 'true');
      if (meMarker) meMarker.remove();
      meMarker = new window.maplibregl.Marker({ element: el }).setLngLat([o.lon, o.lat]).addTo(map);
    };

    // ---------- kaart ----------
    let starting = null;
    const startMap = () => starting || (starting = loadLib().then((ml) => new Promise((resolve) => {
      const ph = $('[data-mx-placeholder]');
      map = new ml.Map({
        container: $('[data-mx-map]'),
        style: STYLE,
        bounds: NL,
        fitBoundsOptions: { padding: 20 },
        minZoom: 5.5,
        maxZoom: 17,
        maxBounds: [[0.5, 49.6], [10.5, 54.6]],
        attributionControl: { compact: true },
        cooperativeGestures: !MOBILE(),
        dragRotate: false,
        pitchWithRotate: false,
        locale: {
          'CooperativeGesturesHandler.WindowsHelpText': 'Gebruik Ctrl + scrollen om te zoomen',
          'CooperativeGesturesHandler.MacHelpText': 'Gebruik ⌘ + scrollen om te zoomen',
          'CooperativeGesturesHandler.MobileHelpText': 'Gebruik twee vingers om de kaart te bewegen',
          'NavigationControl.ZoomIn': 'Inzoomen',
          'NavigationControl.ZoomOut': 'Uitzoomen',
          'Popup.Close': 'Sluiten',
        },
      });
      map.touchZoomRotate.disableRotation();
      map.addControl(new ml.NavigationControl({ showCompass: false }), 'top-right');

      map.on('load', () => {
        // Positron bijkleuren naar het RevRace-palet: steen als land, gedempt water.
        const paint = (layer, prop, val) => { if (map.getLayer(layer)) map.setPaintProperty(layer, prop, val); };
        paint('background', 'background-color', '#F2F1EC');
        paint('water', 'fill-color', '#D6DDE0');
        paint('park', 'fill-color', '#E6E8DD');
        paint('landcover_wood', 'fill-color', '#E4E6DA');
        paint('landuse_residential', 'fill-color', '#ECEAE3');
        paint('building', 'fill-color', '#E4E1D8');
        // Nederlandse namen ("Den Haag", niet "The Hague").
        map.getStyle().layers.forEach((l) => {
          if (l.type === 'symbol' && /^(label_|water_name|highway-name|airport)/.test(l.id)) {
            map.setLayoutProperty(l.id, 'text-field', ['coalesce', ['get', 'name:nl'], ['get', 'name']]);
          }
        });

        map.addSource('shops', { type: 'geojson', data: geo(items.filter((it) => matches(it, false))), cluster: true, clusterRadius: 42, clusterMaxZoom: 11, promoteId: 'id' });
        map.addLayer({
          id: 'clusters', type: 'circle', source: 'shops', filter: ['has', 'point_count'],
          paint: {
            'circle-color': '#141518',
            'circle-radius': ['step', ['get', 'point_count'], 15, 10, 19, 30, 24, 80, 30],
            'circle-stroke-width': 3, 'circle-stroke-color': 'rgba(242,241,236,.9)',
          },
        });
        map.addLayer({
          id: 'cluster-count', type: 'symbol', source: 'shops', filter: ['has', 'point_count'],
          layout: { 'text-field': '{point_count_abbreviated}', 'text-font': ['Noto Sans Bold'], 'text-size': 13, 'text-allow-overlap': true },
          paint: { 'text-color': '#ECEBE6' },
        });
        map.addLayer({
          id: 'shops', type: 'circle', source: 'shops', filter: ['!', ['has', 'point_count']],
          paint: {
            'circle-color': ['match', ['get', 'kind'], 'official', COLORS.official, 'werkplaats', COLORS.werkplaats, COLORS.motorzaak],
            'circle-radius': ['case', ['boolean', ['feature-state', 'selected'], false], 11, ['boolean', ['feature-state', 'hover'], false], 10, 7],
            'circle-stroke-width': ['case', ['boolean', ['feature-state', 'selected'], false], 4, 2.5],
            'circle-stroke-color': '#FBFAF7',
            'circle-radius-transition': { duration: 150 },
          },
        });

        map.on('click', 'clusters', (e) => {
          const f = map.queryRenderedFeatures(e.point, { layers: ['clusters'] })[0];
          map.getSource('shops').getClusterExpansionZoom(f.properties.cluster_id).then((z) => {
            map.easeTo({ center: f.geometry.coordinates, zoom: z + 0.3, duration: RUST ? 0 : 500 });
          });
        });
        map.on('click', 'shops', (e) => select(e.features[0].id));
        map.on('mouseenter', 'shops', (e) => { map.getCanvas().style.cursor = 'pointer'; hover(e.features[0].id, true); });
        map.on('mouseleave', 'shops', () => { map.getCanvas().style.cursor = ''; hover(null, true); });
        map.on('mouseenter', 'clusters', () => { map.getCanvas().style.cursor = 'zoom-in'; });
        map.on('mouseleave', 'clusters', () => { map.getCanvas().style.cursor = ''; });

        map.on('movestart', (e) => { if (e.originalEvent) userMoved = true; });
        map.on('moveend', () => {
          if (!userMoved) return;
          if (follow && !follow.checked) { redo.hidden = false; return; }
          state.bounds = map.getBounds();
          state.center = toLL(map.getCenter());
          apply();
        });

        mapReady = true;
        ph.hidden = true;
        box.classList.add('has-map');

        // Startstand: uit de URL, rond de oorsprong (plaats), passend om de zaken (provincie), of heel Nederland.
        if (startView.length === 3 && startView.every(Number.isFinite)) {
          userMoved = true;
          map.jumpTo({ center: [startView[1], startView[0]], zoom: startView[2] });
        } else if (state.q) {
          apply({ fit: true });
        } else if (box.dataset.fit !== '1' && fixedOrigin) {
          map.jumpTo({ center: [fixedOrigin.lon, fixedOrigin.lat], zoom: 11.2 });
        } else if (box.dataset.fit === '1') {
          const pts = items.filter((it) => Number.isFinite(it.lat)); const lons = pts.map((it) => it.lon), lats = pts.map((it) => it.lat);
          map.fitBounds([[Math.min(...lons), Math.min(...lats)], [Math.max(...lons), Math.max(...lats)]], { padding: 36, maxZoom: 11, duration: 0 });
        }
        if (!state.origin && !userMoved) state.center = toLL(map.getCenter());
        if (fixedOrigin) showMe(fixedOrigin, true);
        apply();
        resolve();
      });
    })));

    apply();

    // Desktop: kaart laden zodra de module bijna in beeld is. Mobiel: pas bij "Kaart" (scheelt data).
    if (!MOBILE() && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) { io.disconnect(); startMap(); }
      }, { rootMargin: '300px' });
      io.observe(box);
    }
    matchMedia('(max-width: 899px)').addEventListener('change', (e) => {
      if (!e.matches) { box.classList.remove('is-map'); startMap().then(() => map.resize()); }
      if (map) map.cooperativeGestures[e.matches ? 'disable' : 'enable']();
    });
  }
})();
