<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['group_name', 'name', 'period_number', 'type', 'start_time', 'end_time', 'duration_minutes', 'sort_order'])]
class LessonPeriod extends Model
{
    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'duration_minutes' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
