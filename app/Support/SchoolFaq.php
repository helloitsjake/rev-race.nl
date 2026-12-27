<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Vragen voor de rijschoolpagina's (20-12-2026). Alleen antwoorden uit de CBR-data die we hebben;
 * geen prijzen, lesmotoren of beoordelingen van een school, want die kennen we niet.
 */
class SchoolFaq
{
    private static function pct(float $x): string
    {
        return round($x * 100) . '%';
    }

    private static function list(array $items): string
    {
        $items = array_values($items);

        return count($items) > 1 ? implode(', ', array_slice($items, 0, -1)) . ' en ' . end($items) : ($items[0] ?? '');
    }

    /** @param  array{city: string, province: ?string, schools: Collection}  $city */
    public static function city(array $city, Collection $nearby, string $period): Collection
    {
        $c = $city['city'];
        $schools = $city['schools'];
        $n = $schools->count();
        $withAvd = $schools->map(fn ($s) => $s + ['avd' => DrivingSchools::exam($s, 'AVD')])->filter(fn ($s) => $s['avd']);
        $items = [];

        $items[] = ['q' => "Hoeveel motorrijscholen zijn er in {$c}?", 'a' => $n === 1
            ? "Er is 1 rijschool in {$c} die in de afgelopen meetperiode motorexamens had: {$schools->first()['name']}." . ($nearby->count() ? ' Binnen ' . 15 . ' kilometer zitten nog ' . $nearby->count() . ' andere motorrijscholen.' : '')
            : "Er zijn {$n} rijscholen in {$c} die in de afgelopen meetperiode motorexamens hadden." . ($nearby->count() ? ' Binnen 15 kilometer zitten er nog ' . $nearby->count() . ' in andere plaatsen.' : '')];

        if ($withAvd->count() >= 2) {
            $best = $withAvd->sortByDesc(fn ($s) => [$s['avd']['pass'], $s['avd']['exams']])->first();
            $items[] = ['q' => "Welke motorrijschool in {$c} heeft het hoogste slagingspercentage?", 'a' => "Van de scholen met minstens 10 AVD-examens had {$best['name']} het hoogste slagingspercentage: " . self::pct($best['avd']['pass']) . " van {$best['avd']['exams']} kandidaten slaagde in één keer voor het praktijkexamen (CBR, {$period}). Kijk ook naar de lesmotoren, de prijs en een proefles: het percentage zegt niet alles."];
        } elseif ($withAvd->count() === 1) {
            $one = $withAvd->first();
            $items[] = ['q' => "Wat is het slagingspercentage van motorrijscholen in {$c}?", 'a' => "{$one['name']} had " . self::pct($one['avd']['pass']) . " geslaagden bij {$one['avd']['exams']} AVD-examens (CBR, {$period}). Van de andere scholen hadden te weinig examens om een percentage te tonen."];
        }

        $locations = $schools->flatMap(fn ($s) => $s['motor']['AVD']['locations'] ?? [])->countBy()->sortDesc()->keys()->take(3)->all();
        if ($locations) {
            $items[] = ['q' => "Waar doe je motorexamen als je in {$c} lessen neemt?", 'a' => 'De rijscholen in ' . $c . ' doen het praktijkexamen (AVD) vooral bij het CBR in ' . self::list($locations) . '. Je rijschool meldt je aan en rijdt met je mee naar de examenlocatie.'];
        }

        $items[] = ['q' => 'Wat kost een motorrijbewijs?', 'a' => 'Het examengeld bij het CBR is in 2026 € 280,50 voor theorie, AVB en AVD samen. Daar komen de lessen bij; de prijs per les verschilt per rijschool. Vraag bij twee of drie scholen een pakketprijs inclusief examens.'];
        $items[] = ['q' => "Hoe vraag ik een proefles aan bij een rijschool in {$c}?", 'a' => 'Kies een school op deze pagina en klik op Vraag een proefles aan. Je aanvraag gaat alleen naar die school, die daarna zelf contact met je opneemt. Weet je nog niet welke school, laat dan onderaan je postcode achter: dan zoeken wij er een voor je.'];
        $items[] = ['q' => 'Waar komen deze cijfers vandaan?', 'a' => "Uit de Rijschoolzoeker van het CBR, meetperiode {$period}. We tonen alleen rijscholen die in die periode motorexamens hadden, en een slagingspercentage pas vanaf 10 examens."];

        return collect([['title' => 'Motorrijschool ' . $c, 'items' => $items]]);
    }

