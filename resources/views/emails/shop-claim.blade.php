Een motorzaak heeft zijn vermelding op rev-race.nl geclaimd.

Zaak: {{ $claim['shop_name'] }}, {{ $claim['city'] }}
Pagina: {{ $claim['url'] }}

Naam: {{ $claim['name'] }} ({{ $claim['role'] }})
E-mail: {{ $claim['email'] }}
Telefoon: {{ $claim['phone'] ?: '-' }}

Maandelijks bezoekcijfers: {{ $claim['stats'] ? 'ja' : 'nee' }}
Interesse in partnerplek: {{ $claim['partner'] ? 'JA' : 'nee' }}

Aanpassingen:
{{ $claim['changes'] ?: '-' }}
