<?php

namespace App\Support;

use App\Models\Motor;
use Illuminate\Support\Collection;

/**
 * Vragen en antwoorden voor /motorzaken, de provinciepagina's en de dealerpagina's per merk (5-12-2026).
 *
 * Gekozen op zoekvolume (Ahrefs NL, december 2026): "motorzaak" 1.700, "motorwinkel" 900, "yamaha
 * dealer" 800, "honda motor dealer" 500, "kawasaki dealer" 350, "ktm dealer" 300, "motorzaak in de
 * buurt" 300, plaatsnamen ("motorzaak zwolle" 300, "motorzaak assen" 250, ...), "motor verkopen aan
 * dealer" 100. Antwoorden rekenen met dealers.json; algemene uitleg staat er voorzichtig in.
 */
class DealerFaq
{
    public static function overview(Collection $brands, Collection $provinces, int $shops): Collection
    {
        $P = PlatformData::PROVINCES;
        $topProv = $provinces->sortDesc()->take(3)->map(fn ($n, $s) => $P[$s] . ' (' . $n . ')')->values()->all();
        $topBrands = $brands->sortDesc()->take(4)->map(fn ($n, $b) => $b . ' (' . $n . ')')->values()->all();

        return collect([
            [
                'title' => 'Een motorzaak vinden',
                'items' => [
                    [
                        'q' => 'Waar vind ik een motorzaak bij mij in de buurt?',
                        'a' => 'Typ je postcode in het zoekveld of tik op "Mijn locatie": de kaart zoomt in en de lijst toont de motorzaken op volgorde van afstand. Je kunt ook gewoon over de kaart schuiven, of filteren op merk, soort zaak en "nu open". In totaal staan er ' . $shops . ' vestigingen van ' . $brands->count() . ' merken in ons overzicht. De meeste zitten in ' . self::list($topProv) . '.',
                    ],
                    [
                        'q' => 'Van welke merken staan de dealers erin?',
                        'a' => 'Van ' . self::list($brands->keys()->all()) . '. De meeste dealers hebben ' . self::list($topBrands) . '. Ducati, Triumph, Aprilia, Moto Guzzi en Indian volgen zodra we hun dealerlijst kunnen controleren.',
                    ],
                    [
                        'q' => 'Welke motorzaken staan er in dit overzicht?',
                        'a' => 'Drie bronnen. Officiële dealers uit de dealerzoekers van de merken. Motorzaken en occasionhandelaren uit de open data van de RDW: bedrijven die door de RDW erkend zijn voor de handel in voertuigen en een motorzaak zijn. En motorzaken en werkplaatsen uit OpenStreetMap, de open kaart die door vrijwilligers wordt bijgehouden. Pure scooter- en brommerwinkels laten we weg. Mis je een zaak, laat het ons weten.',
                    ],
                    [
                        'q' => 'Is een motorzaak vandaag open?',
                        'a' => 'Openingstijden verschillen per zaak en per seizoen: in de winter zijn veel motorzaken korter of op minder dagen open. Kijk op de website van de zaak of bel even; bij elke vestiging staan de website, het telefoonnummer en een routelink. Waar de openingstijden bekend zijn, zie je meteen of de zaak nu open is.',
                    ],
                ],
            ],
            [
                'title' => 'Dealer of motorzaak',
                'items' => [
                    [
                        'q' => 'Wat is het verschil tussen een officiële dealer en een andere motorzaak?',
                        'a' => 'Een officiële dealer heeft een contract met het merk of de importeur: nieuwe motoren, proefritten op de nieuwste modellen, fabrieksgarantie en onderhoud volgens de voorschriften van het merk. Een vrije motorzaak verkoopt vaak occasions van meerdere merken en doet onderhoud aan alles. Voor een gebruikte motor of een beurt kan die net zo goed zijn.',
                    ],
                    [
                        'q' => 'Moet ik mijn motor bij de dealer laten onderhouden voor de garantie?',
                        'a' => 'Niet per se. Binnen de EU mag je je motor ook bij een andere werkplaats laten onderhouden, zolang die de onderhoudsvoorschriften van de fabrikant volgt en originele of gelijkwaardige onderdelen gebruikt. Laat elke beurt wel in het onderhoudsboekje of het digitale onderhoudsoverzicht zetten.',
                    ],
                    [
                        'q' => 'Kan ik mijn motor verkopen of inruilen bij een dealer?',
                        'a' => 'Ja, de meeste dealers nemen motoren in, vaak bij aankoop van een andere motor. Een dealer biedt meestal minder dan je bij particuliere verkoop krijgt, omdat hij de motor moet nakijken en garantie geeft. Daar staat tegenover dat het snel en zonder gedoe gaat.',
                    ],
                ],
            ],
            [
                'title' => 'Proefrit',
                'items' => self::testRideItems(),
            ],
        ]);
    }

