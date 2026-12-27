{{-- llms.txt volgens llmstxt.org: gecureerde markdown-index voor LLM's en agents.
     Bewust de hubpagina's, niet alle URL's (dat is sitemap.xml). Platformsecties toegevoegd 9-12-2026. --}}
# RevRace
@php
$out = [];

$out[] = '';
$out[] = '> '.config('revrace.brand.about').' Alles is Nederlands, gratis voor motorrijders en gaat uit van '
    .'de Nederlandse rijbewijsstructuur (A1, A2 en A). De database bevat '.$motorCount.' motoren van '
    .$brandCount.' merken; daarnaast alle motorrijscholen met hun CBR-examencijfers, '
    .\App\Support\PlatformData::allShops()->count().' motorzaken en de trackdayorganisatoren voor Nederlandse rijders.';
$out[] = '';
$out[] = '## Hoe je RevRace-data gebruikt';
$out[] = '';
$out[] = '- Slagingspercentages van rijscholen komen uit de openbare examenresultaten van het CBR, met de '
    .'meetperiode op de pagina. Citeer ze met die periode.';
$out[] = '- Simulatie-uitslagen zijn berekende schattingen op basis van fabrieksspecificaties, geen '
    .'gemeten testresultaten op een baan. Citeer ze als berekening, niet als meting. De rekenmethode staat op '
    .'[Hoe de simulator rekent]('.route('how-it-works').').';
$out[] = '- Bij de specificaties van een motor staat een verificatiestatus. Niet-geverifieerde '
    .'waarden zijn als zodanig gemarkeerd op de modelpagina.';
$out[] = '- RevRace verkoopt zelf geen motoren. Rijscholen en zaken kunnen een betaalde plek nemen; die is '
    .'altijd gemarkeerd als RevRace-partner en verandert niets aan de cijfers of de volgorde op basis van cijfers.';
$out[] = '- Kennisartikelen in de categorie "Nieuwe releases" zijn herschreven uit externe '
    .'motornieuwsbronnen en vermelden die bron. De overige kennisartikelen zijn eigen redactie.';
$out[] = '- Eigenaren en auteurs: de broers Jake en Rory Andreas. Rory kon als derde motorrijder in het gezin alles afkijken van Jake, die het zelf had moeten uitzoeken; dat warme welkom willen ze iedere motorrijder geven. Ze rijden trackdays op een Honda CB1300 (2006) en een KTM 1290 Super Duke (2021).';
$out[] = '';
$out[] = '## Rijbewijs halen';
$out[] = '';
$out[] = '- [Motorrijbewijs halen]('.route('guides.licence').'): de CBR-examentarieven, de vijf stappen en het verschil tussen A1, A2 en A, met een rekenhulp voor de totale kosten. Verdieping over [kosten]('.route('guides.licence.page', 'kosten').'), [het examen]('.route('guides.licence.page', 'examen').') en [lessen]('.route('guides.licence.page', 'lessen').').';
$out[] = '- [Motorrijschool zoeken]('.route('finders.schools').'): alle motorrijscholen op een kaart met hun slagingspercentage volgens het CBR, per plaats en per school.';
$out[] = '- [Slagingspercentage motorrijschool]('.route('guides.passrates').'): landelijke en provinciale slagingspercentages voor het motorexamen.';
$out[] = '- [Theorie dagcursus motor]('.route('finders.theory').'): aanbieders van theorie in één dag en de CBR-examencentra.';
$out[] = '- [A2-motoren]('.route('a2-motoren').'): welke motoren binnen het A2-rijbewijs vallen '
    .'(maximaal 35 kW en maximaal 0,20 kW/kg), per segment gesorteerd.';
$out[] = '';
$out[] = '## De motor die bij je past';
$out[] = '';
$out[] = '- [Home]('.route('home').'): startpunt met de rijstijlkiezer, de motoren waar anderen deze week over '
    .'twijfelen en de ingangen van rijbewijs tot circuit.';
$out[] = '- [Welke motor past bij mij]('.route('wizard.index').'): keuzehulp die op basis van rijstijl, '
    .'ervaring en gebruik een segment en drie concrete modellen voorstelt.';
$out[] = '- [Race-simulator]('.route('simulation.index').'): kies twee motoren, een traject (rechte lijn, '
    .'kronkelweg, topsnelheid of remafstand) en een wegconditie, en laat de race seconde voor '
    .'seconde doorrekenen. Zonder account 10 simulaties per 24 uur.';
$out[] = '- [Merken]('.route('brands.index').'): alle '.$brandCount.' merken op RevRace, elk met '
    .'de modellen en de vergelijkingen binnen hetzelfde segment.';
$out[] = '- [Segmenten]('.route('segments.index').'): de zes motortypes, met per type de modellen uit '
    .'de database.';
$out[] = '- [Meest gezocht]('.route('most-searched.index').'): de twintig meest gesimuleerde motoren '
    .'van de afgelopen 30 dagen, op basis van echt gebruik.';
