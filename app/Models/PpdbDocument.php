<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['registration_id', 'document_type', 'file_path', 'is_valid', 'notes'])]
class PpdbDocument extends Model
{
    protected function casts(): array
    {
        return [
            'is_valid' => 'boolean',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PpdbRegistration::class, 'registration_id');
    }
}
