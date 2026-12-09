{{--
    Rijden met dit model (4-12-2026): de stap na het kiezen. Kosten, dealers, verzekering en
    circuit op de modelpagina. Elke kaart verschijnt alleen als de data er is.
--}}
@php
    use App\Support\PlatformData;
    $cost = PlatformData::monthlyCost($motor);
    $dealerCount = PlatformData::dealerBrands()[$motor->brand] ?? 0;
    $hasInsurance = ! empty(PlatformData::insurance()['insurers']);
    $organizerCount = PlatformData::organizers()->count();
    $eur = fn ($n) => number_format($n, 0, ',', '.');
@endphp
@if($cost || $dealerCount || $hasInsurance || $organizerCount)
    <section class="chapter chapter--tight" id="rijden">
        <div class="wrap">
            <div class="kb-head">
                <div>
                    <span class="eyebrow">Na het kiezen</span>
                    <h2>Rijden met de {{ $motor->shortLabel() }}</h2>
                </div>
            </div>
            <div class="own">
                @if($cost)
                    <a class="own-card" href="{{ route('platform.costs', ['motor' => $motor->id]) }}">
                        <span class="own-card__label">Kosten per maand</span>
                        <span class="own-card__value">€ {{ $eur($cost['total_min']) }} tot {{ $eur($cost['total_max']) }} <small>per maand, afhankelijk van je provincie</small></span>
                        <p>Wegenbelasting plus brandstof bij {{ $cost['km'] }} km, zonder verzekering.</p>
                        <span class="own-card__go">Reken het uit voor jou</span>
                    </a>
                @endif
                @if($dealerCount)
                    <a class="own-card" href="{{ route('platform.dealers.brand', Str::slug($motor->brand)) }}">
                        <span class="own-card__label">Proefrit maken</span>
                        <span class="own-card__value">{{ $dealerCount }} <small>{{ $motor->brand }}-dealers</small></span>
                        <p>Officiële dealers in Nederland, per provincie.</p>
                        <span class="own-card__go">Vind een dealer</span>
                    </a>
                @endif
                @if($hasInsurance)
                    <a class="own-card" href="{{ route('platform.insurance') }}">
                        <span class="own-card__label">Verzekeren</span>
                        <span class="own-card__value" style="font-size:22px">WA, casco of all-risk</span>
                        <p>De aanbieders naast elkaar, en of je op het circuit verzekerd bent.</p>
                        <span class="own-card__go">Vergelijk de voorwaarden</span>
                    </a>
                @endif
                @if($organizerCount)
                    <a class="own-card" href="{{ route('platform.trackdays') }}">
                        <span class="own-card__label">Het circuit op</span>
                        <span class="own-card__value">{{ $organizerCount }} <small>organisatoren</small></span>
                        <p>Trackdays voor Nederlandse rijders, van beginnersgroep tot Spanje.</p>
                        <span class="own-card__go">Vergelijk trackdays</span>
                    </a>
                @endif
            </div>
        </div>
    </section>
@endif
