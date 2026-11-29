<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'invoice_id',
    'payment_number',
    'payment_method',
    'amount_paid',
    'payment_proof_path',
    'status',
    'paid_at',
    'verified_by',
    'notes',
    'rejection_reason',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'amount_paid' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(FinancialTransaction::class);
    }
}
