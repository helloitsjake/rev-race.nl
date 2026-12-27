@extends('layouts.app')

@php
    /*
     * Pagina per motorrijschool (20-12-2026, vervangt de noindex-proeflespagina van 9-12). Indexeerbaar, met de
     * CBR-cijfers als eigen data en het proeflesformulier. Geen website of telefoon van de school: de
     * proefles loopt via RevRace (regel Jake 9-12-2026). Geen aanvragen meer (26-12-2026): pagina blijft, het
     * formulier gaat naar RevRace zelf.
     */
    $s = $school;
    $avd = \App\Support\DrivingSchools::exam($s, 'AVD');
    $avb = \App\Support\DrivingSchools::exam($s, 'AVB');
    $pct = fn ($x) => round($x * 100) . '%';
    // "X t.h.o.d.n. Y" (handelend onder de naam): in de title alleen de handelsnaam Y.
    $short = trim(preg_replace('/^.*\bt\.?h\.?o\.?d\.?n\.?\s*/i', '', $s['name'])) ?: $s['name'];
    $place = mb_stripos($short, $s['city']) !== false ? $short : $short . ' ' . $s['city'];
    $premium = \App\Support\SchoolPartners::premiumNumbers();
    $faqGroups = \App\Support\SchoolFaq::school($s, $others, $inCity, $period, $acceptsLeads);
    $seoTitle = \App\Support\SeoText::title([
        $place . ': slagingspercentage motor en proefles',
        $place . ': slagingspercentage motor',
        $place . ': motorrijschool',
        $place,
        $short,
    ]);
    $seoDescription = \App\Support\SeoText::description([
        $avd
            ? $s['name'] . ' in ' . $s['city'] . ': ' . $pct($avd['pass']) . ' geslaagd voor het motorexamen (AVD, ' . $avd['exams'] . ' examens, CBR). Vergelijk met de scholen in de buurt en vraag een proefles aan.'
            : $s['name'] . ' in ' . $s['city'] . ': motorrijschool met examens bij het CBR. Bekijk de cijfers, vergelijk met de scholen in de buurt en vraag een proefles aan.',
        $avd
            ? $s['name'] . ': ' . $pct($avd['pass']) . ' geslaagd voor het motorexamen (CBR). Vraag een proefles aan.'
            : $s['name'] . ' in ' . $s['city'] . ': motorrijschool. Vraag een proefles aan.',
    ]);
    $schema = array_filter([
        '@'.'context' => 'https://schema.org',
        '@type' => 'DrivingSchool',
        'name' => $s['name'],
        'url' => \App\Support\DrivingSchools::url($s),
        'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $s['street'] ?? null, 'postalCode' => $s['postcode'] ?? null, 'addressLocality' => $s['city'], 'addressRegion' => $s['province'] ?? null, 'addressCountry' => 'NL']),
        'geo' => ($s['geo_precision'] ?? '') === 'adres' ? ['@type' => 'GeoCoordinates', 'latitude' => $s['lat'], 'longitude' => $s['lon']] : null,
    ]);
@endphp

@section('title', $seoTitle)
@section('description', $seoDescription)

