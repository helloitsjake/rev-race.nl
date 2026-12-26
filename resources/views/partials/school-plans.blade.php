{{--
    De drie pakketten voor rijscholen (26-12-2026), op /voor-rijscholen en de verkooppagina per school.
    $join: url van het aanmeldformulier (eventueel met ?nr= om voor te vullen).
--}}
@php
    $price = config('leads.price');
    $plan = \App\Support\Plans::get('school');
    $now = \App\Support\Plans::currentPrice('school');
    $isIntro = $now < $plan['price'];
    $sep = str_contains($join, '?') ? '&' : '?';
    $plans = [
        ['k' => 'Voor elke school', 'name' => 'Gratis vermelding', 'price' => 0, 'unit' => 'altijd', 'points' => ['Eigen pagina met je CBR-slagingspercentages', 'Vindbaar op je plaats en in de rijschoolvinder', 'Klopt er iets niet? Mail ons en we passen het aan'], 'cta' => [route('finders.schools'), 'Zoek je rijschool']],
        ['k' => 'Alleen betalen voor resultaat', 'name' => 'Aanvragen', 'price' => $price, 'unit' => 'per aanvraag', 'note' => 'De eerste aanvraag is gratis.', 'points' => ['Exclusieve aanvragen uit je werkgebied', 'Je kiest zelf de straal: 10, 25 of 40 km', 'Klopt een aanvraag niet, dan vervalt hij', 'Stoppen kan altijd'], 'cta' => [$join . '#aanmelden', 'Aanmelden']],
        ['k' => 'Opvallen in je regio', 'name' => $plan['name'], 'price' => $now, 'was' => $isIntro ? $plan['price'] : null, 'unit' => 'per maand', 'note' => 'Een plek op de site, geen garantie op aanvragen. Maandelijks opzegbaar.', 'hot' => true, 'flag' => $isIntro ? 'Introductie' : null, 'points' => ['Bovenaan in de vinder en op de plaatspagina\'s in jouw regio', 'Opvallende kaart met het label RevRace-partner', 'Je eigen overzicht: weergaven, kliks, aanvragen', 'Los van aanvragen: die blijven ' . \App\Support\Plans::eur($price) . ' per stuk'], 'cta' => [$join . $sep . 'pakket=partner#aanmelden', 'Word topper'], 'slots' => $isIntro ? [\App\Support\Plans::introTaken('school'), $plan['intro_slots']] : null],
    ];
@endphp
@include('partials.plan-cards', ['plans' => $plans])
