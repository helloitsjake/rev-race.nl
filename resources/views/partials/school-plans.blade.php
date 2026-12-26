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
        ['k' => 'Zonder vaste kosten', 'name' => 'Per aanvraag', 'price' => $price, 'unit' => 'per aanvraag', 'note' => 'De eerste aanvraag is gratis.', 'points' => ['Exclusieve aanvragen uit je werkgebied', 'Je kiest zelf de straal: 10, 25 of 40 km', 'Klopt een aanvraag niet, dan vervalt hij', 'Stoppen kan altijd'], 'cta' => [$join . '#aanmelden', 'Aanmelden']],
        ['k' => 'Meeste aanvragen', 'name' => $plan['name'], 'price' => $now, 'was' => $isIntro ? $plan['price'] : null, 'unit' => 'per maand', 'note' => $isIntro ? 'Introductieprijs, vast voor het eerste jaar.' : 'Maandelijks opzegbaar.', 'hot' => true, 'flag' => $isIntro ? 'Introductie' : null, 'points' => [$plan['included'] . ' aanvragen per maand inbegrepen', 'Bovenaan in jouw regio, met het label RevRace-partner', 'Je eigen overzicht: weergaven, aanvragen, kliks', 'Daarboven ' . \App\Support\Plans::eur($price) . ' per aanvraag'], 'cta' => [$join . $sep . 'pakket=partner#aanmelden', 'Word partner'], 'slots' => $isIntro ? [\App\Support\Plans::introTaken('school'), $plan['intro_slots']] : null],
    ];
@endphp
@include('partials.plan-cards', ['plans' => $plans])
