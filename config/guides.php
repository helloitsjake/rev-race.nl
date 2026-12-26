<?php

/*
 * Feiten voor de gidsen (9-12-2026). Alleen officiële bronnen; elk bedrag met bron en jaar. Jaarlijks
 * bijwerken: CBR-tarieven verschijnen in december in de Staatscourant.
 */
return [
    'cbr' => [
        'year' => 2026,
        'theory' => 50.50,      // Theorie-examen motor (A), personenauto (B) en bromfiets
        'avb' => 83.00,         // Motor voertuigbeheersing (A, A1, A2)
        'avd' => 147.00,        // Motor verkeersdeelneming (A, A1, A2)
        'source' => 'https://zoek.officielebekendmakingen.nl/stcrt-2025-37646.html',
        'source_label' => 'Regeling tarieven CBR 2026, Staatscourant 19 december 2025',
        // Aannames voor de rekenhulp, door de bezoeker aan te passen. Geen officiële bedragen.
        'lesson_price' => 65,
        'lessons' => 22,
        // Examenfeiten, letterlijk van cbr.nl (gelezen 26-12-2026). Bij wijziging op cbr.nl hier aanpassen.
        'exam' => [
            'theory_questions' => 50, 'theory_pass' => 41, 'theory_minutes' => 30, 'theory_age' => 17,
            'theory_valid' => 'anderhalf jaar',
            'avb_minutes' => 20, 'avb_tasks' => 7, 'avb_pass' => 5,
            'avb_clusters' => [
                ['Achteruit parkeren'],
                ['Langzame slalom', 'Wegrijden uit parkeervak', 'Denkbeeldige acht', 'Stapvoets rechtdoor rijden', 'Halve draai (links- of rechtsom)'],
                ['Uitwijkoefening', 'Snelle slalom', 'Vertragingsoefening'],
                ['Noodstop', 'Precisiestop', 'Stopproef'],
            ],
            'avd_minutes' => 55, 'avd_ride' => 35, 'avd_retry_weeks' => 2, 'avb_valid_for_avd' => 'een jaar',
            'ages' => ['A1' => 18, 'A2' => 20, 'A' => 21],
            'sources' => [
                'theorie' => 'https://www.cbr.nl/nl/rijbewijs-halen/motor/theorie-examen-motor/hoe-gaat-het-theorie-examen-motor',
                'avb' => 'https://www.cbr.nl/nl/rijbewijs-halen/motor/praktijkexamen-motor/oefeningen-motorexamen-voertuigbeheersing-avb',
                'avd' => 'https://www.cbr.nl/nl/rijbewijs-halen/motor/praktijkexamen-motor/hoe-gaat-het-motorexamen-verkeersdeelneming-avd-examen',
                'leeftijd' => 'https://www.cbr.nl/nl/rijbewijs-halen/motor/praktijkexamen-motor',
                'lessen' => 'https://www.cbr.nl/nl/rijbewijs-halen/motor/je-motorrijbewijs-halen/rijscholen-en-rijlessen',
            ],
        ],
    ],

    'motorbeurs' => [
        'name' => 'MOTORbeurs Utrecht',
        'year' => 2027,
        'from' => '2027-02-18',
        'to' => '2027-02-21',
        'place' => 'Jaarbeurs Utrecht',
        'url' => 'https://www.motorbeursutrecht.nl',
        'source' => 'https://www.motorbeursutrecht.nl/en/exposeren/praktische-informatie',
        // Openingstijden en prijzen 2027 zijn nog niet officieel: tonen als "vorige editie".
        'last_edition_prices' => 'In 2026 kostte een dagkaart aan de kassa € 22,95 en een avondkaart € 16,50; online was het goedkoper.',
        'last_edition_source' => 'https://www.motorbeursutrecht.nl/en/bezoeken/veelgestelde-vragen',
    ],
];
