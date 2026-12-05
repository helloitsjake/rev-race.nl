{{--
    FAQ in groepen (5-12-2026). Links een kop en een navigatie die meeschuift (sticky), rechts de
    vragen. Alle antwoorden staan in de HTML (ook dichtgeklapt), en het FAQPage-schema komt uit
    dezelfde lijst, zodat zichtbare tekst en schema gelijk zijn.
    $groups: [['title' => ..., 'items' => [['q', 'a'], ...]], ...], $heading, $lead (optioneel)
--}}
@php $flat = $groups->flatMap(fn ($g) => $g['items'])->values(); @endphp
@include('platform._faq-schema', ['faq' => $flat])
<section class="chapter chapter--tight" id="faq">
    <div class="wrap faqg">
        <div class="faqg__side">
            <h2>{{ $heading }}</h2>
            @if(! empty($lead))<p>{{ $lead }}</p>@endif
            <p class="faqg__count"><b>{{ $flat->count() }}</b> vragen</p>
            @if($groups->count() > 1)
                <nav class="faqg__nav" aria-label="Onderwerpen">
                    @foreach($groups as $g)
                        <a href="#faq-{{ \Illuminate\Support\Str::slug($g['title']) }}">{{ $g['title'] }} <span>{{ count($g['items']) }}</span></a>
                    @endforeach
                </nav>
            @endif
        </div>
        <div class="faqg__main">
            @foreach($groups as $g)
                <div class="faqg__group" id="faq-{{ \Illuminate\Support\Str::slug($g['title']) }}">
                    @if($groups->count() > 1)<h3>{{ $g['title'] }}</h3>@endif
                    <div class="faq">
                        @foreach($g['items'] as $item)
                            <details class="faq-item"@if($loop->parent->first && $loop->first) open @endif>
                                <summary><span>{{ $item['q'] }}</span></summary>
                                <p>{{ $item['a'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
