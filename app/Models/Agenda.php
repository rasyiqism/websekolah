<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description', 'event_date', 'location', 'is_active'])]
class Agenda extends Model
{
    protected function casts(): array
    {
        return [
            'event_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }
}
