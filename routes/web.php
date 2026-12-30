<?php

use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GarageBikeController;
use App\Http\Controllers\GarageController;
use App\Http\Controllers\GarageStartController;
use App\Http\Controllers\MotorController;
use App\Http\Controllers\MotorReportController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartnerApplicationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SegmentController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\ToplijstController;
use App\Http\Controllers\WizardController;
use App\Http\Controllers\YearlyReportController;
use Illuminate\Support\Facades\Route;

// Publieke, niet-persoonlijke pagina's: expliciete Cache-Control zodat browser/CDN mag cachen.
// Bewust uitgesloten: pagina's met een GET-formulier dat na een mislukte POST validatiefouten
// of een sessie-flash terug kan tonen op dezelfde route (contact, partner-worden).
//
// De wizard stond hier eerder ook bij, maar ten onrechte: /welke-motor-past-bij-mij heeft geen
// POST-tegenhanger, geen @csrf en geen flash-state. Het antwoord hangt volledig af van de
// querystring, en caches sleutelen op de volledige URL inclusief query. Zonder deze header was
// de best presterende commerciële pagina van de site (246 vertoningen in Search Console over de
// laatste drie maanden) als enige publieke pagina uitgesloten van de cachelaag, en zette 'ie bij
// elk bezoek een sessie- en XSRF-cookie voor bezoekers die niet inloggen.
Route::get('/', [PageController::class, 'home'])->middleware('cache.public:300,3600,86400')->name('home');
Route::get('/welke-motor-past-bij-mij', [WizardController::class, 'index'])->middleware('cache.public:1800,3600,86400')->name('wizard.index');
Route::get('/simulatie', [SimulationController::class, 'index'])->name('simulation.index');
Route::get('/meest-gezocht', [PageController::class, 'mostSearched'])->middleware('cache.public:1800,3600,86400')->name('most-searched.index');
Route::get('/partners', [PageController::class, 'partners'])->middleware('cache.public:3600,86400,604800')->name('partners.index');
Route::get('/partners/{partner}', [PageController::class, 'partnerShow'])->middleware('cache.public:3600,86400,604800')->name('partners.show');
Route::get('/partner-worden', [PageController::class, 'partnerApply'])->name('partners.apply');
Route::post('/partner-worden', [PartnerApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('partners.apply.store');
Route::post('/rijschool-aanvraag', [\App\Http\Controllers\DrivingSchoolLeadController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('leads.store');
Route::get('/rijschool-aanvraag/bedankt', [\App\Http\Controllers\DrivingSchoolLeadController::class, 'thanks'])->name('leads.thanks');
// Proefritaanvraag bij een motorzaak (plan 2027, 26-12-2026). Formulier staat op gecachte pagina's: geen CSRF (zie bootstrap/app.php).
Route::post('/motorzaken/{provincie}/{plaats}/{zaak}/proefrit', [\App\Http\Controllers\TestRideController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('testride.store');
Route::get('/proefrit/bedankt', [\App\Http\Controllers\TestRideController::class, 'thanks'])->name('testride.thanks');
// Motordetailer vinden (27-12-2026): één vinderpagina, offerte via RevRace (geen CSRF, de pagina is publiek gecachet).
Route::get('/motordetailers', [\App\Http\Controllers\DetailerController::class, 'index'])->middleware('cache.public:3600,86400,604800')->name('detailers.index');
Route::post('/motordetailers/aanvraag', [\App\Http\Controllers\DetailerController::class, 'store'])->middleware('throttle:5,1')->name('detailers.store');
Route::get('/motordetailers/bedankt', [\App\Http\Controllers\DetailerController::class, 'thanks'])->name('detailers.thanks');
Route::get('/kennis', [PageController::class, 'kennis'])->middleware('cache.public:1800,3600,86400')->name('kennis.index');
Route::get('/kennis/{article}', [PageController::class, 'kennisShow'])->middleware('cache.public:1800,3600,86400')->name('kennis.show');
Route::get('/over-ons', [PageController::class, 'about'])->middleware('cache.public:3600,86400,604800')->name('about');
Route::get('/hoe-het-werkt', [PageController::class, 'howItWorks'])->middleware('cache.public:3600,86400,604800')->name('how-it-works');
Route::get('/privacy', [PageController::class, 'privacy'])->middleware('cache.public:3600,86400,604800')->name('privacy');
Route::view('/disclaimer', 'legal.disclaimer')->middleware('cache.public:3600,86400,604800')->name('disclaimer');
Route::view('/voorwaarden', 'legal.voorwaarden')->middleware('cache.public:3600,86400,604800')->name('terms');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');
Route::get('/embed', [PageController::class, 'embed'])->name('embed');
Route::get('/s/{code}', [SimulationController::class, 'showShared'])->name('share.show');
Route::get('/og/race/{code}.png', [SimulationController::class, 'sharedImage'])->where('code', '[a-z0-9]{7}')->name('og.race');
// Uitgaande links naar aanbodsites, met klikteller. Niet cachen: elke klik moet de app raken.
Route::get('/naar/{motor}/{destination}', [\App\Http\Controllers\OutboundController::class, 'go'])
    ->middleware('throttle:60,1')
    ->name('outbound');
// Echte klik op aanbod, door de browser gemeld (20-12-2026). De /naar/-link zelf telt niet meer.
Route::post('/naar-klik', [\App\Http\Controllers\OutboundController::class, 'click'])->middleware('throttle:60,1')->name('outbound.click');
// Postcode naar coördinaten voor "dichtstbijzijnde motorzaak" (6-12-2026), via PDOK Locatieserver
// (open overheidsdata). Via onze server zodat het IP van de bezoeker niet naar derden gaat; gecachet.
Route::get('/postcode/{pc}', function (string $pc) {
    $pc = strtoupper(preg_replace('/\s+/', '', $pc));
    abort_unless(preg_match('/^[1-9]\d{3}([A-Z]{2})?$/', $pc), 404);
    $hit = \Illuminate\Support\Facades\Cache::remember('pc:' . $pc, now()->addDays(60), function () use ($pc) {
        $q = strlen($pc) === 6 ? 'postcode:' . $pc : 'postcode:' . $pc . '*';
        $res = \Illuminate\Support\Facades\Http::timeout(6)->get('https://api.pdok.nl/bzk/locatieserver/search/v3_1/free', ['q' => $q, 'rows' => 1, 'fl' => 'centroide_ll,woonplaatsnaam']);
        $doc = $res->ok() ? ($res->json('response.docs.0') ?? null) : null;
        if (! $doc || ! preg_match('/POINT\(([\d.]+) ([\d.]+)\)/', $doc['centroide_ll'] ?? '', $m)) {
            return null;
        }

        return ['lat' => (float) $m[2], 'lon' => (float) $m[1], 'place' => $doc['woonplaatsnaam'] ?? null];
    });
    abort_unless($hit, 404);

    return response()->json($hit)->header('Cache-Control', 'public, max-age=2592000');
})->middleware('throttle:60,1')->name('postcode');

// Eigen kliktelling naar partners (6-12-2026), zie App\Support\ClickStore. Geen cookies, geen IP.
Route::post('/klik', function (\Illuminate\Http\Request $request) {
    $url = parse_url((string) $request->input('u', ''));
    if (! empty($url['host'])) {
        \App\Support\ClickStore::add($url['host'], (string) $request->input('c', ''));
    }

    return response()->noContent();
})->middleware('throttle:120,1')->name('click');
// Bezoek en kliks per motorzaak (7-12-2026), zie App\Support\ShopStats. Geen cookies, geen IP.
Route::post('/zaak-stat', function (\Illuminate\Http\Request $request) {
    \App\Support\ShopStats::add((string) $request->input('z', ''), (string) $request->input('a', ''));

    return response()->noContent();
})->middleware('throttle:120,1')->name('shop-stat');
// "Is dit jouw zaak?": gratis claimen. Niet publiek gecachet (formulier met CSRF), niet indexeren.
Route::get('/motorzaken/{provincie}/{plaats}/{zaak}/claimen', [\App\Http\Controllers\ShopClaimController::class, 'show'])->name('platform.dealers.claim');
Route::post('/motorzaken/{provincie}/{plaats}/{zaak}/claimen', [\App\Http\Controllers\ShopClaimController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('platform.dealers.claim.store');

// Bevestigingslink uit de claimmail (8-12-2026). Ondertekend en 7 dagen geldig.
Route::get('/zaak-bevestigen/{id}', [\App\Http\Controllers\ShopClaimController::class, 'verify'])
    ->middleware(['signed:relative', 'throttle:20,1'])->where('id', '[a-f0-9]{16}')->name('platform.dealers.claim.verify');

// De badge voor geverifieerde zaken: varianten met kopieerbare code (8-12-2026). Niet indexeren.
Route::get('/badge', function (\Illuminate\Http\Request $request) {
    $shop = null;
    if (preg_match('#^([a-z0-9\-]+)/([a-z0-9\-]+)/([a-z0-9\-]+)$#', (string) $request->query('zaak'), $m)) {
        $shop = \App\Support\PlatformData::findShop($m[1], $m[2], $m[3]);
    }

    return view('platform.badge', ['shop' => $shop]);
})->name('badge');

// Beheer (8-12-2026): eigen inlog met wachtwoord plus authenticator-code, los van gewone accounts.
Route::prefix('beheer')->name('beheer.')->group(function (): void {
    $c = \App\Http\Controllers\Beheer\LoginController::class;
    Route::get('/inloggen', [$c, 'show'])->name('login');
    Route::post('/inloggen', [$c, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::post('/uitloggen', [$c, 'logout'])->name('logout');
    Route::get('/instellen', [$c, 'setupForm'])->middleware('throttle:10,1')->name('setup');
    Route::post('/instellen', [$c, 'setup'])->middleware('throttle:5,1')->name('setup.store');
    Route::get('/app.webmanifest', [\App\Http\Controllers\Beheer\TikTokAppController::class, 'manifest'])->name('app.manifest');

    Route::middleware('beheer')->group(function (): void {
        $d = \App\Http\Controllers\Beheer\DashboardController::class;
        Route::get('/', [$d, 'index'])->name('index');
        Route::post('/claims/{id}/goedkeuren', [$d, 'approve'])->name('claims.approve');
        Route::post('/claims/{id}/bijna-klaar', [$d, 'nudge'])->name('claims.nudge');
        Route::post('/claims/{id}/opnieuw', [$d, 'recheck'])->name('claims.recheck');
        Route::post('/claims/{id}/afwijzen', [$d, 'reject'])->name('claims.reject');
        Route::post('/berichten/{key}', [$d, 'messageDone'])->where('key', '[a-z]+-[a-z0-9]+')->name('messages.done');
        Route::post('/rapporten', [$d, 'reports'])->name('reports');
        Route::post('/leads/{id}/naar/{partner}', [$d, 'sendLead'])->name('leads.send');
        Route::post('/leads/{id}/status', [$d, 'leadStatus'])->name('leads.status');
        Route::post('/rijscholen/{id}', [$d, 'partnerUpdate'])->name('partners.update');
        Route::post('/vinder/{nr}', [$d, 'schoolListing'])->name('schools.listing');
        Route::post('/claims/{id}/premium', [$d, 'shopPremium'])->name('claims.premium');
        Route::get('/app', [$d, 'index'])->name('app'); // beginscherm van de app (icoon op het beginscherm)
        Route::get('/app/status', [\App\Http\Controllers\Beheer\TikTokAppController::class, 'status'])->name('app.status');
        Route::post('/app/run', [\App\Http\Controllers\Beheer\TikTokAppController::class, 'run'])->middleware('throttle:10,1')->name('app.run');
        Route::post('/tiktok/hervatten', [$d, 'tiktokResume'])->name('tiktok.resume');
        Route::post('/tiktok/{id}', [$d, 'tiktokDecide'])->name('tiktok.decide');
    });
});
// TikTok-agent (10-12-2026): koppeling met geheim token, geen sessie of CSRF.
Route::prefix('agent/tiktok')->middleware('throttle:120,1')->controller(\App\Http\Controllers\Agent\TikTokAgentController::class)->group(function (): void {
    Route::post('/round', 'round');
    Route::post('/stats', 'stats');
    Route::get('/state', 'state');
    Route::post('/drafts', 'drafts');
    Route::post('/alert', 'alert');
    Route::post('/heartbeat', 'heartbeat');
    Route::post('/{id}/result', 'result');
});
Route::get('/zoeken.json', [\App\Http\Controllers\SearchController::class, 'index'])->middleware('throttle:60,1')->name('search');
Route::get('/og/vergelijk/{slug}.png', [ComparisonController::class, 'og'])->where('slug', '[a-z0-9\-]+')->name('og.compare');
Route::get('/vergelijk/{slug}', [ComparisonController::class, 'show'])->middleware('cache.public:3600,86400,604800')->name('compare.show');
Route::get('/toplijst/{slug}', [ToplijstController::class, 'show'])->middleware('cache.public:3600,86400,604800')->name('toplijst.show');
Route::get('/merken', [BrandController::class, 'index'])->middleware('cache.public:3600,86400,604800')->name('brands.index');
Route::get('/merken/{merk}', [BrandController::class, 'show'])->middleware('cache.public:3600,86400,604800')->name('brands.show');
Route::get('/merken/{merk}/dealers', [\App\Http\Controllers\PlatformController::class, 'dealersBrand'])->middleware('cache.public:3600,86400,604800')->name('platform.dealers.brand');
Route::get('/merken/{merk}/{model}/alternatieven', [BrandController::class, 'alternatives'])->middleware('cache.public:3600,86400,604800')->name('brands.alternatives');
Route::get('/merken/{merk}/{model}', [BrandController::class, 'showModel'])->middleware('cache.public:3600,86400,604800')->name('brands.model');
Route::post('/motoren/{motor}/melding', [MotorReportController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('motors.report');
Route::get('/segmenten', [SegmentController::class, 'index'])->middleware('cache.public:3600,86400,604800')->name('segments.index');
Route::get('/segment/{categorie}', [SegmentController::class, 'show'])->middleware('cache.public:3600,86400,604800')->name('segments.show');
Route::get('/a2-motoren', [PageController::class, 'a2Motoren'])->middleware('cache.public:3600,86400,604800')->name('a2-motoren');
Route::get('/a2-motoren/{categorie}', [SegmentController::class, 'a2'])->middleware('cache.public:3600,86400,604800')->name('a2-motoren.segment');
// Motorpaspoort: kentekencheck motor op RDW open data (9-12-2026).
Route::get('/kenteken-check', [\App\Http\Controllers\KentekenController::class, 'index'])->middleware('cache.public:3600,86400,604800')->name('kenteken.index');
Route::post('/kenteken-check', [\App\Http\Controllers\KentekenController::class, 'lookup'])->middleware('throttle:20,1')->name('kenteken.lookup');
Route::get('/kenteken-check/{kenteken}', [\App\Http\Controllers\KentekenController::class, 'show'])->middleware('throttle:30,1')->where('kenteken', '[A-Za-z0-9\-]{6,10}')->name('kenteken.show');

// Gidsen (9-12-2026): motorrijbewijs, MOTORbeurs Utrecht, wegenbelasting motor.
Route::controller(\App\Http\Controllers\GuideController::class)->middleware('cache.public:3600,86400,604800')->group(function (): void {
    Route::get('/motorrijbewijs', 'licence')->name('guides.licence');
    Route::get('/motorrijbewijs/{page}', 'licencePage')->where('page', 'kosten|examen|lessen')->name('guides.licence.page');
    Route::get('/slagingspercentage-motorrijschool', 'passRates')->name('guides.passrates');
    Route::get('/motorbeurs-utrecht', 'fair')->name('guides.fair');
    Route::get('/wegenbelasting-motor', 'roadTax')->name('guides.roadtax');
    Route::get('/motorkaart-van-nederland', 'map')->name('guides.map');
    Route::get('/trackdays-voor-gevorderden', 'trackdayAdvanced')->name('guides.trackdayAdvanced');
});
// Leadmachine (9-12-2026): rijscholen melden zich aan als leadpartner. Niet publiek gecachet (formulier met CSRF).
Route::get('/voor-rijscholen', [\App\Http\Controllers\SchoolPartnerController::class, 'show'])->name('schools.join');
// Partneroverzicht via privélink (26-12-2026). Niet gecachet, niet geïndexeerd.
Route::get('/partner/{token}', [\App\Http\Controllers\PartnerDashboardController::class, 'show'])->where('token', '[a-f0-9]{32}')->middleware('throttle:30,1')->name('partner.dashboard');
Route::view('/voor-dealers', 'platform.voor-dealers')->middleware('cache.public:3600,86400,604800')->name('shops.join');
Route::get('/voor-rijscholen/{nummer}', [\App\Http\Controllers\SchoolPartnerController::class, 'pitch'])->where('nummer', '[0-9]{4}[A-Za-z][0-9]')->middleware('cache.public:1800,3600,86400')->name('schools.pitch');
Route::post('/voor-rijscholen', [\App\Http\Controllers\SchoolPartnerController::class, 'store'])->middleware('throttle:5,1')->name('schools.join.store');

// Proefles aanvragen bij één rijschool (9-12-2026). Formulier zonder CSRF (rijschool-aanvraag is uitgezonderd), dus cachebaar.
Route::get('/motorrijschool/{nummer}/proefles', [\App\Http\Controllers\DrivingSchoolLeadController::class, 'trial'])->where('nummer', '[0-9]{4}[A-Za-z][0-9]')->middleware('cache.public:1800,3600,86400')->name('finders.trial');
// Pagina per plaats en per rijschool (20-12-2026). Na de proefles-route: die heeft een rijschoolnummer met hoofdletter.
Route::controller(\App\Http\Controllers\SchoolPageController::class)->middleware('cache.public:1800,3600,86400')->group(function (): void {
    Route::get('/motorrijschool/{plaats}', 'city')->where('plaats', '[a-z0-9-]+')->name('schools.city');
    Route::get('/motorrijschool/{plaats}/{school}', 'show')->where(['plaats' => '[a-z0-9-]+', 'school' => '[a-z0-9-]+'])->name('schools.show');
});

// Vinders naast de motorzaken (9-12-2026).
Route::controller(\App\Http\Controllers\FinderController::class)->middleware('cache.public:3600,86400,604800')->group(function (): void {
    Route::get('/motorrijschool', 'schools')->name('finders.schools');
    Route::get('/theorie-dagcursus-motor', 'theory')->name('finders.theory');
});
Route::controller(\App\Http\Controllers\PlatformController::class)->middleware('cache.public:3600,86400,604800')->group(function (): void {
    Route::get('/motorverzekering', 'insurance')->name('platform.insurance');
    Route::get('/kosten-motor-per-maand', 'costs')->name('platform.costs');
    Route::get('/motorzaken', 'dealers')->name('platform.dealers');
    Route::get('/motorzaken/{provincie}', 'dealersProvince')->name('platform.dealers.province');
    Route::get('/motorzaken/{provincie}/{plaats}', 'dealersCity')->name('platform.dealers.city');
    Route::get('/motorzaken/{provincie}/{plaats}/{zaak}', 'dealersShop')->name('platform.dealers.shop');
    Route::get('/trackdays', 'trackdays')->name('platform.trackdays');
    Route::get('/trackdays/{circuit}', 'trackdaysCircuit')->name('platform.trackdays.circuit');
});
Route::get('/staat-van-de-nederlandse-motorrijder', [YearlyReportController::class, 'show'])->middleware('cache.public:3600,86400,604800')->name('yearly-report.show');

Route::middleware(['guest', 'private.page'])->group(function (): void {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');

    // Benoemde limiters, niet de kale throttle:6,1: die deelt zijn teller met elke andere
    // throttle op de site. Zie AppServiceProvider::registerRateLimiters().
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:inloggen')
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:registreren')
        ->name('register.store');

    Route::controller(\App\Http\Controllers\PasswordResetController::class)->group(function (): void {
        Route::get('/wachtwoord-vergeten', 'request')->name('password.request');
        Route::post('/wachtwoord-vergeten', 'send')->middleware('throttle:wachtwoord')->name('password.email');
        Route::get('/nieuw-wachtwoord/{user}/{token}', 'open')->whereNumber('user')->where('token', '[a-f0-9]{64}')->name('password.open');
        Route::get('/nieuw-wachtwoord', 'edit')->name('password.edit');
        Route::put('/nieuw-wachtwoord', 'update')->middleware('throttle:wachtwoord')->name('password.update');
    });
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Mijn garage 2.0 (29-12-2026): beginnen kan zonder account. Niet publiek cachen: formulieren met sessie.
Route::middleware('private.page')->group(function (): void {
    Route::get('/mijn-garage', [GarageStartController::class, 'index'])->name('garage.start');
    Route::post('/mijn-garage', [GarageStartController::class, 'plate'])->middleware('throttle:garage-kenteken')->name('garage.start.plate');
    Route::post('/mijn-garage/zoeken', [GarageStartController::class, 'pick'])->name('garage.start.pick');
    Route::get('/mijn-garage/klopt-dit', [GarageStartController::class, 'confirm'])->name('garage.confirm');
    Route::post('/mijn-garage/klopt-dit', [GarageStartController::class, 'save'])->name('garage.confirm.save');
});
Route::get('/garage-plus', [GarageController::class, 'plus'])->name('garage.plus');
Route::get('/garage/e-mail/{user}', [GarageController::class, 'confirmEmail'])->middleware('signed:relative')->whereNumber('user')->name('garage.email.confirm');
Route::match(['get', 'post'], '/garage/afmelden/{user}', [GarageController::class, 'unsubscribe'])->middleware('signed:relative')->whereNumber('user')->name('garage.unsubscribe');
Route::get('/garage/gedeeld/{token}', [GarageController::class, 'publicShow'])->name('garage.public');

Route::middleware(['auth', 'private.page', 'throttle:garage'])->group(function (): void {
    Route::get('/garage', [GarageController::class, 'index'])->name('garage.index');
    Route::post('/garage', [GarageController::class, 'store'])->name('garage.store');
    Route::delete('/garage/{garageMotor}', [GarageController::class, 'destroy'])->whereNumber('garageMotor')->name('garage.destroy');
    Route::post('/garage/share', [GarageController::class, 'share'])->name('garage.share');
    Route::delete('/garage/share', [GarageController::class, 'unshare'])->name('garage.unshare');
    Route::post('/garage/e-mail', [GarageController::class, 'sendConfirmation'])->middleware('throttle:garage-mail')->name('garage.email.send');
    Route::post('/garage/herinneringen', [GarageController::class, 'toggleMail'])->name('garage.mail');
    Route::post('/garage-plus', [GarageController::class, 'plusInterest'])->name('garage.plus.interest');
    // Eén motor: logboek, kilometerstand en Garage Plus (29-12-2026). Alleen de eigenaar, anders 404.
    Route::prefix('/garage/{bike}')->whereNumber('bike')->controller(GarageBikeController::class)->group(function (): void {
        Route::get('/', 'show')->name('garage.show');
        Route::get('/instellingen', 'edit')->name('garage.edit');
        Route::put('/', 'update')->name('garage.update');
        Route::put('/kenteken', 'plate')->middleware('throttle:garage-kenteken')->name('garage.plate');
        Route::delete('/kenteken', 'destroyPlate')->name('garage.plate.destroy');
        Route::post('/km', 'mileage')->name('garage.km');
        Route::delete('/km/{reading}', 'destroyReading')->whereNumber('reading')->name('garage.km.destroy');
        Route::get('/onderhoud/nieuw', 'createEntry')->name('garage.entry.create');
        Route::post('/onderhoud', 'saveEntry')->name('garage.entry.store');
        Route::get('/onderhoud/{entry}', 'editEntry')->name('garage.entry.edit');
        Route::put('/onderhoud/{entry}', 'saveEntry')->name('garage.entry.update');
        Route::delete('/onderhoud/{entry}', 'destroyEntry')->name('garage.entry.destroy');
        Route::get('/bon/{photo}', 'photo')->name('garage.photo');
        Route::delete('/bon/{photo}', 'destroyPhoto')->name('garage.photo.destroy');
        Route::get('/circuit/nieuw', 'createSession')->name('garage.session.create');
        Route::post('/circuit', 'saveSession')->name('garage.session.store');
        Route::get('/circuit/{session}', 'editSession')->name('garage.session.edit');
        Route::put('/circuit/{session}', 'saveSession')->name('garage.session.update');
        Route::delete('/circuit/{session}', 'destroySession')->name('garage.session.destroy');
        Route::get('/dossier', 'dossier')->middleware('throttle:garage-kenteken')->name('garage.dossier');
    });
    Route::get('/profiel', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profiel', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profiel', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/api/motors', [MotorController::class, 'search'])->name('api.motors.search');

// De AI-lookup is de enige route op de site die per aanroep geld kost (OpenAI API).
// Daarom vereist hij een account: een aanvaller moet dan accounts aanmaken, en elke call
// is in ai_usage_logs aan een gebruiker te koppelen en dus te blokkeren. De harde remmen
// (dagbudget voor de hele site, daglimiet per account, negatieve cache) zitten in
// AiSpendGuard en MotorLookupService, niet hier: middleware alleen is per IP en dus te
// omzeilen met meerdere IP's.
Route::post('/api/motors/lookup', [MotorController::class, 'lookup'])
    ->middleware(['auth', 'throttle:ai-lookup'])
    ->name('api.motors.lookup');

// Handmatige invoer kost niets, dus die blijft open voor gasten: iemand zonder account kan
// zo nog steeds een motor toevoegen die nog niet in RevRace staat.
Route::post('/api/motors/manual', [MotorController::class, 'storeManual'])
    ->middleware('throttle:15,1')
    ->name('api.motors.manual');
Route::get('/api/simulatie/limiet', [SimulationController::class, 'limit'])->name('api.simulation.limit');
Route::post('/api/simulatie', [SimulationController::class, 'run'])->name('api.simulation.run');

// Inzicht in het AI-verbruik. Achter een token uit .env omdat RevRace geen rollen- of
// adminsysteem heeft; staat AI_DASHBOARD_TOKEN niet in .env, dan geeft deze route een 404.
Route::get('/ai-gebruik/{token}', [AiUsageController::class, 'show'])
    ->middleware('throttle:10,1')
    ->name('ai-usage');

// Eenmalige migratieroute, nodig omdat artisan niet op de server draait en de
// gedocumenteerde deploy-route (database.sqlite via scp) de productiedatabase zou
// overschrijven. Staat standaard UIT: vereist naast het token ook AI_ALLOW_REMOTE_MIGRATE=true
// in .env. Zet die vlag aan, roep de route één keer aan, zet hem daarna weer uit.
Route::get('/ai-migratie/{token}', [AiUsageController::class, 'migrate'])
    ->middleware('throttle:3,1')
    ->name('ai-migrate');

Route::get('/llms.txt', [PageController::class, 'llms'])->middleware('cache.public:3600,86400,604800')->name('llms');
Route::middleware('cache.public:3600,86400,604800')->group(function (): void {
    Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
    Route::get('/sitemaps/paginas.xml', [\App\Http\Controllers\SitemapController::class, 'pages'])->name('sitemaps.pages');
    Route::get('/sitemaps/modellen.xml', [\App\Http\Controllers\SitemapController::class, 'models'])->name('sitemaps.models');
    Route::get('/sitemaps/motorzaken.xml', [\App\Http\Controllers\SitemapController::class, 'motorzaken'])->name('sitemaps.motorzaken');
    Route::get('/sitemaps/rijscholen.xml', [\App\Http\Controllers\SitemapController::class, 'rijscholen'])->name('sitemaps.rijscholen');
    Route::get('/sitemaps/vergelijkingen-{n}.xml', [\App\Http\Controllers\SitemapController::class, 'comparisons'])->whereNumber('n')->name('sitemaps.comparisons');
});
