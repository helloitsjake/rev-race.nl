<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePhoto extends Model
{
    public $timestamps = false;

    protected $fillable = ['path', 'mime'];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(MaintenanceEntry::class, 'maintenance_entry_id');
    }
}
