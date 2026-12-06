{{--
    Zoekkaart die over de onderrand van de hero valt (5-12-2026), het equivalent van de partnerkaart
    op /trackdays: het eerste wat je ziet is het gereedschap, niet een inhoudsopgave.
    Links zoeken en filteren, rechts de tegelkaart. Werkt samen met [data-dirlist] eronder (platform.js):
    de kaart staat binnen dat element.
    $title, $text, $search (bool), $brands (Collection merk => aantal, optioneel), $counts, $mode, $current, $unit
--}}
<div class="finder">
    <div class="finder__main">
        <h2>{{ $title }}</h2>
        <p>{{ $text }}</p>
        @if($search ?? false)
            <label class="finder__search">
                <span class="sr-only">Zoek op plaats, postcode of naam</span>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <input type="search" placeholder="Postcode, plaats of naam, bijvoorbeeld 3511 AB" autocomplete="off" data-dir-search>
            </label>
            <button type="button" class="finder__locate" data-dir-locate><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="8"/></svg>Gebruik mijn locatie</button>
        @endif
        @if(! empty($brands) && $brands->count() > 1)
            <div class="filter-scroll finder__brands">
                <div class="filter filter--small" role="group" aria-label="Filter op merk" data-dirlist-filter>
                    <div class="filter__base">
                        <button type="button" data-value="all" aria-pressed="true">Alle merken</button>
                        @foreach($brands as $b => $n)<button type="button" data-value="{{ $b }}" aria-pressed="false">{{ $b }}</button>@endforeach
                    </div>
                    <div class="filter__pill" aria-hidden="true"></div>
                </div>
            </div>
        @endif
        @if($recent ?? false)<a class="finder__recent" href="#" hidden data-recent-dealer>Dealers voor jouw <b data-recent-label></b></a>@endif
        <p class="finder__count" aria-live="polite"><b data-dir-count>{{ $total }}</b> <span data-dir-noun>{{ $noun ?? 'vestigingen' }}</span> <span data-dir-where>{{ $where ?? '' }}</span></p>
    </div>
    <div class="finder__map">
        @include('platform._tilemap', ['counts' => $counts, 'mode' => $mode ?? 'link', 'current' => $current ?? null, 'unit' => $unit ?? 'vestigingen'])
        @if(($mode ?? 'link') === 'filter')<button type="button" class="pole__more finder__reset" data-dir-reset hidden>Toon heel Nederland</button>@endif
    </div>
</div>
