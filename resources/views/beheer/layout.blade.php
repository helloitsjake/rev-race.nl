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
    <link rel="stylesheet" href="{{ asset('css/beheer.css') }}?v={{ filemtime(public_path('css/beheer.css')) }}">
</head>
<body>
@yield('body')
<script>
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
</script>
</body>
</html>
