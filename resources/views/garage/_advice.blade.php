{{-- Pitcrew-advies: alleen met een schema uit het instructieboekje, zie App\Support\ServiceAdvice --}}
@php($s = $advice['schedule'] ?? null)
<section class="gar__sec" id="advies">
    <div class="gar__sechead"><h2>Pitcrew-advies</h2></div>
    @if(! $s)
        <div class="gempty"><b>Nog geen schema voor deze motor</b><p>We geven alleen advies als we het onderhoudsschema uit het instructieboekje hebben. Voor deze {{ $bike->title() }}{{ $bike->buildYear() ? ' uit ' . $bike->buildYear() : '' }} is dat nog niet zo. Je eigen planning werkt gewoon.</p></div>
    @elseif(! $plus)
        <div class="gcard gadv">
            <p class="gadv__big">We hebben het onderhoudsschema van je {{ $bike->title() }}</p>
            <p class="gar__muted">Binnenkort zie je met Garage Plus wanneer hij toe is aan een beurt, op basis van je kilometers en je laatste beurt. Je krijgt dan ook een mail als het bijna zover is.</p>
            <p><a class="btn btn--ghost" href="{{ route('garage.plus') }}">Bekijk Garage Plus</a></p>
        </div>
    @else
        <div class="gcard gadv">
            @if($next = $advice['next'])
                <div class="gadv__top">
                    <div>
                        <p class="gadv__big">{{ $next->state() === 'over' ? 'Je motor is toe aan een beurt' : 'Volgende beurt ' . ($next->due_km ? 'bij ' . $nf($next->due_km) . ' km' : 'op ' . $day($next->due_on)) . ($next->due_km && $next->due_on ? ' of op ' . $day($next->due_on) : '') }}</p>
                        <p class="gar__muted">{{ ucfirst($next->dueText()) . ($next->due_km && $next->due_on ? ', wat het eerst komt.' : '.') }}
                            @if($advice['basis'] === 'logboek') Geteld vanaf je {{ mb_strtolower($advice['last']->label()) }} van {{ $day($advice['last']->happened_on) }}.@else Er staat nog geen beurt in je logboek, dus we volgen de kilometerteller.{{ ($s['service_months'] ?? null) === 12 ? ' Is je laatste beurt langer dan een jaar geleden, dan is hij nu al toe aan een beurt.' : '' }} Voeg je laatste beurt toe voor een preciezer advies.@endif</p>
                    </div>
                    @if($advice['planned'])
                        <span class="gar__muted">Er staat al een beurt in je planning</span>
                    @else
                        <a class="btn btn--primary" href="{{ route('garage.entry.create', array_filter([$bike, 'status' => 'gepland', 'soort' => 'kleine_beurt', 'km' => $next->due_km, 'datum' => $next->due_on ? max(today(), $next->due_on)->toDateString() : null])) }}">Zet in mijn planning</a>
                    @endif
                </div>
            @else
                <p class="gar__muted">Vul je kilometerstand of je laatste beurt in, dan rekenen we uit wanneer de volgende is.</p>
            @endif
            @if($oil = $advice['oil'])
                <div class="gadv__top gadv__oil">
                    <div><p><b>{{ $oil->state() === 'over' ? 'Je motor is toe aan nieuwe olie' : 'Nieuwe olie bij ' . $nf($oil->due_km) . ' km' }}</b></p><p class="gar__muted">{{ ucfirst($oil->dueText()) }}. Deze motor krijgt vaker nieuwe olie dan een beurt.</p></div>
                    @if($advice['oil_planned'])<span class="gar__muted">Staat al in je planning</span>@else<a class="btn btn--ghost btn--sm" href="{{ route('garage.entry.create', [$bike, 'status' => 'gepland', 'soort' => 'olie', 'km' => $oil->due_km]) }}">Zet in mijn planning</a>@endif
                </div>
            @endif
            <dl class="gadv__list">
                @foreach($advice['checks'] as $c)
                    <div><dt>{{ $c['what'] }}<small>{{ ucfirst($c['every']) }}</small></dt><dd>{{ $c['due'] ? ucfirst($c['due']) : '' }}@if($c['passed'])<small>Die van {{ $c['passed'] }} km al gedaan?</small>@endif</dd></div>
                @endforeach
                @foreach($advice['fixed'] as $what => $every)
                    <div><dt>{{ $what }}</dt><dd>{{ ucfirst($every) }}</dd></div>
                @endforeach
            </dl>
            @if($bike->usage === 'circuit' || $bike->usage === 'woonwerk')
                <p class="gar__muted">{{ $s['severe_nl'] ?? 'Deze termijnen gelden voor normaal gebruik.' }} {{ $bike->usage === 'circuit' ? 'Rijd je veel op circuit, overleg dan met je motorzaak over een korter interval.' : 'Rijd je veel in regen of kou, controleer ketting en remmen dan vaker.' }}</p>
            @endif
            <p class="gar__muted">Bron: <a class="accent" href="{{ $s['source_url'] }}" target="_blank" rel="noopener nofollow" title="{{ $s['source_title'] }}">{{ $s['brand'] === 'Ducati' ? 'officieel onderhoudsblad van Ducati' : 'officieel instructieboekje van ' . $s['brand'] }}</a>. Bij kilometers of tijd geldt wat het eerst komt. Het boekje van jouw motor gaat voor.</p>
        </div>
    @endif
</section>
