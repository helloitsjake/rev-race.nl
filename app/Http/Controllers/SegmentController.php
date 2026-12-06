<?php

namespace App\Http\Controllers;

use App\Models\Motor;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SegmentController extends Controller
{
    /**
     * Korte, feitelijke duiding per segment. Geen marketingtaal, sluit aan bij hoe de wizard
     * dezelfde categorieën al aan rijstijl/terrein koppelt.
     */
    public const DESCRIPTIONS = [
        'naked' => 'Een kale motor zonder kuip: rechtop zitten, direct sturen, veelzijdig voor zowel dagelijks gebruik als een stevige bocht.',
        'sport' => 'Gebouwd voor snelheid en leunhoek, met een sportieve, voorovergebogen zithouding en veel vermogen ten opzichte van het gewicht.',
        'tourer' => 'Comfort en actieradius staan voorop: rustige zithouding, gemaakt voor lange afstanden op de snelweg.',
        'adventure' => 'De crossover tussen asfalt en onverhard terrein, herkenbaar aan het hoge zicht, de robuuste bouw en het langere veerpakket.',
        'cruiser' => 'Lage zit, relaxte houding en veel nadruk op karakter en gevoel in plaats van pure topsnelheid of vermogen.',
        'retro' => 'Klassieke vormgeving met moderne techniek eronder, vaak gekozen om de uitstraling, niet om de specificaties.',
    ];

    /**
     * De term zoals mensen 'm daadwerkelijk zoeken (Ahrefs Rank Tracker, augustus 2026), niet
     * altijd hetzelfde als het segmentlabel zelf ("Toermotor" i.p.v. "Tourer").
     */
    public const BUYING_LABEL = [
        'naked' => 'naked bike',
        'sport' => 'sportmotor',
        'tourer' => 'toermotor',
        'adventure' => 'adventure motor',
        'cruiser' => 'cruiser',
        'retro' => 'retro motor',
    ];

    /**
     * Korte alinea gericht op de koopvraag ("beste X", "X kopen"), als aanvulling op de
     * feitelijke DESCRIPTIONS hierboven. Geen prijzen: RevRace heeft geen prijsdata (zie ook de
     * wizard, die budget bewust buiten de match houdt).
     */
    public const BUYING_INTRO = [
        'naked' => 'Twijfel je tussen meerdere naked bikes? Vergelijk vermogen, gewicht en de pk/kg-verhouding van elk model hieronder, of gebruik de :wizard voor een advies op basis van je rijstijl.',
        'sport' => 'Een sportmotor kopen begint met de vraag hoeveel vermogen je écht gebruikt. Vergelijk de modellen hieronder op vermogen, gewicht en pk/kg, of gebruik de :wizard voor advies op maat.',
        'tourer' => 'Bij een toermotor kopen telt comfort over lange afstanden net zo zwaar als vermogen. Vergelijk de modellen hieronder, of laat de :wizard meewegen wat voor jou telt.',
        'adventure' => 'Een adventure motor kopen betekent kiezen tussen puur asfaltcomfort en echte offroad-capaciteit. Vergelijk de modellen hieronder op vermogen en gewicht, of gebruik de :wizard voor een gericht advies.',
        'cruiser' => 'Cruisers worden in Nederland ook vaak choppers genoemd: lage zit, relaxte houding, veel karakter. Vergelijk de modellen hieronder, of gebruik de :wizard voor advies op basis van je rijstijl.',
        'retro' => 'Een retro motor kopen is vaak een keuze voor uitstraling, niet alleen voor specificaties. Vergelijk de modellen hieronder, of gebruik de :wizard als de techniek net zo zwaar moet wegen als het uiterlijk.',
    ];

    /**
     * A2 per segment (24-11-2026): eigen tekst per segment voor /a2-motoren/{categorie}. De
     * zoekvraag bestaat aantoonbaar ("a2 sportmotor", "a2 adventure motor", "a2 cruiser" op
     * positie 9 tot 13 in Search Console), maar landde tot nu toe op de algemene A2-pagina.
     * Geen prijzen en geen oordeel dat de data niet draagt.
     */
    public const A2_INTRO = [
        'naked' => 'De naked bike is de meest gekozen eerste motor. Je zit rechtop, je hebt overzicht in de stad en er zit geen kuip aan die scheurt als je hem een keer laat omvallen. Met A2 kies je hier uit volwaardige modellen.',
        'sport' => 'Op een A2-sportmotor leer je wat een motor in de bocht doet, zonder dat het vermogen je voorbij rijdt. Je zit wel voorovergebogen. Rij er een middag op voor je beslist, want na een uur in de stad voel je dat in je polsen.',
        'adventure' => 'Een A2-adventure is de motor voor wie na een paar maanden wil gaan toeren. Let op de zithoogte: adventuremotoren staan hoog op hun poten, en als je voeten net niet plat op de grond komen, wordt elk stoplicht een oefening.',
        'cruiser' => 'Op een A2-cruiser zit je laag, met de voeten naar voren en het gewicht onderin. Dat maakt ze vriendelijk bij lage snelheid en bij het keren. Het aanbod is kleiner dan bij naked bikes: de meeste cruisers zijn te zwaar of te sterk voor A2.',
        'retro' => 'Retro\'s zijn op A2 ruim vertegenwoordigd: vaak een eenvoudig, licht blok, een rechte zithouding en de looks van een motor uit de jaren zeventig. Je kiest hier meestal op uitstraling. Vergelijk daarna op gewicht, want daar zitten de verschillen.',
    ];

    /** Onder dit aantal A2-modellen krijgt een segment geen eigen A2-pagina (toermotor heeft er 0). */
    public const A2_MIN = 3;

    /** @return \Illuminate\Support\Collection<string, int> segment => aantal A2-modellen, alleen segmenten met een pagina */
    public static function a2Segments(?\Illuminate\Support\Collection $motors = null): \Illuminate\Support\Collection
    {
        $motors ??= Motor::query()->get();

        return collect(array_keys(self::A2_INTRO))
            ->mapWithKeys(fn (string $key) => [$key => $motors->where('category', $key)->filter(fn (Motor $m) => $m->isA2Eligible())->count()])
            ->filter(fn (int $count) => $count >= self::A2_MIN);
    }

    public function index(): View
    {
        $motors = Motor::query()->get();

        // Per segment ook de motoren zelf, voor de minigrafieken (allemaal op dezelfde schaal).
        $segments = collect(Motor::CATEGORIES)->map(function ($label, $key) use ($motors) {
            $segmentMotors = $motors->where('category', $key)->values();
            $best = $segmentMotors->sortByDesc(fn (Motor $motor) => $motor->powerToWeight())->first();

            return [
                'key' => $key,
                'label' => $label,
                'buying_label' => self::BUYING_LABEL[$key] ?? Str::lower($label),
                'description' => self::DESCRIPTIONS[$key] ?? null,
                'count' => $segmentMotors->count(),
                'a2' => $segmentMotors->filter(fn (Motor $motor) => $motor->isA2Eligible())->count(),
                'hp_min' => $segmentMotors->min('power_hp'),
                'hp_max' => $segmentMotors->max('power_hp'),
                'kg_avg' => (int) round($segmentMotors->avg('weight_kg') ?? 0),
                'best' => $best,
                'motors' => $segmentMotors,
            ];
        })->filter(fn ($segment) => $segment['count'] > 0)->values();

        return view('segments', [
            'segments' => $segments,
            'motors' => $motors,
        ]);
    }

    public function show(string $categorie): View
    {
        abort_unless(array_key_exists($categorie, Motor::CATEGORIES), 404);

        $motors = Motor::query()
            ->where('category', $categorie)
            ->get()
            ->sortByDesc(fn (Motor $motor) => $motor->powerToWeight())
            ->values();

        abort_if($motors->isEmpty(), 404);

        /*
         * Elke motor in het segment koppelen aan zijn directe buur in de pk/kg-ranglijst, in
         * plaats van alleen de zes zwaarste.
         *
         * Waarom: Ahrefs zag op 18 augustus 9.597 indexeerbare pagina's met precies één
         * inkomende interne link, en Search Console laat over de drie maanden t/m 31 augustus
         * zien dat maar 877 van de ruim 10.000 vergelijkingspagina's ooit vertoond zijn. De
         * pagina's zijn identiek van opbouw, dus dat verschil zit in het aantal interne
         * verwijzingen. Zes links per segmentpagina dekten samen 36 van de 10.000 pagina's.
         *
         * De buur in de pk/kg-ranglijst is bovendien inhoudelijk de nuttigste vergelijking: dat
         * zijn de twee modellen die daadwerkelijk tegen elkaar afgewogen worden. De eerste zes
         * blijven als kaarten in beeld, de rest staat in een uitklapblok (zelfde patroon als de
         * modelpagina), zodat de pagina niet omslaat in een linklijst.
         */
        $comparisons = $motors
            ->map(function (Motor $motor, int $i) use ($motors) {
                $partner = $motors->get($i + 1);

                return $partner && ! $partner->is($motor)
                    ? [
                        'motorA' => $motor,
                        'motorB' => $partner,
                        'slug' => ComparisonController::canonicalSlug($motor, $partner),
                    ]
                    : null;
            })
            ->filter()
            ->values();

        return view('segment-show', [
            'categorie' => $categorie,
            'label' => Motor::CATEGORIES[$categorie],
            'description' => self::DESCRIPTIONS[$categorie] ?? null,
            'buyingLabel' => self::BUYING_LABEL[$categorie] ?? Str::lower(Motor::CATEGORIES[$categorie]),
            'buyingIntro' => self::BUYING_INTRO[$categorie] ?? null,
            'motors' => $motors,
            'comparisons' => $comparisons,
        ]);
    }

    public function a2(string $categorie): View
    {
        abort_unless(array_key_exists($categorie, self::A2_INTRO), 404);

        $all = Motor::query()->get();
        $segment = $all->where('category', $categorie)->values();
        $motors = $segment
            ->filter(fn (Motor $motor) => $motor->isA2Eligible())
            ->sortByDesc(fn (Motor $motor) => $motor->powerToWeight())
            ->values();

        abort_if($motors->count() < self::A2_MIN, 404);

        // Buren in de pk/kg-ranglijst, zelfde redenering als show().
        $comparisons = $motors
            ->map(fn (Motor $motor, int $i) => ($partner = $motors->get($i + 1))
                ? ['motorA' => $motor, 'motorB' => $partner, 'slug' => ComparisonController::canonicalSlug($motor, $partner)]
                : null)
            ->filter()
            ->values();

        return view('a2-segment', [
            'categorie' => $categorie,
            'label' => Motor::CATEGORIES[$categorie],
            'buyingLabel' => self::BUYING_LABEL[$categorie] ?? Str::lower(Motor::CATEGORIES[$categorie]),
            'intro' => self::A2_INTRO[$categorie],
            'motors' => $motors,
            'segment' => $segment,
            'comparisons' => $comparisons,
            'otherSegments' => self::a2Segments($all)->except($categorie),
        ]);
    }
}
