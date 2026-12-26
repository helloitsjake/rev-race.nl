Hallo {!! $partner['contact'] ?: $partner['name'] !!},

Er is een nieuwe aanvraag voor motorrijles bij jullie in de buurt. Deze lead is exclusief voor {!! $partner['name'] !!}: we geven hem aan niemand anders door, tenzij jullie binnen {!! config('leads.reassign_hours') !!} uur geen contact opnemen.

Naam: {!! $lead['name'] !!}
E-mail: {!! $lead['email'] !!}
Telefoon: {!! $lead['phone'] ?: '-' !!}
Postcode: {!! $lead['postcode'] !!}{!! ! empty($lead['city']) ? ' (' . $lead['city'] . ')' : '' !!}
Rijbewijs: {!! config('leads.licence')[$lead['licence']] ?? $lead['licence'] !!}
Wil beginnen: {!! config('leads.start')[$lead['start']] ?? $lead['start'] !!}

Kosten: {!! $price === 0 ? (! empty($partner['premium']) ? 'inbegrepen in jullie abonnement Rijschool Partner.' : 'gratis, dit is jullie eerste lead via RevRace.') : '€ ' . $price . ' (excl. btw), op de maandfactuur.' !!}

Spelregels
- Neem binnen {!! config('leads.reassign_hours') !!} uur contact op met de aanvrager.
- Gebruik de gegevens alleen om contact op te nemen over lessen. Niet doorgeven aan anderen, niet voor nieuwsbrieven.
- Wordt het niets? Verwijder de gegevens dan.
- Klopt er iets niet met de lead (verkeerd nummer, geen interesse in motorles)? Antwoord op deze mail, dan kijken we of hij vervalt.

Succes met je nieuwe leerling!

Jake van RevRace
https://www.rev-race.nl
