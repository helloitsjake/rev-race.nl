<?php

namespace App\Http\Controllers;

use App\Models\GarageMotor;
use App\Models\MaintenanceEntry;
use App\Models\MaintenancePhoto;
use App\Models\MileageReading;
use App\Models\TrackSession;
use App\Support\GarageCosts;
use App\Support\ServiceAdvice;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Eén motor in de garage (29-12-2026): kilometerstand, logboek en de onderdelen van Garage Plus.
 * Alles is alleen voor de eigenaar; een ander krijgt een 404. Na het aflopen van Plus blijft wat er al
 * staat zichtbaar en te verwijderen, alleen toevoegen kan dan niet meer.
 */
class GarageBikeController extends Controller
{
    private const MAX_PHOTOS = 4;

    private const MAX_PHOTOS_PER_ENTRY = 12;

    public function show(Request $request, GarageMotor $bike): View
    {
        $this->own($request, $bike);
        $bike->load(['motor', 'readings', 'entries.photos', 'trackSessions']);
        $plus = $request->user()->isPremium();

        return view('garage.show', [
            'bike' => $bike, 'user' => $request->user(), 'plus' => $plus,
            'planned' => $bike->planned(), 'done' => $bike->done(),
            'costs' => $plus ? GarageCosts::make($bike) : null, 'advice' => ServiceAdvice::for($bike),
        ]);
    }

    public function mileage(Request $request, GarageMotor $bike): RedirectResponse
    {
        $this->own($request, $bike);
        $data = $request->validate(['km' => ['required', 'integer', 'between:0,999999']], ['km.*' => 'Vul de kilometerstand in als heel getal, bijvoorbeeld 18420.']);
        $this->saveKm($bike, (int) $data['km'], today());

        return back()->with('status', 'Kilometerstand bijgewerkt.')->with('track', ['event' => 'garage_km']);
    }

    /** Een verkeerd ingevulde stand weghalen: een te hoge stand blokkeert anders elke volgende. */
    public function destroyReading(Request $request, GarageMotor $bike, MileageReading $reading): RedirectResponse
    {
        $this->own($request, $bike, $reading);
        $reading->delete();

        return redirect()->to(route('garage.edit', $bike) . '#standen')->with('status', 'Kilometerstand verwijderd.');
    }

    public function edit(Request $request, GarageMotor $bike): View
    {
        $this->own($request, $bike);

        return view('garage.edit', ['bike' => $bike->load(['motor', 'readings']), 'plus' => $request->user()->isPremium()]);
    }

    public function update(Request $request, GarageMotor $bike): RedirectResponse
    {
        $this->own($request, $bike);
        $plus = $request->user()->isPremium();
        $money = ['nullable', 'regex:/^\d{1,5}([.,]\d{1,2})?$/'];
        $data = $request->validate([
            'nickname' => ['nullable', 'string', 'max:80'],
            'usage' => ['required', Rule::in(array_keys(GarageMotor::USAGES))],
            'km_reminder_months' => ['required', Rule::in(array_keys(GarageMotor::KM_REMINDERS))],
        ] + ($plus ? [
            'insurance' => $money, 'tax' => $money,
            'fuel_per_100' => ['nullable', 'regex:/^\d{1,2}([.,]\d)?$/'],
            'start_number' => ['nullable', 'integer', 'between:1,999'],
        ] : []), [
            'insurance.regex' => 'Vul een bedrag in, bijvoorbeeld 32,50.', 'tax.regex' => 'Vul een bedrag in, bijvoorbeeld 38.',
            'fuel_per_100.regex' => 'Vul het verbruik in liters in, bijvoorbeeld 4,8.', 'start_number.*' => 'Kies een startnummer van 1 tot en met 999.',
        ]);
        $bike->fill([
            'nickname' => $data['nickname'] ?? null, 'usage' => $data['usage'],
            'km_reminder_months' => (int) $data['km_reminder_months'] ?: null,
        ]);
        if ($plus) {
            $bike->fill([
                'insurance_month_cents' => self::cents($data['insurance'] ?? null),
                'tax_quarter_cents' => self::cents($data['tax'] ?? null),
                'fuel_per_100' => isset($data['fuel_per_100']) ? (float) str_replace(',', '.', $data['fuel_per_100']) : null,
                'start_number' => $data['start_number'] ?? null,
            ]);
        }
        $bike->save();

        return redirect()->route('garage.show', $bike)->with('status', 'Instellingen opgeslagen.');
    }