    public static function province(string $province, Collection $shops): Collection
    {
        $brandCounts = $shops->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc();
        $cities = $shops->pluck('city')->countBy()->sortDesc();
        $multi = $shops->filter(fn ($s) => count($s['brands']) > 1);

        $items = [
            [
                'q' => 'Hoeveel motorzaken zijn er in ' . $province . '?',
                'a' => 'In ons overzicht staan ' . $shops->count() . ' motorzaken in ' . $province . ', waarvan ' . $shops->where('official', true)->count() . ' officiële dealers, verspreid over ' . $cities->count() . ' plaatsen. Samen verkopen ze ' . $brandCounts->count() . ' merken.',
            ],
            [
                'q' => 'In welke plaatsen in ' . $province . ' zit een motordealer?',
                'a' => 'In ' . self::list($cities->keys()->sort()->values()->all()) . '.',
            ],
            [
                'q' => 'Welke motormerken zijn er te koop in ' . $province . '?',
                'a' => self::list($brandCounts->map(fn ($n, $b) => $b . ' (' . $n . ($n === 1 ? ' vestiging' : ' vestigingen') . ')')->values()->all()) . '.',
            ],
        ];
        if ($multi->isNotEmpty()) {
            $items[] = [
                'q' => 'Welke motorzaken in ' . $province . ' verkopen meerdere merken?',
                'a' => self::list($multi->take(6)->map(fn ($s) => $s['name'] . ' in ' . $s['city'] . ' (' . implode(', ', $s['brands']) . ')')->values()->all()) . '.',
            ];
        }
        foreach ($brandCounts->take(3) as $brand => $n) {
            $where = $shops->filter(fn ($s) => in_array($brand, $s['brands'], true))->pluck('city')->unique()->sort()->values()->all();
            $items[] = [
                'q' => 'Waar zit een ' . $brand . '-dealer in ' . $province . '?',
                'a' => 'In ' . $province . ' zit' . ($n === 1 ? ' één ' . $brand . '-dealer, in ' : 'ten ' . $n . ' ' . $brand . '-dealers, in ') . self::list($where) . '.',
            ];
        }
        $items[] = [
            'q' => 'Kan ik bij een motorzaak in ' . $province . ' een proefrit maken?',
            'a' => 'Bij de meeste officiële dealers wel, op afspraak en met een geldig motorrijbewijs. Bel of mail vooraf: niet elke vestiging heeft elk model als demomotor staan, zeker niet buiten het seizoen.',
        ];

        return collect([['title' => 'Motorzaken in ' . $province, 'items' => $items]]);
    }

