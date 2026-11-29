<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'isbn', 'title', 'author', 'publisher', 'year', 'category', 'stock', 'available_stock', 'cover_path', 'description'])]
class LibraryBook extends Model
{
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'stock' => 'integer',
            'available_stock' => 'integer',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'book_id');
    }
}
