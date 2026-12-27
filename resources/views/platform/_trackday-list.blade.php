{{--
    Organisatoren als startlijst (5-12-2026), vervangt de platte tabel. Per organisator een kaart met
    circuits, prijs en wat je erbij krijgt. Filteren en sorteren in de browser (platform.js), met een
    teller die meeloopt en kaarten die naar hun nieuwe plek schuiven. Zonder JS: alle kaarten, A-Z.
    De partner krijgt een eigen, donkere kaart en een label; zijn plek in de lijst blijft alfabetisch.

    $organizers, $circuits (slug => circuit), $partnerSlug (optioneel)
--}}
@php
    $codes = ['Nederland' => 'NL', 'België' => 'BE', 'Duitsland' => 'DE', 'Frankrijk' => 'FR', 'Spanje' => 'ES', 'Portugal' => 'PT', 'Italië' => 'IT', 'Verenigd Koninkrijk' => 'UK'];
    $features = ['beginners' => 'Beginnersgroep', 'instruction' => 'Instructie', 'rental' => 'Huurmotor'];
    $filters = ['beginners' => 'Voor beginners', 'instruction' => 'Met instructie', 'rental' => 'Motor huren', 'abroad' => 'Buitenland'];
@endphp
<div class="tdl" data-tdl>
    <div class="tdl__bar">
        <div class="filter-scroll">
            <div class="filter filter--small" role="group" aria-label="Filter organisatoren" data-tdl-filter>
                <div class="filter__base">
                    <button type="button" data-value="all" aria-pressed="true">Alle</button>
                    @foreach($filters as $k => $label)
                        @if($organizers->where($k, true)->isNotEmpty())<button type="button" data-value="{{ $k }}" aria-pressed="false">{{ $label }}</button>@endif
                    @endforeach
                </div>
                <div class="filter__pill" aria-hidden="true"></div>
            </div>
        </div>
        <div class="filter-scroll tdl__sort">
            <div class="filter filter--small" role="group" aria-label="Sorteer organisatoren" data-tdl-sort>
                <div class="filter__base">
                    <button type="button" data-value="name" aria-pressed="true">A-Z</button>
                    <button type="button" data-value="price" aria-pressed="false">Laagste prijs</button>
                    <button type="button" data-value="circuits" aria-pressed="false">Meeste circuits</button>
                </div>
                <div class="filter__pill" aria-hidden="true"></div>
            </div>
        </div>
    </div>
    <p class="tdl__count" aria-live="polite"><b data-tdl-count>{{ $organizers->count() }}</b> <span data-tdl-noun>organisatoren</span></p>

    <ol class="tdl__grid">
        @foreach($organizers as $o)
            @php
                $isPartner = ! empty($partnerSlug) && $o['slug'] === $partnerSlug;
                $tracks = collect($o['circuits'] ?? [])->map(fn ($s) => $circuits[$s]['name'] ?? null)->filter()->values();
            @endphp
            <li class="tdl-card{{ $isPartner ? ' tdl-card--partner' : '' }}" data-tdl-item data-name="{{ $o['name'] }}" data-price="{{ $o['price_from'] ?? '' }}" data-circuits="{{ $tracks->count() }}"
                @foreach(array_keys($filters) as $k) data-{{ $k }}="{{ ($o[$k] ?? null) === true ? '1' : '0' }}" @endforeach
                data-reveal style="--d: {{ min($loop->index, 7) * 60 }}ms">
                <div class="tdl-card__head">
                    <h3>{{ $o['name'] }}</h3>
                    @if($isPartner)<span class="tdl-card__badge" title="Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk.">Partner</span>@endif
                    @if($cc = $codes[$o['country'] ?? ''] ?? null)<span class="tdl-card__cc" title="{{ $o['country'] }}">{{ $cc }}</span>@endif
                </div>
                @if(! empty($o['one_liner']))<p class="tdl-card__text">{{ $o['one_liner'] }}</p>@endif
                @if($tracks->isNotEmpty())
                    <ul class="tdl-card__tracks" aria-label="Circuits">
                        @foreach($tracks->take(4) as $t)<li>{{ $t }}</li>@endforeach
                        @if($tracks->count() > 4)<li class="is-more">+{{ $tracks->count() - 4 }}</li>@endif
                    </ul>
                @endif
                <ul class="tdl-card__feat">
                    @foreach($features as $k => $label)
                        @php $v = $o[$k] ?? null; @endphp
                        <li class="{{ $v === true ? 'is-yes' : ($v === false ? 'is-no' : 'is-unknown') }}">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if($v === true)<path d="M3.5 8.5l3 3 6-7"/>@elseif($v === false)<path d="M4.5 4.5l7 7M11.5 4.5l-7 7"/>@else<path d="M4.5 8h7"/>@endif</svg>
                            {{ $label }}<span class="sr-only">: {{ $v === true ? 'ja' : ($v === false ? 'nee' : 'niet vermeld') }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="tdl-card__foot">
                    <div class="tdl-card__price">
                        @if(! empty($o['price_from']))
                            <span>vanaf</span><b>€ {{ number_format($o['price_from'], 0, ',', '.') }}</b>
                            @if(! empty($o['price_note']))<small>{{ $o['price_note'] }}</small>@endif
                        @else
                            <span>prijs</span><b class="is-none">Op hun site</b>
                        @endif
                    </div>
                    @include('platform._out', ['url' => $o['url'], 'label' => 'Bekijk agenda', 'campaign' => 'trackdays', 'class' => 'btn ' . ($isPartner ? 'btn--primary' : 'btn--ghost') . ' tdl-card__go'])
                </div>
            </li>
        @endforeach
    </ol>
    <p class="tdl__empty" hidden data-tdl-empty>Geen organisatoren met deze combinatie.</p>
</div>
@push('scripts')
<script src="{{ asset('js/platform.js') }}?v={{ filemtime(public_path('js/platform.js')) }}" defer></script>
@endpush
