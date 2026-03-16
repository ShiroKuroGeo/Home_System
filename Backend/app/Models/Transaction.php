<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'description',
        'source',
        'reference_id',
        'reference_type',
        'balance_after',
        'date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'date' => 'date',
    ];

    // ─── Source Constants ─────────────────────────────────────────

    const SOURCE_BUDGET = 'budget_request';
    const SOURCE_LOAN = 'loan';
    const SOURCE_LOAN_PAYMENT = 'loan_payment';
    const SOURCE_CASH_IN = 'cash_in';
    const SOURCE_EXPENSE = 'expense';
    const SOURCE_MANUAL = 'manual';

    // ─── Relationships ────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Polymorphic — points back to BudgetRequest, Loan, CashIn, etc. */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeIn($query)
    {
        return $query->where('type', 'in');
    }

    public function scopeOut($query)
    {
        return $query->where('type', 'out');
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeBySource($query, string $source)
    {
        return $query->where('source', $source);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public function isIn(): bool
    {
        return $this->type === 'in';
    }

    public function isOut(): bool
    {
        return $this->type === 'out';
    }
}