@push('head')
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <section class="chapter chapter--tight" style="padding-bottom:0" data-shop-stat="motorrijschool/{{ \App\Support\DrivingSchools::citySlug($s) }}/{{ \App\Support\DrivingSchools::slug($s) }}">
        <div class="wrap">
            @include('platform._breadcrumb', ['crumbs' => [['Motorrijschool zoeken', route('finders.schools')], [$s['city'], \App\Support\DrivingSchools::cityUrl($s)], [$s['name'], null]]])
            <div class="school-head">
                <p class="eyebrow">Motorrijschool in {{ $s['city'] }}</p>
                @if($isPartner)<span class="partner-badge" title="Betaalde plek. De cijfers en de volgorde op basis van cijfers blijven gelijk.">@include('platform._verified-icon')RevRace-partner</span>@endif
                <h1>{{ $s['name'] }}</h1>
                <p class="lede">
                    {{ ! empty($s['street']) ? $s['street'] . ', ' : '' }}{{ $s['postcode'] }} {{ $s['city'] }}.
                    @if($avd)
                        {{ $pct($avd['pass']) }} van de {{ $avd['exams'] }} kandidaten slaagde in één keer voor het motorexamen{{ $avd['loc_avg'] !== null ? ', tegen gemiddeld ' . $pct($avd['loc_avg']) . ' op dezelfde examenlocaties' : '' }}.
                    @else
                        Te weinig motorexamens in de meetperiode voor een betrouwbaar slagingspercentage.
                    @endif
                </p>
                <a class="btn btn--red" href="#rijschool" data-cta="proefles" data-stat="proefles">{{ $acceptsLeads ? 'Vraag een proefles aan' : 'Zoek een school in de buurt' }}</a>
            </div>
            <div class="guide-cards guide-cards--facts" style="margin-top:28px">
                <article class="guide-card"><span class="guide-card__k">Adres</span><h3>{{ $s['city'] }}</h3><p>{{ $s['street'] ?? '' }}{{ ! empty($s['postcode']) ? (! empty($s['street']) ? ', ' : '') . $s['postcode'] : '' }}</p></article>
                <article class="guide-card"><span class="guide-card__k">Praktijkexamen (AVD)</span>@if($avd)<h3>{{ $pct($avd['pass']) }} geslaagd</h3><p>{{ $avd['exams'] }} examens{{ $avd['loc_avg'] !== null ? '; gemiddeld op hun examenlocatie ' . $pct($avd['loc_avg']) : '' }}.</p>@else<h3>Te weinig examens</h3><p>Minder dan 10 motorexamens in de meetperiode, daarom geen percentage.</p>@endif</article>
                <article class="guide-card"><span class="guide-card__k">Voertuigbeheersing (AVB)</span>@if($avb)<h3>{{ $pct($avb['pass']) }} geslaagd</h3><p>{{ $avb['exams'] }} examens.</p>@else<h3>Te weinig examens</h3><p>Minder dan 10 examens in de meetperiode.</p>@endif</article>
            </div>
            <p class="guide-note">Examencijfers motor van het CBR, {{ $period }}.</p>
        </div>
    </section>

    @if($acceptsLeads)
        @include('partials.rijschool-lead', [
            'school' => $s,
            'source' => 'rijschool/' . $s['rijschoolnummer'],
            'title' => 'Proefles aanvragen bij ' . $s['name'],
            'text' => 'Laat je gegevens achter. Wij sturen je aanvraag door naar ' . $s['name'] . ', die daarna zelf contact met je opneemt.',
        ])
    @else
        @include('partials.rijschool-lead', [
            'school' => null, // anders erft de partial $school van deze pagina
            'source' => 'rijschool/' . $s['rijschoolnummer'] . '/geen-aanvragen',
            'title' => 'Proefles aanvragen bij een school in de buurt',
            'text' => 'We helpen je graag aan een school in de buurt van ' . $s['city'] . ' die wel aanvragen via RevRace aanneemt. Laat je postcode en wensen achter, dan zoeken wij een motorrijschool die bij je past.',
        ])
    @endif

    @if($others->isNotEmpty())
        <section class="chapter chapter--tight shopnear">
            <div class="wrap">
                <div class="shopnear__head">
                    <h2>Motorrijscholen in de buurt</h2>
                    <a class="accent" href="{{ \App\Support\DrivingSchools::cityUrl($s) }}">Alle rijscholen in {{ $s['city'] }}</a>
                </div>
                <div class="shopnear__grid">
                    @foreach($others as $o)
                        @include('platform._place-row', ['d' => \App\Support\DrivingSchools::mapItem($o, $premium)])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @include('platform._faq-groups', ['groups' => $faqGroups, 'heading' => 'Vragen over ' . $s['name'], 'lead' => 'Kort antwoord, uit de cijfers van het CBR.'])
@endsection
