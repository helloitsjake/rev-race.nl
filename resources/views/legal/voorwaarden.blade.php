@extends('layouts.app')

@section('title', 'Voorwaarden - RevRace')
@section('description', 'De gebruiksvoorwaarden van RevRace: je account, eerlijk gebruik, delen, de inhoud van de site en welk recht er geldt.')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap" style="max-width:640px">
            <span class="eyebrow">Voorwaarden</span>
            <h1 style="font-size:clamp(2.25rem,4vw,3.5rem)">Gebruiksvoorwaarden</h1>
            <p class="lede">Deze voorwaarden gelden voor iedereen die RevRace gebruikt. @include('legal._company')</p>
        </div>
    </header>

    <section class="chapter chapter--tight">
        <div class="wrap legal">
            <h2>1. Gratis gebruik</h2>
            <p>RevRace is gratis. We mogen functies aanpassen, toevoegen of stoppen.</p>

            <h2>2. Je account</h2>
            <p>Je moet 16 jaar of ouder zijn om een account te maken. Je bent verantwoordelijk voor je wachtwoord en voor wat er met je account gebeurt. Verwijderen kan altijd, onderaan je profiel.</p>

            <h2>3. Eerlijk gebruik</h2>
            <p>Geen automatisch scrapen, geen misbruik van de AI-zoekfunctie en geen pogingen om de site te verstoren. Doe je dat toch, dan mogen we je account of je toegang blokkeren.</p>

            <h2>4. Delen</h2>
            <p>Een gedeelde uitslag of garage is zichtbaar voor iedereen die de link heeft.</p>

            <h2>5. Inhoud</h2>
            <p>De teksten, berekeningen, het ontwerp en de database van RevRace zijn van {{ config('revrace.company.name') }}. Een pagina delen of er kort uit citeren met een link mag. Grote delen overnemen of de database kopiëren mag niet zonder toestemming. Specificaties van fabrikanten en open data blijven van hun eigenaars.</p>

            <h2>6. Aansprakelijkheid</h2>
            <p>Zie de <a class="accent" href="{{ route('disclaimer') }}">disclaimer</a>.</p>

            <h2>7. Wijzigingen</h2>
            <p>We kunnen deze voorwaarden aanpassen. De nieuwste versie staat altijd op deze pagina.</p>

            <h2>8. Recht</h2>
            <p>Op deze voorwaarden en het gebruik van RevRace is Nederlands recht van toepassing.</p>

            <p class="updated">Laatst bijgewerkt: 7 december 2026</p>
        </div>
    </section>
@endsection
