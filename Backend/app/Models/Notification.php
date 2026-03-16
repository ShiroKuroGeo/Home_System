<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'is_read',
        'reference_id',
        'reference_type',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    // ─── Type Constants ───────────────────────────────────────────

    const TYPE_BUDGET_APPROVED = 'budget_approved';
    const TYPE_BUDGET_REJECTED = 'budget_rejected';
    const TYPE_LOAN_APPROVED = 'loan_approved';
    const TYPE_LOAN_REJECTED = 'loan_rejected';
    const TYPE_LOAN_DUE_SOON = 'loan_due_soon';
    const TYPE_LOAN_OVERDUE = 'loan_overdue';
    const TYPE_CASHIN_APPROVED = 'cashin_approved';
    const TYPE_CASHIN_REJECTED = 'cashin_rejected';
    const TYPE_BALANCE_LOW = 'balance_low';
    const TYPE_PAYMENT_RECEIVED = 'payment_received';
    const TYPE_GENERAL = 'general';

    // ─── Relationships ────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }

    /** Create a notification quickly */
    public static function notify(int $userId, string $type, string $title, string $message, Model $reference = null): self
    {
        return self::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reference_id' => $reference?->id,
            'reference_type' => $reference ? get_class($reference) : null,
        ]);
    }
}