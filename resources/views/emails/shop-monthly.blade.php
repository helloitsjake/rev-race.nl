Hoi {!! $claim['first_name'] !!},

Zo deed {!! $claim['shop_name'] !!} het op RevRace in {!! $monthLabel !!}:

- Pagina bekeken: {!! $stats['view'] !!}{!! $previous['view'] !== null ? ' (vorige maand ' . $previous['view'] . ')' : '' !!}
- Aangeklikt op de motorkaart: {!! $stats['map'] !!}
- Klik op route plannen: {!! $stats['route'] !!}
- Klik op bellen: {!! $stats['phone'] !!}
- Klik naar je website: {!! $stats['website'] !!}

Je pagina: {!! $claim['url'] !!}

We tellen zelf, zonder cookies. Daardoor tellen ook bezoekers mee die tracking weigeren. Een weergave telt één keer per bezoek.

Meer bezoekers naar je pagina? Zet de badge op je eigen site (code: {!! route('badge', ['zaak' => $claim['shop']]) !!}) of vraag naar Dealer Pro, een uitgelichte plek met het label RevRace-partner: beantwoord deze mail.

Geen maandrapport meer ontvangen? Laat het weten, dan stoppen we ermee.

Groet,
Jake van RevRace
{!! config('revrace.brand.slogan') !!}
https://www.rev-race.nl
