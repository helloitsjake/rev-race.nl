<?php

/*
 * Affiliateblokken (24-11-2026). Een blok is pas zichtbaar als 'url' gevuld is: zo kunnen de
 * plekken live staan voordat er een affiliate-account is. Link invullen = blok aan.
 *
 * Kandidaten (Daisycon, publisher-account gratis): OHRA motorverzekering (ongeveer €15 per polis),
 * Pricewise verzekeringen (€3 tot €30), ikwilvanmijnmotorfietsaf.nl (bod op je huidige motor).
 * Vergoedingen zijn momentopnames van de campagnepagina's (24-11-2026), controleer ze in Daisycon.
 *
 * Elk blok is gelabeld als partner en heeft rel="sponsored" (Reclamecode, Google-richtlijnen).
 * Kliks gaan als 'affiliate_click' naar GA4 (site.js).
 *
 * - places: model (modelpagina), compare (vergelijking), alternatives (alternatievenpagina)
 * - :motor in title/text wordt vervangen door de korte modelnaam
 */

return [
    'offers' => [
        'verzekering' => [
            'url' => '',
            'partner' => '',
            'places' => ['model'],
            'title' => 'Wat kost een verzekering voor de :motor?',
            'text' => 'Vergelijk de premie voor jouw situatie, van WA tot all-risk. Je hebt alleen je postcode, leeftijd en schadevrije jaren nodig.',
            'cta' => 'Bereken je premie',
        ],
        'motor-verkopen' => [
            'url' => '',
            'partner' => '',
            'places' => ['compare', 'alternatives'],
            'title' => 'Eerst je huidige motor verkopen?',
            'text' => 'Vraag gratis een bod aan op je huidige motor. Dan weet je wat je te besteden hebt voordat je kiest.',
            'cta' => 'Vraag een bod aan',
        ],
    ],
];
