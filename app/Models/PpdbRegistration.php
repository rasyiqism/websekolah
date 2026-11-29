<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'wave_id',
    'registration_number',
    'entry_track',
    'full_name',
    'nisn',
    'nik',
    'gender',
    'birth_place',
    'birth_date',
    'religion',
    'address',
    'latitude',
    'longitude',
    'distance_to_school',
    'previous_school_name',
    'previous_school_npsn',
    'average_report_score',
    'father_name',
    'father_job',
    'mother_name',
    'mother_job',
    'parent_phone',
    'status',
    'final_score',
    'verification_notes',
    'verified_by',
    'verified_at',
])]
class PpdbRegistration extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'verified_at' => 'datetime',
            'distance_to_school' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'average_report_score' => 'float',
            'final_score' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'wave_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PpdbDocument::class, 'registration_id');
    }
}
