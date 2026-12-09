@extends('layouts.app')

@php
    /*
     * Voor rijscholen (9-12-2026, leadmachine). Prijs en spelregels uit config/leads.php (keuzes Jake:
     * exclusief, € 50 per lead, eerste gratis, geen vaste lasten; premium plek als apart maandbedrag).
     */
    $price = config('leads.price');
    $groups = collect([
        ['title' => 'Leads', 'items' => [
            ['q' => 'Wat is een lead precies?', 'a' => 'Iemand die op RevRace aangeeft een motorrijbewijs te willen halen, met naam, e-mailadres, postcode, het rijbewijs (A1, A2 of A) en wanneer diegene wil beginnen. De aanvrager heeft toestemming gegeven om de gegevens met een rijschool te delen.'],
            ['q' => 'Krijgen andere rijscholen dezelfde lead?', 'a' => 'Nee. Een lead is exclusief voor één rijschool. Alleen als je binnen ' . config('leads.reassign_hours') . ' uur geen contact opneemt, mogen we hem aan een andere rijschool geven.'],
            ['q' => 'Wat als een lead niet klopt?', 'a' => 'Is het telefoonnummer onbereikbaar of wil iemand geen motorrijles, laat het ons binnen een week weten. Dan vervalt de lead en betaal je hem niet.'],
        ]],
        ['title' => 'Kosten', 'items' => [
            ['q' => 'Wat kost het?', 'a' => 'De eerste lead is gratis. Daarna € ' . $price . ' per lead, exclusief btw. Je betaalt alleen voor leads die je krijgt, met één factuur per maand. Geen abonnement, geen opstartkosten.'],
            ['q' => 'Wat is een premium partner?', 'a' => 'Een premium partner staat uitgelicht in de rijschoolvinder op RevRace, bovenaan in zijn regio en met het label Partner. Dat kost € ' . config('leads.premium_price') . ' per maand, maandelijks opzegbaar. Vink het aan in het formulier, dan zetten we het voor je klaar.'],
        ]],
    ]);
@endphp

