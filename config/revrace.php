<?php

return [
    // Merk (rebranding 27-12-2026, keuze Jake): één bron voor slogan en korte omschrijving. Gebruikt in
    // de standaard title/description/og, de Organization-JSON-LD, llms.txt, de footer en de mails.
    // Huisstijl (logo, kleuren, fonts) blijft ongewijzigd: staat zo op kleding gedrukt.
    'brand' => [
        'slogan' => 'Jouw pitcrew in de motorwereld',
        'tagline' => 'Van je eerste les tot je snelste ronde',
        'title' => 'RevRace: jouw pitcrew in de motorwereld',
        'description' => 'Jouw pitcrew in de motorwereld, van je eerste les tot je snelste ronde. Rijschool kiezen, de motor die bij je past, wat hij kost, waar je hem koopt en hoe je het circuit op gaat. Eerlijk en gratis.',
        'about' => 'RevRace is jouw pitcrew in de motorwereld: van je eerste les tot je snelste ronde. Gemaakt door de broers Jake en Rory Andreas, die iedere motorrijder het warme welkom willen geven dat Rory kreeg toen hij alles kon afkijken van zijn grote broer. We helpen je een rijschool kiezen op echte CBR-cijfers, vinden de motor die bij je past, rekenen uit wat hij kost, wijzen je de weg naar dealers en zaken en nemen je mee naar het circuit.',
    ],

    // Waar meldingen van formulieren heen gaan (contact, partner, melding, zaakclaim, leads).
    // Sinds 9-12-2026 overal hello@rev-race.nl (eigen mailbox, keuze Jake).
    'inbox' => env('REVRACE_INBOX', 'hello@rev-race.nl'),
    // Geheim token voor de TikTok-agent op de iMac (10-12-2026). Leeg = koppeling uit.
    'tiktok_agent_token' => env('TIKTOK_AGENT_TOKEN', ''),
    // false: Jake plaatst zelf via 'Kopieer en open'. true: goedkeuren zet in de wachtrij en de agent plaatst.
    'tiktok_autopost' => (bool) env('TIKTOK_AUTOPOST', false),

    // GA4 zonder toestemming vooraf (privacyvriendelijk ingesteld, afmelden via
    // cookie-instellingen). Alleen aanzetten als in het GA4-account de verwerkersovereenkomst is
    // geaccepteerd en het delen van gegevens met Google uit staat; de privacytekst volgt deze vlag.
    'analytics_consentless' => (bool) env('ANALYTICS_CONSENTLESS', false),

    // /beheer (8-12-2026): de instelpagina voor een beheerder (wachtwoord plus authenticator) is
    // alleen open zolang BEHEER_SETUP=true in .env staat. Na het instellen weer uitzetten.
    'beheer_setup' => (bool) env('BEHEER_SETUP', false),
    // Alleen dit adres mag zich instellen zolang BEHEER_SETUP aan staat (27-12-2026). Leeg: elk nieuw adres.
    // Een bestaande beheerder overschrijven kan via de instelpagina nooit.
    'beheer_setup_email' => env('BEHEER_SETUP_EMAIL'),

    // Kennisbank (9-12-2026): alle artikelen noindex tot ze herschreven zijn met eigen inhoud. Zet hier de
    // slugs van herschreven artikelen in om ze weer te laten indexeren (en in de sitemap op te nemen).
    'kennis_indexable' => [],

    // Garage Plus (29-12-2026): €1,99 per maand, maandelijks opzegbaar, of €19,99 in één keer voor een jaar, daarna maandelijks opzegbaar (Jake, 30-12-2026). Betalen kan nog niet (vof/KvK).
    'garage_plus' => ['month' => '1,99', 'year' => '19,99', 'year_saving' => '3,89'],

    // Bedrijfsgegevens voor de footer en de juridische pagina's. Leeg = regel niet tonen.
    'company' => [
        'name' => 'ZKDN',
        'owner' => 'Jake Andreas',
        'url' => 'https://www.zkdn.nl',
        'kvk' => env('COMPANY_KVK', ''),
        'address' => env('COMPANY_ADDRESS', ''),
        'email' => env('REVRACE_INBOX', 'hello@rev-race.nl'),
    ],
];