    /** FAQ per plaats (7-12-2026), alleen met wat we echt weten uit de lijst. */
    public static function city(array $city, string $province, Collection $shops, Collection $nearby, ?array $circuit): Collection
    {
        $c = $city['city'];
        $brandCounts = $shops->concat($nearby)->flatMap(fn ($s) => $s['brands'])->countBy()->sortDesc();
        $official = $shops->where('official', true);
        $items = [
            [
                'q' => 'Hoeveel motorzaken zijn er in ' . $c . '?',
                'a' => 'In ' . $c . ' staan ' . $shops->count() . ' motorzaken in ons overzicht' . ($official->count() ? ', waarvan ' . $official->count() . ' officiële ' . ($official->count() === 1 ? 'dealer' : 'dealers') : '') . '. Binnen 20 kilometer van het centrum zitten er nog ' . $nearby->count() . ', onder meer in ' . self::list($nearby->pluck('city')->unique()->take(4)->values()->all()) . '.',
            ],
            [
                'q' => 'Welke motorzaken zitten er in ' . $c . '?',
                'a' => self::list($shops->map(fn ($s) => $s['name'] . ($s['street'] ? ' (' . $s['street'] . ')' : ''))->values()->all()) . '.',
            ],
        ];
        if ($brandCounts->isNotEmpty()) {
            $items[] = [
                'q' => 'Welke motormerken kan ik in en rond ' . $c . ' kopen?',
                'a' => 'Bij de officiële dealers in en rond ' . $c . ' (tot 20 km): ' . self::list($brandCounts->keys()->all()) . '. Vrije motorzaken en occasionhandelaren verkopen daarnaast vaak meerdere merken door elkaar.',
            ];
        }
        $trade = $shops->concat($nearby)->where('source', 'rdw')->count();
        if ($trade) {
            $items[] = [
                'q' => 'Waar koop ik een occasion motor in ' . $c . '?',
                'a' => 'Bij een officiële dealer (vaak met garantie op hun occasions) of bij een vrije motorzaak. ' . $trade . ' zaken in en rond ' . $c . ' zijn door de RDW erkend voor de handel in voertuigen. Vraag bij een occasion altijd naar de onderhoudshistorie en check de kilometerstand via de RDW.',
            ];
        }
        if ($circuit) {
            $items[] = [
                'q' => 'Wat is het dichtstbijzijnde circuit vanaf ' . $c . '?',
                'a' => $circuit['name'] . ', ongeveer ' . round($circuit['km'] / 5) * 5 . ' kilometer hemelsbreed. Daar rijden verschillende organisatoren trackdays voor motoren.',
            ];
        }
        $items[] = [
            'q' => 'Kan ik bij een motorzaak in ' . $c . ' een proefrit maken?',
            'a' => 'Bij de meeste officiële dealers wel, op afspraak en met een geldig motorrijbewijs. Bel of mail vooraf: niet elke vestiging heeft elk model als demomotor staan, zeker niet buiten het seizoen.',
        ];

        return collect([['title' => 'Motorzaak ' . $c, 'items' => $items]]);
    }

    public static function brand(string $brand, Collection $dealers, Collection $motors): Collection
    {
        $P = PlatformData::PROVINCES;
        $byProv = $dealers->groupBy('province_slug')->map->count()->sortDesc();
        $missing = collect($P)->keys()->diff($byProv->keys())->map(fn ($s) => $P[$s])->values();
        $a2 = $motors->filter(fn (Motor $m) => $m->isA2Eligible())->unique('model');
        $service = $dealers->where('type', 'service')->count();

        $items = [
            [
                'q' => 'Hoeveel ' . $brand . '-dealers zijn er in Nederland?',
                'a' => 'In de dealerzoeker van ' . $brand . ' staan ' . $dealers->count() . ' vestigingen in Nederland' . ($service ? ', waarvan ' . $service . ' servicepunt' . ($service === 1 ? '' : 'en') : '') . ', verdeeld over ' . $byProv->count() . ' provincies.',
            ],
            [
                'q' => 'Waar vind ik een ' . $brand . '-dealer bij mij in de buurt?',
                'a' => 'Kies je provincie op de kaart. De meeste ' . $brand . '-dealers zitten in ' . self::list($byProv->take(3)->map(fn ($n, $s) => $P[$s] . ' (' . $n . ')')->values()->all()) . '.' . ($missing->isNotEmpty() ? ' In ' . self::list($missing->all()) . ' staat geen ' . $brand . '-dealer in de lijst; kijk dan in een buurprovincie.' : ''),
            ],
            [
                'q' => 'Kan ik bij een ' . $brand . '-dealer een proefrit maken?',
                'a' => 'Bij de meeste ' . $brand . '-dealers wel, op afspraak en met een geldig motorrijbewijs. Niet elke vestiging heeft elk model als demomotor: bel vooraf welk model er staat. Vergelijk de modellen eerst op RevRace, dan weet je welke je wilt proberen.',
            ],
        ];
        if ($motors->isNotEmpty()) {
            $items[] = [
                'q' => 'Hoeveel ' . $brand . '-modellen staan er op RevRace?',
                'a' => 'We hebben ' . $motors->count() . ' ' . $brand . '-modellen en bouwjaren in de database, met vermogen, gewicht en pk per kg. Op de merkpagina van ' . $brand . ' vergelijk je ze en race je ze tegen elkaar.',
            ];
            $items[] = [
                'q' => 'Welke ' . $brand . '-motoren zijn A2-geschikt?',
                'a' => $a2->isNotEmpty()
                    ? 'In onze database ' . ($a2->count() === 1 ? 'is dat de ' : 'zijn dat onder meer de ') . self::list($a2->take(6)->map(fn (Motor $m) => $brand . ' ' . $m->model)->values()->all()) . '. Die vallen zonder drosselkit binnen de A2-grens van 35 kW.'
                    : 'In onze database staat geen ' . $brand . '-model dat zonder drosselkit binnen de A2-grens van 35 kW valt. Vraag de dealer naar een gedrosselde versie.',
            ];
        }
        $items[] = [
            'q' => 'Mag ik mijn ' . $brand . ' ook bij een andere garage laten onderhouden?',
            'a' => 'Ja. Binnen de EU blijft je garantie gelden als een andere werkplaats het onderhoud volgens de voorschriften van ' . $brand . ' doet, met originele of gelijkwaardige onderdelen. Bij terugroepacties en garantiereparaties ga je wel naar een officiële dealer.',
        ];

        return collect([['title' => $brand . '-dealers', 'items' => $items]]);
    }

