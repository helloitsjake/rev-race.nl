{{-- Berichten als leesbare kaarten met een antwoordknop (17-12-2026). --}}
<div class="bh-head"><h1>Berichten</h1><p>Alles wat via de formulieren binnenkwam, ook als de mail naar hello@ mislukte. Bewaard tot 12 maanden.</p></div>
<section class="bh-section">
    <h2>Contact en meldingen ({{ $messages->count() }})</h2>
    @forelse($messages as $m)
        <article class="bh-msg">
            <div class="bh-msg__top"><b>{{ ! empty($m['name']) ? $m['name'] : ($msgLabel[$m['type'] ?? ''] ?? 'Bericht') }}</b><small>{{ $when($m['created_at'] ?? null) }}</small></div>
            @if(! empty($m['name']) || ! empty($m['shop']))<small>{{ $msgLabel[$m['type'] ?? ''] ?? ucfirst($m['type'] ?? 'Bericht') }}{{ ! empty($m['shop']) ? ' over ' . $m['shop'] : '' }}</small>@endif
            @if(! empty($m['message']))<p>{{ $m['message'] }}</p>@endif
            @if(! ($m['mailed'] ?? true))<span class="bh-pill is-incomplete">Niet in je mailbox: mailen mislukte</span>@endif
            @if(! empty($m['email']))<a class="bh-btn" href="mailto:{{ $m['email'] }}">Beantwoorden</a><small class="bh-msg__mail">{{ $m['email'] }}</small>@endif
        </article>
    @empty
        <div class="bh-empty">Nog geen berichten sinds het beheer er is. Oudere berichten staan in hello@rev-race.nl.</div>
    @endforelse
</section>
<section class="bh-section">
    <h2>Partneraanmeldingen ({{ $partners->count() }})</h2>
    @forelse($partners as $p)
        <article class="bh-msg">
            <div class="bh-msg__top"><b>{{ $p->company_name }}</b><small>{{ $when($p->created_at) }}</small></div>
            <small>{{ $p->category }}. Contact: {{ $p->contact_name }}@if($p->website_url). <a href="{{ $p->website_url }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($p->website_url, '/')) }}</a>@endif</small>
            @if($p->message)<p>{{ $p->message }}</p>@endif
            <div class="bh-quick"><a class="bh-btn" href="mailto:{{ $p->email }}">Mailen</a>@if($p->phone)<a class="bh-btn" href="tel:{{ preg_replace('/[^0-9+]/', '', $p->phone) }}">Bellen</a>@endif</div>
            <small class="bh-msg__mail">{{ $p->email }}{{ $p->phone ? ', ' . $p->phone : '' }}</small>
        </article>
    @empty
        <div class="bh-empty">Nog geen aanmeldingen.</div>
    @endforelse
</section>
<section class="bh-section">
    <h2>Meldingen over motoren ({{ $reports->count() }})</h2>
    @forelse($reports as $r)
        <article class="bh-msg">
            <div class="bh-msg__top"><b>{{ $r->motor ? $r->motor->brand . ' ' . $r->motor->model : 'Motor ' . $r->motor_id }}</b><small>{{ $when($r->created_at) }}</small></div>
            <p>{{ $r->message }}</p>
            @if($r->reporter_email)<a class="bh-btn" href="mailto:{{ $r->reporter_email }}">Beantwoorden</a><small class="bh-msg__mail">{{ $r->reporter_email }}</small>@endif
        </article>
    @empty
        <div class="bh-empty">Geen meldingen.</div>
    @endforelse
</section>
