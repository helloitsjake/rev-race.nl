Een motorzaak heeft zijn vermelding geclaimd en het e-mailadres bevestigd. Beoordeel hem in het beheer:
{!! route('beheer.index', ['tab' => 'claims']) !!}

Oordeel van de checks: {!! ['ok' => 'KLOPT', 'check' => 'HANDMATIG CHECKEN', 'incomplete' => 'NIET COMPLEET'][$claim['verdict']] ?? $claim['verdict'] !!}
@foreach(['email' => 'E-mail', 'domain' => 'Maildomein', 'kvk' => 'KvK op website', 'rdw' => 'RDW'] as $k => $label)
- {!! $label !!}: {!! ! empty($claim['checks'][$k]['ok']) ? 'ja' : 'nee' !!}, {!! $claim['checks'][$k]['detail'] ?? '' !!}
@endforeach

Zaak: {!! $claim['shop_name'] !!}, {!! $claim['city'] !!}
Pagina: {!! $claim['url'] !!}

Naam: {!! $claim['first_name'] !!} {!! $claim['last_name'] !!} ({!! $claim['role'] !!})
E-mail: {!! $claim['email'] !!}
Telefoon: {!! $claim['phone'] ?: '-' !!}
KvK: {!! $claim['kvk'] !!}

Maandelijks bezoekcijfers: {!! $claim['stats'] ? 'ja' : 'nee' !!}
Interesse in partnerplek: {!! $claim['partner'] ? 'JA' : 'nee' !!}

Aanpassingen:
{!! $claim['changes'] ?: '-' !!}
