<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['book_id', 'borrower_user_id', 'loan_code', 'loan_date', 'due_date', 'returned_at', 'status', 'fine_amount', 'notes', 'processed_by'])]
class LibraryLoan extends Model
{
    protected function casts(): array
    {
        return [
            'loan_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'returned_at' => 'date:Y-m-d',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'book_id');
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_user_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
