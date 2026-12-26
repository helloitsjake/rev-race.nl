@extends('layouts.app')

@php
    /*
     * Voor rijscholen. 9-12-2026: leadmachine (exclusief, per lead). 26-12-2026 (plan 2027): drie
     * pakketten. Gratis vermelding voor elke school, per aanvraag (eerste gratis), of Rijschool Partner
     * met aanvragen inbegrepen. Prijzen uit config/leads.php, introductieplekken uit Plans.
     */
    $price = config('leads.price');
    $plan = \App\Support\Plans::get('school');
    $now = \App\Support\Plans::currentPrice('school');
    $isIntro = $now < $plan['price'];
    $eur = fn ($n) => \App\Support\Plans::eur($n);
    $tot = \App\Support\DrivingSchools::totals();
    $groups = collect([
        ['title' => 'Aanvragen', 'items' => [
            ['q' => 'Wat is een aanvraag precies?', 'a' => 'Iemand die op RevRace aangeeft een motorrijbewijs te willen halen, met naam, e-mailadres, postcode, het rijbewijs (A1, A2 of A) en wanneer diegene wil beginnen. De aanvrager heeft toestemming gegeven om de gegevens met een rijschool te delen.'],
            ['q' => 'Krijgen andere rijscholen dezelfde aanvraag?', 'a' => 'Nee. Een aanvraag is exclusief voor één rijschool. Alleen als je binnen ' . config('leads.reassign_hours') . ' uur geen contact opneemt, mogen we hem aan een andere rijschool geven.'],
            ['q' => 'Wat als een aanvraag niet klopt?', 'a' => 'Is het telefoonnummer onbereikbaar of wil iemand geen motorrijles, laat het ons binnen een week weten. Dan vervalt de aanvraag en betaal je hem niet.'],
        ]],
        ['title' => 'Kosten', 'items' => [
            ['q' => 'Staat mijn rijschool ook gratis op RevRace?', 'a' => 'Ja. Elke motorrijschool met examens bij het CBR staat op RevRace met een eigen pagina en de slagingspercentages. Dat blijft zo, ook als je niets afneemt. Alleen aanvragen sturen we door naar scholen die meedoen.'],
            ['q' => 'Wat kost een losse aanvraag?', 'a' => 'De eerste is gratis. Daarna ' . $eur($price) . ' per aanvraag, exclusief btw, op één factuur per maand. Geen abonnement en geen opstartkosten.'],
            ['q' => 'Wat krijg ik met ' . $plan['name'] . '?', 'a' => 'De bovenste plek in de rijschoolvinder en op de plaatspagina\'s in jouw regio, het label RevRace-partner, ' . $plan['included'] . ' aanvragen per maand inbegrepen en een eigen overzicht met weergaven en aanvragen. Daarboven betaal je ' . $eur($price) . ' per aanvraag. Het kost ' . $eur($plan['price']) . ' per maand' . ($isIntro ? '; de eerste ' . $plan['intro_slots'] . ' scholen betalen ' . $eur($plan['intro_price']) . ', vast voor het eerste jaar' : '') . '. Maandelijks opzegbaar.'],
            ['q' => 'Kan ik mijn slagingspercentage laten aanpassen of weghalen?', 'a' => 'Nee. De cijfers komen van het CBR en zijn voor iedereen hetzelfde. Partners staan hoger en hebben een label, maar de cijfers en de volgorde op slagingspercentage zijn nooit te koop.'],
        ]],
    ]);
@endphp

