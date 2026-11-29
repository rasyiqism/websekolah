<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'group_type', 'passing_grade'])]
class Subject extends Model
{
    protected function casts(): array
    {
        return [
            'passing_grade' => 'float',
        ];
    }
}
