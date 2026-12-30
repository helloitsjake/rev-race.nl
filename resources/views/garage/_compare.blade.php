@php($p = config('revrace.garage_plus'))
<table class="gcmp">
    <thead><tr><th scope="col"><span class="sr-only">Onderdeel</span></th><th scope="col">Gratis</th><th scope="col">Garage Plus <span class="gplus gplus--soon">Binnenkort</span><small>€&nbsp;{{ $p['month'] }} per maand of €&nbsp;{{ $p['year'] }} per jaar</small></th></tr></thead>
    <tbody>
    @foreach([
        ['Motoren in je garage', null, 'Onbeperkt', 'Onbeperkt'],
        ['Onderhoudslogboek en kilometerstand', null, 'Ja', 'Ja'],
        ['Herinneringen per mail', 'Voor je eigen planning', 'Ja', 'Ja'],
        ['Melding bij een terugroepactie', 'Elke week gecontroleerd bij de RDW', 'Ja', 'Ja'],
        ['Races in de simulator', null, '10 per dag', 'Onbeperkt'],
        ['Verkoopdossier', 'Je hele onderhoudshistorie als pdf', null, 'Ja'],
        ['Kosten per maand en per kilometer', null, null, 'Ja'],
        ['Bonnen en foto\'s bij elke beurt', null, null, 'Ja'],
        ['Circuitlogboek', 'Bandenspanning, banden en rondetijden', null, 'Ja'],
        ['Startnummer en Plus-badge', 'Op je gedeelde garage', null, 'Ja'],
        ['Pitcrew-advies', 'Wanneer je motor toe is aan een beurt, voor ' . \App\Support\ServiceAdvice::modelCount() . ' modellen', null, 'Ja'],
    ] as [$what, $sub, $free, $plus])
        <tr><th scope="row">{{ $what }}@if($sub)<small>{{ $sub }}</small>@endif</th><td @class(['is-no' => ! $free])>{{ $free ?? 'Nee' }}</td><td><b>{{ $plus }}</b></td></tr>
    @endforeach
    </tbody>
</table>