@section('title', 'Nieuwe motorleerlingen voor je rijschool | RevRace')
@section('description', 'Exclusieve proeflesaanvragen uit jouw regio. Eerste gratis, daarna € ' . $price . ' per aanvraag, of Rijschool Partner met ' . $plan['included'] . ' aanvragen per maand.')
@section('robots', 'index, follow')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijschool vinden', route('finders.schools')], ['Voor rijscholen', null]],
        'title' => 'Nieuwe motorleerlingen voor je rijschool',
        'lead' => 'Mensen die hun motorrijbewijs willen halen, uit jouw regio, exclusief voor jou. Per aanvraag of met een vast pakket.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Motorrijscholen op RevRace', 'value' => $tot['schools']],
            ['label' => 'Motorexamens in de cijfers', 'value' => number_format($tot['exams'], 0, ',', '.')],
            ['label' => 'Eerste aanvraag', 'value' => 'gratis'],
        ],
        'note' => 'Examencijfers motor (AVD) van het CBR.',
        'jump' => [['Pakketten', 'pakketten'], ['Hoe het werkt', 'werkt'], ['Aanmelden', 'aanmelden'], ['Vragen', 'faq']],
    ])

    <section class="chapter chapter--tight" id="pakketten">
        <div class="wrap">
            <h2>Kies hoe je meedoet</h2>
            <p class="lede">Elke school staat gratis op RevRace. Wil je ook nieuwe leerlingen ontvangen, dan kies je per aanvraag of een vast pakket. Bedragen exclusief btw.</p>
            @include('partials.school-plans', ['join' => route('schools.join')])
        </div>
    </section>

    <section class="chapter chapter--tight" id="werkt">
        <div class="wrap">
            <h2>Zo werkt het</h2>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">1 · Aanvraag</span><h3>Iemand wil motorrijden</h3><p>Op RevRace kiezen bezoekers hun eerste motor, rekenen ze kosten uit en zoeken ze een rijschool. Wie een rijschool zoekt, laat postcode, rijbewijs en startmoment achter.</p></article>
                <article class="guide-card is-hot"><span class="guide-card__k">2 · Exclusief</span><h3>Alleen jij krijgt hem</h3><p>De aanvraag gaat naar één rijschool in de buurt. Jij belt de leerling, zonder dat tien andere scholen dat ook doen.</p></article>
                <article class="guide-card"><span class="guide-card__k">3 · Betalen</span><h3>Per aanvraag of pakket</h3><p>De eerste is gratis. Daarna {{ $eur($price) }} per aanvraag, of {{ $plan['included'] }} per maand inbegrepen als partner. Klopt een aanvraag niet, dan vervalt hij.</p></article>
            </div>
            <div class="guide-cta" style="margin-top:22px">
                <div><b>Rekensom</b><span>Een motorleerling neemt gemiddeld zo'n {{ config('guides.cbr.lessons') }} lessen. Bij € {{ config('guides.cbr.lesson_price') }} per les is dat ruim € {{ number_format(config('guides.cbr.lessons') * config('guides.cbr.lesson_price'), 0, ',', '.') }} omzet, voor een aanvraag van {{ $eur($price) }}.</span></div>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight" id="aanmelden">
        <div class="wrap claim">
            <div class="claim__intro">
                <span class="eyebrow">Aanmelden</span>
                <h2 style="font-size:clamp(1.8rem,3vw,2.6rem)">Doe mee, de eerste aanvraag is gratis</h2>
                <p class="lede">We controleren je rijschool tegen de gegevens van het CBR en activeren je binnen twee werkdagen.</p>
                <ul class="claim__gets">
                    <li><b>Exclusief</b><span>Elke aanvraag gaat naar één rijschool.</span></li>
                    <li><b>Jouw werkgebied</b><span>Je kiest zelf de straal rond je rijschool.</span></li>
                    <li><b>Geen lange contracten</b><span>Stoppen of pauzeren kan altijd, ook als partner.</span></li>
                </ul>
            </div>
            <div class="claim__form">
                @if(session('joined'))
                    <div class="form-card claim__done" role="status"><h2>Aanmelding ontvangen</h2><p>Bedankt, {{ session('joined') }}. We controleren je gegevens en sturen een bevestiging zodra je account actief is. Kijk ook even in je mail.</p></div>
                @else
                    <form class="form-card" method="post" action="{{ route('schools.join.store') }}">
                        @csrf
                        <div class="form-honeypot" aria-hidden="true"><label for="rs-website">Laat dit veld leeg</label><input type="text" id="rs-website" name="website" tabindex="-1" autocomplete="off"></div>
                        @if($errors->any())<div class="claim__errors" role="alert">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
                        <div class="form-grid">
                            <div class="form-row"><label for="rs-name">Naam rijschool</label><input id="rs-name" name="name" value="{{ old('name', $prefill['name'] ?? '') }}" required></div>
                            <div class="form-row"><label for="rs-contact">Contactpersoon</label><input id="rs-contact" name="contact" value="{{ old('contact') }}" autocomplete="name" required></div>
                            <div class="form-row"><label for="rs-email">E-mailadres voor leads</label><input id="rs-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
                            <div class="form-row"><label for="rs-phone">Telefoon</label><input id="rs-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required></div>
                            <div class="form-row"><label for="rs-nr">CBR-rijschoolnummer</label><input id="rs-nr" name="rijschoolnummer" value="{{ old('rijschoolnummer', $prefill['rijschoolnummer'] ?? '') }}" placeholder="bijv. 1234A5" required></div>
                            <div class="form-row"><label for="rs-kvk">KvK-nummer <span class="claim__opt">(optioneel)</span></label><input id="rs-kvk" name="kvk" value="{{ old('kvk') }}" inputmode="numeric" maxlength="8"></div>
                            <div class="form-row"><label for="rs-pc">Postcode rijschool</label><input id="rs-pc" name="postcode" value="{{ old('postcode', $prefill['postcode'] ?? '') }}" autocomplete="postal-code" required></div>
                            <div class="form-row"><label for="rs-radius">Werkgebied</label><select id="rs-radius" name="radius_km">@foreach([10, 25, 40] as $r)<option value="{{ $r }}" @selected((int) old('radius_km', 25) === $r)>{{ $r }} km rond de rijschool</option>@endforeach</select></div>
                        </div>
                        <div class="claim__checks">
                            <fieldset class="plan-choice">
                                <legend>Pakket</legend>
                                <label><input type="radio" name="premium" value="0" @checked(! old('premium', request('pakket') === 'partner'))><b>Per aanvraag</b><span>Eerste gratis, daarna {{ $eur($price) }}</span></label>
                                <label><input type="radio" name="premium" value="1" @checked(old('premium', request('pakket') === 'partner'))><b>{{ $plan['name'] }}</b><span>{{ $eur($now) }} per maand, {{ $plan['included'] }} aanvragen inbegrepen</span></label>
                            </fieldset>
                            <label class="claim__check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> <span>Ik ga akkoord met het gekozen pakket (bedragen excl. btw); ik neem binnen {{ config('leads.reassign_hours') }} uur contact op met een aanvrager, gebruik de gegevens alleen voor contact over lessen en verwijder ze als het niets wordt.</span></label>
                        </div>
                        <div class="form-foot"><button class="btn btn--red" type="submit">Aanmelden</button><span class="form-note">Je gegevens gebruiken we alleen hiervoor. <a href="{{ route('privacy') }}">Privacy</a></span></div>
                    </form>
                @endif
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Aanvragen voor rijscholen', 'lead' => 'Over exclusiviteit, kosten en de pakketten.'])
@endsection
