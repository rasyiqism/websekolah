<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'points', 'description'])]
class DisciplineRule extends Model
{
    protected function casts(): array
    {
        return [
            'points' => 'integer',
        ];
    }

    public function records(): HasMany
    {
        return $this->hasMany(DisciplineRecord::class, 'discipline_rule_id');
    }
}
