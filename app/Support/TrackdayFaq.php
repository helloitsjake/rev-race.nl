<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Vragen en antwoorden voor /trackdays en de circuitpagina's (5-12-2026).
 *
 * Gekozen op zoekvolume (Ahrefs NL, december 2026): "motor circuit training" 200, "circuit training
 * motor" 150, "trackday assen" en "trackday zandvoort" elk 150, "circuit rijden motor beginners" 40,
 * "trackday verzekering" 40, "circuit rijden motor huren" 30. Antwoorden rekenen met de data uit
 * trackdays.json waar dat kan, zodat ze meegroeien. Algemene kennis staat er voorzichtig in
 * ("meestal", "vraag het na"): de regels verschillen per organisator en per dag.
 *
 * Elke groep: ['title' => ..., 'items' => [['q' => ..., 'a' => ...], ...]]. Het FAQPage-schema
 * gebruikt dezelfde lijst (all()), zodat zichtbare tekst en schema gelijk blijven.
 */
class TrackdayFaq
{
    /** @return Collection<int, array{title: string, items: list<array{q: string, a: string}>}> */
    public static function overview(Collection $organizers, Collection $circuits): Collection
    {
        $euro = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
        $names = fn (Collection $c, int $max = 6) => self::list($c->pluck('name')->take($max)->all());
        $prices = $organizers->pluck('price_from')->filter();
        $beginners = $organizers->where('beginners', true);
        $instruction = $organizers->where('instruction', true);
        $rental = $organizers->where('rental', true);
        $instrPrices = $instruction->pluck('price_from')->filter();
        $countFor = fn (string $slug) => $organizers->filter(fn ($o) => in_array($slug, $o['circuits'] ?? [], true))->count();
        $nl = $circuits->filter(fn ($c, $slug) => ($c['country'] ?? null) === 'Nederland' && $countFor($slug) > 0);
        $south = $organizers->filter(fn ($o) => collect($o['circuits'] ?? [])->contains(fn ($s) => in_array($circuits[$s]['country'] ?? null, ['Spanje', 'Portugal'], true)));

        return collect([
            [
                'title' => 'Beginnen',
                'items' => [
                    [
                        'q' => 'Kan ik als beginner een trackday rijden met de motor?',
                        'a' => 'Ja. ' . $beginners->count() . ' van de ' . $organizers->count() . ' organisatoren in dit overzicht noemen een aparte groep of een programma voor beginners, onder meer ' . $names($beginners, 4) . '. Je rijdt dan in de langzaamste groep, vaak met instructeurs die voorrijden en waar inhalen alleen op de rechte stukken mag.',
                    ],
                    [
                        'q' => 'Wat is het verschil tussen een trackday en een motor circuit training?',
                        'a' => 'Op een trackday rijd je vrij: sessies in een groep op je eigen niveau, zonder vast lesprogramma. Bij een circuittraining krijg je theorie, rijden instructeurs voor en krijg je na elke sessie feedback, meestal in kleine groepen per instructeur. ' . $instruction->count() . ' organisatoren in dit overzicht bieden instructie aan, vaak als aparte trainingsdag of als groep op een gewone trackday.',
                    ],
                    [
                        'q' => 'Welk rijbewijs heb je nodig voor een trackday?',
                        'a' => 'Een motorrijbewijs. Trackdays4all noemt voor zijn starterdag op TT Circuit Assen dat een A-, A1- of A2-rijbewijs genoeg is. Andere organisatoren kunnen andere eisen hebben, zeker in de snelle groepen of bij een licentiecursus: vraag het na bij het boeken.',
                    ],
                    [
                        'q' => 'Kan ik met een naked bike of A2-motor het circuit op?',
                        'a' => 'Ja. Voor de beginnersgroepen heb je geen racemotor of racekuip nodig; een straatmotor in goede staat volstaat. Trackdays4all vraagt voor de starterdag zelfs om standaard uitlaten.',
                    ],
                    [
                        'q' => 'Wat zijn tips voor je eerste keer op het circuit?',
                        'a' => 'Kies een beginnersgroep of een dag met instructie, rij de eerste sessie rustig om de lijnen te leren, controleer je bandenspanning tussen de sessies en drink genoeg. Snelheid komt vanzelf als je de ideale lijn en je rempunten kent. Ga liever met een bekende of een groep: dat scheelt zenuwen en je kunt elkaars rondes bespreken.',
                    ],
                ],
            ],
            [
                'title' => 'Kosten en boeken',
                'items' => [
                    [
                        'q' => 'Wat kost een trackday met de motor?',
                        'a' => $prices->isNotEmpty()
                            ? 'De laagste vermelde prijs ligt in dit overzicht tussen ' . $euro($prices->min()) . ' (een halve dag of vroegboekprijs) en ' . $euro($prices->max()) . '. Een hele dag op TT Circuit Assen of Circuit Zandvoort kost rond € 265 tot € 320. Het verschil zit in het circuit, het aantal rijders per groep en of er instructie, catering of tijdwaarneming bij zit. Reken daarnaast op brandstof, slijtage van banden en remblokken, en eventueel een circuitverzekering.'
                            : 'De prijs verschilt per circuit en organisator.',
                    ],
                    [
                        'q' => 'Wat kost een circuittraining met instructie?',
                        'a' => $instrPrices->isNotEmpty()
                            ? 'Bij de organisatoren met instructie die een prijs noemen, begint een dag bij ' . $euro($instrPrices->min()) . ' en loopt het op tot ' . $euro($instrPrices->max()) . ' als laagste prijs. Trainingen in kleine groepen per instructeur zijn duurder dan vrij rijden, maar je leert er in één dag meer dan in een seizoen alleen.'
                            : 'Een dag met instructie is meestal iets duurder dan vrij rijden. Kijk in de agenda van de organisator.',
                    ],
                    [
                        'q' => 'Kan ik een motor huren voor een trackday?',
                        'a' => $rental->isNotEmpty()
                            ? 'Ja, bij ' . $rental->count() . ' organisatoren in dit overzicht: ' . $names($rental, 8) . '. Je rijdt dan op een circuitklare motor en hoeft je eigen motor niet te riskeren of te vervoeren. Vraag na wat het eigen risico is als je valt.'
                            : 'Een paar organisatoren verhuren motoren. Vraag het na bij het boeken.',
                    ],
                    [
                        'q' => 'Ben ik verzekerd op een trackday?',
                        'a' => 'Meestal niet. Bijna elke motorverzekering sluit schade op het circuit uit, ook als het geen wedstrijd is. Een aparte dagverzekering voor schade aan je motor hebben we bij Nederlandse aanbieders niet gevonden. Wel bestaat er een ongevallenverzekering voor de rijder, zoals Speed Secure, vanaf € 189,40 per jaar. Op onze pagina motorverzekering staat per verzekeraar wat er in de voorwaarden staat.',
                    ],
                    [
                        'q' => 'Wanneer moet je een trackday boeken?',
                        'a' => 'Zo vroeg mogelijk voor de populaire circuits. Bij peildatum van dit overzicht stonden de meeste agenda\'s voor 2027 al online, en meerdere organisatoren geven vroegboekkorting. Dagen op TT Circuit Assen en Circuit Zandvoort raken vaak vol.',
                    ],
                ],
            ],
            [
                'title' => 'Motor en uitrusting',
                'items' => [
                    [
                        'q' => 'Wat heb ik nodig voor een trackday?',
                        'a' => 'Een motorrijbewijs, een technisch goede motor en volledige beschermende kleding: een helm, een leren pak of een tweedelig leren pak dat rondom aan elkaar ritst, leren handschoenen, laarzen en een rugprotector. Bij de technische keuring kijken ze naar banden, remmen, lekkage en geluid. Neem ook drinken, een bandenspanningsmeter en basisgereedschap mee.',
                    ],
                    [
                        'q' => 'Wat is de geluidslimiet op het circuit?',
                        'a' => 'Die verschilt per circuit, per organisator en soms per dag. Circuit Zandvoort is het strengst: organisatoren noemen daar limieten van ongeveer 92 tot 98 dB(A). Op TT Circuit Assen en de Belgische en Duitse circuits ligt de grens meestal hoger. Met een standaard uitlaat zit je vrijwel altijd goed; met een open demper controleer je de limiet vooraf bij de organisator.',
                    ],
                    [
                        'q' => 'Welke banden heb je nodig op een trackday?',
                        'a' => 'In de beginnersgroepen volstaan goede straatbanden met voldoende profiel en de juiste spanning. In de snellere groepen rijden de meeste mensen op sportbanden of slicks, vaak met bandenwarmers. Check je banden voor vertrek: slijtage gaat op het circuit veel sneller dan op de weg.',
                    ],
                    [
                        'q' => 'Moet ik mijn spiegels en verlichting afplakken?',
                        'a' => 'Bij veel organisatoren wel: glas van spiegels en lampen kan bij een val breken en op de baan blijven liggen. Afplakken met tape is meestal genoeg, verwijderen mag ook. Elke organisator noemt zijn eigen regels in de bevestiging.',
                    ],
                ],
            ],
            [
                'title' => 'Gevorderd',
                'items' => [
                    [
                        'q' => 'Hoe kom je in een snellere groep op een trackday?',
                        'a' => 'Bij de meeste organisatoren geef je bij het boeken je ervaring en je beste rondetijd op, en daarop word je ingedeeld. Trackdays4all heeft altijd een beginnersgroep, een gevorderdengroep en een snelle groep, en kijkt tijdens de dag naar de rondetijden: past je tempo niet bij je groep, dan kun je doorschuiven. Twijfel je, begin dan een groep lager. Inhalen gaat rustiger en je leert meer.',
                    ],
                    [
                        'q' => 'Heb je trackbanden en bandenwarmers nodig?',
                        'a' => 'Bij de meeste trackdays niet verplicht, maar in de snelle groepen wel gebruikelijk. Trackbanden en slicks werken pas goed op temperatuur, daarom gebruiken rijders daar bandenwarmers. Op het circuit rijd je meestal met een andere bandenspanning dan op de weg: vraag de juiste waarde na bij de bandenfabrikant of de bandenservice op het circuit.',
                    ],
                    [
                        'q' => 'Hoe zie je je rondetijden op een trackday?',
                        'a' => 'Met een transponder op je motor. Bij Trackdays4all is tijdwaarneming gratis en krijg je bij je eerste inschrijving een transponder; je tijden staan daarna online. Andere organisatoren verhuren een transponder of hebben geen tijdwaarneming. Kijk het na bij het boeken.',
                    ],
                    [
                        'q' => 'Hoe stap je over van trackdays naar clubraces?',
                        'a' => 'Voor wedstrijden heb je een sportlicentie van de KNMV nodig. De Basis Sportlicentie is voor trainen en clubwedstrijden in Nederland, de Startlicentie voor officiële wedstrijden. Voor een startlicentie wegrace volg je eerst een wegracecursus. Die kan volgens de KNMV bij verschillende aanbieders, zoals Trackdays4all. Meer staat in onze gids trackdays voor gevorderden.',
                    ],
                ],
            ],
            [
                'title' => 'Circuits',
                'items' => [
                    [
                        'q' => 'Waar kun je in Nederland met de motor een trackday rijden?',
                        'a' => 'In dit overzicht rijden organisatoren op ' . self::list($nl->pluck('name')->all()) . '. TT Circuit Assen heeft de meeste keus (' . $countFor('assen') . ' organisatoren). Net over de grens liggen Circuit Meppen in Duitsland en Circuit Zolder en Circuit Jules Tacheny Mettet in België, binnen drie uur rijden van Utrecht.',
                    ],
                    [
                        'q' => 'Welk circuit is het beste voor een eerste trackday?',
                        'a' => 'Op TT Circuit Assen rijden de meeste organisatoren met een beginnersgroep, dus daar heb je de meeste keus in data en niveaus. Midland Circuit Lelystad is korter en wordt door 2 The Experience en Motorsport Lifestyle gebruikt voor trainingen. Mettet in België is compact en populair bij Belgische organisatoren met beginnersgroepen.',
                    ],
                    [
                        'q' => 'Kun je in de winter een trackday rijden in Spanje of Portugal?',
                        'a' => $south->isNotEmpty()
                            ? 'Ja. ' . $south->count() . ' organisatoren rijden op circuits in Spanje of Portugal, zoals Almería, Jerez, Cartagena en Portimão, vaak als meerdaagse trip in de winter met transport van je motor. Onder meer ' . $names($south, 5) . '.'
                            : 'Ja, verschillende organisatoren rijden in de winter in Spanje en Portugal.',
                    ],
                    [
                        'q' => 'Gaat een trackday door als het regent?',
                        'a' => 'Meestal wel: er wordt ook in de regen gereden, alleen rustiger. Sommige rijders nemen een set regenbanden mee. Kijk bij het boeken naar de annuleringsvoorwaarden, want geld terug bij slecht weer is geen standaard.',
                    ],
                ],
            ],
        ]);
    }

