Hoi {!! $claim['first_name'] !!},

Bedankt dat je {!! $claim['shop_name'] !!} hebt geclaimd op RevRace. We zijn bijna klaar met de verificatie, maar we missen nog iets:
@if(in_array('email', $missing))

- Bevestig je e-mailadres met deze link (7 dagen geldig):
  {!! $link !!}
@endif
@if(in_array('proof', $missing))

- We konden nog niet vaststellen dat je bij {!! $claim['shop_name'] !!} werkt. Dat kan op twee manieren:
  1. Beantwoord deze mail vanaf een e-mailadres van de zaak (bijvoorbeeld info@ of je eigen adres op het domein van jullie website).
  2. Of zet het KvK-nummer van de zaak op jullie website (vaak in de footer) en laat het ons weten.
@endif

Daarna krijgt je zaak het vinkje "Geverifieerd" op RevRace en sturen we je de badge voor je eigen website.

Vragen? Beantwoord gewoon deze mail.

Groet,
Jake van RevRace
{!! config('revrace.brand.slogan') !!}
https://www.rev-race.nl
