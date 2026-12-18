<article class="bh-msg">
    <div class="bh-msg__top"><b>{{ $m['title'] ?: $m['kind'] }}</b><small>{{ $when($m['at']) }}</small></div>
    <small>{{ $m['kind'] }}{{ ! empty($m['contact']) ? '. Contact: ' . $m['contact'] : '' }}@if(! empty($m['url'])). <a href="{{ $m['url'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($m['url'], '/')) }}</a>@endif</small>
    @if($m['text'] !== '')<p>{{ $m['text'] }}</p>@endif
    @if(! $m['mailed'])<span class="bh-pill is-incomplete">Niet in je mailbox: mailen mislukte</span>@endif
    @if(! empty($m['email']))<small class="bh-msg__mail">{{ $m['email'] }}@if(! empty($m['phone'])), <span style="white-space:nowrap">{{ $m['phone'] }}</span>@endif</small>@endif
    <div class="bh-quick">
        @if(! empty($m['email']))<a class="bh-btn" href="mailto:{{ $m['email'] }}">Mailen</a>@endif
        @if(! empty($m['phone']))<a class="bh-btn" href="tel:{{ $tel($m['phone']) }}">Bellen</a>@endif
        @if($m['at']->gte(\App\Support\Messages::OPEN_FROM))
            <form method="post" action="{{ route('beheer.messages.done', $m['key']) }}">@csrf<input type="hidden" name="done" value="{{ $m['done'] ? 0 : 1 }}"><button class="bh-btn" type="submit">{{ $m['done'] ? 'Heropenen' : 'Afgehandeld' }}</button></form>
        @endif
    </div>
</article>
