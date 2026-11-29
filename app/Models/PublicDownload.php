<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description', 'file_path', 'file_size', 'download_count'])]
class PublicDownload extends Model
{
    protected function casts(): array
    {
        return [
            'download_count' => 'integer',
        ];
    }
}
