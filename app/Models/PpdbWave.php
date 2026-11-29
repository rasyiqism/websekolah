<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'academic_year',
    'start_date',
    'end_date',
    'announcement_date',
    'quota',
    'is_active',
])]
class PpdbWave extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'announcement_date' => 'date:Y-m-d',
            'quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PpdbRegistration::class, 'wave_id');
    }
}
