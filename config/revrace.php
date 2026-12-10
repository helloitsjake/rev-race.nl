<?php

return [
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

    // Kennisbank (9-12-2026): alle artikelen noindex tot ze herschreven zijn met eigen inhoud. Zet hier de
    // slugs van herschreven artikelen in om ze weer te laten indexeren (en in de sitemap op te nemen).
    'kennis_indexable' => [],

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
