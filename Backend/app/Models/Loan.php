<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Loan extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'tomax_at_request',
        'max_allowed',
        'interest_rate',
        'interest_amount',
        'total_due',
        'total_paid',
        'remaining_balance',
        'reason',
        'status',
        'reviewed_by',
        'admin_note',
        'reviewed_at',
        'due_date',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'tomax_at_request' => 'decimal:2',
        'max_allowed' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'total_due' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    // ─── Status Constants ─────────────────────────────────────────

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_REJECTED = 'rejected';

    // ─── Relationships ────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class);
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'reference');
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(Notification::class, 'reference');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isFullyPaid(): bool
    {
        return $this->remaining_balance <= 0;
    }

    public function paymentProgressPercent(): float
    {
        if ($this->total_due <= 0)
            return 0;
        return round(($this->total_paid / $this->total_due) * 100, 2);
    }

    /** Compute interest and total when creating a loan */
    public static function computeTotals(float $amount, float $rate = 5.0): array
    {
        $interest = round($amount * $rate / 100, 2);
        return [
            'interest_amount' => $interest,
            'total_due' => $amount + $interest,
            'remaining_balance' => $amount + $interest,
        ];
    }
}