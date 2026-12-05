<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Vragen en antwoorden voor /kosten-motor-per-maand (5-12-2026).
 *
 * Gekozen op zoekvolume (Ahrefs NL, december 2026): "motor rijbewijs kosten" 1.200, "wegenbelasting
 * motor" 900, "wegenbelasting motor berekenen" 200, "wat kost een motor" 200, "motor schorsen kosten"
 * 150, "benzine verbruik motor vs auto" 150, "kleine beurt motor kosten" 100, "betaal je
 * wegenbelasting voor een motor" 90, "wat kost een motor per maand" 60, "wegenbelasting motor ouder
 * dan 25 jaar" 40.
 *
 * Bronnen buiten mrb.json: oldtimerregels en schorsen (belastingdienst.nl), schorsingstarief motor
 * 2026 € 29,10 (Univé, motor schorsen), CBR-theorie-examen 2026 € 50,50 (Staatscourant 2025, 37646,
 * via AutoBlog). Waar een bedrag niet hard is, staat het er niet of met de bron erbij.
 */
class CostsFaq
{
    public const SCHORSEN_JAAR = 29.10;   // Univé, motor schorsen, tarief 2026 voor 1 jaar
    public const CBR_THEORIE = 50.50;     // CBR-tarief theorie-examen motor 2026