    /** Vragen voor één circuitpagina. */
    public static function circuit(array $circuit, Collection $organizers): Collection
    {
        $name = $circuit['name'];
        $euro = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
        $prices = $organizers->pluck('price_from')->filter();
        $beginners = $organizers->where('beginners', true);
        $instruction = $organizers->where('instruction', true);
        $rental = $organizers->where('rental', true);

        $items = array_values(array_filter([
            [
                'q' => 'Wie organiseert motor-trackdays op ' . $name . '?',
                'a' => 'In ons overzicht rijden ' . $organizers->count() . ' organisatoren met motoren op ' . $name . ': ' . self::list($organizers->pluck('name')->all()) . '.',
            ],
            $prices->isNotEmpty() ? [
                'q' => 'Wat kost een trackday op ' . $name . '?',
                'a' => 'De laagste vermelde prijs per dag ligt tussen ' . $euro($prices->min()) . ' en ' . $euro($prices->max()) . ', afhankelijk van de organisator. Let op: de vanafprijs van een organisator geldt soms voor een ander circuit of een halve dag.',
            ] : null,
            [
                'q' => 'Kan ik als beginner een trackday rijden op ' . $name . '?',
                'a' => $beginners->isNotEmpty()
                    ? 'Ja. ' . self::list($beginners->pluck('name')->all()) . ' ' . ($beginners->count() === 1 ? 'noemt' : 'noemen') . ' een beginnersgroep of -programma.' . ($instruction->isNotEmpty() ? ' Instructie is er bij ' . self::list($instruction->pluck('name')->all()) . '.' : '')
                    : 'Geen van de organisatoren op ' . $name . ' noemt expliciet een beginnersgroep. Begin liever op een circuit met beginnersgroepen of vraag het na.',
            ],
            [
                'q' => 'Kan ik een motor huren voor een trackday op ' . $name . '?',
                'a' => $rental->isNotEmpty()
                    ? 'Ja, ' . self::list($rental->pluck('name')->all()) . ' ' . ($rental->count() === 1 ? 'verhuurt' : 'verhuren') . ' motoren. Of dat op ' . $name . ' kan, staat bij de specifieke dag in hun agenda.'
                    : 'Bij de organisatoren op ' . $name . ' hebben we geen huurmotor gevonden. Je rijdt hier dus met je eigen motor.',
            ],
            ! empty($circuit['length_km']) ? [
                'q' => 'Hoe lang is ' . $name . '?',
                'a' => $name . ' is ' . str_replace('.', ',', $circuit['length_km']) . ' kilometer lang' . (! empty($circuit['city']) ? ' en ligt in ' . $circuit['city'] : '') . (! empty($circuit['country']) ? ', ' . $circuit['country'] : '') . '.',
            ] : null,
            ! empty($circuit['drive_hours']) ? [
                'q' => 'Hoe ver is ' . $name . ' rijden?',
                'a' => 'Vanaf Utrecht ben je zonder file ongeveer ' . str_replace('.', ',', $circuit['drive_hours']) . ' uur onderweg met de auto. ' . ($circuit['drive_hours'] >= 3 ? 'De meeste rijders gaan de avond ervoor en overnachten in de buurt.' : 'Een dagtrip heen en terug is goed te doen.'),
            ] : [
                'q' => 'Hoe kom je met je motor bij ' . $name . '?',
                'a' => 'Voor ' . $name . ' bieden organisatoren meestal een meerdaagse trip aan, vaak met transport van je motor. Dat scheelt een lange rit en je stapt uitgerust op.',
            ],
            [
                'q' => 'Ben ik verzekerd op ' . $name . '?',
                'a' => 'Meestal niet: bijna elke motorverzekering sluit circuitgebruik uit. Op onze pagina motorverzekering staat per verzekeraar wat de voorwaarden zeggen, en welke ongevallenverzekering er voor rijders bestaat.',
            ],
        ]));

        return collect([['title' => 'Trackday op ' . $name, 'items' => $items]]);
    }

    /** Platte lijst voor het FAQPage-schema. */
    public static function all(Collection $groups): Collection
    {
        return $groups->flatMap(fn ($g) => $g['items'])->values();
    }

    private static function list(array $items): string
    {
        $items = array_values($items);

        return count($items) > 1 ? implode(', ', array_slice($items, 0, -1)) . ' en ' . end($items) : ($items[0] ?? '');
    }
}