@section('title', 'Leads voor je motorrijschool: nieuwe leerlingen via RevRace | RevRace')
@section('description', 'Nieuwe motorleerlingen voor je rijschool: exclusieve aanvragen uit jouw regio. De eerste lead gratis, daarna € ' . $price . ' per lead. Geen abonnement, geen vaste kosten.')
@section('robots', 'index, follow')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Motorrijschool vinden', route('finders.schools')], ['Voor rijscholen', null]],
        'title' => 'Nieuwe motorleerlingen voor je rijschool',
        'lead' => 'Mensen die hun motorrijbewijs willen halen, uit jouw regio, exclusief voor jou. Je betaalt alleen per aanvraag.',
        'photo' => ['base' => 'images/pagina/a2', 'widths' => [800, 1200], 'pos' => '50% 45%'],
        'stats' => [
            ['label' => 'Eerste lead', 'value' => 'gratis'],
            ['label' => 'Daarna per lead', 'value' => (string) $price, 'pre' => '€ '],
            ['label' => 'Vaste kosten', 'value' => '0', 'pre' => '€ '],
        ],
        'jump' => [['Hoe het werkt', 'werkt'], ['Aanmelden', 'aanmelden'], ['Vragen', 'faq']],
    ])

    <section class="chapter chapter--tight" id="werkt">
        <div class="wrap">
            <h2>Zo werkt het</h2>
            <div class="guide-cards">
                <article class="guide-card"><span class="guide-card__k">1 · Aanvraag</span><h3>Iemand wil motorrijden</h3><p>Op RevRace kiezen bezoekers hun eerste motor, rekenen ze kosten uit en zoeken ze een rijschool. Wie een rijschool zoekt, laat postcode, rijbewijs en startmoment achter.</p></article>
                <article class="guide-card is-hot"><span class="guide-card__k">2 · Exclusief</span><h3>Alleen jij krijgt hem</h3><p>De aanvraag gaat naar één rijschool in de buurt. Jij belt de leerling, zonder dat tien andere scholen dat ook doen.</p></article>
                <article class="guide-card"><span class="guide-card__k">3 · Betalen</span><h3>Alleen per lead</h3><p>De eerste is gratis. Daarna € {{ $price }} per lead op een maandfactuur. Klopt een lead niet, dan vervalt hij.</p></article>
            </div>
            <div class="guide-cta" style="margin-top:22px">
                <div><b>Rekensom</b><span>Een motorleerling neemt gemiddeld zo'n {{ config('guides.cbr.lessons') }} lessen. Bij € {{ config('guides.cbr.lesson_price') }} per les is dat ruim € {{ number_format(config('guides.cbr.lessons') * config('guides.cbr.lesson_price'), 0, ',', '.') }} omzet, voor een lead van € {{ $price }}.</span></div>
            </div>
        </div>
    </section>

    <section class="chapter chapter--tight" id="aanmelden">
        <div class="wrap claim">
            <div class="claim__intro">
                <span class="eyebrow">Aanmelden als leadpartner</span>
                <h2 style="font-size:clamp(1.8rem,3vw,2.6rem)">Doe mee, de eerste lead is gratis</h2>
                <p class="lede">We controleren je rijschool tegen de gegevens van het CBR en activeren je binnen twee werkdagen.</p>
                <ul class="claim__gets">
                    <li><b>Exclusief</b><span>Elke aanvraag gaat naar één rijschool.</span></li>
                    <li><b>Jouw werkgebied</b><span>Je kiest zelf de straal rond je rijschool.</span></li>
                    <li><b>Geen abonnement</b><span>Stoppen of pauzeren kan altijd.</span></li>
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
                            <div class="form-row"><label for="rs-name">Naam rijschool</label><input id="rs-name" name="name" value="{{ old('name') }}" required></div>
                            <div class="form-row"><label for="rs-contact">Contactpersoon</label><input id="rs-contact" name="contact" value="{{ old('contact') }}" autocomplete="name" required></div>
                            <div class="form-row"><label for="rs-email">E-mailadres voor leads</label><input id="rs-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
                            <div class="form-row"><label for="rs-phone">Telefoon</label><input id="rs-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required></div>
                            <div class="form-row"><label for="rs-nr">CBR-rijschoolnummer</label><input id="rs-nr" name="rijschoolnummer" value="{{ old('rijschoolnummer') }}" placeholder="bijv. 1234A5" required></div>
                            <div class="form-row"><label for="rs-kvk">KvK-nummer <span class="claim__opt">(optioneel)</span></label><input id="rs-kvk" name="kvk" value="{{ old('kvk') }}" inputmode="numeric" maxlength="8"></div>
                            <div class="form-row"><label for="rs-pc">Postcode rijschool</label><input id="rs-pc" name="postcode" value="{{ old('postcode') }}" autocomplete="postal-code" required></div>
                            <div class="form-row"><label for="rs-radius">Werkgebied</label><select id="rs-radius" name="radius_km">@foreach([10, 25, 40] as $r)<option value="{{ $r }}" @selected((int) old('radius_km', 25) === $r)>{{ $r }} km rond de rijschool</option>@endforeach</select></div>
                        </div>
                        <div class="claim__checks">
                            <label class="claim__check"><input type="checkbox" name="premium" value="1" @checked(old('premium'))> <span>Stuur me de mogelijkheden voor een premium partnerplek in de rijschoolvinder</span></label>
                            <label class="claim__check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> <span>Ik ga akkoord: eerste lead gratis, daarna € {{ $price }} per lead (excl. btw); ik neem binnen {{ config('leads.reassign_hours') }} uur contact op, gebruik de gegevens alleen voor contact over lessen en verwijder ze als het niets wordt.</span></label>
                        </div>
                        <div class="form-foot"><button class="btn btn--primary" type="submit">Aanmelden als leadpartner</button><span class="form-note">Je gegevens gebruiken we alleen hiervoor. <a href="{{ route('privacy') }}">Privacy</a></span></div>
                    </form>
                @endif
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Leads voor rijscholen', 'lead' => 'Over exclusiviteit, kosten en premium.'])
@endsection
