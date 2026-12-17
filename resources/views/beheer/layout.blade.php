<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Beheer') · RevRace</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/icon-128.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#141518">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="RevRace">
    <link rel="manifest" href="{{ route('beheer.app.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/app-180.png') }}">
    <script>
    // Hoogte van de app (11-12-2026). iOS geeft een beginscherm-app een venster zonder de
    // statusbalk, waardoor onderin een lege strook bleef. Een beginscherm-app vult altijd het
    // hele scherm, dus daar nemen we de schermhoogte.
    (function () {
        function setH() {
            var h = window.innerHeight;
            if (window.navigator.standalone || matchMedia('(display-mode: standalone)').matches) {
                var portrait = window.innerHeight >= window.innerWidth;
                var sh = portrait ? Math.max(screen.height, screen.width) : Math.min(screen.height, screen.width);
                if (sh > h) h = sh;
            }
            document.documentElement.style.setProperty('--app-h', h + 'px');
        }
        setH();
        addEventListener('resize', setH);
        addEventListener('orientationchange', function () { setTimeout(setH, 250); });
    })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/beheer.css') }}?v={{ filemtime(public_path('css/beheer.css')) }}">
</head>
<body>
@yield('body')
<script>
// ?meten=1 toont wat iOS doorgeeft (voor het oplossen van weergaveproblemen).
if (location.search.includes('meten=1')) {
    const d = document.createElement('div');
    const probe = document.createElement('div'); probe.style.cssText = 'position:fixed;top:0;left:0;padding-top:env(safe-area-inset-top);padding-bottom:env(safe-area-inset-bottom);visibility:hidden'; document.body.appendChild(probe);
    const cs = getComputedStyle(probe);
    d.style.cssText = 'position:fixed;left:8px;right:8px;top:40%;z-index:99;background:#000;color:#0f0;font:12px/1.5 ui-monospace,monospace;padding:10px;border-radius:8px;white-space:pre';
    d.textContent = ['innerHeight ' + innerHeight, 'screen ' + screen.width + 'x' + screen.height, 'visualViewport ' + (window.visualViewport ? Math.round(visualViewport.height) : '-'), 'standalone ' + (navigator.standalone || matchMedia('(display-mode: standalone)').matches), 'safe top ' + cs.paddingTop + ' bottom ' + cs.paddingBottom, '--app-h ' + getComputedStyle(document.documentElement).getPropertyValue('--app-h'), 'body ' + Math.round(document.body.getBoundingClientRect().height)].join('\n');
    document.body.appendChild(d);
}
// Tabellen worden op de telefoon kaartjes (11-12-2026): elke cel krijgt het label van zijn kolom.
document.querySelectorAll('.bh-main table').forEach((t) => {
    let headRow = t.querySelector('thead tr');
    const first = t.querySelector('tr');
    if (!headRow && first && [...first.children].every((c) => c.tagName === 'TH')) { headRow = first; first.classList.add('bh-headrow'); }
    if (!headRow) return;
    const heads = [...headRow.children].map((th) => th.textContent.trim());
    t.classList.add('bh-cards-sm');
    t.querySelectorAll('tr').forEach((tr) => { if (tr === headRow) return; [...tr.children].forEach((td, i) => { if (heads[i]) td.dataset.label = heads[i]; }); });
});
// Grafiek: tik op of ga over een dag om het cijfer te lezen (17-12-2026).
document.querySelectorAll('[data-chart]').forEach((c) => {
    const out = c.querySelector('[data-read]'), plot = c.querySelector('.bh-chart__plot'), rest = out.textContent;
    const bars = [...plot.children];
    const show = (e) => {
        const r = plot.getBoundingClientRect();
        const b = bars[Math.max(0, Math.min(bars.length - 1, Math.floor((e.clientX - r.left) / r.width * bars.length)))];
        bars.forEach((x) => x.classList.toggle('is-on', x === b));
        out.textContent = b.dataset.label;
    };
    plot.addEventListener('pointerdown', show);
    plot.addEventListener('pointermove', show);
    plot.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') { bars.forEach((x) => x.classList.remove('is-on')); out.textContent = rest; } });
});
// Het gekozen onderdeel in beeld schuiven.
document.querySelectorAll('.bh-parts [aria-current]').forEach((a) => { a.parentNode.scrollLeft = a.offsetLeft - 16; });
</script>
</body>
</html>
