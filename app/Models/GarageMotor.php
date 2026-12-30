<?php

namespace App\Models;

use App\Support\RdwLookup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Een motor in de garage van een gebruiker (2.0, 29-12-2026). motor_id koppelt aan onze eigen
 * database; ontbreekt die, dan staan merk, model en jaar er los in (meestal uit de RDW).
 * Het kenteken staat versleuteld in de database en hoort nooit op een gedeelde pagina.
 */
class GarageMotor extends Model
{
    public $timestamps = false;

    public const USAGES = [
        'toer' => ['Toeren', 'Mooi weer en lange ritten'],
        'woonwerk' => ['Woon-werk', 'Bijna elke dag, ook in de regen'],
        'seizoen' => ['Seizoen', 'Alleen in de zomermaanden'],
        'circuit' => ['Circuit', 'Trackdays, soms of vaak'],
    ];

    public const KM_REMINDERS = [1 => 'Elke maand', 3 => 'Elke 3 maanden', 0 => 'Niet herinneren'];

    protected $fillable = [
        'user_id', 'motor_id', 'nickname', 'plate', 'brand', 'model', 'year', 'rdw', 'rdw_checked_at', 'usage',
        'km_reminder_months', 'km_reminded_at', 'advice_mailed', 'insurance_month_cents', 'tax_quarter_cents', 'fuel_per_100',
        'start_number', 'sort_order', 'created_at',
    ];

    protected $hidden = ['plate'];

    protected function casts(): array
    {
        return [
            'plate' => 'encrypted',
            'rdw' => 'array',
            'year' => 'integer',
            'rdw_checked_at' => 'datetime',
            'km_reminded_at' => 'datetime',
            'fuel_per_100' => 'float',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // De database ruimt de rijen op (cascade), de bestanden moeten we zelf weggooien.
        static::deleting(fn (self $bike) => Storage::disk('local')->deleteDirectory($bike->photoDir()));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(Motor::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MileageReading::class)->orderBy('read_on')->orderBy('km');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MaintenanceEntry::class);
    }

    public function trackSessions(): HasMany
    {
        return $this->hasMany(TrackSession::class)->orderByDesc('ridden_on')->orderByDesc('id');
    }

    public function photoDir(): string
    {
        return 'garage/' . $this->id;
    }

    public function title(): string
    {
        return trim(($this->motor?->brand ?? $this->brand) . ' ' . ($this->motor?->model ?? $this->model)) ?: 'Motor';
    }

    public function name(): string
    {
        return $this->nickname ?: $this->title();
    }

    /** Bouwjaar van deze motor zelf; het jaar in onze database is dat van het model. */
    public function buildYear(): ?int
    {
        return $this->year ?? $this->motor?->year;
    }

    public function prettyPlate(): ?string
    {
        return $this->plate ? RdwLookup::pretty($this->plate) : null;
    }

    public function hasRecall(): bool
    {
        return (bool) ($this->rdw['recall'] ?? false);
    }

    /** @return array<string, string> vermogen, inhoud en gewicht, uit onze database of anders de RDW */
    public function specs(): array
    {
        $hp = $this->rdw['hp'] ?? $this->motor?->power_hp;
        $cc = $this->rdw['cc'] ?? $this->motor?->displacement_cc;
        $kg = $this->rdw['mass'] ?? $this->motor?->weight_kg;

        return array_filter([
            'Vermogen' => $hp ? $hp . ' pk' : null,
            'Cilinderinhoud' => $cc ? number_format($cc, 0, ',', '.') . ' cc' : null,
            'Gewicht' => $kg ? $kg . ' kg' : null,
        ]);
    }

    public function lastReading(): ?MileageReading
    {
        return $this->readings->last();
    }

    public function currentKm(): ?int
    {
        return $this->lastReading()?->km;
    }

    /** Gemiddeld per dag over het laatste jaar. Pas vanaf 30 dagen tussen twee standen, anders zegt het niets. */
    public function kmPerDay(): ?float
    {
        $last = $this->lastReading();
        $first = $last ? $this->readings->first(fn ($r) => $r->read_on->gte($last->read_on->copy()->subYear())) : null;
        $days = $first ? $first->read_on->diffInDays($last->read_on) : 0;

        return $days >= 30 ? ($last->km - $first->km) / $days : null;
    }

    public function estimatedKm(): ?int
    {
        $last = $this->lastReading();

        return $last ? (int) round($last->km + ($this->kmPerDay() ?? 0) * max(0, $last->read_on->diffInDays(today()))) : null;
    }

    /**
     * Past een stand op een datum tussen de standen die er al zijn? Geeft een foutmelding of null.
     */
    public function mileageProblem(int $km, Carbon $on): ?string
    {
        $f = fn (int $n) => number_format($n, 0, ',', '.');
        $before = $this->readings->filter(fn ($r) => $r->read_on->lt($on))->max('km');
        $after = $this->readings->filter(fn ($r) => $r->read_on->gt($on))->min('km');
        if ($before !== null && $km < $before) {
            return "Vóór deze datum stond de teller al op {$f($before)} km. Klopt die oude stand niet, verwijder hem dan bij Instellingen.";
        }
        if ($after !== null && $km > $after) {
            return "Na deze datum stond de teller op {$f($after)} km. Klopt die latere stand niet, verwijder hem dan bij Instellingen.";
        }

        return null;
    }

    /** Eén stand per dag: een nieuwe invoer op dezelfde dag vervangt de vorige. */
    public function recordKm(int $km, Carbon $on): void
    {
        $this->readings()->whereDate('read_on', $on->toDateString())->delete();
        $this->readings()->create(['km' => $km, 'read_on' => $on->toDateString()]);
        $this->unsetRelation('readings');
    }

    /** Gepland onderhoud, het dringendste eerst. */
    public function planned(): Collection
    {
        return $this->entries->where('status', 'planned')
            ->each(fn (MaintenanceEntry $e) => $e->setRelation('bike', $this))
            ->sortBy(fn (MaintenanceEntry $e) => $e->urgency())->values();
    }

    public function done(): Collection
    {
        return $this->entries->where('status', 'done')
            ->sortByDesc(fn (MaintenanceEntry $e) => $e->happened_on->format('Ymd') . sprintf('%010d', $e->id))->values();
    }
}
