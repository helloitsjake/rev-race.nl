<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Een dag op het circuit, voor Garage Plus. */
class TrackSession extends Model
{
    protected $fillable = ['ridden_on', 'circuit', 'sessions', 'tyres', 'front_bar', 'rear_bar', 'brakes', 'best_lap', 'notes'];

    protected function casts(): array
    {
        return ['ridden_on' => 'date', 'sessions' => 'integer', 'front_bar' => 'float', 'rear_bar' => 'float'];
    }

    public function bike(): BelongsTo
    {
        return $this->belongsTo(GarageMotor::class, 'garage_motor_id');
    }

    public function pressure(): ?string
    {
        $f = fn (?float $v) => $v === null ? '?' : number_format($v, 2, ',', '');

        return $this->front_bar === null && $this->rear_bar === null ? null : "{$f($this->front_bar)} voor, {$f($this->rear_bar)} achter (bar)";
    }
}
