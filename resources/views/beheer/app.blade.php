{{--
    RevRace TikTok-app (10-12-2026). Mobiel, als icoon op het beginscherm (standalone).
    Bibliotheek: stijl beheer/RevRace 2.0 (zakelijk-helder met donkere balk). Interactielaag: press-schaal,
    focus-ring, korte transities, reduced-motion. Signature-moment: kaart klapt na een keuze in tot een
    smalle regel met "Ongedaan maken". Eén rode hoofdknop per kaart (Von Restorff), afkeuren is stil.
--}}
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#141518">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="RevRace">
    <link rel="manifest" href="{{ route('beheer.app.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/app-180.png') }}">
    <title>Reacties · RevRace</title>
    <link rel="stylesheet" href="{{ asset('css/beheer.css') }}?v={{ filemtime(public_path('css/beheer.css')) }}">
    <style>
        body { background: var(--stone); min-height: 100dvh; }
        .ap-top { position: sticky; top: 0; z-index: 2; background: var(--asphalt); color: var(--paper); padding: calc(env(safe-area-inset-top, 0px) + 12px) 16px 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .ap-brand { display: inline-flex; align-items: center; gap: 10px; font: 800 17px/1 var(--display); letter-spacing: -.02em; color: var(--paper); text-decoration: none; }
        .ap-brand svg { width: 20px; height: 20px; flex: none; }
        .ap-stat { font: 500 13px/1.2 var(--body); color: var(--paper-60); text-align: right; font-variant-numeric: tabular-nums; }
        .ap-stat b { color: var(--paper); font-weight: 700; }
        .ap-main { max-width: 560px; margin: 0 auto; padding: 16px 16px calc(env(safe-area-inset-bottom, 0px) + 32px); display: grid; gap: 14px; }
        .ap-note { background: var(--warn-bg); color: var(--warn); border-radius: 10px; padding: 12px 14px; font-size: 14px; }
        .ap-card { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 16px; display: grid; gap: 12px; transition: opacity .2s ease, transform .2s ease; }
        .ap-card__head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; min-width: 0; }
        .ap-card__who { font: 700 16px/1.25 var(--display); color: var(--ink); text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
        .ap-plat { display: inline-flex; align-items: center; gap: 5px; font: 700 11px/1 var(--display); letter-spacing: .04em; text-transform: uppercase; padding: 4px 7px; border-radius: 6px; background: var(--stone-dim); color: var(--ink-60); flex: none; }
        .ap-plat[data-p="youtube"] { background: #FDE7E4; color: #B3261E; }
        .ap-plat[data-p="instagram"] { background: #F6E6F3; color: #8E2C7A; }
        .ap-card__meta { flex: none; font-size: 12.5px; color: var(--ink-60); font-variant-numeric: tabular-nums; }
        .ap-card__cap { margin: 0; font-size: 14px; color: var(--ink-60); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; }
        .ap-card__why { margin: 0; font-size: 12.5px; color: var(--ink-60); }
        .ap-label { font: 700 12px/1 var(--display); letter-spacing: .04em; text-transform: uppercase; color: var(--ink-60); }
        .ap-text { width: 100%; font: 400 16px/1.45 var(--body); color: var(--ink); background: var(--stone); border: 1px solid var(--line); border-radius: 10px; padding: 11px 12px; resize: none; field-sizing: content; min-height: 4.5em; transition: border-color .15s ease, background-color .15s ease; }
        .ap-text:focus { outline: none; border-color: var(--ink); background: #fff; }
        .ap-count { justify-self: end; font-size: 12px; color: var(--ink-60); font-variant-numeric: tabular-nums; margin-top: -6px; }
        .ap-count.is-over { color: var(--bad); }
        .ap-go { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 52px; border-radius: 12px; background: var(--red-deep); color: #fff; font: 700 16px/1 var(--display); text-decoration: none; border: 0; cursor: pointer; transition: background-color .15s ease, transform .1s ease; -webkit-tap-highlight-color: transparent; }
        .ap-go:hover { background: var(--red-press); }
        .ap-go:active { transform: scale(.98); background: var(--red-press); }
        .ap-no { justify-self: center; background: none; border: 0; padding: 10px 16px; font: 500 15px/1 var(--body); color: var(--ink-60); cursor: pointer; border-radius: 8px; transition: color .15s ease, background-color .15s ease; }
        .ap-no:hover, .ap-no:active { color: var(--ink); background: var(--stone-dim); }
        .ap-done { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-radius: 12px; background: var(--card); border: 1px solid var(--line); font-size: 14px; color: var(--ink-60); animation: ap-in .2s ease; }
        .ap-done b { color: var(--ink); font-weight: 600; }
        .ap-done.is-posted { border-left: 4px solid var(--ok); }
        .ap-done button { background: none; border: 0; font: 600 14px/1 var(--body); color: var(--red-deep); padding: 8px 4px; cursor: pointer; flex: none; }
        .ap-empty { text-align: center; padding: 48px 16px; color: var(--ink-60); }
        .ap-empty h2 { font-size: 20px; color: var(--ink); margin-bottom: 6px; }
        .ap-agent { position: sticky; top: calc(env(safe-area-inset-top, 0px) + 44px); z-index: 1; background: var(--asphalt-raise); color: var(--paper); padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border-top: 1px solid rgba(255,255,255,.06); }
        .ap-agent__st { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .ap-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--paper-60); flex: none; position: relative; }
        .ap-dot[data-k="resting"] { background: #3DBE7A; }
        .ap-dot[data-k="searching"], .ap-dot[data-k="writing"], .ap-dot[data-k="requested"] { background: var(--red); }
        .ap-dot[data-k="searching"]::after, .ap-dot[data-k="writing"]::after, .ap-dot[data-k="requested"]::after { content: ""; position: absolute; inset: -4px; border-radius: 50%; border: 2px solid var(--red); opacity: 0; animation: ap-pulse 1.4s ease-out infinite; }
        .ap-dot[data-k="offline"], .ap-dot[data-k="error"], .ap-dot[data-k="paused"] { background: #E5735C; }
        .ap-agent__txt { min-width: 0; line-height: 1.25; }
        .ap-agent__txt b { display: block; font: 700 14.5px/1.2 var(--display); }
        .ap-agent__txt span { display: block; font-size: 12.5px; color: var(--paper-60); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ap-run { flex: none; min-height: 40px; padding: 0 14px; border-radius: 10px; border: 1px solid rgba(236,235,230,.35); background: var(--paper); color: var(--ink); font: 700 14px/1 var(--display); cursor: pointer; transition: background-color .15s ease, transform .1s ease, opacity .15s ease; -webkit-tap-highlight-color: transparent; }
        .ap-run:hover { background: #fff; }
        .ap-run:active { transform: scale(.97); }
        .ap-run:disabled { opacity: .45; cursor: default; transform: none; }
        .ap-fresh { display: block; width: 100%; padding: 12px 14px; border-radius: 12px; border: 0; background: var(--ink); color: var(--paper); font: 700 15px/1.2 var(--display); cursor: pointer; animation: ap-in .2s ease; }
        .ap-fresh[hidden] { display: none; }
        @keyframes ap-pulse { 0% { transform: scale(.6); opacity: .8; } 100% { transform: scale(1.6); opacity: 0; } }
        @keyframes ap-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { .ap-card, .ap-done, .ap-go, .ap-text, .ap-run, .ap-fresh { transition: none; animation: none; } .ap-dot::after { animation: none !important; opacity: 0 !important; } }
    </style>
</head>
<body>
<header class="ap-top">
    <a class="ap-brand" href="{{ route('beheer.index', ['tab' => 'tiktok']) }}"><svg viewBox="0 0 56 56" aria-hidden="true"><line x1="10" y1="42" x2="30" y2="14" stroke="#ECEBE6" stroke-width="5.5" stroke-linecap="round"/><line x1="22" y1="42" x2="42" y2="14" stroke="#E4431E" stroke-width="5.5" stroke-linecap="round"/></svg>Reacties</a>
    <div class="ap-stat"><b data-left>{{ $drafts->count() }}</b> te doen · <b data-posted>{{ $postedToday }}</b> geplaatst vandaag</div>
</header>
<div class="ap-agent" data-agent data-status-url="{{ route('beheer.app.status') }}" data-run-url="{{ route('beheer.app.run') }}">
    <div class="ap-agent__st" role="status" aria-live="polite">
        <span class="ap-dot" data-dot data-k="{{ $agent['requested'] && ! $agent['busy'] ? 'requested' : $agent['key'] }}" aria-hidden="true"></span>
        <span class="ap-agent__txt"><b data-label>{{ $agent['label'] }}</b><span data-detail>{{ $agent['detail'] }}</span></span>
    </div>
    <button class="ap-run" type="button" data-run @disabled($agent['busy'] || $agent['requested'])>Doe een run</button>
</div>
<main class="ap-main">
    <button class="ap-fresh" type="button" data-fresh hidden onclick="location.reload()"></button>
    @if($paused)
        <div class="ap-note" role="status">De agent is gestopt tot {{ $paused->timezone('Europe/Amsterdam')->format('H:i') }}. Hervatten kan in <a href="{{ route('beheer.index', ['tab' => 'tiktok']) }}">beheer</a>.</div>
    @endif
    @forelse($drafts as $t)
        <article class="ap-card" data-card data-id="{{ $t['id'] }}" data-author="{{ $t['author'] }}" data-action="{{ route('beheer.tiktok.decide', $t['id']) }}">
 @php($plat = $t['platform'] ?? 'tiktok')
            <div class="ap-card__head">
                <span class="ap-plat" data-p="{{ $plat }}">{{ ['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'instagram' => 'Instagram'][$plat] ?? $plat }}</span>
                <a class="ap-card__who" style="margin-right:auto" href="{{ $t['url'] }}" target="_blank" rel="noopener">{{ '@' . $t['author'] }}</a>
                <span class="ap-card__meta">{{ \Illuminate\Support\Carbon::parse($t['video_at'] ?? $t['created_at'])->locale('nl')->diffForHumans(short: true) }}@if(! empty($t['views'])) · {{ $t['views'] >= 1000 ? number_format($t['views'] / 1000, $t['views'] >= 10000 ? 0 : 1, ',', '.') . 'k' : $t['views'] }} views @endif</span>
            </div>
            @if(! empty($t['caption']))<p class="ap-card__cap">{{ $t['caption'] }}</p>@endif
            <label class="ap-label" for="c-{{ $t['id'] }}">Reactie</label>
            <textarea class="ap-text" id="c-{{ $t['id'] }}" maxlength="300" rows="3" data-text>{{ $t['comment'] }}</textarea>
            <span class="ap-count" data-count aria-live="polite"></span>
            @if(! empty($t['reason']))<p class="ap-card__why">Waarom: {{ $t['reason'] }}</p>@endif
            @if($plat === 'youtube')
                <button class="ap-go" type="button" data-go="approve">Plaatsen</button>
            @elseif($autopost)
                <button class="ap-go" type="button" data-go="approve">Goedkeuren</button>
            @else
                <a class="ap-go" href="{{ $t['url'] }}" target="_blank" rel="noopener" data-go="manual" data-cta="tiktok-open">Kopieer en open <span aria-hidden="true">↗</span></a>
            @endif
            <button class="ap-no" type="button" data-no>Afkeuren</button>
        </article>
    @empty
        <div class="ap-empty"><h2>Alles gedaan</h2><p>Nieuwe voorstellen voor TikTok en YouTube komen tussen 9:00 en 21:00 ongeveer elk uur binnen.</p></div>
    @endforelse
</main>
<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const left = document.querySelector('[data-left]');
    const posted = document.querySelector('[data-posted]');
    const send = (url, body) => fetch(url, { method: 'POST', keepalive: true, credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body) })
        .then((r) => r.ok ? r.json() : null).catch(() => null);

    const copy = (text) => {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text).catch(() => fallback(text));
        return Promise.resolve(fallback(text));
    };
    const fallback = (text) => { const t = document.createElement('textarea'); t.value = text; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); };

    const collapse = (card, kind) => {
        const author = card.dataset.author;
        const done = document.createElement('div');
        done.className = 'ap-done' + (kind === 'skip' ? '' : ' is-posted');
        done.innerHTML = `<span>${kind === 'skip' ? 'Afgekeurd' : kind === 'approve' ? 'Wordt geplaatst' : 'Gekopieerd'}: <b></b></span><button type="button">Ongedaan maken</button>`;
        done.querySelector('b').textContent = '@' + author;
        done.querySelector('button').addEventListener('click', async () => {
            await send(card.dataset.action, { action: 'draft' });
            done.replaceWith(card);
            card.style.opacity = ''; card.style.transform = '';
            tally(+1, kind === 'manual' ? -1 : 0);
        });
        card.style.opacity = '0'; card.style.transform = 'scale(.98)';
        setTimeout(() => card.replaceWith(done), matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
        tally(-1, kind === 'manual' ? 1 : 0);
    };
    const tally = (dl, dp) => { left.textContent = Math.max(0, +left.textContent + dl); posted.textContent = Math.max(0, +posted.textContent + dp); };

    document.querySelectorAll('[data-card]').forEach((card) => {
        const text = card.querySelector('[data-text]');
        const count = card.querySelector('[data-count]');
        const upd = () => { count.textContent = text.value.length + '/150'; count.classList.toggle('is-over', text.value.length > 150); };
        text.addEventListener('input', upd); upd();

        const go = card.querySelector('[data-go]');
        go.addEventListener('click', (e) => {
            const kind = go.dataset.go;
            if (kind === 'manual') copy(text.value); // in dezelfde tik, daarna opent de link TikTok
            else e.preventDefault();
            send(card.dataset.action, { action: kind, comment: text.value });
            setTimeout(() => collapse(card, kind), kind === 'manual' ? 400 : 0);
        });
        card.querySelector('[data-no]').addEventListener('click', () => { send(card.dataset.action, { action: 'skip' }); collapse(card, 'skip'); });
    });

    // Status van de agent: elke 5 s als hij bezig is of een run is aangevraagd, anders elke 30 s.
    const bar = document.querySelector('[data-agent]');
    const dot = bar.querySelector('[data-dot]'), lab = bar.querySelector('[data-label]'), det = bar.querySelector('[data-detail]'), run = bar.querySelector('[data-run]');
    const fresh = document.querySelector('[data-fresh]');
    let timer = null;
    const paint = (s) => {
        dot.dataset.k = s.requested && !s.busy ? 'requested' : s.key;
        lab.textContent = s.label; det.textContent = s.detail;
        run.disabled = s.busy || s.requested;
        const shown = +left.textContent;
        if (typeof s.drafts === 'number' && s.drafts > shown) {
            const n = s.drafts - shown;
            if (!document.querySelector('[data-card]') && !document.querySelector('.ap-done')) { location.reload(); return; }
            fresh.textContent = n === 1 ? '1 nieuw voorstel, tik om te laden' : n + ' nieuwe voorstellen, tik om te laden';
            fresh.hidden = false;
        }
        clearTimeout(timer);
        timer = setTimeout(poll, s.busy || s.requested ? 5000 : 30000);
    };
    const poll = () => fetch(bar.dataset.statusUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((r) => r.ok ? r.json() : null).then((s) => s && paint(s)).catch(() => { timer = setTimeout(poll, 30000); });
    run.addEventListener('click', () => {
        run.disabled = true;
        send(bar.dataset.runUrl, {}).then((s) => s && paint(s));
    });
    timer = setTimeout(poll, {{ $agent['busy'] || $agent['requested'] ? 5000 : 30000 }});

    // Terug in de app na een tijdje weg: vers ophalen als er niets open staat.
    let hiddenAt = 0;
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { hiddenAt = Date.now(); return; }
        if (Date.now() - hiddenAt > 10 * 60 * 1000 && !document.querySelector('.ap-text:focus')) location.reload();
    });
})();
</script>
</body>
</html>
