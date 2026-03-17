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

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function current(): float
    {
        return (float) self::latest()->value('amount') ?? 0;
    }

    public static function maxBudget(): float
    {
        return self::current() * 0.10;
    }

    public static function maxLoan(): float
    {
        return self::current() * 0.30;
    }

    public static function maxEmergency(): float
    {
        return self::current() * 0.05;
    }
}