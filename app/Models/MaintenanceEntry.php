<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Regel in het onderhoudslogboek: gedaan (done) of gepland (planned). */
class MaintenanceEntry extends Model
{
    public const TYPES = [
        'kleine_beurt' => 'Kleine beurt',
        'grote_beurt' => 'Grote beurt',
        'olie' => 'Olie en filter',
        'ketting' => 'Ketting',
        'banden' => 'Banden',
        'remmen' => 'Remmen',
        'accu' => 'Accu',
        'anders' => 'Iets anders',
    ];

    /** Vanaf hier heet iets "bijna": zo veel dagen of kilometers van tevoren. */
    public const SOON_DAYS = 14;

    public const SOON_KM = 500;

    protected $fillable = [
        'status', 'type', 'title', 'happened_on', 'km', 'due_on', 'due_km', 'done_by', 'shop_name', 'cost_cents', 'notes', 'reminded_at',
    ];

    protected function casts(): array
    {
        return ['happened_on' => 'date', 'due_on' => 'date', 'reminded_at' => 'datetime', 'km' => 'integer', 'due_km' => 'integer', 'cost_cents' => 'integer'];
    }

    public function bike(): BelongsTo
    {
        return $this->belongsTo(GarageMotor::class, 'garage_motor_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenancePhoto::class);
    }

    public function label(): string
    {
        return $this->title ?: self::TYPES[$this->type] ?? 'Onderhoud';
    }

    public function daysLeft(): ?int
    {
        return $this->due_on ? (int) today()->diffInDays($this->due_on, false) : null;
    }

    public function kmLeft(bool $estimate = false): ?int
    {
        $now = $estimate ? $this->bike->estimatedKm() : $this->bike->currentKm();

        return $this->due_km !== null && $now !== null ? $this->due_km - $now : null;
    }

    /** Laagste eerst: 0 is nu, 1 is een jaar of 10.000 km weg. */
    public function urgency(): float
    {
        $parts = array_filter([
            $this->daysLeft() !== null ? $this->daysLeft() / 365 : null,
            $this->kmLeft() !== null ? $this->kmLeft() / 10000 : null,
        ], fn ($v) => $v !== null);

        return $parts ? min($parts) : 99;
    }

    /** over, soon of ok */
    public function state(bool $estimate = false): string
    {
        $d = $this->daysLeft();
        $k = $this->kmLeft($estimate);
        if (($d !== null && $d < 0) || ($k !== null && $k <= 0)) {
            return 'over';
        }

        return ($d !== null && $d <= self::SOON_DAYS) || ($k !== null && $k <= self::SOON_KM) ? 'soon' : 'ok';
    }

    /** Bijvoorbeeld "over 580 km of 23 dagen". */
    public function dueText(): string
    {
        $n = fn (int $v) => number_format(abs($v), 0, ',', '.');
        $parts = [];
        if (($k = $this->kmLeft()) !== null) {
            $parts[] = $k > 0 ? "over {$n($k)} km" : ($k === 0 ? 'nu, op kilometers' : "{$n($k)} km te laat");
        } elseif ($this->due_km !== null) {
            $parts[] = "bij {$n($this->due_km)} km";
        }
        if (($d = $this->daysLeft()) !== null) {
            $unit = abs($d) === 1 ? 'dag' : 'dagen';
            $parts[] = $d > 0 ? "over {$n($d)} {$unit}" : ($d === 0 ? 'vandaag' : "{$n($d)} {$unit} te laat");
        }

        return implode(', ', $parts);
    }
}
