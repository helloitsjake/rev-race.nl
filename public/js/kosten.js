/* Kostencalculator (4-12-2026), zie resources/views/platform/kosten.blade.php. */
(function () {
  var root = document.querySelector('[data-calc]');
  if (!root) return;
  var mrb = JSON.parse(root.dataset.mrb);
  var fuelPrice = parseFloat(root.dataset.fuel);
  var $ = function (s) { return root.querySelector(s); };
  var motor = $('[data-calc-motor]'), prov = $('[data-calc-province]'), litres = $('[data-calc-litres]'), km = $('[data-calc-km]');
  var eur = function (n, d) { return '€ ' + n.toLocaleString('nl-NL', { minimumFractionDigits: d, maximumFractionDigits: d }); };
  var rule = function (cc) { return !cc ? 5 : cc < 400 ? 3.5 : cc < 700 ? 4.5 : cc < 1000 ? 5.5 : cc < 1300 ? 6 : 6.5; };
  var total = $('[data-calc-total]');

  // Zoeken in plaats van een keuzelijst van 549 motoren (6-12-2026). De select blijft bestaan
  // (zonder JS, en als bron van de waarde); het zoekveld zet hem.
  var combo = null;
  (function () {
    var list = JSON.parse(root.dataset.motors || '[]');
    if (!list.length) return;
    var norm = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9 ]/g, ' ').replace(/\s+/g, ' ').trim(); };
    var idx = list.map(function (m) { var n = norm(m[1]); return { m: m, n: n, c: n.replace(/ /g, '') }; });
    var wrap = document.createElement('div');
    wrap.className = 'combo';
    wrap.innerHTML = '<input type="text" id="calc-motor-search" class="combo__input" role="combobox" aria-expanded="false" aria-controls="calc-motor-list" aria-autocomplete="list" autocomplete="off" placeholder="Typ merk of model, bijvoorbeeld MT-07"><ul class="combo__list" id="calc-motor-list" role="listbox" hidden></ul>';
    motor.hidden = true; motor.setAttribute('aria-hidden', 'true'); motor.tabIndex = -1;
    motor.parentNode.insertBefore(wrap, motor);
    var lbl = root.querySelector('[data-calc-motor-label]'); if (lbl) lbl.setAttribute('for', 'calc-motor-search');
    combo = wrap.querySelector('input');
    var ul = wrap.querySelector('ul');
    var sel = -1, shown = [];
    if (motor.value && byIdLater()) combo.value = byIdLater()[1];
    function byIdLater() { for (var i = 0; i < list.length; i++) if (String(list[i][0]) === motor.value) return list[i]; return null; }
    function show(rows) {
      shown = rows; sel = rows.length ? 0 : -1;
      ul.innerHTML = rows.length ? rows.map(function (r, i) { return '<li role="option" id="cm-' + r[0] + '" aria-selected="' + (i === 0) + '" data-id="' + r[0] + '"><b>' + r[1].replace(/[&<>]/g, '') + '</b><small>' + r[2] + ' cc · ' + r[3] + ' pk</small></li>'; }).join('') : '<li class="combo__none">Geen motor gevonden</li>';
      ul.hidden = false; combo.setAttribute('aria-expanded', 'true');
    }
    function pick(id) { motor.value = String(id); motor.dispatchEvent(new Event('change')); ul.hidden = true; combo.setAttribute('aria-expanded', 'false'); }
    combo.addEventListener('input', function () {
      var q = norm(combo.value); if (q.length < 2) { ul.hidden = true; return; }
      var c = q.replace(/ /g, ''), toks = q.split(' ');
      var rows = idx.filter(function (x) { return x.c.indexOf(c) > -1 || toks.every(function (t) { return x.n.indexOf(t) > -1 || x.c.indexOf(t) > -1; }); })
        .sort(function (a, b) { return (b.m[1].slice(-4) - a.m[1].slice(-4)); }).slice(0, 8).map(function (x) { return x.m; });
      show(rows);
    });
    combo.addEventListener('keydown', function (e) {
      if (ul.hidden) return;
      var items = ul.querySelectorAll('[role="option"]');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, Math.min(items.length - 1, sel + (e.key === 'ArrowDown' ? 1 : -1))); items.forEach(function (li, i) { li.setAttribute('aria-selected', String(i === sel)); }); if (items[sel]) combo.setAttribute('aria-activedescendant', items[sel].id); }
      else if (e.key === 'Enter') { e.preventDefault(); if (shown[sel]) pick(shown[sel][0]); }
      else if (e.key === 'Escape') { ul.hidden = true; combo.setAttribute('aria-expanded', 'false'); }
    });
    ul.addEventListener('mousedown', function (e) { var li = e.target.closest('[data-id]'); if (li) { e.preventDefault(); pick(li.dataset.id); } });
    combo.addEventListener('blur', function () { setTimeout(function () { ul.hidden = true; combo.setAttribute('aria-expanded', 'false'); }, 120); });
    combo.addEventListener('focus', function () { combo.select(); });
  })();
  var last = null;

  function render() {
    var m = (mrb[prov.value] || 0) / 3;
    var l = Math.max(0, parseFloat(String(litres.value).replace(',', '.')) || 0);
    var k = parseInt(km.value, 10) || 0;
    var f = k / 100 * l * fuelPrice;
    var t = m + f;
    $('[data-calc-km-out]').textContent = k.toLocaleString('nl-NL');
    $('[data-calc-mrb]').textContent = eur(m, 2);
    $('[data-calc-fuel]').textContent = eur(f, 2);
    $('[data-calc-year]').textContent = eur(t * 12, 0);
    var txt = eur(t, 0);
    if (txt !== last) {
      total.innerHTML = txt + '<small>per maand</small>';
      total.classList.remove('is-tick'); void total.offsetWidth; total.classList.add('is-tick');
      last = txt;
    }
  }

  var note = $('[data-calc-note]');
  var motors = JSON.parse(root.dataset.motors || '[]'); // [id, label, cc, pk, liter]
  var byId = {}; motors.forEach(function (m) { byId[m[0]] = m; });
  motor.addEventListener('change', function () {
    var m = byId[motor.value];
    var opt = motor.options[motor.selectedIndex];
    litres.value = m ? m[4] : rule(parseInt(opt && opt.dataset.cc, 10));
    if (note) note.textContent = (m ? 'Verbruik geschat op ' + m[3] + ' pk en ' + m[2] + ' cc. ' : 'Kies je motor, dan schatten we het verbruik op vermogen en cilinderinhoud. ') + 'Weet je je eigen verbruik? Pas het aan.';
    if (combo) combo.value = m ? m[1] : '';
    render();
    if (window.rrTrack && motor.value) window.rrTrack('cost_calc', { motor_id: motor.value });
  });
  [prov, litres, km].forEach(function (el) { el.addEventListener('input', render); });
  render();
})();
