<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MileageReading extends Model
{
    public $timestamps = false;

    protected $fillable = ['km', 'read_on'];

    protected function casts(): array
    {
        return ['km' => 'integer', 'read_on' => 'date'];
    }
}
