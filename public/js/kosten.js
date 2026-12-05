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

  motor.addEventListener('change', function () {
    var opt = motor.options[motor.selectedIndex];
    litres.value = rule(parseInt(opt && opt.dataset.cc, 10));
    render();
    if (window.rrTrack && motor.value) window.rrTrack('cost_calc', { motor_id: motor.value });
  });
  [prov, litres, km].forEach(function (el) { el.addEventListener('input', render); });
  render();
})();
