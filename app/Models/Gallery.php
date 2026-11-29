<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'slug', 'cover_image', 'description'])]
class Gallery extends Model
{
    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->orderBy('order_index');
    }
}
