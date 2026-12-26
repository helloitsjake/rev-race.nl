{{--
    Pakketkaarten (plan 2027, 26-12-2026). $plans: lijst van
    ['k', 'name', 'price' (getal of tekst), 'unit', 'was' (optioneel, doorgestreept), 'note', 'points' => [...],
     'cta' => [url, label], 'hot' => bool, 'flag' (optioneel), 'slots' => [vergeven, totaal] (optioneel)]
--}}
<div class="plans">
    @foreach($plans as $p)
        <article class="plan{{ ! empty($p['hot']) ? ' is-hot' : '' }}">
            @if(! empty($p['flag']))<span class="plan__flag">{{ $p['flag'] }}</span>@endif
            <span class="plan__k">{{ $p['k'] }}</span>
            <h3>{{ $p['name'] }}</h3>
            <div class="plan__price">
                <b>{{ is_numeric($p['price']) ? '€ ' . number_format($p['price'], 0, ',', '.') : $p['price'] }}</b>
                @if(! empty($p['was']))<s>€ {{ number_format($p['was'], 0, ',', '.') }}</s>@endif
                @if(! empty($p['unit']))<span>{{ $p['unit'] }}</span>@endif
            </div>
            @if(! empty($p['note']))<p class="plan__note">{{ $p['note'] }}</p>@endif
            <ul>@foreach($p['points'] as $pt)<li>{{ $pt }}</li>@endforeach</ul>
            @if(! empty($p['slots']))
                <div class="plan__slots">
                    <span>Nog {{ max(0, $p['slots'][1] - $p['slots'][0]) }} van de {{ $p['slots'][1] }} introductieplekken</span>
                    <div class="plan__bar" aria-hidden="true"><i style="width:{{ max(4, round($p['slots'][0] / max(1, $p['slots'][1]) * 100)) }}%"></i></div>
                </div>
            @endif
            @if(! empty($p['cta']))<a class="btn {{ ! empty($p['hot']) ? 'btn--red' : 'btn--ghost' }}" href="{{ $p['cta'][0] }}">{{ $p['cta'][1] }}</a>@endif
        </article>
    @endforeach
</div>
