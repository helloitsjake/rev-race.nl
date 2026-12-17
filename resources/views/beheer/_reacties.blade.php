{{--
    Reacties (11-12-2026): voorheen de losse app /beheer/app, nu een tab van beheer (dat zelf de app is).
    Interactielaag en signature-moment zoals in de oude app: kaart klapt in na een keuze.
--}}
<div class="bh-head">
    <h1>Socials</h1>
    <p><b data-left>{{ $drafts->count() }}</b> te doen · <b data-posted>{{ $postedToday }}</b> geplaatst vandaag. TikTok: kopieer en plak zelf. YouTube: de agent plaatst na jouw klik.</p>
</div>
@include('beheer._delen', ['periode' => false])
        @if($paused)
            <section class="bh-section">
                <div class="bh-claim is-incomplete">
                    <div class="bh-claim__top"><div><h3>Agent gestopt tot {{ $paused->timezone('Europe/Amsterdam')->format('H:i') }}</h3><div class="bh-claim__meta">{{ $tiktokMeta['reason'] ?? '' }}</div></div></div>
                    <div class="bh-actions"><form method="post" action="{{ route('beheer.tiktok.resume') }}">@csrf<button class="bh-btn bh-btn--go" type="submit">Opgelost, hervat de agent</button></form></div>
                </div>
            </section>
        @endif
<div class="ap-agent" data-agent data-status-url="{{ route('beheer.app.status') }}" data-run-url="{{ route('beheer.app.run') }}">
    <div class="ap-agent__st" role="status" aria-live="polite">
        <span class="ap-dot" data-dot data-k="{{ $agent['requested'] && ! $agent['busy'] ? 'requested' : $agent['key'] }}" aria-hidden="true"></span>
        <span class="ap-agent__txt"><b data-label>{{ $agent['label'] }}</b><span data-detail>{{ $agent['detail'] }}</span></span>
    </div>
    <button class="ap-run" type="button" data-run @disabled($agent['busy'] || $agent['requested'])>Doe een run</button>
</div>
<div class="ap-main">
    <button class="ap-fresh" type="button" data-fresh hidden onclick="location.reload()"></button>
    @forelse($drafts as $t)
        <article class="ap-card" data-card data-id="{{ $t['id'] }}" data-author="{{ $t['author'] }}" data-action="{{ route('beheer.tiktok.decide', $t['id']) }}">
 @php($plat = $t['platform'] ?? 'tiktok')
            <div class="ap-card__head">
                <span class="ap-plat" data-p="{{ $plat }}">{{ ['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'instagram' => 'Instagram'][$plat] ?? $plat }}</span>
                <a class="ap-card__who" style="margin-right:auto" href="{{ $t['url'] }}" target="_blank" rel="noopener">{{ ($plat === 'youtube' ? '' : '@') . $t['author'] }}</a>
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
</div>
        @if($tkQueue->isNotEmpty() || $tkFailed->isNotEmpty())
            <section class="bh-section">
                <h2>Wachtrij en mislukt</h2>
                <ul class="bh-checks">
                    @foreach($tkQueue->merge($tkFailed) as $t)
                        <li style="grid-template-columns:minmax(0,1fr) auto"><span><a href="{{ $t['url'] }}" target="_blank" rel="noopener">{{ '@' . $t['author'] }}</a>: {{ $t['comment'] }}@if($t['status'] === 'failed')<br><small style="color:var(--bad)">Mislukt: {{ $t['error'] ?? 'onbekend' }}</small>@endif</span>
                            <form method="post" action="{{ route('beheer.tiktok.decide', $t['id']) }}">@csrf<input type="hidden" name="comment" value="{{ $t['comment'] }}"><button class="bh-btn bh-btn--quiet" type="submit" name="action" value="{{ $t['status'] === 'failed' ? 'approve' : 'skip' }}">{{ $t['status'] === 'failed' ? 'Opnieuw' : 'Toch niet' }}</button></form></li>
                    @endforeach
                </ul>
            </section>
        @endif
        <section class="bh-section">
    <h2>Geplaatst ({{ $tkPosted->count() }})</h2>
    @if($tkPosted->isEmpty())
        <div class="bh-empty">Nog niets geplaatst.</div>
    @else
        <ul class="bh-checks">
            @foreach($tkPosted->sortByDesc('posted_at')->take(60) as $t)
                <li style="grid-template-columns:minmax(0,1fr) auto"><span><span class="ap-plat" data-p="{{ $t['platform'] ?? 'tiktok' }}">{{ ['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'instagram' => 'Instagram'][$t['platform'] ?? 'tiktok'] ?? '' }}</span> <a href="{{ $t['url'] }}" target="_blank" rel="noopener">{{ '@' . $t['author'] }}</a>: {{ $t['comment'] }}</span><span>{{ $date($t['posted_at']) }}</span></li>
            @endforeach
        </ul>
    @endif
</section>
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
