<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Welkom bij RevRace</title></head>
@php
    // Logo en badge ingebed in de mail (8-12-2026): externe plaatjes worden door Apple Mail (privacyproxy)
    // en Outlook vaak niet geladen. Buiten een echte verzending (voorbeeld, test) is er geen $message.
    $img = fn (string $path) => isset($message) ? $message->embed(public_path($path)) : url($path);
@endphp
<body style="margin:0;padding:0;background:#F2F1EC;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2F1EC;"><tr><td align="center" style="padding:28px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;font-family:-apple-system,'Helvetica Neue',Arial,sans-serif;color:#141518;">
<tr><td style="padding:28px 28px 8px;">
  <img src="{{ $img('images/brand/icon-128.png') }}" width="40" height="40" alt="RevRace" style="display:block;border:0;">
  <p style="margin:18px 0 0;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:#BD3311;font-weight:700;">Geverifieerd</p>
  <h1 style="margin:6px 0 0;font-size:24px;line-height:1.2;">Welkom, {{ $claim['shop_name'] }}</h1>
</td></tr>
<tr><td style="padding:8px 28px 0;font-size:15px;line-height:1.6;">
  <p style="margin:12px 0;">Hoi {{ $claim['first_name'] }},</p>
  <p style="margin:12px 0;">We hebben je aanvraag gecontroleerd en alles klopt. {{ $claim['shop_name'] }} staat vanaf nu met het vinkje <b>Geverifieerd</b> op RevRace:</p>
  <p style="margin:12px 0;"><a href="{{ $claim['url'] }}" style="color:#BD3311;font-weight:600;">{{ preg_replace('#^https?://(www\.)?#', '', $claim['url']) }}</a></p>
  @if(! empty($claim['changes']))<p style="margin:12px 0;">Je wijzigingen verwerken we de komende dagen. Het vinkje is binnen een dag zichtbaar op je pagina.</p>@endif
  @if(! empty($claim['stats']))<p style="margin:12px 0;">Elke maand sturen we je hoe vaak je pagina bekeken is en hoeveel mensen op route, bellen of je website klikten.</p>@endif
</td></tr>
<tr><td style="padding:12px 28px 0;">
  <h2 style="margin:12px 0 8px;font-size:17px;">Jouw badge</h2>
  <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Zet hem op je eigen website, bijvoorbeeld in de footer of bij je contactgegevens. Bezoekers zien dat je zaak gecontroleerd op RevRace staat.</p>
  <p style="margin:0 0 14px;"><a href="{{ $claim['url'] }}"><img src="{{ $img('images/badge/licht.png') }}" width="150" height="46" alt="Te vinden op RevRace" style="border:0;"></a></p>
  <p style="margin:0 0 6px;font-size:13px;color:#5A5C61;">Code om te kopiëren (of stuur hem naar degene die je website bijhoudt):</p>
  <pre style="margin:0;padding:12px;background:#1B1C20;color:#E7E5DE;border-radius:8px;font:12px/1.5 Menlo,monospace;white-space:pre-wrap;word-break:break-all;">{{ $snippet }}</pre>
  <p style="margin:10px 0 0;font-size:13px;color:#5A5C61;">Liever een donkere of kleine versie? Kies hem op <a href="{{ $badgeUrl }}" style="color:#BD3311;">deze pagina</a>.</p>
</td></tr>
<tr><td style="padding:22px 28px 28px;font-size:15px;line-height:1.6;">
  <p style="margin:0;">Vragen of iets aanpassen? Beantwoord gewoon deze mail.</p>
  <p style="margin:14px 0 0;">Groet,<br>Jake van RevRace</p>
</td></tr>
</table>
<p style="font:12px/1.5 Arial,sans-serif;color:#5A5C61;margin:14px 0 0;">RevRace, {{ config('revrace.brand.slogan') }} &middot; <a href="https://www.rev-race.nl" style="color:#5A5C61;">rev-race.nl</a></p>
</td></tr></table>
</body></html>