    public static function groups(array $mrb, Collection $provinces): Collection
    {
        $P = PlatformData::PROVINCES;
        $eur = fn ($n, $d = 0) => '€ ' . number_format($n, $d, ',', '.');
        $min = $provinces->min();
        $max = $provinces->max();
        $cheap = $provinces->filter(fn ($v) => $v == $min)->keys()->map(fn ($s) => $P[$s])->all();
        $dear = $provinces->filter(fn ($v) => $v == $max)->keys()->map(fn ($s) => $P[$s])->all();
        $price = $mrb['fuel']['price'];
        $per100 = fn ($l) => $eur($l * $price, 2);
        $year = $mrb['year'];

        return collect([
            [
                'title' => 'Wegenbelasting',
                'items' => [
                    [
                        'q' => 'Hoeveel wegenbelasting betaal je voor een motor?',
                        'a' => 'In ' . $year . ' tussen ' . $eur($min) . ' en ' . $eur($max) . ' per kwartaal, dus ongeveer ' . $eur($min / 3, 2) . ' tot ' . $eur($max / 3, 2) . ' per maand. Het goedkoopst is ' . self::list($cheap) . ', het duurst ' . self::list($dear) . '. Het bedrag hangt alleen af van je provincie, niet van het gewicht, het vermogen of de cilinderinhoud van de motor.',
                    ],
                    [
                        'q' => 'Hoe bereken je de wegenbelasting voor een motor?',
                        'a' => 'De motorrijtuigenbelasting voor een motor bestaat uit een vast rijkstarief plus de opcenten van je provincie. ' . ($mrb['method'] ?? '') . ' Kies hierboven je provincie, dan rekent de calculator het per maand voor je uit. Je exacte bedrag staat op belastingdienst.nl.',
                    ],
                    [
                        'q' => 'Betaal je wegenbelasting voor een oude motor?',
                        'a' => 'Een motor van 40 jaar of ouder is vrijgesteld van motorrijtuigenbelasting. Voor motoren die vóór 1 januari 1988 voor het eerst op de weg kwamen en nog geen 40 jaar oud zijn, geldt een overgangsregeling met een vast jaarbedrag: maximaal € 158 over 2026, als je je op tijd aanmeldt. Vanaf 2027 veranderen deze regels; check je eigen situatie op belastingdienst.nl.',
                    ],
                    [
                        'q' => 'Betaal je wegenbelasting voor een elektrische motor?',
                        'a' => 'Ja. Een elektrische motor betaalt hetzelfde tarief als een motor op benzine. Het verschil zit in de brandstof: stroom thuis laden is per kilometer meestal goedkoper dan benzine.',
                    ],
                ],
            ],
            [
                'title' => 'Rijden en onderhoud',
                'items' => [
                    [
                        'q' => 'Wat kost een motor per maand?',
                        'a' => 'Voor wegenbelasting en brandstof ben je bij 500 kilometer per maand ongeveer € 50 tot € 80 kwijt, afhankelijk van je motor. Daarbij komen de verzekering (sterk afhankelijk van jou en je motor), onderhoud, banden en afschrijving. Met de calculator bovenaan reken je het uit voor jouw model en jouw provincie.',
                    ],
                    [
                        'q' => 'Hoeveel verbruikt een motor?',
                        'a' => 'Als vuistregel: een lichte motor tot 400 cc rond 3,5 liter per 100 km, een middenklasser 4,5 tot 5,5 liter en een zware motor 6 tot 6,5 liter. Bij de gemiddelde pompprijs van ' . $eur($price, 3) . ' per liter kost 100 kilometer dan ' . $per100(3.5) . ' tot ' . $per100(6.5) . '. Je rijstijl maakt meer verschil dan het model.',
                    ],
                    [
                        'q' => 'Is een motor zuiniger dan een auto?',
                        'a' => 'Een lichte en middelzware motor verbruikt meestal minder dan een gemiddelde benzineauto. Een zware motor of een motor die je sportief rijdt, zit al snel op het verbruik van een zuinige auto. Wegenbelasting is bij een motor wel veel lager: in ' . $year . ' maximaal ' . $eur($max) . ' per kwartaal.',
                    ],
                    [
                        'q' => 'Moet een motor naar de APK?',
                        'a' => 'Nee. In Nederland geldt geen APK-plicht voor motoren. Je bent wel zelf verantwoordelijk voor een veilige motor: banden, remmen en verlichting moeten in orde zijn. Onderhoud volgens het onderhoudsboekje voorkomt dure reparaties en houdt de restwaarde hoog.',
                    ],
                    [
                        'q' => 'Wat kost onderhoud aan een motor?',
                        'a' => 'Dat verschilt per merk en model. De meeste fabrikanten schrijven een beurt voor na een vast aantal kilometers of elk jaar, wat het eerst komt; het interval staat in het onderhoudsboekje. Reken daarnaast op banden en, bij een kettingaangedreven motor, een nieuwe ketting en tandwielen na een paar seizoenen.',
                    ],
                ],
            ],
            [
                'title' => 'Winter en schorsen',
                'items' => [
                    [
                        'q' => 'Wat kost het om je motor te schorsen?',
                        'a' => 'Schorsen doe je bij de RDW, online met DigiD. Volgens Univé kost een schorsing van een jaar voor een motor in 2026 ' . $eur(self::SCHORSEN_JAAR, 2) . '. Tijdens de schorsing betaal je geen wegenbelasting en hoeft de motor niet verzekerd te zijn, maar je mag er niet mee op de openbare weg staan of rijden.',
                    ],
                    [
                        'q' => 'Loont het om je motor in de winter te schorsen?',
                        'a' => 'Een beetje. Schors je vier maanden, dan bespaar je ' . $eur($min / 3 * 4) . ' tot ' . $eur($max / 3 * 4) . ' aan wegenbelasting, tegen ongeveer ' . $eur(self::SCHORSEN_JAAR, 2) . ' aan schorsingskosten. Het grootste voordeel zit in de verzekering: een geschorste motor hoeft niet WA verzekerd te zijn. Let op: hef je de schorsing binnen een maand weer op, dan betaal je over die periode alsnog wegenbelasting.',
                    ],
                ],
            ],
            [
                'title' => 'Rijbewijs',
                'items' => [
                    [
                        'q' => 'Wat kost een motorrijbewijs?',
                        'a' => 'Het CBR rekent in 2026 ' . $eur(self::CBR_THEORIE, 2) . ' voor het theorie-examen motor. Daarbij komen de twee praktijkexamens, voertuigbeheersing (AVB) en verkeersdeelname (AVD), en vooral de rijlessen: die zijn het grootste deel van de kosten en verschillen per rijschool en per regio.' . (config('leads.enabled') ? ' Via RevRace vraag je gratis een prijs aan bij motorrijscholen bij jou in de buurt.' : ''),
                    ],
                    [
                        'q' => 'Is een A2-rijbewijs goedkoper dan een A-rijbewijs?',
                        'a' => 'De examens kosten hetzelfde; het verschil zit vooral in de leeftijd waarop je mag beginnen. Met een A2-rijbewijs rijd je motoren tot 35 kW. Op onze A2-pagina staan alle motoren die daaronder vallen.',
                    ],
                ],
            ],
        ]);
    }

    private static function list(array $items): string
    {
        $items = array_values($items);

        return count($items) > 1 ? implode(', ', array_slice($items, 0, -1)) . ' en ' . end($items) : ($items[0] ?? '');
    }
}