    private static function testRideItems(): array
    {
        return [
            [
                'q' => 'Kan ik bij een dealer een proefrit maken?',
                'a' => 'Bij de meeste officiële dealers wel, meestal op afspraak. Bel of mail vooraf: niet elke vestiging heeft elk model als demomotor staan, zeker niet buiten het seizoen. Veel merken organiseren in het voorjaar ook demodagen.',
            ],
            [
                'q' => 'Wat neem je mee naar een proefrit?',
                'a' => 'Je motorrijbewijs en een identiteitsbewijs, en meestal je eigen helm, motorjas, handschoenen en laarzen. Vraag ook naar het eigen risico als je tijdens de proefrit schade maakt: dat verschilt per dealer.',
            ],
            [
                'q' => 'Kan ik een proefrit maken met een A2-rijbewijs?',
                'a' => 'Ja, op een motor die binnen je rijbewijs valt: maximaal 35 kW, of een gedrosselde versie van een zwaardere motor. Zeg bij het afspreken dat je een A2-rijbewijs hebt, dan zet de dealer de juiste motor klaar.',
            ],
        ];
    }

    /**
     * Vragen per motorzaak (20-12-2026), voor zoekopdrachten als "{zaak} adres" en voor AI-assistenten
     * die korte, letterlijke antwoorden overnemen. Alleen vragen waarop de data een antwoord heeft:
     * geen openingstijden-vraag als die onbekend zijn. De laatste vraag wijst naar claimen, zodat een
     * zaak een fout kan laten herstellen.
     *
     * @param  array<string, mixed>  $d  de zaak (PlatformData::allShops()-vorm)
     * @param  list<array{0: ?string, 1: string}>  $hoursRows  leesbare openingstijden
     * @param  array<string, mixed>|null  $sameBrand  dichtstbijzijnde andere dealer van hetzelfde merk (met km)
     */
    public static function shop(array $d, string $province, Collection $nearby, array $hoursRows, ?array $sameBrand, ?array $circuit, bool $verified, string $claimUrl): Collection
    {
        $n = $d['name'];
        $brands = array_values(array_filter($d['brands'] ?? []));
        $km = fn ($x) => $x < 10 ? number_format($x, 1, ',', '') : (string) round($x);
        $items = [];

        $items[] = ['q' => "Wat is het adres van {$n}?", 'a' => $n . ' zit ' . (! empty($d['street']) ? 'aan de ' . $d['street'] . ', ' . trim(($d['postcode'] ?? '') . ' ' . $d['city']) : 'in ' . $d['city']) . ", in de provincie {$province}. Via de knop Route plannen bovenaan deze pagina open je de route in Google Maps."];

        $source = $d['source'] ?? '';
        if ($d['official'] && $brands) {
            $items[] = ['q' => "Is {$n} een officiële dealer?", 'a' => "Ja. {$n} is officieel " . self::list($brands) . '-dealer: de zaak staat in de dealerzoeker van ' . (count($brands) > 1 ? 'die merken' : $brands[0]) . '.'];
        } elseif ($source === 'rdw') {
            $items[] = ['q' => "Is {$n} een erkend bedrijf?", 'a' => "{$n} staat bij de RDW geregistreerd als erkend bedrijf in de handel in voertuigen. In de dealerzoekers van de merken die wij bijhouden staat de zaak niet als officiële dealer."];
        } else {
            $items[] = ['q' => "Wat voor zaak is {$n}?", 'a' => "{$n} staat op OpenStreetMap als " . mb_strtolower($d['kind_label'] ?? 'motorzaak') . " in {$d['city']}. In de dealerzoekers van de merken die wij bijhouden staat de zaak niet als officiële dealer."];
        }

        if ($hoursRows) {
            $rows = array_map(fn ($r) => trim(($r[0] ? $r[0] . ' ' : '') . $r[1]), $hoursRows);
            $items[] = ['q' => "Wat zijn de openingstijden van {$n}?", 'a' => 'Volgens OpenStreetMap: ' . implode('; ', $rows) . '. Rond feestdagen en in de winter kan het afwijken, dus check bij twijfel even de website of bel.'];
        }

        $site = ! empty($d['website']) ? preg_replace('#^https?://(www\.)?#', '', rtrim($d['website'], '/')) : null;
        if ($site || ! empty($d['phone'])) {
            $items[] = ['q' => "Hoe neem ik contact op met {$n}?", 'a' => implode(' ', array_filter([
                ! empty($d['phone']) ? "Bel {$d['phone']}." : null,
                $site ? "De website is {$site}." : null,
            ]))];
        }

        $close = $nearby->sortBy('km')->take(3)->values();
        if ($close->isNotEmpty()) {
            $within10 = $nearby->where('km', '<=', 10)->count();
            $items[] = ['q' => "Welke motorzaken zitten in de buurt van {$n}?", 'a' => ($within10 ? 'Binnen 10 kilometer zitten nog ' . $within10 . ' andere motorzaken. ' : '') . 'De dichtstbijzijnde zijn ' . self::list($close->map(fn ($o) => $o['name'] . ' in ' . $o['city'] . ' (' . $km($o['km']) . ' km)')->all()) . '.'];
        }

        if ($sameBrand && $brands) {
            $items[] = ['q' => "Waar is de dichtstbijzijnde andere {$brands[0]}-dealer?", 'a' => "{$sameBrand['name']} in {$sameBrand['city']}, op ongeveer " . $km($sameBrand['km']) . ' kilometer hemelsbreed van ' . $n . '.'];
        }

        if ($circuit) {
            $items[] = ['q' => "Welk circuit ligt het dichtst bij {$n}?", 'a' => "{$circuit['name']}, op ongeveer " . (round($circuit['km'] / 5) * 5) . ' kilometer hemelsbreed.'];
        }

        $from = match ($source) {
            'merk' => 'de dealerzoeker van ' . ($brands ? self::list($brands) : 'het merk'),
            'rdw' => 'de open data van de RDW',
            default => 'OpenStreetMap',
        };
        $items[] = $verified
            ? ['q' => "Klopt de informatie over {$n}?", 'a' => "{$n} heeft deze vermelding geclaimd en de gegevens zelf gecontroleerd. Zie je toch iets wat niet klopt, laat het ons weten via hello@rev-race.nl."]
            : ['q' => "Klopt de informatie over {$n} niet?", 'a' => "De gegevens komen uit {$from}. Werk je bij {$n}? Claim de vermelding gratis via de knop Zaak claimen op deze pagina, dan pas je zelf je gegevens aan en krijgt de zaak het vinkje Geverifieerd."];

        return collect([['title' => $n, 'items' => $items]]);
    }

    private static function list(array $items): string
    {
        $items = array_values($items);

        return count($items) > 1 ? implode(', ', array_slice($items, 0, -1)) . ' en ' . end($items) : ($items[0] ?? '');
    }
}