    /** Kenteken achteraf toevoegen of wijzigen (30-12-2026). Logboek, stand en modelkeuze blijven staan. */
    public function plate(Request $request, GarageMotor $bike): RedirectResponse
    {
        $this->own($request, $bike);
        $fail = fn (string $m) => redirect()->to(route('garage.edit', $bike) . '#kenteken-motor')->withInput()->withErrors(['kenteken' => $m]);
        $v = GarageStartController::lookup($request->input('kenteken'));
        if (is_string($v)) {
            return $fail($v);
        }
        if ($request->user()->garageMotors()->whereKeyNot($bike->id)->get()->contains(fn ($m) => $m->plate === $v['plate'])) {
            return $fail('Dit kenteken hoort al bij een andere motor in je garage.');
        }
        // Een tikfout levert vaak een bestaand kenteken van iemand anders op. Het model vergelijken kan niet
        // (de RDW gebruikt fabriekscodes), het merk wel.
        $norm = fn (?string $b) => preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $b));
        $mine = $bike->motor?->brand ?? $bike->brand;
        if ($norm($mine) !== '' && $norm($mine) !== $norm($v['brand'])) {
            return $fail('Dit kenteken hoort bij een ' . trim($v['brand'] . ' ' . $v['model']) . ', niet bij een ' . $mine . '. Controleer het kenteken.');
        }
        $bike->update([
            'plate' => $v['plate'], 'rdw' => GarageStartController::snapshot($v), 'rdw_checked_at' => now(),
            'year' => $v['year'] ?? $bike->year,
        ]);

        return redirect()->route('garage.show', $bike)
            ->with('status', 'Kenteken toegevoegd. Volgens de RDW is dit een ' . trim($v['brand'] . ' ' . $v['model']) . ($v['year'] ? ' uit ' . $v['year'] : '') . '. Klopt dat niet, pas het kenteken dan aan bij Instellingen.')
            ->with('track', ['event' => 'garage_plate_added']);
    }

    public function destroyPlate(Request $request, GarageMotor $bike): RedirectResponse
    {
        $this->own($request, $bike);
        $bike->update(['plate' => null, 'rdw' => null, 'rdw_checked_at' => null]);

        return redirect()->route('garage.show', $bike)->with('status', 'Kenteken verwijderd. Je logboek staat er nog.');
    }

    // ---------- logboek ----------

    public function createEntry(Request $request, GarageMotor $bike): View
    {
        $this->own($request, $bike);
        $q = array_filter($request->query(), 'is_string');
        $type = array_key_exists($q['soort'] ?? '', MaintenanceEntry::TYPES) ? $q['soort'] : null;
        $entry = new MaintenanceEntry(['status' => ($q['status'] ?? '') === 'gepland' ? 'planned' : 'done', 'type' => $type]);
        // Vanuit het pitcrew-advies staan datum en stand al ingevuld.
        $entry->due_km = preg_match('/^\d{1,6}$/', $q['km'] ?? '') ? (int) $q['km'] : null;
        $entry->due_on = Carbon::hasFormatWithModifiers($q['datum'] ?? '', 'Y-m-d') && checkdate((int) substr($q['datum'], 5, 2), (int) substr($q['datum'], 8, 2), (int) substr($q['datum'], 0, 4)) ? $q['datum'] : null;

        return $this->entryForm($request, $bike, $entry);
    }

    public function editEntry(Request $request, GarageMotor $bike, MaintenanceEntry $entry): View
    {
        $this->own($request, $bike, $entry);
        if ($request->boolean('klaar')) {
            $entry->status = 'done'; // alleen voor het formulier, nog niet opgeslagen
        }

        return $this->entryForm($request, $bike, $entry);
    }

    private function entryForm(Request $request, GarageMotor $bike, MaintenanceEntry $entry): View
    {
        return view('garage.entry', ['bike' => $bike->load(['motor', 'readings']), 'entry' => $entry, 'plus' => $request->user()->isPremium()]);
    }

    public function saveEntry(Request $request, GarageMotor $bike, ?MaintenanceEntry $entry = null): RedirectResponse
    {
        $entry?->exists ? $this->own($request, $bike, $entry) : $this->own($request, $bike);
        $entry ??= new MaintenanceEntry;
        $done = $request->input('status') === 'done';
        $data = $request->validate([
            'status' => ['required', 'in:done,planned'],
            'type' => ['required', Rule::in(array_keys(MaintenanceEntry::TYPES))],
            'title' => ['nullable', 'required_if:type,anders', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + ($done ? [
            'happened_on' => ['required', 'date', 'after:1950-01-01', 'before_or_equal:today'],
            'km' => ['nullable', 'integer', 'between:0,999999'],
            'done_by' => ['nullable', 'in:self,shop'],
            'shop_name' => ['nullable', 'string', 'max:120'],
            'cost' => ['nullable', 'regex:/^\d{1,5}([.,]\d{1,2})?$/'],
            'next_months' => ['nullable', 'integer', 'between:1,60'],
            'next_km' => ['nullable', 'integer', 'between:100,50000'],
            'photos' => ['nullable', 'array', 'max:' . self::MAX_PHOTOS],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ] : [
            'due_on' => ['nullable', 'required_without:due_km', 'date', 'after_or_equal:today'],
            'due_km' => ['nullable', 'integer', 'between:1,999999'],
        ]), [
            'type.*' => 'Kies wat voor onderhoud het is.',
            'title.required_if' => 'Vul in wat er gebeurd is of moet gebeuren.',
            'happened_on.*' => 'Kies de datum waarop het gedaan is, vandaag of eerder.',
            'km.*' => 'Vul de kilometerstand in als heel getal.',
            'cost.regex' => 'Vul een bedrag in, bijvoorbeeld 189,50.',
            'next_months.*' => 'Kies 1 tot en met 60 maanden.', 'next_km.*' => 'Vul 100 tot en met 50.000 kilometer in.',
            'due_on.required_without' => 'Vul een datum of een kilometerstand in, dan weten we wanneer we je moeten herinneren.',
            'due_on.*' => 'Kies een datum vanaf vandaag.', 'due_km.*' => 'Vul de kilometerstand in als heel getal.',
            'photos.max' => 'Je kunt maximaal ' . self::MAX_PHOTOS . ' bestanden tegelijk toevoegen.',
            'photos.*.mimes' => 'Gebruik een foto (jpg, png of webp) of een pdf.', 'photos.*.max' => 'Een bestand mag maximaal 10 MB zijn.',
            'photos.*.uploaded' => 'Een bestand is niet goed aangekomen. Probeer een kleinere foto.',
        ]);

        if ($entry->exists && $entry->photos()->count() + count($request->file('photos', [])) > self::MAX_PHOTOS_PER_ENTRY) {
            throw ValidationException::withMessages(['photos' => 'Er passen maximaal ' . self::MAX_PHOTOS_PER_ENTRY . ' bestanden bij één regel. Verwijder er eerst een.']);
        }
        // Foto's controleren vóór het opslaan, zodat een kapot bestand geen half opgeslagen regel geeft.
        foreach ($request->user()->isPremium() ? $request->file('photos', []) : [] as $file) {
            $size = $file->getMimeType() === 'application/pdf' ? [1, 1] : @getimagesize($file->getRealPath());
            if (! $size || $size[0] * $size[1] > 26_000_000) {
                throw ValidationException::withMessages(['photos' => $size ? 'Deze foto is te groot (meer dan 26 megapixel). Maak een kleinere foto of een schermafdruk.' : 'Deze foto kunnen we niet lezen. Probeer een jpg of png.']);
            }
        }
        if ($done && isset($data['km'])) {
            $this->saveKm($bike, (int) $data['km'], Carbon::parse($data['happened_on']));
        }
        $entry->fill(['status' => $data['status'], 'type' => $data['type'], 'title' => $data['title'] ?? null, 'notes' => $data['notes'] ?? null]);
        $entry->fill($done ? [
            'happened_on' => $data['happened_on'], 'km' => $data['km'] ?? null, 'due_on' => null, 'due_km' => null,
            'done_by' => $data['done_by'] ?? null, 'shop_name' => ($data['done_by'] ?? null) === 'shop' ? ($data['shop_name'] ?? null) : null,
            'cost_cents' => self::cents($data['cost'] ?? null),
        ] : ['due_on' => $data['due_on'] ?? null, 'due_km' => $data['due_km'] ?? null]);
        if (! $done && $entry->isDirty(['due_on', 'due_km'])) {
            $entry->reminded_at = null; // nieuwe afspraak, dus ook weer een herinnering
        }
        $new = ! $entry->exists;
        $bike->entries()->save($entry);

        if ($done && (isset($data['next_months']) || isset($data['next_km']))) {
            $from = $data['km'] ?? $bike->fresh('readings')->currentKm();
            $bike->entries()->create([
                'status' => 'planned', 'type' => $entry->type, 'title' => $entry->title,
                'due_on' => isset($data['next_months']) ? max(today(), Carbon::parse($data['happened_on'])->addMonthsNoOverflow((int) $data['next_months'])) : null,
                'due_km' => isset($data['next_km']) && $from !== null ? $from + (int) $data['next_km'] : null,
            ]);
        }
        if ($done && $request->user()->isPremium()) {
            foreach ($request->file('photos', []) as $file) {
                $this->storePhoto($bike, $entry, $file);
            }
        }

        return redirect()->to(route('garage.show', $bike) . '#logboek')
            ->with('status', $done ? $entry->label() . ' staat in je logboek.' : $entry->label() . ' is gepland.')
            ->with('track', $new ? ['event' => 'garage_entry', 'status' => $data['status'], 'type' => $data['type']] : null);
    }

    public function destroyEntry(Request $request, GarageMotor $bike, MaintenanceEntry $entry): RedirectResponse
    {
        $this->own($request, $bike, $entry);
        Storage::disk('local')->delete($entry->photos->pluck('path')->all());
        $label = $entry->label();
        $entry->delete();

        return redirect()->to(route('garage.show', $bike) . '#logboek')->with('status', $label . ' is verwijderd.');
    }

    // ---------- Plus: bonnen en foto's ----------

    /** Foto's slaan we opnieuw op: kleiner, en zonder de gps-locatie die een telefoon erin zet. */
    private function storePhoto(GarageMotor $bike, MaintenanceEntry $entry, UploadedFile $file): void
    {
        $mime = $file->getMimeType();
        $path = $bike->photoDir() . '/' . Str::random(40);
        if ($mime === 'application/pdf') {
            $entry->photos()->create(['path' => $file->storeAs($bike->photoDir(), basename($path) . '.pdf', 'local'), 'mime' => $mime]);

            return;
        }
        if (! $img = @imagecreatefromstring($file->getContent())) {
            report(new \RuntimeException('Garage: foto niet leesbaar na controle'));

            return;
        }
        $turn = $mime === 'image/jpeg' && function_exists('exif_read_data') ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        // Eerst verkleinen, dan pas draaien: scheelt een tweede grote kopie in het geheugen.
        $scale = min(1, 1800 / max(imagesx($img), imagesy($img)));
        $img = $scale < 1 ? imagescale($img, (int) round(imagesx($img) * $scale)) : $img;
        if ($deg = [3 => 180, 6 => -90, 8 => 90][$turn] ?? 0) {
            $img = imagerotate($img, $deg, 0);
        }
        $canvas = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
        ob_start();
        imagejpeg($canvas, null, 82);
        Storage::disk('local')->put($path . '.jpg', ob_get_clean());
        $entry->photos()->create(['path' => $path . '.jpg', 'mime' => 'image/jpeg']);
    }

    public function photo(Request $request, GarageMotor $bike, MaintenancePhoto $photo): StreamedResponse
    {
        $this->own($request, $bike, $photo->entry);

        return Storage::disk('local')->response($photo->path, null, [
            'Content-Type' => $photo->mime, 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyPhoto(Request $request, GarageMotor $bike, MaintenancePhoto $photo): RedirectResponse
    {
        $this->own($request, $bike, $photo->entry);
        Storage::disk('local')->delete($photo->path);
        $photo->delete();

        return back()->with('status', 'Bestand verwijderd.');
    }

    // ---------- Plus: circuit ----------

    public function createSession(Request $request, GarageMotor $bike): View|RedirectResponse
    {
        $this->own($request, $bike);
        if (! $request->user()->isPremium()) {
            return redirect()->route('garage.plus');
        }

        return view('garage.session', ['bike' => $bike->load(['motor', 'trackSessions']), 'session' => new TrackSession(['ridden_on' => today()])]);
    }

    public function editSession(Request $request, GarageMotor $bike, TrackSession $session): View|RedirectResponse
    {
        $this->own($request, $bike, $session);
        if (! $request->user()->isPremium()) {
            return redirect()->route('garage.plus');
        }

        return view('garage.session', ['bike' => $bike->load(['motor', 'trackSessions']), 'session' => $session]);
    }

    public function saveSession(Request $request, GarageMotor $bike, ?TrackSession $session = null): RedirectResponse
    {
        $session?->exists ? $this->own($request, $bike, $session) : $this->own($request, $bike);
        if (! $request->user()->isPremium()) {
            return redirect()->route('garage.plus');
        }
        $bar = ['nullable', 'regex:/^[0-4]([.,]\d{1,2})?$/'];
        $data = $request->validate([
            'ridden_on' => ['required', 'date', 'after:1950-01-01', 'before_or_equal:today'],
            'circuit' => ['required', 'string', 'max:80'],
            'sessions' => ['nullable', 'integer', 'between:1,20'],
            'tyres' => ['nullable', 'string', 'max:120'],
            'front_bar' => $bar, 'rear_bar' => $bar,
            'brakes' => ['nullable', 'string', 'max:120'],
            'best_lap' => ['nullable', 'regex:/^(\d{1,2}:)?\d{1,3}([.,]\d{1,3})?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'ridden_on.*' => 'Kies de datum van je trackday, vandaag of eerder.', 'circuit.*' => 'Vul het circuit in.',
            'sessions.*' => 'Vul 1 tot en met 20 sessies in.',
            'front_bar.*' => 'Vul de druk in bar in, bijvoorbeeld 2,1.', 'rear_bar.*' => 'Vul de druk in bar in, bijvoorbeeld 1,7.',
            'best_lap.*' => 'Vul de rondetijd in als 1:58,4.',
        ]);
        foreach (['front_bar', 'rear_bar'] as $k) {
            $data[$k] = isset($data[$k]) ? (float) str_replace(',', '.', $data[$k]) : null;
        }
        $session ??= new TrackSession;
        $new = ! $session->exists;
        $bike->trackSessions()->save($session->fill($data));

        return redirect()->to(route('garage.show', $bike) . '#circuit')->with('status', $session->circuit . ' staat in je circuitlogboek.')
            ->with('track', $new ? ['event' => 'garage_track_session'] : null);
    }

    public function destroySession(Request $request, GarageMotor $bike, TrackSession $session): RedirectResponse
    {
        $this->own($request, $bike, $session);
        $session->delete();

        return redirect()->to(route('garage.show', $bike) . '#circuit')->with('status', 'Circuitdag verwijderd.');
    }

    // ---------- Plus: verkoopdossier ----------

    public function dossier(Request $request, GarageMotor $bike): Response|RedirectResponse
    {
        $this->own($request, $bike);
        if (! $request->user()->isPremium()) {
            return redirect()->route('garage.plus');
        }
        $bike->load(['motor', 'readings', 'entries.photos']);
        $pdf = new Dompdf(new Options(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isPhpEnabled' => false]));
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('garage.dossier', ['bike' => $bike, 'done' => $bike->done()->reverse(), 'costs' => $request->boolean('kosten')])->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="onderhoudsdossier-' . Str::slug($bike->title()) . '.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // ---------- hulp ----------

    private function own(Request $request, GarageMotor $bike, MaintenanceEntry|TrackSession|MileageReading|null $part = null): void
    {
        abort_unless($bike->user_id === $request->user()->id, 404);
        abort_unless($part === null || $part->garage_motor_id === $bike->id, 404);
    }

    private function saveKm(GarageMotor $bike, int $km, Carbon $on): void
    {
        if ($problem = $bike->mileageProblem($km, $on->copy()->startOfDay())) {
            throw ValidationException::withMessages(['km' => $problem]);
        }
        $bike->recordKm($km, $on);
    }

    private static function cents(?string $amount): ?int
    {
        return $amount === null || $amount === '' ? null : (int) round((float) str_replace(',', '.', $amount) * 100);
    }
}