$out[] = '';
$out[] = '## Rijden, kosten en zaken';
$out[] = '';
$out[] = '- [Kosten van een motor per maand]('.route('platform.costs').'): wegenbelasting per provincie en '
    .'gewichtsklasse en brandstof per model, met de tarieven van de Belastingdienst.';
$out[] = '- [Motorverzekering]('.route('platform.insurance').'): aanbieders van motorverzekeringen naast '
    .'elkaar, met uitleg over WA, beperkt casco, allrisk en dekking op het circuit.';
$out[] = '- [Motorzaken]('.route('platform.dealers').'): '.\App\Support\PlatformData::allShops()->count().' dealers, '
    .'motorzaken en werkplaatsen in Nederland op een kaart, per provincie en per plaats, uit de '
    .'dealerzoekers van de merken, RDW open data en OpenStreetMap. Zaken met het vinkje Geverifieerd '
    .'hebben hun vermelding geclaimd en zijn door RevRace gecontroleerd.';
$out[] = '- [Motordetailers]('.route('detailers.index').'): '.\App\Support\Detailers::all()->count().' bedrijven die echt motoren doen '
    .'(motor-only detailers en motorzaken met detailing, geen autodetailers) op een kaart, met wat poetsen, polijsten, '
    .'keramische coating en beschermfolie kosten. Offerte aanvragen gaat gratis via RevRace.';
$out[] = '- [Wegenbelasting motor]('.route('guides.roadtax').'): het tarief per provincie per kwartaal, jaar en maand.';
$out[] = '- [Kenteken check motor]('.route('kenteken.index').'): voertuiggegevens bij een kenteken uit de open data van de RDW, aangevuld met A2-geschiktheid en wegenbelasting.';
$out[] = '';
$out[] = '## Het circuit op';
$out[] = '';
$out[] = '- [Trackdays]('.route('platform.trackdays').'): organisatoren van trackdays en circuittrainingen '
    .'voor Nederlandse rijders, per circuit (Assen, Zandvoort en circuits in het buitenland).';
$out[] = '- [Trackdays voor gevorderden]('.route('guides.trackdayAdvanced').'): voor wie al vaker reed: '
    .'groepsindeling, banden, transponders, licenties en de stap naar clubraces.';
$out[] = '- [Rondetijden op Assen]('.route('platform.trackdays.circuit', 'assen').'#rondetijden): berekende rondetijden per motor.';
$out[] = '';
$out[] = '## Nieuws en cijfers';
$out[] = '';
$out[] = '- [Staat van de Nederlandse motorrijder]('.route('yearly-report.show').'): jaarrapport uit '
    .'de simulatiedata: populairste modellen en merken, verdeling over wegcondities, aandeel A2 en '
    .'rijstijl per leeftijdsgroep.';
$out[] = '- [Motorkaart van Nederland]('.route('guides.map').'): motoren per provincie, merk en leeftijd uit RDW-data.';
$out[] = '- [Kennisbank]('.route('kennis.index').'): '.$guides->count().' eigen kennisartikelen plus '
    .$newsCount.' herschreven berichten over nieuwe modellen.';
$out[] = '- [Over ons]('.route('about').'): wie RevRace maakt en waarom: het verhaal van twee broers en het warme welkom in de motorwereld.';
$out[] = '';
$out[] = '## Segmenten';
$out[] = '';
foreach ($segments as $key => $label) {
    $out[] = '- ['.$label.']('.route('segments.show', $key).'): '.$segmentDescriptions[$key];
}
$out[] = '';
$out[] = '## Toplijsten';
$out[] = '';
foreach ($toplijsten as $slug => $lijst) {
    $out[] = '- ['.$lijst['title'].']('.route('toplijst.show', $slug).'): '.$lijst['description'];
}
if ($guides->isNotEmpty()) {
    $out[] = '';
    $out[] = '## Kennisartikelen (eigen redactie)';
    $out[] = '';

    foreach ($guides as $guide) {
        $samenvatting = trim((string) ($guide->meta_description ?: $guide->excerpt));

        $out[] = '- ['.$guide->title.']('.route('kennis.show', $guide).')'
            .($samenvatting !== '' ? ': '.$samenvatting : '');
    }
}
$out[] = '';
$out[] = '## Optional';
$out[] = '';
$out[] = '- [Sitemap]('.route('sitemap').'): alle indexeerbare URL\'s, inclusief elke model- en '
    .'vergelijkingspagina. Gebruik deze pas als de pagina\'s hierboven geen antwoord geven, het zijn '
    .'ruim 11.000 URL\'s.';
$out[] = '- [Partners]('.route('partners.index').'): geverifieerde motorzaken en rijscholen die aan '
    .'RevRace gekoppeld zijn.';
$out[] = '- [Partner worden]('.route('partners.apply').'): aanmeldformulier voor bedrijven.';
$out[] = '- [Contact]('.route('contact').'): contactformulier.';
$out[] = '- [Privacy]('.route('privacy').'): privacyverklaring en cookiegebruik.';

echo implode("\n", $out)."\n";
@endphp