    public static function school(array $s, Collection $others, int $inCity, string $period, bool $acceptsLeads = true): Collection
    {
        $n = $s['name'];
        $avd = DrivingSchools::exam($s, 'AVD');
        $avb = DrivingSchools::exam($s, 'AVB');
        $items = [];

        $items[] = ['q' => "Waar zit {$n}?", 'a' => ! empty($s['street'])
            ? "{$n} zit aan de {$s['street']}, {$s['postcode']} {$s['city']}" . (! empty($s['province']) ? ", in de provincie {$s['province']}" : '') . '.'
            : "{$n} staat bij het CBR ingeschreven in {$s['city']} ({$s['postcode']}). Het straatadres staat niet in de Rijschoolzoeker; vraag het na bij je proefles."];

        $items[] = $avd
            ? ['q' => "Wat is het slagingspercentage van {$n} voor de motor?", 'a' => self::pct($avd['pass']) . " van de {$avd['exams']} kandidaten van {$n} slaagde in één keer voor het praktijkexamen verkeersdeelneming (AVD)" . ($avd['loc_avg'] !== null ? '. Het gemiddelde op de examenlocaties van de school was ' . self::pct($avd['loc_avg']) . ', dus de school scoort ' . ($avd['pass'] >= $avd['loc_avg'] ? 'gelijk aan of boven' : 'onder') . ' het gemiddelde' : '') . " (CBR, {$period})."]
            : ['q' => "Wat is het slagingspercentage van {$n} voor de motor?", 'a' => "{$n} had in de meetperiode ({$period}) minder dan 10 AVD-examens. Bij zo weinig examens zegt een percentage weinig, daarom tonen we het niet."];

        if ($avb) {
            $items[] = ['q' => "Hoe doen leerlingen van {$n} het bij de voertuigbeheersing?", 'a' => self::pct($avb['pass']) . " van {$avb['exams']} kandidaten slaagde in één keer voor het examen voertuigbeheersing (AVB)" . ($avb['loc_avg'] !== null ? ', tegen gemiddeld ' . self::pct($avb['loc_avg']) . ' op dezelfde examenlocaties' : '') . '.'];
        }

        $loc = $s['motor']['AVD']['locations'] ?? [];
        if ($loc) {
            $items[] = ['q' => "Waar doen leerlingen van {$n} examen?", 'a' => 'Het praktijkexamen (AVD) gaat bij het CBR in ' . self::list($loc) . '.'];
        }

        $items[] = $acceptsLeads
            ? ['q' => "Hoe vraag ik een proefles aan bij {$n}?", 'a' => "Vul het formulier op deze pagina in. Je aanvraag gaat alleen naar {$n}, die daarna zelf contact met je opneemt. Het is gratis en vrijblijvend."]
            : ['q' => "Kan ik via RevRace een proefles aanvragen bij {$n}?", 'a' => "Voor {$n} sturen we geen aanvragen door, maar we helpen je graag aan een school in de buurt die dat wel doet. Laat je postcode achter op deze pagina, dan zoeken wij een motorrijschool voor je. Het is gratis en vrijblijvend."];

        if ($others->isNotEmpty()) {
            $close = $others->take(3)->map(fn ($o) => $o['name'] . ' in ' . $o['city'] . ' (' . ($o['km'] < 10 ? number_format($o['km'], 1, ',', '') : round($o['km'])) . ' km)')->all();
            $items[] = ['q' => "Welke andere motorrijscholen zitten in de buurt van {$n}?", 'a' => ($inCity > 1 ? "In {$s['city']} zitten nog " . ($inCity - 1) . ' andere motorrijscholen. ' : '') . 'De dichtstbijzijnde zijn ' . self::list($close) . '.'];
        }

        $items[] = ['q' => "Werk je bij {$n}?", 'a' => "De gegevens komen uit de Rijschoolzoeker van het CBR. Klopt er iets niet, of wil je aanvragen van motorleerlingen uit je regio ontvangen? Kijk op de pagina Voor rijscholen of mail hello@rev-race.nl."];

        return collect([['title' => $n, 'items' => $items]]);
    }
}
