<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tomax extends Model
{
    protected $fillable = [
        'amount',
        'previous_amount',
        'reason',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'previous_amount' => 'decimal:2',
    ];

    // ─── Relationships ────────────────────────────────────────────

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ─── Helpers ──────────────────────────────────────────────────

    /** Get the latest Tomax amount */
    public static function current(): float
    {
        return (float) self::latest()->value('amount') ?? 0;
    }

    /** Max budget request = 10% of Tomax */
    public static function maxBudget(): float
    {
        return self::current() * 0.10;
    }

    /** Max loan = 30% of Tomax */
    public static function maxLoan(): float
    {
        return self::current() * 0.30;
    }

    /** Max emergency request = 5% of Tomax */
    public static function maxEmergency(): float
    {
        return self::current() * 0.05;
    }
}