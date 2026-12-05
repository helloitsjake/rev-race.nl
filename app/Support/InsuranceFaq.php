<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Vragen en antwoorden voor /motorverzekering (5-12-2026).
 *
 * Gekozen op zoekvolume (Ahrefs NL, december 2026): "motor verzekering" 3.600, "motorverzekering
 * vergelijken" 2.100, "wat kost een motorverzekering" 250, "all risk motorverzekering" 250,
 * "motorverzekering zonder rijbewijs" 200, "winterstop motorverzekering" 200, "welk slot voor
 * motorverzekering" 150, "motorverzekering verplicht" 150, "motorverzekering met pechhulp" 150,
 * "trackday verzekering" 40.
 *
 * Wft: geen advies. Antwoorden geven feiten uit de voorwaarden (verzekeraars.json) en algemene
 * uitleg, nooit "deze verzekering past bij jou". Merkvragen (ASR, Nationale Nederlanden) staan er
 * pas als die aanbieders in de data staan.
 */
class InsuranceFaq
{
    public static function groups(array $data): Collection
    {
        $ins = collect($data['insurers']);
        $names = fn (Collection $c) => self::list($c->pluck('name')->all());
        $excluded = $ins->where('circuit.status', 'uitgesloten');
        $abroad = $ins->filter(fn ($i) => str_contains(mb_strtolower($i['pechhulp'] ?? ''), 'buitenland'));
        $noRisk = $ins->filter(fn ($i) => preg_match('/geen eigen risico|€ 0/i', $i['eigen_risico'] ?? ''));
        $winter = $ins->filter(fn ($i) => collect($i['notes'] ?? [])->contains(fn ($n) => preg_match('/winter|opzegbaar/i', $n)));
        $newValue = $ins->filter(fn ($i) => collect($i['notes'] ?? [])->contains(fn ($n) => str_contains(mb_strtolower($n), 'waarde')));
        $speed = collect($data['circuit_insurers'] ?? [])->first();
        $checked = \Illuminate\Support\Carbon::parse($data['checked'])->locale('nl')->translatedFormat('j F Y');

        return collect([
            [
                'title' => 'De basis',
                'items' => [
                    [
                        'q' => 'Is een motorverzekering verplicht?',
                        'a' => 'Ja. Elke motor met een kenteken moet minimaal WA verzekerd zijn, ook als hij stilstaat in de schuur. Alleen als je de motor schorst bij de RDW, vervalt die plicht. Rijden zonder verzekering levert een boete op en je bent zelf aansprakelijk voor alle schade aan anderen.',
                    ],
                    [
                        'q' => 'Wat is het verschil tussen WA, beperkt casco en all-risk?',
                        'a' => 'WA dekt alleen schade die je een ander toebrengt. Beperkt casco (ook WA+) dekt daarnaast schade aan je eigen motor door onder meer diefstal, brand, storm en vandalisme. All-risk (volledig casco) dekt ook schade aan je eigen motor als je zelf valt of een aanrijding veroorzaakt. Alle ' . $ins->count() . ' aanbieders in dit overzicht bieden alle drie de dekkingen.',
                    ],
                    [
                        'q' => 'Welke motorverzekering heb je nodig?',
                        'a' => 'Dat hangt af van de waarde van je motor en hoeveel risico je zelf wilt dragen. Een vuistregel die verzekeraars zelf noemen: all-risk voor nieuwe en jonge motoren, beperkt casco voor motoren van een paar jaar oud en WA voor oudere motoren met een lage dagwaarde. RevRace geeft geen persoonlijk advies: vergelijk de voorwaarden bij de aanbieder.',
                    ],
                    [
                        'q' => 'Kun je een motor verzekeren zonder rijbewijs?',
                        'a' => 'Soms. Je kunt eigenaar zijn van een motor zonder motorrijbewijs, maar de verzekeraar wil weten wie er regelmatig op rijdt, en die persoon moet een geldig rijbewijs hebben. Niet elke verzekeraar accepteert een verzekeringnemer zonder rijbewijs: vraag het na voor je afsluit.',
                    ],
                ],
            ],
            [
                'title' => 'Premie en kosten',
                'items' => [
                    [
                        'q' => 'Wat kost een motorverzekering?',
                        'a' => 'Dat verschilt sterk per persoon. De premie hangt af van je leeftijd, je postcode, je schadevrije jaren, de waarde en het vermogen van je motor, het aantal kilometers per jaar, het eigen risico en de dekking. Een WA-verzekering voor een oudere motor is het goedkoopst, all-risk voor een nieuwe zware motor het duurst. Bereken je premie bij de aanbieder zelf: dat duurt een paar minuten.',
                    ],
                    [
                        'q' => 'Hoe krijg je een goedkopere motorverzekering?',
                        'a' => 'Kies een hoger eigen risico, verlaag de dekking als je motor ouder wordt, bouw schadevrije jaren op en geef een realistisch aantal kilometers op. ' . ($winter->isNotEmpty() ? 'Rijd je in de winter niet, kijk dan naar winterkorting of een polis die je per dag opzegt: ' . $names($winter) . ' bieden zoiets. ' : '') . 'Vergelijk ook de no-claimkorting: bij de ANWB loopt die op tot 80 procent.',
                    ],
                    [
                        'q' => 'Kan ik mijn motorverzekering in de winter stopzetten?',
                        'a' => $winter->isNotEmpty()
                            ? 'Bij een paar aanbieders wel, op verschillende manieren. In dit overzicht: ' . $winter->map(fn ($i) => $i['name'] . ' (' . collect($i['notes'])->first(fn ($n) => preg_match('/winter|opzegbaar/i', $n)) . ')')->implode(', ') . '. Let op: zolang je motor een kenteken heeft en niet geschorst is, moet hij minimaal WA verzekerd blijven.'
                            : 'Bij sommige aanbieders kan dat met een winterstop. Zolang je motor niet geschorst is, moet hij minimaal WA verzekerd blijven.',
                    ],
                    [
                        'q' => 'Wat is een eigen risico bij een motorverzekering?',
                        'a' => 'Het deel van een cascoschade dat je zelf betaalt. Een hoger eigen risico maakt de premie lager. In dit overzicht loopt het uiteen van ' . ($noRisk->isNotEmpty() ? 'geen eigen risico (' . $names($noRisk) . ')' : 'een laag bedrag') . ' tot een vast bedrag van € 150 of meer. Bij WA-schade aan een ander betaal je meestal geen eigen risico.',
                    ],
                ],
            ],
            [
                'title' => 'Dekking',
                'items' => [
                    [
                        'q' => 'Welk slot heb je nodig voor je motorverzekering?',
                        'a' => 'Voor diefstaldekking eisen de meeste verzekeraars een goedgekeurd ART-slot, meestal klasse 4 of 5. Univé en de ANWB noemen dat letterlijk: zonder ART-4-slot keren ze bij diefstal niet uit. Een SCM-alarm is meestal niet verplicht, maar soms wel bij dure motoren. Op je polisblad staat welke eis voor jouw motor geldt.',
                    ],
                    [
                        'q' => 'Zit pechhulp bij een motorverzekering?',
                        'a' => 'Meestal als aanvulling die je erbij kiest. ' . ($abroad->isNotEmpty() ? 'Pechhulp in het buitenland is mogelijk bij ' . $names($abroad) . ', soms alleen in combinatie met all-risk. ' : '') . 'Ga je op motorvakantie, check dan of transport van je motor naar huis gedekt is.',
                    ],
                    [
                        'q' => 'Zijn mijn helm en motorkleding meeverzekerd?',
                        'a' => 'Bij de meeste aanbieders wel, bij een cascoverzekering en tot een maximum. Centraal Beheer, FBTO, Interpolis en Univé noemen helm en motorkleding tot € 1.000. Accessoires zoals koffers en een uitlaat zijn bij een aantal aanbieders onbeperkt meeverzekerd, bij andere tot € 500 met de mogelijkheid om bij te verzekeren.',
                    ],
                    [
                        'q' => 'Krijg ik de nieuwwaarde terug als mijn nieuwe motor total loss is?',
                        'a' => $newValue->isNotEmpty()
                            ? 'Bij een all-risk- of cascoverzekering vaak in de eerste jaren. ' . $names($newValue) . ' noemen een aanschaf- of nieuwwaarderegeling tot drie jaar. Daarna krijg je de dagwaarde, die snel daalt.'
                            : 'Bij veel cascoverzekeringen geldt in de eerste jaren een aanschafwaarderegeling. Daarna krijg je de dagwaarde.',
                    ],
                ],
            ],
            [
                'title' => 'Circuit en trackdays',
                'items' => [
                    [
                        'q' => 'Ben ik met mijn motorverzekering verzekerd op het circuit?',
                        'a' => 'Meestal niet. Van de ' . $ins->count() . ' aanbieders die we nalazen, sluiten er ' . $excluded->count() . ' het circuit letterlijk uit; de andere sluiten schade uit bij ritten waarbij snelheid belangrijk is. Een trackday valt daaronder, ook als het geen wedstrijd is. Val je op het circuit, dan betaal je de schade aan je motor zelf.',
                    ],
                    [
                        'q' => 'Kan ik me verzekeren voor een trackday?',
                        'a' => 'Een losse dagverzekering voor schade aan je motor op het circuit hebben we bij geen enkele Nederlandse aanbieder gevonden. ' . ($speed ? 'Wel bestaat er een ongevallenverzekering voor jezelf als rijder: ' . $speed['name'] . ', ' . lcfirst($speed['price']) . '. Die dekt blijvende invaliditeit en overlijden, geen schade aan de motor.' : 'Wel bestaan er ongevallenverzekeringen voor de rijder.'),
                    ],
                ],
            ],
            [
                'title' => 'Over dit overzicht',
                'items' => [
                    [
                        'q' => 'Hoe weet RevRace dit?',
                        'a' => 'We hebben de productpagina\'s en polisvoorwaarden van elke aanbieder zelf nagelezen, peildatum ' . $checked . '. Voorwaarden veranderen: wat bij de aanbieder staat, is leidend. RevRace krijgt geen vergoeding voor deze links en geeft geen advies.',
                    ],
                    [
                        'q' => 'Waarom staan niet alle motorverzekeraars erin?',
                        'a' => 'We beginnen met de bekendste aanbieders van wie we de voorwaarden volledig konden nalezen. Andere verzekeraars, zoals ASR, Nationale Nederlanden, Allianz Direct en de KNMV, voegen we toe zodra hun voorwaarden op dezelfde punten zijn gecontroleerd.',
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
