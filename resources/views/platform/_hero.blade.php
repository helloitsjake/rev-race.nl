{{--
    Donkere fotohero voor de platformpagina's (5-12-2026). Zelfde taal als de home (hero3): eigen foto
    rechts, uitlopend in asfalt. Onderaan een timingbord met tellers die oplopen (data-count, site.js).
    Gebruik met @section('bodyClass', 'home-photo') zodat de header licht wordt boven het donker.

    $crumbs  [[naam, url|null], ...]
    $title   korte kop, maximaal twee regels
    $lead    één zin onder de kop
    $intro   optioneel, kleine tekst (mag HTML bevatten, dus zelf escapen)
    $photo   ['base' => 'images/hero/bocht', 'widths' => [800, 1400, 2000], 'pos' => '30% 50%']
    $stats   [['label' => ..., 'value' => int|string, 'pre' => '€ ', 'post' => 'km'], ...]
    $note    optioneel, regel onder het bord (peildatum)
    $pull    true als er een kaart over de onderrand van de hero valt (extra ruimte onderaan)
    $jump    optioneel, [[label, anker], ...]: snelkoppelingen naar de secties van de pagina
--}}
@php
    $w = $photo['widths'];
    $src = fn ($width) => asset($photo['base'] . '-' . $width . '.' . ($photo['ext'] ?? 'webp'));
@endphp
<header class="pf-hero{{ ! empty($pull) ? ' pf-hero--pull' : '' }}">
    <div class="pf-hero__media" aria-hidden="true">
        <img src="{{ $src($w[min(1, count($w) - 1)]) }}"
             srcset="@foreach($w as $x){{ $src($x) }} {{ $x }}w{{ $loop->last ? '' : ', ' }}@endforeach"
             sizes="(max-width: 760px) 100vw, 62vw" alt="" width="{{ end($w) }}" height="{{ round(end($w) * ($photo['ratio'] ?? .667)) }}"
             style="object-position: {{ $photo['pos'] ?? '50% 50%' }}" fetchpriority="high">
    </div>
    <div class="wrap pf-hero__inner">
        @include('platform._breadcrumb', ['crumbs' => $crumbs])
        <h1>{{ $title }}</h1>
        <p class="pf-hero__lead">{{ $lead }}</p>
        @if(! empty($intro))<p class="pf-hero__intro">{!! $intro !!}</p>@endif
        @if(! empty($stats))
            <dl class="pf-board">
                @foreach($stats as $s)
                    <div class="pf-board__cell">
                        <dt>{{ $s['label'] }}</dt>
                        <dd>@if(! empty($s['pre']))<small>{{ $s['pre'] }}</small>@endif<span @if(is_int($s['value'])) data-count="{{ $s['value'] }}" @endif>{{ $s['value'] }}</span>@if(! empty($s['post']))<small>{{ $s['post'] }}</small>@endif</dd>
                    </div>
                @endforeach
            </dl>
        @endif
        @if(! empty($note))<p class="pf-hero__note">{{ $note }}</p>@endif
        @if(! empty($jump))
            <nav class="pf-jump" aria-label="Op deze pagina">
                @foreach($jump as [$label, $anchor])<a href="#{{ $anchor }}">{{ $label }}</a>@endforeach
            </nav>
        @endif
    </div>
</header>
