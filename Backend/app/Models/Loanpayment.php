<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanPayment extends Model
{
    protected $fillable = [
        'loan_id',
        'user_id',
        'amount',
        'remaining_after',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'remaining_after' => 'decimal:2',
    ];

    // ─── Relationships ────────────────────────────────────────────

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}