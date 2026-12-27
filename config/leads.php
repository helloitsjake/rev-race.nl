<?php

/*
 * Rijschoolaanvragen (24-11-2026). Een bezoeker laat zijn gegevens achter, RevRace zoekt een
 * motorrijschool in de regio en geeft de aanvraag door (met toestemming, exclusief aan één rijschool;
 * reageert die niet, dan aan een volgende).
 *
 * Opslag in storage/app/leads/rijschool.jsonl in plaats van een databasetabel: productie heeft
 * geen php-cli, een migratie vraagt een .env-vlag (zie /ai-migratie). Een regel per aanvraag,
 * met bestandsvergrendeling. Bewaartermijn: 12 maanden (zie privacypagina).
 */

return [
    // Formulier aan of uit (5-12-2026). Uit tot er afspraken met rijscholen zijn en de mailboxen
    // van rev-race.nl werken: anders beloven we bezoekers iets wat niemand opvolgt.
    // Aanzetten: LEADS_FORM_ENABLED=true in de .env op de server.
    'enabled' => (bool) env('LEADS_FORM_ENABLED', false),

    // Waar een melding van een nieuwe aanvraag heen gaat. Leeg = alleen opslaan (dashboard).
    'notify_email' => env('LEADS_NOTIFY_EMAIL', env('REVRACE_INBOX')),

    // Leadmachine (9-12-2026, keuzes Jake): elke lead gaat exclusief naar één rijschool. Prijs per lead,
    // de eerste lead per rijschool is gratis, geen vaste lasten. Een premium partnerplek in de vinder is
    // een apart maandbedrag (op aanvraag). Reageert een school niet binnen reassign_hours, dan mag de lead
    // naar de volgende school.
    // Plan 2027 (Jake 26-12-2026, bijgesteld dezelfde dag): aanvragen altijd per stuk, de eerste
    // gratis: rijschool € 50, proefrit bij een zaak € 35. Los daarvan een abonnement voor een
    // prominente plek (advertentie op rev-race.nl), zonder garantie op aanvragen en zonder
    // inbegrepen aanvragen. Bedragen excl. btw; Jake factureert zelf (overzicht in /beheer).
    // intro_slots > 0 zet een introductieprijs aan voor de eerste partners (nu uit).
    'price' => 50,
    'free_first' => 1,
    'reassign_hours' => 48,
    'default_radius_km' => 25,
    'plans' => [
        'school' => ['name' => 'Topper in je regio', 'price' => 99, 'intro_price' => 99, 'intro_slots' => 0],
        'dealer' => ['name' => 'Dealer Pro', 'price' => 199, 'intro_price' => 199, 'intro_slots' => 0, 'lead_price' => 35],
    ],

    // Conceptmails in hello@rev-race.nl (IMAP, map Concepten). Zelfde account als de verzendende mail.
    'drafts' => [
        'host' => env('LEADS_IMAP_HOST', env('MAIL_HOST')),
        'port' => (int) env('LEADS_IMAP_PORT', 993),
        'user' => env('LEADS_IMAP_USER', env('MAIL_USERNAME')),
        'password' => env('LEADS_IMAP_PASSWORD', env('MAIL_PASSWORD')),
        'folder' => env('LEADS_IMAP_DRAFTS', 'INBOX.Drafts'),
    ],

    // Kennisartikelen (slug) waaronder het rijschoolformulier staat.
    'articles' => [
        'motorrijbewijs-halen-kosten-leeftijd',
        'eerste-motor-kiezen-waar-op-letten',
        'beste-a2-motoren-per-categorie',
        'a2-naar-onbeperkt-rijbewijs-doorstromen',
        'welke-motor-past-bij-mijn-lengte',
    ],

    'licence' => [
        'A1' => 'A1 (tot 125 cc)',
        'A2' => 'A2 (tot 35 kW)',
        'A' => 'A (onbeperkt)',
        'weet-niet' => 'Weet ik nog niet',
    ],

    'start' => [
        'zsm' => 'Zo snel mogelijk',
        '3-maanden' => 'Binnen 3 maanden',
        'later' => 'Later dit jaar of volgend jaar',
    ],

    // Proefritaanvraag bij een motorzaak (plan 2027, 26-12-2026). Prijs per aanvraag zonder Dealer
    // Pro: leads.plans.dealer.lead_price, de eerste per zaak gratis.
    // Motordetailers (27-12-2026, Jake): offerte via RevRace, eerste aanvraag per detailer gratis,
    // daarna € 19,95 excl. btw ("houden ze nog wat marge"). Alleen echte motordetailers, zie Detailers.
    'detailer' => [
        'lead_price' => 19.95,
        'services' => [
            'poetsen' => 'Wassen en poetsen',
            'polijsten' => 'Polijsten (lak en chroom)',
            'coating' => 'Keramische coating',
            'ppf' => 'Beschermfolie (PPF)',
            'advies' => 'Weet ik nog niet, ik wil advies',
        ],
        'when' => ['zsm' => 'Zo snel mogelijk', 'maand' => 'Deze maand', 'seizoen' => 'Voor het seizoen begint', 'later' => 'Later, ik oriënteer me'],
    ],

    'testride' => [
        'licence' => ['A' => 'Rijbewijs A', 'A2' => 'Rijbewijs A2', 'bezig' => 'Ik ben mijn rijbewijs aan het halen', 'geen' => 'Nog geen motorrijbewijs'],
        'when' => ['week' => 'Deze week', 'maand' => 'Deze maand', 'later' => 'Later, ik oriënteer me'],
    ],
];
